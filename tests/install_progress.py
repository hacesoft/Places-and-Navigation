#!/usr/bin/env python3
"""1.8.2 (2026-12-14): kontrola souborů a tabulek médií.
1.5.6 (2026-12-08): manifest hash coverage and simulated corruption.
1.5.5 (2026-12-08): verze cíle z manifestu, kontrola rodinné živé ACL.
1.5.1 (2026-12-08): relationship schema verification.
1.5.0 (2026-12-08): test of live progress using simulated Docker only.
Hungarian notation: s=str, p=Path, n=int, a=list, b=bool, o=object.
No real Nextcloud or Docker commands are executed. Requires an isolated environment.
"""
import os
import pathlib
import re
import subprocess
import tempfile
import shutil
import unittest
import xml.etree.ElementTree as ET

pRoot = pathlib.Path(__file__).resolve().parents[1]
sVersion = ET.parse(pRoot / 'src/appinfo/info.xml').getroot().findtext('version')
sMock = r'''#!/usr/bin/env python3
import os, sys, pathlib
# s=string, a=list, p=path, n=int, b=bool
pState=pathlib.Path(os.environ['MOCK_STATE']); sMode=os.environ['MOCK_MODE']
aArgs=sys.argv[1:]; sCmd=' '.join(aArgs)
with (pState/'calls').open('a') as oFile: oFile.write(sCmd+'\n')
def emit(sValue): print(sValue)
def setflag(sName,sValue): (pState/sName).write_text(sValue)
def flag(sName,sDefault=''): return (pState/sName).read_text() if (pState/sName).exists() else sDefault
if aArgs[0]=='ps': emit('nextcloud-app\nnextcloud-cron'); sys.exit(0)
if aArgs[0]=='cp': sys.exit(0)
if aArgs[0]!='exec': sys.exit(2)
if 'sha256sum -c -' in sCmd:
    sManifest=sys.stdin.read()
    if not all(sName in sManifest for sName in ('appinfo/info.xml','js/app.js','js/photos.js','lib/Service/LiveLocationService.php','img/app.svg')): sys.exit(1)
    if sMode=='hash_failure': sys.exit(1)
    sys.exit(0)
if ' /var/www/html/occ ' in sCmd:
    if 'status --output=json' in sCmd: emit('{"versionstring":"35.0.3"}')
    elif 'app:list --enabled' in sCmd:
        if sMode!='core_failure': emit('  - hc_shared_app_core: 0.31.6')
        if flag('enabled','1')=='1': emit('  - hc_navigation: 1.5.0')
    elif 'config:app:get' in sCmd: emit(flag('version','1.5.0'))
    elif 'config:system:get' in sCmd: emit('/var/www/html/data')
    elif 'app:disable hc_navigation' in sCmd: setflag('enabled','0')
    elif 'app:enable hc_navigation' in sCmd:
        if sMode=='enable_failure' and flag('failed')!='1': setflag('failed','1'); sys.exit(1)
        setflag('enabled','1'); setflag('version',flag('deployed','1.5.0'))
    sys.exit(0)
if 'version_compare' in sCmd:
    aLeft=tuple(map(int,aArgs[-2].split('.'))); aRight=tuple(map(int,aArgs[-1].split('.')))
    sys.exit(0 if (aLeft>=aRight if '">="' in sCmd else aLeft>aRight) else 1)
if 'sed -n' in sCmd and 'test -f' in sCmd:
    emit('0.31.6' if '/hc_shared_app_core/' in sCmd else flag('deployed','1.5.0')); sys.exit(0)
if "test -d '/var/www/html/custom_apps/navigation'" in sCmd: sys.exit(1)
if 'php -l' in sCmd and sMode=='lint_failure': sys.exit(1)
if 'test -f /var/www/html/custom_apps/hc_navigation/.hc-deploy-probe-' in sCmd: sys.exit(0)
if ' mv /tmp/hc_navigation.new.' in sCmd and sCmd.endswith('/custom_apps/hc_navigation'): setflag('deployed',os.environ['MOCK_TARGET_VERSION'])
if ' cp -a ' in sCmd and '/runtime ' in sCmd: setflag('deployed','1.5.0')
if 'deleteAppValue' in sCmd: setflag('version',aArgs[-1])
if ' du -sk ' in sCmd: emit('840 /var/www/html/custom_apps/hc_navigation')
sys.exit(0)
'''

