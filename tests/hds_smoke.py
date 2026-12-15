#!/usr/bin/env python3
"""2026-12-14 / 1.8.2: kontrola seznamu instalátoru. Předpony s text, a množina, p cesta.
Local HDS preflight. Not an alternative to Publisher CP21 runtime and integration testing."""
import pathlib, json, re, subprocess, sys, xml.etree.ElementTree as ET
ROOT=pathlib.Path(__file__).resolve().parents[1]
LANGS={'cs','de','en','es','fr','it','nl','pl','pt','sk','uk'}
ERRORS=[]
GOOD=[]
def check(label,ok,detail=''):
    (GOOD if ok else ERRORS).append(f'{label}: {detail}'.strip())
    print(('PASS' if ok else 'FAIL')+' '+label+((' — '+detail) if detail else ''),flush=True)
for name in ('src','scripts','docs','tests','install.sh','uninstall.sh','build-release.sh','package.json','README.md','README_CZ.md','CHANGELOG.md','LICENSE','src/appinfo/info.xml','src/img/app.svg'):
    check('structure/'+name,(ROOT/name).exists())
try:
    tree=ET.parse(ROOT/'src/appinfo/info.xml').getroot()
    appid=(tree.findtext('id') or '')
    version=(tree.findtext('version') or '')
    check('metadata/AppID',bool(re.fullmatch(r'[a-z][a-z0-9_]*',appid)),appid)
    check('metadata/version',bool(re.fullmatch(r'\d+\.\d+\.\d+',version)),version)
    check('metadata/license',bool(tree.findtext('licence')))
    check('metadata/nextcloud35',any(x.tag=='nextcloud' and x.attrib.get('min-version')=='35' for x in tree.findall('./dependencies/*')))
except Exception as e:
    check('metadata/XML',False,str(e))
sInstaller=(ROOT/'install.sh').read_text()
aMatch=re.findall(r'^sAssets="([^"]+)"$',sInstaller,re.M)
aExpected=set(aMatch[0].split()) if len(aMatch)==1 else set()
aActual={pFile.relative_to(ROOT/'src').as_posix() for sPattern in ('css/*.css','js/*.js') for pFile in (ROOT/'src').glob(sPattern)}
check('installer/assets',aExpected==aActual and bool(aActual),str(sorted(aActual ^ aExpected)))
files=list(ROOT.rglob('*'))
for ext,cmd in (('.php',['php','-l']),('.sh',['sh','-n']),('.js',['node','--check']),('.cjs',['node','--check'])):
    # JS excludes source locale registrations? include everything and check their JS syntax.
    paths=sorted(f for f in files if f.is_file() and f.suffix==ext and not ('docs' in f.parts and 'hds' in f.parts))
    bad=[]
    for f in paths:
        try:
            ret=subprocess.run(cmd+[str(f)],capture_output=True,text=True,timeout=30)
            if ret.returncode:bad.append(f'{f.relative_to(ROOT)}: {ret.stderr.strip()[:300]}')
        except Exception as e:bad.append(f'{f.relative_to(ROOT)}: {e}')
    check('syntax/'+ext,not bad,f'{len(paths)} files'+(' / '+str(bad[:3]) if bad else ''))
locdir=ROOT/'src/l10n'; seen={p.stem for p in locdir.glob('*.json')}
check('l10n/required_locales',LANGS.issubset(seen),'missing='+','.join(sorted(LANGS-seen)))
try:
    catalog={lg:json.loads((locdir/(lg+'.json')).read_text(encoding='utf-8')) for lg in LANGS if lg in seen}
    en=catalog['en']['translations']
    def vars(value):
        if not isinstance(value,str):return None
        return (sorted(re.findall(r'(?<!%)%(?:\d+\$)?[sdif]',value)),sorted(re.findall(r'\{[A-Za-z_][A-Za-z0-9_]*\}',value)))
    bad=[]
    for lg,x in sorted(catalog.items()):
        translations=x['translations']
        missing=set(en)-set(translations)
        extra=set(translations)-set(en)
        if missing or extra:bad.append(lg+f': missing {len(missing)} / extra {len(extra)}')
        for k in (set(en)&set(translations)):
            if vars(en[k])!=vars(translations[k]):bad.append(lg+': placeholder mismatch '+k[:65])
        if not (locdir/(lg+'.js')).is_file():bad.append(lg+': missing JS registration')
    check('l10n/key_and_placeholder_parity',not bad,'; '.join(bad[:8]) if bad else f'{len(catalog)} locales; {len(en)} EN keys')
except Exception as e:check('l10n/key_and_placeholder_parity',False,str(e))
# This is a narrow credential-file/content screen, NOT a security audit.
secrets=[]
for f in files:
    if not f.is_file():continue
    p=f.relative_to(ROOT).as_posix()
    if re.search(r'(?i)(^|/)(id_rsa|id_ed25519|\.env|.*\.key|.*\.pem|.*\.p12|.*\.pfx|.*\.crt)$',p):secrets.append(p)
    if f.suffix in {'.php','.js','.sh','.json','.md','.xml'} and f.stat().st_size<2_000_000:
        try:
            t=f.read_text(encoding='utf-8',errors='replace')
            if '-----BEGIN PRIVATE KEY-----' in t or '-----BEGIN OPENSSH PRIVATE KEY-----' in t:secrets.append(p)
        except OSError:pass
check('security/narrow_secret_scan',not secrets,'matches='+str(secrets[:8]) if secrets else 'no credential files or private-key headers found')
print(f'SUMMARY: {len(GOOD)} passed, {len(ERRORS)} failed')
sys.exit(1 if ERRORS else 0)
