# Veröffentlichungen auf STRATO

## Erster Versionsstand `v0.1.0`

Der lokale Git-Tag `v0.1.0` hält den am 3. Dezember 2026 live
abgenommenen Portalstand fest. Der Neubau aus diesem Quellstand erzeugte
ein identisches SHA-256-Manifest zum freigegebenen STRATO-Paket der
Leitfaden-Korrekturen. Über HTTPS stimmten alle 15 öffentlich
ausgelieferten Paketdateien überein. Die API lieferte 16 Plugins.

## Korrekturen an Leitfäden vom 3. Dezember 2026

Nach Freigabe wurde das Frontend mit der aktuellen Beschreibung der
Satellitenebene und den bereinigten GIRS-Verweisen aktiviert. Die
Prüfsummen, Direktaufrufe und der Katalog mit 16 Plugins wurden über
HTTPS geprüft. Chromium bestätigte die Beschreibung auf Deutsch und
Englisch sowie den GIRS-Link bei Global Intercom und seine Entfernung bei
Discord Connect.

`risingworld/plugins-private/.rollouts/guide-fixes-20261203075004/rollback.sh`
stellt den gesicherten HTML-Einstieg wieder her. Die Assets des
vorherigen Stands sind weiterhin vorhanden.

Die korrigierten PluginAPI-Hinweise in 15 Plugin-READMEs und der
Maven-Template-README sowie die Satellitenbeschreibung im
Renderer-Repository wurden als reine Dokumentations-Commits auf GitHub
veröffentlicht.

## Ökosystem-Leitfäden vom 2. Dezember 2026

Nach gesondertem Upload-Auftrag wurde das lokal geprüfte Frontend aktiviert.
Über HTTPS wurden alle zehn neuen Direktaufrufe und die Prüfsummen aller
zwölf Frontend-Dateien verifiziert. Chromium bestätigte Seitennavigation,
Direktaufruf, Dunkelmodus, Sprachwechsel, Mobilansicht und den Link von der
Stargate-Pluginseite zum zugehörigen Leitfaden. Die API lieferte 16 Projekte
mit ihren zweisprachigen Kurzbeschreibungen.

`risingworld/plugins-private/.rollouts/guides-20261202222244/rollback.sh`
stellt den gesicherten HTML-Einstieg wieder her. Die versionierten Assets
des vorherigen Stands sind weiterhin vorhanden.

## Übersichtsseite vom 2. Dezember 2026

Der Stand `468ce7e` wurde nach Freigabe auf STRATO aktiviert. Die
Überschrift und Einleitung liegen auf dem Banner. Die 16 Plugin-Kacheln
haben jeweils eine deutsche und englische Kurzbeschreibung.

Die Prüfsummen des Pakets stimmten auf STRATO. Über HTTPS wurden die
Frontend-Assets, die Direktlinks zu Installation und Rechtstexten
sowie alle 32 Texte im API-Katalog geprüft. Chromium bestätigte das
Banner und den Sprachwechsel bei 360, 820 und 2300 Pixeln.

`risingworld/plugins-private/.rollouts/468ce7e-20261202141320/rollback.sh`
stellt den gesicherten HTML-Einstieg und die beiden Katalogdateien
wieder her. Die versionierten Assets des vorherigen Stands sind vorhanden.

## Rechtstexte vom 2. Dezember 2026

Der Stand `43a6b3d` wurde nach Bestätigung der Anbieterangaben und
Rollout-Freigabe veröffentlicht. Impressum und Datenschutzerklärung
sind über den zweisprachigen Footer und direkt unter `/impressum`
und `/datenschutz` erreichbar.

Der Rollout ersetzte den HTML-Einstieg nach dem Upload der neuen
versionierten Assets. Die Prüfsummen aller acht Frontend-Dateien
stimmten auf STRATO und über HTTPS überein. Chromium bestätigte
Desktop- und Mobilansicht, Sprachwechsel, Kontaktlinks, Direktaufrufe
und den Footer auf einer Plugin-Seite. Die API lieferte 16 Einträge.

`risingworld/plugins-private/.rollouts/43a6b3d-20261202125111/rollback.sh`
stellt den gesicherten HTML-Einstieg wieder her. Die Assets des
vorherigen Stands sind weiterhin vorhanden.

## Katalog- und UI-Rollout vom 30. November 2026

