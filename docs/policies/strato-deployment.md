# STRATO-Deployment und Rückfall

## Lokal paketieren

Das Paket enthält ausschließlich veröffentlichungsfähigen Vue-Build,
den öffentlichen PHP-Einstieg, die Apache-Regeln und private PHP-Laufzeitdateien.
Das Paket liest den öffentlichen OZ-Katalog aus seiner privaten Allowlist.
Eine explizite Projektliste in der privaten Laufzeitkonfiguration hat Vorrang.

```bash
(cd frontend && corepack yarn install --immutable && corepack yarn build)
bundle=$(mktemp -d)
python3 scripts/package-strato.py "$bundle"
(cd "$bundle" && sha256sum -c SHA256SUMS)
```

| Paketbestandteil | Ziel relativ zum STRATO-Account |
| --- | --- |
| `webroot/` | `risingworld/plugins/` |
| `private/` | `risingworld/plugins-private/` |
| `SHA256SUMS` | Außerhalb des veröffentlichten Webroots |
| Veränderliche Cache- und Replay-Daten | `risingworld/plugins-data/` |

Die URL-Basis ist `https://rw-plugins.omega-zirkel.de/`. Vite verwendet
`/` für statische Dateien und die API. Das physische Verzeichnis
`risingworld/plugins` ist ein Hosting-Pfad. Der PHP-Einstieg ermittelt
das benachbarte `plugins-private` aus dem Webroot-Namen. Für eine andere
Installation kann `OZ_PORTAL_PRIVATE_DIR` als absoluter, außerhalb aller
Webroots liegender Pfad gesetzt werden.

## Private Konfiguration

Die substituierten Pfade müssen außerhalb **aller** Domain-Webroots liegen.
PHP muss die privaten Programmdateien und Konfiguration lesen und den
Datenspeicher schreiben können. Prüfe `open_basedir` und Dateirechte im
aktiven PHP-Webhandler. Für private Ordner sind `0700` und für
`plugins-private/config/local.php` `0600` vorgesehen.

Die optionale Datei `config/local.php` liefert ein PHP-Array mit den
folgenden Schlüsseln. Sie bleibt separat vom Paket und vom Git-Checkout.

| Schlüssel | Wert |
| --- | --- |
| `projects` | Freigegebene Katalogeinträge mit `slug`, `displayName`, `summary`, `example => false` und bestätigtem `repository` im Format `owner/repo` |
| `cacheDirectory` | Optionaler absoluter privater Pfad. Beim Ziel-Layout liegt der Standard unter `risingworld/plugins-data`. |
| `refreshSecret` | Optionaler geheimer Wert für HMAC-SHA256. Fehlt der Schlüssel, wird `OZ_PORTAL_REFRESH_SECRET` verwendet. Ohne Secret bleibt der Refresh deaktiviert. |
| `githubToken` | Optionaler GitHub-Lese-Token. Fehlt der Schlüssel, wird `OZ_PORTAL_GITHUB_TOKEN` verwendet. Für die ausgewählten Repositories genügen lesende Metadata- und Contents-Rechte. |

Die Erstveröffentlichung hat einen privaten Override für drei Projekte. Beim
Rollout des erweiterten Katalogs entweder nur diesen Override entfernen oder
die gewünschte Liste dort setzen. GitHub-Token, Refresh-Secret und Cache-Pfad
bleiben in der privaten Laufzeitkonfiguration.
Ein Release-Workflow erhält den HMAC-Schlüssel erst im eigenen freigegebenen
Integrationsschritt. Der [Refresh-Vertrag](../decisions/cache-refresh-v1.md)
beschreibt Format und Statuscodes.

Die anonyme GitHub-Quote auf STRATO gilt für die gemeinsame ausgehende IP.
Wenn sie ausgeschöpft ist, kann der Betreiber einen dedizierten
Lese-Token in der privaten Konfiguration bereitstellen. Der Token und
das HMAC-Secret bleiben außerhalb von Git, Paket und Webroot. Nach einem
Token-Wechsel werden GitHub-Cache und Sperrfristen für die neue
Konfiguration getrennt geführt.
[GitHub-Authentifizierung](https://docs.github.com/en/rest/authentication/authenticating-to-the-rest-api) · [GitHub-Quoten](https://docs.github.com/en/rest/using-the-rest-api/rate-limits-for-the-rest-api)

## Prüfen vor dem ersten Upload

1. Domain-Zuordnung im STRATO-Login auf `risingworld/plugins` und den
   aktiven PHP-Handler bestätigen. Vorherige Domain-Zuordnung für den
   Rückfall festhalten.
2. Zielordner und mögliche Überschneidungen erneut lesend prüfen.
   `plugins-private` und `plugins-data` dürfen über andere Domains oder
   Aliase des Accounts nicht erreichbar sein.
3. Paket lokal parsen, bauen und Prüfsummen prüfen. Nach Freigabe einer
   Staging-Prüfung Rewrite, PHP-Module, PHP-Zugriff auf das benachbarte
   private Verzeichnis, Dateisperren und atomare Umbenennung mit
   temporären Dateien prüfen.
4. Upload-Vorschau für beide Paketbestandteile mit `rsync --dry-run
   --itemize-changes` über `strato.WWW` ausführen. Vorhandene Pfade und
   die gemeldeten Änderungen mit dem freigegebenen Umfang abgleichen.
5. Explizite Produktionsfreigabe einholen. Das private Verzeichnis, die
   Konfiguration und das separate Datenverzeichnis zuerst vorbereiten.
   Danach Versionen der öffentlichen und privaten Codebestände gesichert
   austauschen. Cache, Replay-Zustand, Secrets und fremde Dateien erhalten.

## Abnahme und Rückfall

Nach der freigegebenen Installation öffentliche HTTPS-Pfade prüfen. Die
Startseite und ein direkter Projektlink müssen Vue laden. Ein echter
CSS-/JS-Pfad muss seine Datei liefern. Fehlende Assets und fehlende
PHP-Pfade müssen bei HTTP 404 bleiben. Der Katalog muss ausschließlich
freigegebene Projekte und bestätigte GitHub-Assets enthalten. Die API muss
JSON und `Cache-Control: no-store` liefern. Direkte Pfade zum privaten
Verzeichnis bleiben unzugänglich. Führe eine gültige signierte Aktualisierung
aus und prüfe, dass eine Wiederholung abgelehnt wird. Prüfe anschließend
die ausgelieferten Sicherheitsheader und Fehler bei Upstream-Ausfällen.

Beim Rückfall den gesicherten öffentlichen und privaten Codebestand
zusammen wiederherstellen und bei Bedarf die vorherige Domain-Zuordnung
reaktivieren. Private Konfiguration und `plugins-data` beibehalten. Falls
die zurückgenommene Version ein inkompatibles Datenformat verwendet,
Cache-Daten getrennt vom Replay-Zustand behandeln und den Refresh bis zur
Prüfung deaktiviert lassen. Dieselben HTTPS- und API-Prüfungen auf dem
wiederhergestellten Stand wiederholen.
