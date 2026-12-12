# Lokální ověření 1.5.2 – 8. 12. 2026

- `php tests/family_policy.php`: 138 kontrol PASS včetně 19 nových rodinných READ scénářů (izolované dvojníky OCP; bez skutečné DB). Součástí jsou dosavadní testy historie, živého sdílení, členství a vztahů.
- `php tests/location_history_migration.php`: 23 kontrol PASS (simulované schéma).
- `node tests/live_location_sampling.cjs`: PASS.
- `php tests/deployed_version.php`: PASS.
- `python tests/hds_smoke.py`: 25 PASS, 0 FAIL; 11 jazyků, 389 klíčů.
- Chromium s reálným Core 0.31.6 a simulovanými HTTP/GPS: family_browser.py na PC a mobilu, location_history_browser.py, live_location_browser.py: PASS. Nová vrstva rodinné historie mizí po odvolání práv, bez operací změny cizích dat.

Skutečná migrace na Nextcloudu, kompletní simulace instalátoru a CP21 v této etapě neprovedeny. Nejde o potvrzení produkční bezpečnosti. Oprávnění musí být dále ověřena při skutečném souběhu DB požadavků, nativních událostech odstranění účtu a na reálném zařízení.