class ProgressTests(unittest.TestCase):
    """Check real installer control flow, not simulated Nextcloud functionality."""
    def run_installer(self, sMode):
        """Execute in an isolated mock; return process and recorded invocations."""
        with tempfile.TemporaryDirectory() as sTmp:
            pTmp = pathlib.Path(sTmp)
            pDocker = pTmp / 'docker'; pDocker.write_text(sMock); pDocker.chmod(0o755)
            pId = pTmp / 'id'; pId.write_text('#!/bin/sh\necho 0\n'); pId.chmod(0o755)
            pSleep=pTmp/'sleep';pSleep.write_text('#!/bin/sh\nexit 0\n');pSleep.chmod(0o755)
            # Keep mock runs away from any genuine install lock.
            pScript = pTmp / 'install.sh'
            sScript = (pRoot/'install.sh').read_text().replace('PROJECT_DIR="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"', 'PROJECT_DIR="'+str(pRoot)+'"').replace('LOCK_DIR="/tmp/hc_navigation-install.lock"', 'LOCK_DIR="'+str(pTmp/'lock')+'"')
            pScript.write_text(sScript)
            oResult = subprocess.run(['sh',str(pScript)], env={**os.environ,'PATH':str(pTmp)+':'+os.environ['PATH'],'MOCK_STATE':str(pTmp),'MOCK_MODE':sMode,'MOCK_TARGET_VERSION':sVersion}, capture_output=True,text=True,timeout=120)
            self.assertFalse((pTmp/'lock').exists())
            return oResult,(pTmp/'calls').read_text()

    def test_success(self):
        """All nineteen real steps are printed in sequence; no silent summary."""
        oResult, sCalls = self.run_installer('success')
        for sName in ('hc_nav_source','hc_nav_queue','hc_nav_photo','media_kind'):
            self.assertIn(sName,sCalls)
        self.assertGreaterEqual(sCalls.count('js/photos.js'),2)
        self.assertIn('hc_nav_track_acl',sCalls)
        self.assertIn('hc_nav_live_acl',sCalls)
        self.assertIn('hc_nav_live',sCalls)
        self.assertIn('hc_nav_hist_cfg',sCalls)
        self.assertIn('hc_nav_hist_point',sCalls)
        self.assertIn('hc_nav_family_mem',sCalls)
        self.assertIn('hc_nav_family_rel',sCalls)
        self.assertIn('hc_nav_family_age',sCalls)
        self.assertIn('hc_nav_fam_hist',sCalls)
        self.assertEqual(oResult.returncode,0,oResult.stdout+oResult.stderr)
        self.assertEqual(re.findall(r'\[(\d+)/19\].*OK',oResult.stdout),[f'{n:02d}' for n in range(1,20)])
        self.assertIn('Verze: 1.5.0 -> '+sVersion,oResult.stdout)
        self.assertIn('hc_nav_fam_live',sCalls)
        self.assertGreaterEqual(sCalls.count('sha256sum -c -'),3)

    def test_asset_guard(self):
        """Na kopii zdrojů ověří společnou kontrolu a odmítnutí chybějícího i cizího JS."""
        sScript=(pRoot/'install.sh').read_text()
        sCheck=sScript[sScript.index('sAssets="'):sScript.index('verify_assets "$APP_DIR"')]
        with tempfile.TemporaryDirectory() as sTmp:
            pCopy=pathlib.Path(sTmp)/'src'
            shutil.copytree(pRoot/'src',pCopy)
            for sMode in ('valid','extra','missing'):
                if sMode=='extra':
                    (pCopy/'js/extra.js').touch()
                elif sMode=='missing':
                    (pCopy/'js/extra.js').unlink()
                    (pCopy/'js/photos.js').unlink()
                oResult=subprocess.run(['sh','-c',sCheck+'SOURCE_VERSION="$2"; verify_assets "$1"','sh',str(pCopy),sVersion],capture_output=True,text=True)
                self.assertEqual(oResult.returncode,0 if sMode=='valid' else 1,oResult.stdout)
                if sMode!='valid':
                    self.assertIn('extra.js' if sMode=='extra' else 'photos.js',oResult.stdout)

    def test_hash_failure(self):
        """Corrupt staging is rejected before disabling the current application."""
        oResult,sCalls=self.run_installer('hash_failure')
        self.assertNotEqual(oResult.returncode,0)
        self.assertRegex(oResult.stdout,r'\[08/19\].*CHYBA')
        self.assertNotIn('app:disable',sCalls)
        self.assertIn('Remote staging checksum verification failed',oResult.stderr)

    def test_core_failure(self):
        """An unavailable Core blocks the deployment before any app disable."""
        oResult,sCalls = self.run_installer('core_failure')
        self.assertNotEqual(oResult.returncode,0)
        self.assertRegex(oResult.stdout,r'\[07/19\].*CHYBA')
        self.assertNotIn('app:disable',sCalls)
        self.assertNotIn('Hotovo.',oResult.stdout)

    def test_lint_failure(self):
        """PHP lint failure does not touch the live app."""
        oResult,sCalls = self.run_installer('lint_failure')
        self.assertNotEqual(oResult.returncode,0)
        self.assertRegex(oResult.stdout,r'\[09/19\].*CHYBA')
        self.assertNotIn('app:disable',sCalls)

    def test_enable_failure(self):
        """Failure during enable requests restoration of the previous tree."""
        oResult,sCalls = self.run_installer('enable_failure')
        self.assertNotEqual(oResult.returncode,0)
        self.assertRegex(oResult.stdout,r'\[15/19\].*CHYBA')
        self.assertRegex(sCalls,r'cp -a .*?/runtime /var/www/html/custom_apps/hc_navigation')
        self.assertNotIn('Hotovo.',oResult.stdout)

if __name__=='__main__': unittest.main(verbosity=2)
