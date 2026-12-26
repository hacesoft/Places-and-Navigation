#!/bin/sh
# HC_INSTALLER_REV=2026-12-06.1
# 1.8.4 (2026-12-14): kontrola průběhu indexace.
# 1.8.3 (2026-12-14): Dashboard a barevná ikona v nabídce.
# 1.8.2 (2026-12-14): společná kontrola CSS/JS včetně photos.js a schématu médií.
# 1.7.4 (2026-12-11): verify invite_token column.
# 1.5.6 (2026-12-08): SHA256 vsech zdrojovych runtime souboru pred a po nasazeni.
# 1.5.3 (2026-12-08): kontrola rodinne zive relace a ACL.
# 1.5.2 (2026-12-08): kontrola rodinneho ACL historie.
# 1.5.1 (2026-12-08): kontrola tabulek potvrzenych vztahu a vekove hranice.
# 1.5.0 (2026-12-08): kontrola rodinných tabulek a assetu.
# 1.4.0 (2026-12-08): kontrola ACL historie.
# 1.3.0 (2026-12-08): kontrola aktiv a schematu soukrome historie.
# 1.2.1 (2026-12-07): kontrola aktiv a nativne migrovanych tabulek zive polohy.
# 1.1.1 (2026-12-06): viditelny prubeh 19 kroku, diagnostika a bezpecny uklid.
# Madarska notace: n = cislo, s = retezec, p = cesta, b = priznak.
# Existujici velka jmena promennych zachovana kvuli kontraktu transakce.
set -eu
HC_STEP_NO=0
HC_STEP_TOTAL=19
HC_STEP_ACTIVE=0
HC_INSTALL_LOG="$(mktemp)"
exec 3>&1

# Zahaji krok a presmeruje pouze jeho podrobny stdout do logu.
hc_step_begin(){
  [ "$HC_STEP_ACTIVE" -eq 0 ] || die "Previous step was not finished."
  HC_STEP_NO=$((HC_STEP_NO + 1))
  [ "$HC_STEP_NO" -le "$HC_STEP_TOTAL" ] || die "Too many steps."
  printf '[%02d/%02d] %s ..... ' "$HC_STEP_NO" "$HC_STEP_TOTAL" "$1" >&3
  HC_STEP_ACTIVE=1
  exec 1>>"$HC_INSTALL_LOG"
}
# Ukonci uspesny krok; prubeh je viditelny bez cekani na konec instalace.
hc_step_ok(){
  [ "$HC_STEP_ACTIVE" -eq 1 ] || die "No active step."
  exec 1>&3
  HC_STEP_ACTIVE=0
  printf 'OK\n' >&3
}
# Uzavre aktualni krok jako chybny; lze volat opakovane.
hc_step_fail(){
  if [ "$HC_STEP_ACTIVE" -eq 1 ]; then
    exec 1>&3
    HC_STEP_ACTIVE=0
    printf 'CHYBA\n' >&3
  fi
}
# Vypise detail chyby a zachova navratovy kod.
die(){ hc_step_fail; printf 'ERROR: %s\n' "$*" >&2; exit 1; }
say(){ printf '%s\n' "$*"; }

PROJECT_DIR="$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)"
APP_DIR="$PROJECT_DIR/src"
INFO="$APP_DIR/appinfo/info.xml"
APP_ID="hc_navigation"
APP_NAME="Places & Navigation"
LEGACY_APP_ID="navigation"
LOCK_DIR="/tmp/hc_navigation-install.lock"
RUNTIME_ITEMS="appinfo css img js l10n lib templates"
bLock=0; bTransaction=0; bCommitted=0
TMP_LOCAL=""; WEB_CONTAINER=""; CRON_CONTAINER=""; LEGACY_ENABLED=0

