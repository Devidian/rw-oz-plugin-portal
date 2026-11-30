# Dateicache und Refresh-Vertrag v1

## Cache und Auslieferung

Der Portal-Dateispeicher liegt außerhalb der öffentlichen Wurzeln. Die lokale
Standardposition ist `backend/var`. Mit `OZ_PORTAL_CACHE_DIR` lässt sie sich
durch einen absoluten Pfad mit vorhandenem Elternordner ersetzen. Das
Verzeichnis braucht private Zugriffsrechte. PHP erstellt bei Bedarf den
letzten Verzeichnisabschnitt mit Modus `0700`.

Normalisierte API-Antworten verwenden pro Schlüssel Locks und atomare
Dateiersetzung. Der öffentliche Katalog wird weiterhin aus der lokalen
Konfiguration geliefert. Der Cache speichert ausschließlich erfolgreiche,
validierte Ergebnisse einschließlich bestätigter Leerzustände. Frisch sind
Projektmetadaten 600 Sekunden, Dokumente und Releases 900 Sekunden sowie
Patch Notes 1800 Sekunden.
Die maximale Auslieferungsdauer seit dem letzten bestätigten Stand beträgt
24 Stunden. Die Werte sind lokale Standardwerte in der privaten
PHP-Konfiguration. Sie sind vor dem öffentlichen Betrieb zu prüfen.
`updatedAt` bezeichnet den bestätigten Zeitpunkt. Eine Auslieferung nach TTL
oder Invalidierung setzt `stale: true`. Ohne nutzbaren Stand folgt HTTP 503.

GitHub-ETags werden serverseitig gespeichert. Bei `304 Not Modified` kann der
bisherige Payload mit bestätigter Aktualität wiederverwendet werden. Dieser
Transport liefert keine alten Teilantworten bei einem Fehler aus. Der
Rückfall gilt auf Ebene der normalisierten Portal-Antwort, damit ein
GitHub-Fehler keinen neuen gemischten Stand erzeugt. Rate-Limit-Header und
Wartezeiten werden serverseitig berücksichtigt. Der ETag-Speicher hat
256 wiederverwendbare Plätze. Dieselbe Platznummer kann Daten anderer
Schlüssel verdrängen. Ein anderer Schlüssel kann ihren ETag nicht verwenden.
[GitHub REST API Best Practices](https://docs.github.com/en/rest/using-the-rest-api/best-practices-for-using-the-rest-api)

Nach einem Refresh gelten ältere Cache-Einträge des betroffenen Projekts
als veraltet und können bei einem Ausfall weiterhin innerhalb der
Höchstdauer ausgeliefert werden. Eine laufende GitHub-Sperrfrist wird
weiterhin eingehalten. Ein Request zur nächsten Release- oder
Patch-Seite muss den Snapshot der gespeicherten ersten Seite verwenden.
Ein neuer Snapshot ersetzt die vorherige Page-Generation.

Konfigurationswechsel können ältere normalisierte Einträge zurücklassen.
Eine Dateibereinigung erfolgt bei gestoppten Web-Anfragen. Der
Refresh-Zustand mit den Replay-IDs bleibt dabei erhalten.

## Signierter Request

`POST /php/rest.php?resource=refresh` mit `Content-Type: application/json`,
maximal 2048 Bytes und Header `X-OZ-Portal-Signature: sha256=<64 hex>`.
Das Secret wird serverseitig als `OZ_PORTAL_REFRESH_SECRET` oder in der
privaten Laufzeitkonfiguration eingestellt. Es muss mindestens 32 Bytes lang und für den Betrieb zufällig
generiert sein. Der Produzent verwendet denselben Wert aus geschützter
GitHub-Workflow-Konfiguration.

| JSON-Feld | Bedeutung |
| --- | --- |
| `timestamp` | Unix-Zeit in ganzen Sekunden. Zulässige Abweichung ±300 Sekunden. |
| `repository` | Exakt der in der privaten Allowlist konfigurierte `owner/repo`-Name. |
| `tag` | Publizierter Git-Tag mit maximal 255 Bytes. |
| `eventId` | Eindeutige Kennung pro Repository. 1–128 Zeichen aus `A–Z a–z 0–9 . _ : -`. |

Die Signatur ist HMAC-SHA256 in kleingeschriebener Hex-Darstellung. Die
kanonische Bytefolge besteht aus fünf UTF-8-Zeilen mit LF zwischen den
Zeilen und ohne abschließendes LF. Feldreihenfolge und Leerraum im JSON
ändern die Signatur nicht.

```text
v1
<timestamp>
<repository>
<tag>
<eventId>
```

Die Prüfung verwendet einen zeitkonstanten Vergleich. Die transaktionale
Dateiersetzung speichert gleichzeitig Replay-ID, Rate-Limit-Zustand und
neue Projektgeneration. Ein validierter Request wird bis zum Ablauf
seines Signaturfensters gegen Wiederholung geschützt. Die Annahme ist auf
120 Requests global und 30 je Projekt in 60 Sekunden begrenzt.
[PHP hash_equals](https://www.php.net/manual/en/function.hash-equals.php)

| HTTP | Antwort |
| --- | --- |
| 202 | `data: {"accepted":true,"slug":"…"}`. Der nächste Inhaltsabruf prüft GitHub erneut. |
| 401 | Einheitliches `refresh_unauthorized` bei fehlender oder ungültiger Signatur, abgelaufener Anfrage, Replay oder unbekanntem Repository. |
| 413 / 415 | Größenlimit oder fehlender JSON-Medientyp. |
| 429 | Authentifizierte Rate-Limit-Ablehnung mit `Retry-After`. |
| 503 | Refresh ist deaktiviert oder der private Zustand kann nicht sicher verarbeitet werden. |

Der Aufruf gehört nach einen erfolgreich veröffentlichten Release-Schritt.
Ein Refresh-Fehler soll im Workflow protokolliert werden. Die bereits
erfolgte Veröffentlichung bleibt bei einem fehlgeschlagenen Refresh gültig.
