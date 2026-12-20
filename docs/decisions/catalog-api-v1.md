# Katalog-API v1

Die Browser-Anwendung spricht gleichursprünglich mit `/php/rest.php` und
verwendet Query-Parameter. M1 unterstützt `GET` und liefert UTF-8-JSON.

| Query | HTTP 200 |
| --- | --- |
| `resource=projects` | `data` enthält ein Array von `Project`, bei leerem Katalog `[]` |
| `resource=project&slug=beispiel-plugin` | `data` enthält ein einzelnes `Project` |

Erfolgsformat: `{"apiVersion":1,"data":…,"updatedAt":null,"stale":false}`.
`updatedAt` ist bei Cache-Daten ein UTC-Zeitstempel in ISO 8601. M1 liefert
statische Konfigurationsdaten, daher gelten `null` und `false`.

Katalogeinträge enthalten folgende Felder:

| Feld | Typ |
| --- | --- |
| `slug` | ASCII-Zeichenfolge bis 64 Zeichen nach Muster `[a-z0-9]+(?:-[a-z0-9]+)*` |
| `displayName` | nichtleere Zeichenfolge |
| `summary` | Standard-Kurzbeschreibung als Zeichenfolge oder `null` |
| `summaryEn` | Optionale, nichtleere englische Kurzbeschreibung als Zeichenfolge |
| `example` | Boolean, der sichtbar gekennzeichnete Beispieldaten identifiziert |

Die englische Oberfläche verwendet `summary`, wenn `summaryEn` fehlt.

Die serverseitige Standardkonfiguration ist leer. Nur der lokale Start mit
`OZ_PORTAL_EXAMPLES=1` aktiviert das Projekt `beispiel-plugin`. Es trägt keine
GitHub-Adresse, Release-, Download- oder Kompatibilitätsangaben.

Fehlerformat: `{"apiVersion":1,"error":{"code":"…","message":"…"}}`.
Fehlercodes bleiben sprachunabhängig.

| HTTP | Code | Bedeutung |
| --- | --- | --- |
| 400 | `invalid_request` | Fehlende oder ungültige Query-Parameter für eine unterstützte Ressource |
| 404 | `not_found` | Unbekannter Projekt-Slug oder unbekannte Ressource |
| 405 | `method_not_allowed` | Methode außerhalb von `GET`; Response-Header `Allow: GET` |
| 500 | `internal_error` | Interner Fehler mit allgemeiner Meldung |

Die SPA besitzt in M1 die Routen `/`, `/plugins/:slug` und eine Auffangroute.
Die API kennt nur konfigurierte Slugs. Die weiteren Ressourcen erhalten vor
ihrer Umsetzung ergänzende Verträge.

### Repository-Aktionen

Die Projektantwort kann neben `repositoryUrl` die booleschen Felder
`hasIssues` und `hasDiscussions` enthalten. Nur explizites GitHub-`true`
aktiviert den jeweiligen Link. Alte Cacheeinträge ohne diese Angaben bleiben
gültig. Die Felder werden beim regulären Projektabruf mit der Standardbranch-
Information aktualisiert und teilen deren Cache und Ausfallverhalten.
