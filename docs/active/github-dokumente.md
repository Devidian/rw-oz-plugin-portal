# M2: GitHub-Dokumente und Projektmetadaten

## Ziel und Zuständigkeiten

Das Portal zeigt Übersicht, Installation und README aus ausdrücklich
konfigurierten öffentlichen Repositories. Der Backend-Agent besitzt
GitHub-Transport, Dokumentdienst und Tests. Der Frontend-Agent besitzt
Routen und Darstellung. Die Integration prüft Repository-Identität und
verfügbare Inhaltsdateien lesend. Der Root-Orchestrator koordiniert die
Allowlist und Änderungen mit den Plugin-Ownern.

## Ablauf

- [x] Den [Inhaltsvertrag](../decisions/content-api-v1.md) als Grundlage für
  parallele Frontend- und Backend-Arbeit festlegen.
- [x] Öffentliche Quell-Repositories und vorhandene Dateien für die
  lokale Vorschau verifizieren.
- [x] Dynamischen Default-Branch auflösen, Dokumente und Metadaten an dessen
  Commit binden und 404-Fallback, Fehlergrenzen und Größenlimits testen.
- [x] GitHub-Markdown ohne Roh-HTML rendern, Links und Bilder gegen
  Repository, Pfad und Commit auflösen und das Ergebnis sanitizen.
- [x] Übersicht, Installation, README sowie Navigation und Leerzustände
  lokal gegen PHP prüfen.
- [ ] Produktions-Allowlist mit Umfang und Slugs bestätigen.

## Grenzen, Risiken und Rückfall

Eine lokale Vorschau ist explizit opt-in. Branch-Namen und Dateipfade
stammen aus geprüften Quellen. GitHub-Daten und Markdown werden als
unvertrauenswürdige Eingaben behandelt. Authentifizierung, Cache und
Rate-Limit-Verhalten für den öffentlichen Betrieb folgen in M4. Releases
und Commit-Gruppen gehören zu M3. Änderungen an Plugin-Dokumentation oder
Release-Workflows werden bei Bedarf separat an die Owners delegiert.

Ohne Vorschau-Konfiguration bleibt der lokale Standardkatalog leer.
Die Funktion kann durch Deaktivieren der Vorschau oder Rücknahme des
Portal-Commits zurückgenommen werden.

GitHub bestätigt 14 öffentliche OZ-Repositories aus dem Root-Kurzindex.
Die Vorschau enthält die Stichprobe [OZ Tools](https://github.com/Devidian/rw-plugin-oz-tools),
[OZ GPS](https://github.com/Devidian/rw-plugin-oz-gps) und
[OZ Marketplace](https://github.com/Devidian/rw-plugin-oz-marketplace)
mit den vorläufigen Slugs `oz-tools`, `oz-gps` und `oz-marketplace`.
Ihre Default-Branches enthalten jeweils `README.md`. Die drei Dateien
`docs/overview.md`, `docs/installation.md` und `oz-plugin.json` fehlen
in der Stichprobe. Damit lässt sich der README-Fallback mit echten Daten
prüfen und der Installations-Leerzustand nachvollziehen.

## Validierung

PHP-Syntax, HTTP- und GitHub-Fixture-Tests, Yarn Immutable Install, ESLint,
Vue-Typprüfung, Markdown- und View-Tests sowie Vite-Produktionsbuild.
Der Browser-Smoke-Test prüft Dokumentdarstellung, direkte Unterrouten,
fehlende Dokumente und einen begrenzten Live-Abruf von öffentlichen
GitHub-Dokumenten.

Der Live-Test bestätigte den README-Fallback und den Installations-Leerzustand
für alle drei Vorschauprojekte. Chromium bestätigte darüber hinaus den
README-Direktaufruf und Reload sowie die Auswahl über das mobile Menü.
Nach mehreren Aufrufen war das anonyme GitHub-API-Kontingent ausgeschöpft.
Die API lieferte HTTP 503 und das Portal zeigte den Fehlerzustand für das
Dokument. Persistenter Cache und koordinierte Aktualisierung bleiben
Voraussetzungen für den öffentlichen Betrieb.

19 Vitest-Tests und sieben PHP-HTTP-Tests sowie PHP-Fixtures, Syntaxprüfung,
ESLint, Vue-Typprüfung und Vite-Build bestanden. Yarn meldet weiterhin
Peer-Hinweise für PrimeVue-interne Pakete.
