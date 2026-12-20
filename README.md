# OZ Plugin Portal

Das OZ Plugin Portal dokumentiert öffentlich die Rising-World-Plugins des
Omega-Zirkels. Version `0.1.0` hält den ersten live abgenommenen Stand fest.
Der Katalog im Repository enthält 19 Plugins, zwölf zweisprachige Leitfäden, GitHub-READMEs, Releases,
Downloads und Patch Notes. Die Vue-Anwendung und die PHP-JSON-API laufen
auf STRATO. [Live-Portal](https://rw-plugins.omega-zirkel.de/) ·
[Rollout-Nachweis](docs/handoff/strato-rollout.md)

## Lokal starten

Voraussetzungen sind Node 24 mit Corepack, PHP mit JSON und Python 3 für
die PHP-HTTP-Tests. Die PHP-Version für den späteren Betrieb richtet sich
nach dem Domain-Webhandler. Der Katalog ist standardmäßig leer.

Zwei Terminals im Repository starten:

```bash
OZ_PORTAL_EXAMPLES=1 php -S 127.0.0.1:8081 -t backend/public
```

```bash
cd frontend
corepack yarn install --immutable
corepack yarn dev
```

Vite zeigt die lokale URL an und leitet `/php/` an PHP weiter. Mit
`PORTAL_PHP_PROXY` lässt sich bei Bedarf der Ziel-Host für diesen lokalen
Proxy setzen. Das Beispielprojekt ist als Beispiel gekennzeichnet und
öffnet sich auch direkt unter `/plugins/beispiel-plugin`. Ohne
`OZ_PORTAL_EXAMPLES=1` zeigt die App den leeren Katalog.

```bash
curl 'http://127.0.0.1:8081/php/rest.php?resource=projects'
```

## GitHub-Dokumente lokal ansehen

Für die lokale Vorschau mit öffentlichen Repositories den PHP-Server mit
`OZ_PORTAL_GITHUB_PREVIEW=1` statt `OZ_PORTAL_EXAMPLES=1` starten. Die Vorschau
benötigt die PHP-cURL-Erweiterung und Lesezugriff auf `api.github.com`.

```bash
OZ_PORTAL_GITHUB_PREVIEW=1 php -S 127.0.0.1:8081 -t backend/public
```

Die Vorschau enthält die öffentlichen OZ-Plugins aus derselben Allowlist
wie das STRATO-Paket. Unter
`/plugins/oz-gps/readme` steht die GitHub-README mit Quelllink. Fehlt
`docs/overview.md`, verwendet die Übersicht die README. Fehlende
Installationsdateien und Kompatibilitätsdaten erscheinen als Leerzustand.
Die Installation zeigt GitHub-Release-Assets. Release Notes und Patch Notes
sind unter `/plugins/oz-gps/releases` und `/plugins/oz-gps/patchnotes` erreichbar.
Die Installation enthält eine Anleitung auf Deutsch und Englisch.
Pluginspezifische Vorgaben kommen aus den Quell-Repositories.

Der Vorschau-Cache entsteht in `backend/var`. Alternativ kann
`OZ_PORTAL_CACHE_DIR` auf einen absoluten, privaten Pfad zeigen.
Bei GitHub-Ausfällen kennzeichnet das Portal nutzbare gespeicherte Daten.
Der signierte Refresh wird mit `OZ_PORTAL_REFRESH_SECRET` aktiviert und
markiert Inhalte genau eines Projekts für den nächsten Abruf.
[Cache- und Refresh-Vertrag](docs/decisions/cache-refresh-v1.md)

## Prüfen

```bash
find backend -name '*.php' -print0 | xargs -0 -n 1 php -l
php backend/tests/test_releases.php
php backend/tests/test_cache.php
php backend/tests/test_refresh.php
python3 backend/tests/test_api.py
python3 backend/tests/test_cache_http.py

cd frontend
corepack yarn lint
corepack yarn typecheck
corepack yarn test
corepack yarn build
```

Die PHP-Tests starten eigene lokale Server. Der Vite-Build liegt in
`frontend/dist/`. In der Zielumgebung besteht der Webroot aus dem statischen
Build und dem öffentlichen Einstieg `php/rest.php`. Die PHP-Konfiguration
und Implementierung bleiben in einem separaten privaten Verzeichnis.

Für einen eigenen statischen Build blendet
`VITE_PROJECT_SUPPORT_ENABLED=false corepack yarn build` den optionalen
Abschnitt zur Projektunterstützung im Impressum aus.

## STRATO-Paket vorbereiten

`python3 scripts/package-strato.py <leerer-paketordner>` paketiert einen
vorhandenen Produktionsbuild und erzeugt ein SHA-256-Manifest. Der
Paketordner liegt außerhalb des Portal-Checkouts.
`python3 scripts/test-strato-stage.py <paketordner>` prüft das Paket mit
lokalem Apache und PHP. [Installationslayout und Rückfall](docs/policies/strato-deployment.md)

## Spezifikation und Zuständigkeiten

- [Funktionale Anforderungen und Hosting-Ziel](PROJECT_SPEC.md)
- [Agent-Konventionen](AGENTS.md)
- [Pläne und Entscheidungen](PLANS.md)
- [Katalogvertrag](docs/decisions/catalog-api-v1.md)

Die Plugin-Owner pflegen ihre Quelldokumente und Releases in GitHub. Die
Portal-Roadmap verfolgt deren spätere Einbindung sowie STRATO-Abnahme und
Rollback. Initialisierung und lokale Entwicklung benötigen weder Zugang
zu STRATO noch GitHub-Secrets.
