# Erstveröffentlichung auf STRATO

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