# EXIT: obnova kodu pouze po zahajeni transakce; data se nemazou.
# Uklid vlastnich staging cest a zamku probiha i pri chybe pred transakci.
hc_finish(){
  nStatus=$?
  trap - EXIT HUP INT TERM
  if [ "$nStatus" -ne 0 ]; then
    hc_step_fail
    if [ "$bTransaction" -eq 1 ] && [ "$bCommitted" -eq 0 ]; then
      hc_tx_restore || true
      if [ "$LEGACY_ENABLED" -eq 1 ]; then occ app:enable "$LEGACY_APP_ID" >/dev/null 2>&1 || printf 'ERROR: Legacy app re-enable failed.\n' >&2; fi
    fi
    if [ -s "$HC_INSTALL_LOG" ]; then
      printf '%s\n' '--- Podrobnosti posledniho behu instalatoru ---' >&2
      tail -n 50 "$HC_INSTALL_LOG" >&2 || true
    fi
  fi
  if [ -n "${PROBE_FILE:-}" ] && [ -n "$WEB_CONTAINER" ]; then docker exec "$WEB_CONTAINER" rm -f "$TARGET_DIR/$PROBE_FILE" >/dev/null 2>&1 || true; fi
  if [ -n "$TMP_LOCAL" ]; then rm -rf "$TMP_LOCAL" || true; fi
  if command -v hc_cleanup_install_stage >/dev/null 2>&1; then hc_cleanup_install_stage || true; fi
  if [ "$bLock" -eq 1 ]; then rmdir "$LOCK_DIR" >/dev/null 2>&1 || true; fi
  rm -f "$HC_INSTALL_LOG" || true
  exit "$nStatus"
}
trap hc_finish EXIT
trap 'exit 129' HUP
trap 'exit 130' INT
trap 'exit 143' TERM

hc_step_begin "Kontrola prava spravce a Dockeru"
[ "$(id -u)" -eq 0 ] || die "Run this installer with: sudo sh install.sh"
command -v docker >/dev/null 2>&1 || die "Docker was not found."
mkdir "$LOCK_DIR" 2>/dev/null || die "Another HC Navigation installation appears to be running: $LOCK_DIR"
bLock=1
[ -f "$PROJECT_DIR/scripts/custom-apps-safety.sh" ] || die "Missing custom_apps safety helper."
[ -f "$PROJECT_DIR/scripts/install-transaction.sh" ] || die "Missing transaction helper."
. "$PROJECT_DIR/scripts/custom-apps-safety.sh"
. "$PROJECT_DIR/scripts/install-transaction.sh"
hc_step_ok

hc_step_begin "Vyhledani kontejneru Nextcloud"
container_has_occ(){ docker exec "$1" sh -c 'test -f /var/www/html/occ' >/dev/null 2>&1; }
if docker ps --format '{{.Names}}' | grep -qx 'nextcloud-app' && container_has_occ nextcloud-app; then WEB_CONTAINER=nextcloud-app; fi
if docker ps --format '{{.Names}}' | grep -qx 'nextcloud-cron' && container_has_occ nextcloud-cron; then CRON_CONTAINER=nextcloud-cron; fi
if [ -z "$WEB_CONTAINER" ]; then
  for c in $(docker ps --format '{{.Names}}' | grep -Ei 'nextcloud' || true); do case "$c" in *cron*) continue;; esac; if container_has_occ "$c"; then WEB_CONTAINER="$c"; break; fi; done
fi
if [ -z "$CRON_CONTAINER" ]; then
  for c in $(docker ps --format '{{.Names}}' | grep -Ei 'nextcloud.*cron|cron.*nextcloud' || true); do if container_has_occ "$c"; then CRON_CONTAINER="$c"; break; fi; done
fi
[ -n "$WEB_CONTAINER" ] || die "Could not find the Nextcloud web container."
say "Nextcloud web container: $WEB_CONTAINER"
[ -n "$CRON_CONTAINER" ] && say "Nextcloud cron container: $CRON_CONTAINER"

hc_step_ok

hc_step_begin "Kontrola duplicitnich kopii aplikaci"
hc_clean_custom_apps "$APP_ID" "$WEB_CONTAINER" "$CRON_CONTAINER" || die "Could not safely move duplicate application trees out of custom_apps."

hc_step_ok

