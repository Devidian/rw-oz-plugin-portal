# M5: Betriebsprüfung und Paket für STRATO

## Ziel und Zuständigkeiten

Das Portal baut Vue lokal als statische Dateien und betreibt auf STRATO
nur seine PHP-API. Der Portal-Checkout besitzt Paket, Laufzeitkonfiguration
und Installation. STRATO-Domain-Einstellungen sowie Freigabe der ersten
Veröffentlichung liegen beim Betreiber. Plugin-Release-Workflows bleiben
Aufgaben der jeweiligen Repository-Owner.

## Arbeitsschritte

- [x] STRATO-SSH, Zielordner, öffentliches HTTPS und aktuelle Routen
  lesend prüfen.
- [x] Sicheres Paket mit getrennten öffentlichen und privaten Dateien,
  Manifest und Apache-Konfiguration lokal erstellen.
- [x] Produktionsähnliche Verzeichnisstruktur, PHP-API, Cache/Refresh und
  Apache-Fallback lokal prüfen.
- [x] Bedienung per Tastatur, Theme-Umschaltung und Deep Link im gebauten
  Portal prüfen.
- [x] Aktive Domain-Zuordnung und PHP-Webhandler für den Zielordner
  bestätigen.
- [x] Erstveröffentlichung mit OZ Tools, OZ GPS und OZ Marketplace freigeben.
- [x] Private Speicheroperationen und HTTPS-Rewrite mit dem aktiven
  Webhandler prüfen.
- [x] GitHub-Zugriff aus dem Webhandler bestätigen und die freigegebene
  Version veröffentlichen.

## STRATO-Bestand

Am 30. November 2026 war `risingworld/plugins` über `strato.WWW` erreichbar,
leer, als Verzeichnis mit Modus `0755` vorhanden und für den SSH-Account
schreibbar. Die Pfade `risingworld/plugins-private` und die geprüften
`.htaccess`-Dateien im Ziel und den Elternordnern fehlten. Die Shell meldete
PHP-CGI 8.4.28 mit cURL, JSON, OpenSSL, PDO und pdo_mysql. `rsync`, `tar`
und `sha256sum` standen bereit.

Die Domain `rw-plugins.omega-zirkel.de` antwortete über verifiziertes HTTPS
mit einer STRATO-Reservierungsseite und Apache 2.4.71. Der API-Pfad
`/php/rest.php?resource=projects` und `/plugins/oz-gps` lieferten HTTP 404.
Damit sind Domain-Zielzuordnung, effektiver PHP-Webhandler, Zugriff auf
verzeichnisbenachbarte private Dateien und Rewrite-Einstellungen auf
dieser Domain offen. Die für einen anderen Webspace belegte Mod-Rewrite-
Unterstützung gilt hierfür als Hinweis.

- [STRATO Domain-Zuordnung im Kunden-Login](https://www.strato.de/faq/domains/alles-zur-domainumleitung/)
- [STRATO PHP-Version im Kunden-Login](https://www.strato.de/faq/hosting/wie-kann-ich-die-php-und-oder-datenbank-version-herausfinden/)

## Betriebsfreigabe

[Paketlayout, Abnahme und Rückfall](../policies/strato-deployment.md)
beschreiben die Voraussetzungen und Prüfschritte. Die lesende Prüfung
und die lokalen Tests bilden den aktuellen Stand.

Der Betreiber hat die Erstveröffentlichung mit der dreiteiligen Allowlist
freigegeben. Das Paket mit dieser lokalen Konfiguration startete und
konnte die drei öffentlichen READMEs abrufen. Beim erneuten STRATO-Check
zeigte die Domain weiterhin die Reservierungsseite. Der Katalogpfad
lieferte HTTP 404. Die interne Zuordnung auf `/risingworld/plugins/`
steht im Kundenlogin aus.

STRATOs PHP-CGI 8.4.28 hat die Paketdateien über STDIN ohne Dateiablage
syntaktisch geprüft. Die ausgehende STRATO-Shell erreichte GitHub.
Die anonyme Quote stand bei der Prüfung bei null. Ein optionaler dedizierter
GitHub-Lese-Token kann über die private Konfiguration bereitgestellt werden.

Nach Einrichtung der internen Weiterleitung bestätigte ein temporärer
HTTPS-Test das Mapping auf `risingworld/plugins`. PHP 8.4.28 war im
Webhandler aktiv. Der Test bestätigte SPA-Rewrite, die vorgesehenen
Sicherheitsheader und eigenständige 404-Antworten für fehlende PHP-Pfade
und Assets. Der Webhandler las in einem privaten Geschwisterverzeichnis
außerhalb seines Dokument-Roots und konnte dort eine Datei unter Sperre
schreiben und atomar umbenennen.

Der HTTPS-Abruf vom PHP-Webhandler an GitHub für das öffentliche
OZ-Tools-Repository ergab HTTP 403 mit verbleibender anonymer Quote 0.
Der erneute Test mit dem bereitgestellten Lese-Token ergab HTTP 200.
Die temporären Testdateien wurden entfernt. Die Erstveröffentlichung und
die laufende Konfiguration sind in der
[STRATO-Rollout-Übergabe](../handoff/strato-rollout.md) dokumentiert.

## Validierung des Pakets

- SHA-256-Prüfung für 21 Dateien und drei isolierte Pakettests bestanden.
  Der STRATO-Trockenlauf mit `rsync --dry-run` zeigte die vorgesehenen
  Dateien. Anschließend war der öffentliche Zielordner weiterhin leer
  und private Code- sowie Datenverzeichnisse existierten weiterhin nicht.
- Lokaler Apache 2.4 bestand die Prüfungen für Deep Links, eigenständige
  404-Antworten für fehlende Assets und PHP-Pfade, Schutz versteckter
  Dateien sowie Sicherheitsheader. Die gepackte PHP-API startete im
  Geschwisterlayout. Elf HTTP-Tests und PHP-Fixtures prüften unter anderem
  private Laufzeitkonfiguration, getrennten Cache und signierten Refresh.
- Yarn Immutable Install, ESLint, Vue-Typprüfung, Vite-Build und
  31 Vitest-Tests bestanden. Yarn meldet PrimeVue-interne Peer-Hinweise.
- Chromium prüfte den gebauten Stand hinter lokalem Apache und PHP mit
  GitHub-Fixtures. Der Skip-Link fokussierte den Hauptinhalt.
  Projektauswahl, README-Direktaufruf und Reload funktionierten.
  Manuelle Theme-Wahlen überstanden den Reload, System folgte der
  Betriebssystem-Einstellung. Bei den gemessenen Texten lag der kleinste
  Kontrast bei 4,76:1 in Hell und 6,91:1 in Dunkel.
  [WCAG-Kontrastkriterium](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html)