Der freigegebene Stand `c4d639d` ist auf der Portal-Domain aktiv. Der
Drei-Projekte-Override wurde aus `plugins-private/config/local.php`
entfernt. Der Vergleich mit der Sicherung bestätigte alle übrigen
Konfigurationswerte. Cache und Replay-Zustand liegen weiterhin im
separaten Datenverzeichnis.

Die 24 Paketdateien wurden auf STRATO mit dem Manifest abgeglichen.
HTTPS lieferte alle 16 Katalogeinträge und deren GitHub-READMEs.
Die aktuelle ZIP-Datei wurde für OZ GPS, OZ Factions und OZ Service NPC
über die API geprüft. Chromium bestätigte Banner, Logo, Theme- und
Sprachwechsel, die zweisprachige Installation, direkte Projektlinks und
die Ansicht am Desktop und auf Mobilgeräten. Der signierte Refresh
lieferte HTTP 202 und die Wiederholung HTTP 401.

Ein HTTPS-Messpaar für GPS-Patchnotes ergab 4,44 Sekunden für den ersten
Abruf, 0,24 Sekunden für die Wiederholung und 0,25 Sekunden für die
Folgeseite. Vorhandene Zwischenspeicher wurden dafür beibehalten.

Die Sicherung einschließlich Rückfallskript liegt unter
`risingworld/plugins-private/.rollouts/c4d639d-20261130182409/`.
Das Skript stellt den bisherigen Einstieg, Code und den
Drei-Projekte-Override wieder her. Die versionierten Frontend-Assets
beider Stände bleiben für laufende Browsersitzungen verfügbar.

## Ursprünglicher Rollout

Am 30. November 2026 wurde der Portal-Stand `f4cc707` nach Freigabe auf
[https://rw-plugins.omega-zirkel.de/](https://rw-plugins.omega-zirkel.de/)
bereitgestellt. Die Domain ist intern `risingworld/plugins` zugeordnet.
PHP 8.4.28 ist im Webhandler aktiv. Die private Laufzeit liegt in
`risingworld/plugins-private`, Cache und Replay-Zustand separat in
`risingworld/plugins-data`. Konfiguration und Zugangsdaten liegen in
`plugins-private/config/local.php` mit Modus `0600`. Beide privaten
Verzeichnisse haben Modus `0700` und verweigern HTTP-Zugriff.

## Öffentliche Abnahme

Die Startseite, kompiliertes JavaScript, Deep Links und die
Sicherheitsheader waren über HTTPS erreichbar. Fehlende Assets und
PHP-Pfade lieferten HTTP 404. Für alle drei freigegebenen Projekte
wurden der Katalog, die echte GitHub-README, der Installationszustand
und ein veröffentlichtes stabiles ZIP-Asset bestätigt.

| Projekt | Release | ZIP |
| --- | --- | --- |
| OZ Tools | v0.31.1 | OZTools-0.31.1.zip |
| OZ GPS | v0.14.0 | OZGPS-0.14.0.zip |
| OZ Marketplace | v0.8.3 | OZMarketplace-0.8.3.zip |

Der GPS-ZIP-Download folgte dem GitHub-Redirect und lieferte HTTP 200.
Chromium lud die GPS-Installation nach direktem Aufruf und Reload,
zeigte den korrekten ZIP-Link und öffnete die README. Die GPS-Patch-Notes
enthielten echte Commit-Links. Ein signierter Refresh wurde mit HTTP 202
angenommen, die Wiederholung mit HTTP 401 abgelehnt. Anschließend wurde
die GPS-README erfolgreich neu geprüft.

## Rückfall und verbleibende Integration

Alle 21 Dateien des installierten Pakets stimmen mit dem Manifest im
STRATO-Verzeichnis
`risingworld/.oz-portal-rollout-20261130T133312Z-a7f45a87b4` überein.
`original-webroot` darin enthält das bis zur Erstveröffentlichung leere
Zielverzeichnis. Der [Rückfallplan](../policies/strato-deployment.md)
beschreibt die Wiederherstellung und den Erhalt von Konfiguration,
Cache und Replay-Zustand. Temporäre Vorabtests wurden entfernt.

Der Refresh ist betriebsbereit. Die eigentlichen Plugin-Release-Workflows
können in einem separaten, je Repository freigegebenen Schritt
angebunden werden.