occ(){ docker exec -u www-data "$WEB_CONTAINER" php /var/www/html/occ "$@"; }
app_enabled(){ occ app:list --enabled 2>/dev/null | grep -q -- "- $1:"; }
version_at_least(){ docker exec "$WEB_CONTAINER" php -r 'exit(version_compare($argv[1], $argv[2], ">=") ? 0 : 1);' "$1" "$2"; }
version_greater(){ docker exec "$WEB_CONTAINER" php -r 'exit(version_compare($argv[1], $argv[2], ">") ? 0 : 1);' "$1" "$2"; }
read_app_version(){ docker exec "$WEB_CONTAINER" sh -c "test -f '/var/www/html/custom_apps/$1/appinfo/info.xml' && sed -n 's:.*<version>\\([^<]*\\)</version>.*:\\1:p' '/var/www/html/custom_apps/$1/appinfo/info.xml' | head -n 1" 2>/dev/null || true; }


hc_step_begin "Kontrola kompatibility Nextcloud"
NC_STATUS="$(occ status --output=json 2>/dev/null || true)"
NC_VERSION="$(printf '%s' "$NC_STATUS" | sed -n 's/.*"versionstring":"\([^"]*\)".*/\1/p')"
[ -n "$NC_VERSION" ] || die "Could not determine Nextcloud version."
NC_MAJOR="$(printf '%s' "$NC_VERSION" | cut -d. -f1)"
[ "$NC_MAJOR" = "35" ] || die "$APP_NAME targets Nextcloud 35 only; detected $NC_VERSION."
say "Nextcloud version: $NC_VERSION"
hc_step_ok

hc_step_begin "Kontrola uplnosti aplikacnich zdroju"
[ -f "$INFO" ] || die "$INFO not found"
APP_ID="$(sed -n 's:.*<id>\([^<]*\)</id>.*:\1:p' "$INFO" | head -n 1)"
SOURCE_VERSION="$(sed -n 's:.*<version>\([^<]*\)</version>.*:\1:p' "$INFO" | head -n 1)"
MIN_NC_MAJOR="$(sed -n 's:.*<nextcloud[^>]*min-version="\([0-9][0-9]*\)".*:\1:p' "$INFO" | head -n 1)"
MAX_NC_MAJOR="$(sed -n 's:.*<nextcloud[^>]*max-version="\([0-9][0-9]*\)".*:\1:p' "$INFO" | head -n 1)"
[ "$APP_ID" = "hc_navigation" ] || die "Unexpected technical app id: $APP_ID"
[ -n "$APP_NAME" ] || APP_NAME="$APP_ID"
[ -n "$SOURCE_VERSION" ] || die "Could not determine app version."

for item in $RUNTIME_ITEMS; do [ -e "$APP_DIR/$item" ] || die "Required application item is missing: $item"; done
CORE_MANIFEST="$APP_DIR/appinfo/hc_shared_app_core.json"
[ -f "$CORE_MANIFEST" ] || die "Missing Core dependency manifest."
CORE_REQUIRED="$(sed -n 's/.*"requiredVersion"[[:space:]]*:[[:space:]]*"\([^"]*\)".*/\1/p' "$CORE_MANIFEST" | head -n 1)"
CORE_ID="hc_shared_app_core"
[ -n "$CORE_REQUIRED" ] || die "Could not determine required Core version."
[ "$MIN_NC_MAJOR" = "35" ] && [ "$MAX_NC_MAJOR" = "35" ] || die "info.xml must target exactly NC35."
# Jediný seznam povinných souborů pro zdroje, pracovní kopii a oba kontejnery.
sAssets="css/style.css js/app.js js/core-lists-adapter.js js/tracks.js js/live-sampling.js js/live-location.js js/location-history.js js/family.js js/photos.js js/route-follow.js js/transit.js js/czech-regions.js appinfo/regional-boundaries/cz.json appinfo/regional-boundaries/sk.json appinfo/regional-boundaries/at.json appinfo/regional-boundaries/de.json appinfo/regional-boundaries/nl.json appinfo/regional-boundaries/gr.json appinfo/regional-boundaries/hr.json appinfo/regional-boundaries/hu.json js/dashboard.js css/navigation.css"
# Parametry jsou kořen, verze a seznam souborů. Kontrola pouze čte, při neshodě skončí s kódem 1.
sAssetCheck='set -eu
  pRoot="$1"; sVersion="$2"; sAssets="$3"
  grep -F "<version>$sVersion</version>" "$pRoot/appinfo/info.xml" >/dev/null || exit 1
  for sExpected in $sAssets; do
    [ -f "$pRoot/$sExpected" ] || { echo "Missing asset: $pRoot/$sExpected"; exit 1; }
  done
  for pAsset in "$pRoot/css/"*.css "$pRoot/js/"*.js; do
    [ -f "$pAsset" ] || continue
    bKnown=0
    for sExpected in $sAssets; do
      if [ "$pAsset" = "$pRoot/$sExpected" ]; then bKnown=1; break; fi
    done
    [ "$bKnown" = 1 ] || { echo "Unexpected asset: $pAsset"; exit 1; }
  done'
# Zkontroluje předaný adresář lokálně a vrátí výsledek kontroly bez změn souborů.
verify_assets(){
  sh -c "$sAssetCheck" sh "$1" "$SOURCE_VERSION" "$sAssets"
}
verify_assets "$APP_DIR" || die "Missing or unexpected CSS/JS source assets. Use a clean source archive."
hc_step_ok

hc_step_begin "Kontrola existujici verze a zachovani dat"
CURRENT_VERSION="$(read_app_version "$APP_ID")"
say "Install previous version: ${CURRENT_VERSION:-nová instalace}"
if [ -n "$CURRENT_VERSION" ] && version_greater "$CURRENT_VERSION" "$SOURCE_VERSION"; then die "Refusing to downgrade $APP_ID from $CURRENT_VERSION to $SOURCE_VERSION."; fi
LEGACY_PRESENT=0; LEGACY_ENABLED=0
if docker exec "$WEB_CONTAINER" sh -c "test -d '/var/www/html/custom_apps/$LEGACY_APP_ID'" >/dev/null 2>&1; then LEGACY_PRESENT=1; fi
if app_enabled "$LEGACY_APP_ID"; then LEGACY_ENABLED=1; fi
[ "$LEGACY_PRESENT" -eq 1 ] && say "Legacy app '$LEGACY_APP_ID' detected. It will be preserved until hc_navigation is verified."
# 2026-12-06 / 1.1.7: nativni migrace evidence GPS a ACL; data se nemeni instalatorem.
# Stav installed_version je treba uchovat pro rollback i pri rozdilu proti souborum.
INSTALLED_VERSION="$(occ config:app:get "$APP_ID" installed_version 2>/dev/null || true)"
if [ -n "$INSTALLED_VERSION" ] && version_greater "$INSTALLED_VERSION" "$SOURCE_VERSION"; then die "Refusing to downgrade installed app configuration."; fi
say "Existing Core lists and legacy data will not be modified."
hc_step_ok

hc_step_begin "Overeni HC Shared App Core"
CORE_VERSION="$(read_app_version "$CORE_ID")"
[ -n "$CORE_VERSION" ] || die "HC Shared App Core is not installed. Use the bundle installer."
version_at_least "$CORE_VERSION" "$CORE_REQUIRED" || die "HC Shared App Core $CORE_VERSION is too old; required >= $CORE_REQUIRED. Use the bundle installer."
app_enabled "$CORE_ID" || die "HC Shared App Core $CORE_VERSION is installed but disabled. Enable it or use the bundle installer."
say "HC Shared App Core: $CORE_VERSION (required >= $CORE_REQUIRED)"

hc_step_ok

hc_step_begin "Priprava izolovane instalacni kopie"
TMP_LOCAL="$(mktemp -d)"
STAGE="$TMP_LOCAL/$APP_ID"; mkdir -p "$STAGE"
for item in $RUNTIME_ITEMS; do cp -R "$APP_DIR/$item" "$STAGE/"; done
verify_assets "$STAGE" || die "Invalid staged assets."
# Kontrolni soucty zdrojovych runtime souboru, ulozene mimo nasazovany strom.
command -v sha256sum >/dev/null 2>&1 || die "sha256sum is required for runtime verification."
pChecksums="$TMP_LOCAL/runtime.sha256"
(cd "$APP_DIR" && find $RUNTIME_ITEMS -type f -exec sha256sum {} +) > "$pChecksums" || die "Cannot compute source checksums."
[ -s "$pChecksums" ] || die "Runtime checksum manifest is empty."
(cd "$STAGE" && sha256sum -c "$pChecksums") || die "Local staging checksum verification failed."
# Vstupy: jmeno kontejneru a cilova cesta. Overi vsechny zdrojove soubory v kontejneru.
hc_verify_runtime_hashes(){
  docker exec -i "$1" sh -c 'cd "$1" && sha256sum -c -' sh "$2" < "$pChecksums"
}
TARGET_DIR="/var/www/html/custom_apps/$APP_ID"
NEW_DIR="/tmp/${APP_ID}.new.$$"
REMOTE_TMP="/tmp/${APP_ID}.stage.$$"
# Nejprve připravit novou kopii mimo custom_apps.
docker exec "$WEB_CONTAINER" sh -c 'mkdir -p /var/www/html/custom_apps'
docker exec "$WEB_CONTAINER" rm -rf "$REMOTE_TMP" "$NEW_DIR" >/dev/null 2>&1 || true
docker exec "$WEB_CONTAINER" mkdir -p "$REMOTE_TMP"
docker cp "$STAGE/." "$WEB_CONTAINER:$REMOTE_TMP/"
docker exec "$WEB_CONTAINER" sh -c "mv '$REMOTE_TMP' '$NEW_DIR' && chown -R www-data:www-data '$NEW_DIR'"
for item in $RUNTIME_ITEMS; do docker exec "$WEB_CONTAINER" sh -c "test -e '$NEW_DIR/$item'" || die "Staging verification failed: $item"; done
hc_verify_runtime_hashes "$WEB_CONTAINER" "$NEW_DIR" || die "Remote staging checksum verification failed."
hc_step_ok

hc_step_begin "Syntaxe PHP v nove kopii"
# find -exec ... {} + propaguje neuspech lint prikazu; grep je doplnkova kontrola.
docker exec "$WEB_CONTAINER" sh -c 'find "$1" -type f -name "*.php" -exec sh -c '"'"'for pFile do php -l "$pFile" || exit 1; done'"'"' sh {} +' sh "$NEW_DIR" >"$TMP_LOCAL/php-lint.log" 2>&1 || { cat "$TMP_LOCAL/php-lint.log"; die "Staged PHP validation failed."; }
if grep -q 'Errors parsing' "$TMP_LOCAL/php-lint.log"; then cat "$TMP_LOCAL/php-lint.log"; die "Staged PHP validation failed."; fi
hc_step_ok

hc_step_begin "Priprava zaloh a transakce"
DATA_DIRECTORY="$(occ config:system:get datadirectory)"
case "$DATA_DIRECTORY" in /*) ;; *) die "Cannot locate Nextcloud data directory for deployment backup.";; esac
BACKUP_DIR="${DATA_DIRECTORY}/hc-core-deployment-backups/${APP_ID}.$(date +%Y%m%d%H%M%S).$$"
CURRENT_ENABLED=0
if app_enabled "$APP_ID"; then CURRENT_ENABLED=1; fi
hc_tx_begin "$WEB_CONTAINER" "$CRON_CONTAINER" "$APP_ID" "$TARGET_DIR" "$BACKUP_DIR" "$INSTALLED_VERSION" "$CURRENT_ENABLED"
bTransaction=1
hc_step_ok

hc_step_begin "Pozastaveni predchozi aplikace"
hc_tx_disable_web
if [ "$LEGACY_ENABLED" -eq 1 ]; then occ app:disable "$LEGACY_APP_ID"; fi
hc_step_ok

hc_step_begin "Nahrani nove aplikace do weboveho kontejneru"
hc_tx_backup_web
hc_tx_place_web "$NEW_DIR"
hc_step_ok

hc_step_begin "Kontrola synchronizace s cron kontejnerem"
# Samostatný cron svazek nahradit až po ověření webové instalace.
if [ -n "$CRON_CONTAINER" ] && [ "$CRON_CONTAINER" != "$WEB_CONTAINER" ]; then
  CRON_TARGET="/var/www/html/custom_apps/$APP_ID"; CRON_TMP="/tmp/${APP_ID}.stage.$$"
  PROBE_FILE=".hc-deploy-probe-$$"
  docker exec "$WEB_CONTAINER" touch "$TARGET_DIR/$PROBE_FILE"
  if ! docker exec "$CRON_CONTAINER" test -f "$CRON_TARGET/$PROBE_FILE"; then
    docker exec "$CRON_CONTAINER" sh -c 'mkdir -p /var/www/html/custom_apps'
    docker exec "$CRON_CONTAINER" rm -rf "$CRON_TMP" >/dev/null 2>&1 || true
    docker exec "$CRON_CONTAINER" mkdir -p "$CRON_TMP"
    docker cp "$STAGE/." "$CRON_CONTAINER:$CRON_TMP/"
    docker exec "$CRON_CONTAINER" chown -R www-data:www-data "$CRON_TMP"
    hc_verify_runtime_hashes "$CRON_CONTAINER" "$CRON_TMP" || die "Cron staging checksum verification failed."
    hc_tx_backup_cron
    hc_tx_place_cron "$CRON_TMP"
  fi
  docker exec "$WEB_CONTAINER" rm -f "$TARGET_DIR/$PROBE_FILE"
fi

hc_step_ok

hc_step_begin "Obnoveni PHP a webove cache"
docker exec "$WEB_CONTAINER" php -r 'if (function_exists("opcache_reset")) { opcache_reset(); }' >/dev/null 2>&1 || true
# Šetrně obnovit webové PHP bez vypnutí kontejneru; CLI OPcache nestačí.
if docker exec "$WEB_CONTAINER" sh -c 'command -v apache2ctl >/dev/null 2>&1'; then
  docker exec "$WEB_CONTAINER" apache2ctl -k graceful >/dev/null 2>&1 || die "Apache graceful reload failed."
  say "Web runtime refresh requested: Apache graceful reload"
elif docker exec "$WEB_CONTAINER" sh -c 'test -r /proc/1/comm && grep -qi php-fpm /proc/1/comm'; then
  docker exec "$WEB_CONTAINER" kill -USR2 1 >/dev/null 2>&1 || die "PHP-FPM graceful reload failed."
  say "Web runtime refresh requested: PHP-FPM reload"
fi
sleep 2

hc_step_ok

hc_step_begin "Zapnuti aplikace a nativni aktualizace"
occ app:enable "$APP_ID"
CONFIG_VERSION="$(occ config:app:get "$APP_ID" installed_version 2>/dev/null || true)"
if [ "$CONFIG_VERSION" != "$SOURCE_VERSION" ]; then
  docker exec -u www-data "$WEB_CONTAINER" php -r 'require "/var/www/html/lib/base.php"; if (!\OC::$server->get(\OCP\App\IAppManager::class)->upgradeApp($argv[1])) { throw new \RuntimeException("Application update failed"); }' "$APP_ID" || die "Targeted Navigation app update failed."
fi
CONFIG_VERSION="$(occ config:app:get "$APP_ID" installed_version 2>/dev/null || true)"
[ "$CONFIG_VERSION" = "$SOURCE_VERSION" ] || die "Nextcloud app config version mismatch. Expected $SOURCE_VERSION, reported ${CONFIG_VERSION:-missing}."

hc_step_ok

hc_step_begin "Overeni instalovane verze a DB schematu"
DEPLOYED_VERSION="$(read_app_version "$APP_ID")"
[ "$DEPLOYED_VERSION" = "$SOURCE_VERSION" ] || die "Version verification failed. Source $SOURCE_VERSION, deployed $DEPLOYED_VERSION."
app_enabled "$APP_ID" || die "$APP_ID is not enabled after installation."
# Read-only overeni tabulek/sloupcu vytvorenych nativni migraci; zadne opravy ani mazani.
docker exec -u www-data "$WEB_CONTAINER" php -r 'require "/var/www/html/lib/base.php"; $oDb=\OC::$server->get(\OCP\IDBConnection::class); foreach (["hc_nav_source"=>["account","uid","folder","mount","prefix","root_id","cursor_id","changed_at","scan_seen","scan_total","scan_time","scan_state","scan_errors"],"hc_nav_queue"=>["file_id","stamp"],"hc_nav_photo"=>["account","file_id","relative_path","etag","taken_at","lat_e6","lon_e6","media_kind"],"hc_nav_tracks"=>["id","owner","name","filename","track_index","byte_count","sha256","deleted"],"hc_nav_track_acl"=>["track_id","target_type","target_id","permission"],"hc_nav_live"=>["owner","mode","interval_sec","token_hash","expires_at","sample","received_at","family_only"],"hc_nav_fam_live"=>["family_id","adult_key","child_key","adult","child","token_hash"],"hc_nav_live_acl"=>["owner","recipient"],"hc_nav_hist_cfg"=>["owner","mode","interval_sec","retention_days","token_hash","expires_at","received_at","captured_at"],"hc_nav_hist_point"=>["owner","captured_at","expires_at","segment","sample"],"hc_nav_family"=>["id","owner","name"],"hc_nav_family_mem"=>["family_id","uid_key","uid","status","expires_at","invite_token"],"hc_nav_family_rel"=>["family_id","adult_key","child_key","adult","child","status","expires_at"],"hc_nav_family_age"=>["uid_key","uid","adult_at"],"hc_nav_fam_hist"=>["family_id","adult_key","child_key","from_at","until_at","expires_at"],"hc_nav_hist_acl"=>["owner","recipient","from_at","until_at","expires_at"]] as $sTable=>$aCols) { $oDb->getQueryBuilder()->select(...$aCols)->from($sTable)->setMaxResults(1)->executeQuery()->closeCursor(); }' || die "Navigation DB schema verification failed."
for item in $RUNTIME_ITEMS; do docker exec "$WEB_CONTAINER" sh -c "test -e '$TARGET_DIR/$item'" || die "Deployment verification failed: $item"; done

hc_step_ok

hc_step_begin "Kontrola zachovani stareho App ID"
# Stary kod zachovan (neaktivni), stejne jako v predchozi Navigaci.
if [ "$LEGACY_ENABLED" -eq 1 ] && app_enabled "$LEGACY_APP_ID"; then die "Legacy Navigation is still enabled."; fi
say "Legacy runtime and data retained."
hc_step_ok

hc_step_begin "Zaverecna kontrola souboru a kontejneru"
# Overime shodu seznamu CSS/JS i verze v kazdem samostatnem kontejneru.
for sContainer in "$WEB_CONTAINER" "$CRON_CONTAINER"; do
  [ -n "$sContainer" ] || continue
  docker exec "$sContainer" sh -c "$sAssetCheck" sh "$TARGET_DIR" "$SOURCE_VERSION" "$sAssets" || die "Final verification failed in $sContainer."
  hc_verify_runtime_hashes "$sContainer" "$TARGET_DIR" || die "Final SHA256 verification failed in $sContainer."
done
hc_step_ok

hc_step_begin "Dokonceni instalace a souhrn"
SIZE_KIB="$(docker exec "$WEB_CONTAINER" du -sk "$TARGET_DIR" | awk 'NR==1 {print $1}')"
case "$SIZE_KIB" in ''|*[!0-9]*) die "Could not determine installation size.";; esac
[ "$HC_STEP_NO" -eq "$HC_STEP_TOTAL" ] || die "Incomplete installation steps."
bCommitted=1
hc_step_ok
printf 'Aplikace: %s\nVerze: %s -> %s\nVelikost instalace: %s KiB\nHotovo.\n' "$APP_NAME" "${INSTALLED_VERSION:-${CURRENT_VERSION:-nova instalace}}" "$DEPLOYED_VERSION" "$SIZE_KIB"
