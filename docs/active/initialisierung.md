# Initialisierung und lokaler Katalog

## Ziel und Zuständigkeiten

Ein eigenständiger Checkout auf `main` liefert einen lokal testbaren
Durchstich mit öffentlichem JSON-Katalog und Vue-Navigation. Der Root besitzt
Registrierung und Delegation. Portal-Frontend, PHP und der GitHub-Entwurf
werden im Portal umgesetzt. Die drei Ausgangsdokumente werden wortgetreu
übernommen. Der aktuelle Folgeauftrag autorisiert Planung und M1.

## Arbeitsschritte

- [x] Manager-Quellcode und Repository-Konventionen prüfen. Die gruppierte
  Sidebar und sichtbare Routenauswahl dienen als funktionale Referenz.
- [x] Eigenständiges Repository klonen und Governance initialisieren.
- [x] [Katalogvertrag v1](../decisions/catalog-api-v1.md) vor Implementierung
  abstimmen und Pakete ohne überlappende Datei-Ownership delegieren.
- [x] PrimeVue-Navigation, Suche, Übersicht und Lade-, Leer- und Fehlerzustände umsetzen.
- [x] PHP-Liste und -Detail, Opt-in-Testdaten und REST-Tests umsetzen.
- [x] Katalog mit PHP und Vue lokal vom direkten Aufruf bis zum Deep-Link-Reload verifizieren.
- [ ] Öffentliche Repository-Allowlist einschließlich Slugs für M2 bestätigen.
- [ ] Dokument- und Metadatenerfassung mit GitHub-Fixtures umsetzen.

## Entscheidungen und Risiken

Echte Plugin-Einträge bleiben bis zur Freigabe der Allowlist aus der
Konfiguration. Das Beispielprojekt dient der lokalen Prüfung und enthält
keine Release-Daten. Der Vue-Router verwendet HTML5-Pfade. Der lokale
Vite-Fallback ersetzt die noch zu prüfende STRATO-Rewrite-Konfiguration.
Die Zielumgebung entscheidet über Cache-Technik und PHP-Mindestversion.
Die [Roadmap](../roadmaps/portal.md) führt die weiteren Verträge und Freigaben.

## Validierung und Rückfallweg

Lokal PHP-Syntax und HTTP-Vertrag, Frontend-Lint, Typprüfung, Tests und
Build prüfen. Der integrierte Smoke-Test umfasst Navigation, direkten
Pfad, leere Liste, unbekanntes Projekt und Serverfehler. Im Root Checkout-
und Push-Routing über Bash und einen lokalen Git-Stub prüfen sowie CodeMap
validieren. Beim Rollback können die getrennten Git-Änderungen in den
jeweiligen Checkouts rückgängig gemacht werden. Die lokale Beispielkonfiguration
kann unabhängig davon deaktiviert werden.

Die [Übergabe](../handoff/m1-katalog.md) dokumentiert die Ergebnisse der
Initialisierung und die offenen Prüfungen für das Hosting.
