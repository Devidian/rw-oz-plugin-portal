# GitHub-Integration und Betriebsentscheidungen

M2 implementiert den GitHub-Abruf und die Inhaltsdarstellung für eine
lokale Vorschau. Release-Normalisierung, persistenter Cache und
authentifizierter Refresh werden in den folgenden Meilensteinen umgesetzt.
Der [aktive Plan](../active/github-dokumente.md) hält den M2-Umfang fest.

## Verantwortlichkeiten und Bestand

Das Portal liest öffentliche Quelldokumente und Release-Daten aus explizit
konfigurierten Repositories. Die jeweiligen Plugin-Owner verantworten Inhalte,
Release-Pipelines und Kompatibilitätsangaben. Änderungen dort koordiniert der
Root-Orchestrator gesondert.

Lokale Stichprobe vom 30. November 2026: Die Checkouts von OZ Tools, GPS und
Marketplace enthalten Tags mit `v`-Präfix. Die jeweiligen
`.github/workflows/ci.yml` definieren für Tag-Builds einen Release-Job mit
Release-Beschreibung aus `release-notes/<version>.md` und ZIP-Dateien aus
`dist/`. Dies belegt die lokale Workflow-Konfiguration, nicht die aktuelle
Existenz veröffentlichter Releases oder Assets. Für GPS enthält die lokale
First-Parent-Historie neben Releases auch Wartungs- und Dokumentationscommits.
Für die übrigen Repositories und die öffentliche Release-Historie fehlt eine
vollständige Bestandsaufnahme. Eine produktive Allowlist kann daraus nicht
abgeleitet werden.

## Katalog und Repository-Inhalt

- Die private Serverkonfiguration ordnet jedem stabilen Slug genau ein
  explizites `owner/repo` und optionale Anzeigefelder zu. Die optionale
  `paths`-Map kann die repository-relativen Pfade für `overview`,
  `installation`, `readme` und `metadata` überschreiben. Konfiguration,
  Secret und Cache gehören außerhalb des Webroots. Eingaben aus URLs wählen
  nur aus dieser Allowlist.
- Repository-Metadaten liefern den aktuellen Default-Branch. Dokumente werden
  mit dem aufgelösten Commit-SHA dieses Branches abgerufen, damit Inhalt und
  Quelllink denselben Stand bezeichnen. Ein geänderter Default-Branch wird bei
  späterer Aktualisierung übernommen.
- `docs/overview.md` fällt bei bestätigtem 404 auf `README.md` zurück.
  Die Antwort kennzeichnet den tatsächlich verwendeten Dokumenttyp. Fehlt auch
  die README, folgt der explizite Status `missing`. Eine Störung oder
  Berechtigungsfehler ist kein 404-Fallback.
- Für `docs/installation.md` gibt es keinen inhaltlichen Ersatz. Bei
  bestätigtem Fehlen meldet die API `missing`, und die Oberfläche zeigt einen
  entsprechenden Leerzustand. Reale Releases bleiben separat zugänglich.
- `oz-plugin.json` ist optional. Nur Schema-Version 1 mit validierten Typen
  wird verarbeitet. Fehlende Felder bleiben unbekannt. Ungültige oder
  unbekannte Schemaversionen werden mit internem Diagnoseereignis verworfen
  und niemals als bestätigte Angaben dargestellt. Abhängigkeiten referenzieren
  konfigurierte Slugs, unbekannte IDs bleiben als ungeklärt markiert.
  Versions-Constraints sind unverändert darzustellende Zeichenfolgen und
  begründen keine selbst errechnete Kompatibilität.
- Anzeigepräzedenz ist zulässiger Konfigurations-Override, gültige
  Metadatenangabe, sonst unbekannt. Ein fehlender Anzeigename fällt auf den
  ausdrücklich konfigurierten Slug zurück. GitHub-Namen werden nicht aus
  Anzeigenamen konstruiert.

## Abruf und Sicherheit

Der Transport erlaubt ausschließlich HTTPS zu explizit zugelassenen
GitHub-API-Hosts und begrenzte Redirects auf ebenfalls geprüfte Hosts. Pfade
bestehen aus serverseitiger Konfiguration oder geprüften und kodierten
Identifiern, niemals aus einer frei übergebenen URL. Secrets und Token bleiben
serverseitig, besitzen nur erforderliche Leserechte und erscheinen weder in
Antworten, Browser-Bundles noch Logs. Requests haben konfigurierte Timeout-,
Antwortgrößen- und Pagination-Grenzen.

GitHub Releases sind die Quelle für Release-Beschreibungen und für tatsächlich
veröffentlichte Assets. Ein einzelner Git-Tag ist noch kein GitHub Release.
Entwürfe werden ausgeschlossen, Prereleases explizit markiert. Asset-Links
stammen ausschließlich aus validierten GitHub-Release-Antworten für das
konfigurierte Repository. Tag- und Asset-Namen sind keine URL-Vorlagen.

Markdown ist nicht vertrauenswürdig. Parser und Sanitizer müssen vor der
Ausgabe Skripte, Ereignishandler und gefährliche HTML-Inhalte entfernen sowie
URL-Protokolle prüfen. Relative Links und Bilder werden gegen Repository,
Dokumentpfad und aufgelösten Ref aufgelöst. Nur explizit zugelassene HTTPS-Ziele
werden eingebettet oder verlinkt. Tests decken XSS, Traversal, manipulierte
Protokolle und externe Bildziele ab.

## Cache und Ausfälle

Die Wahl zwischen Dateisystem und Datenbank erfolgt nach Prüfung der Hosting-
Eigenschaften. Der Cache speichert normalisierte Daten, ETag, Abrufzeit,
TTL, maximale Stale-Dauer und Snapshot-Identität pro Ressource, Projekt und
Parameter. TTL und maximal erlaubte Stale-Dauer sind konfigurierbar und vor
Betrieb anhand tatsächlicher Anforderungen festzulegen.

Pro Cache-Key verhindert ein begrenzter exklusiver Lock einen Stampede. Das
Schreiben erfolgt atomar. Bei ETag wird `If-None-Match` gesendet. Ein 304
aktualisiert die Prüffrist, behält aber die bestätigten Daten. Erfolgreiche
Antworten ersetzen den Cache erst nach vollständiger Validierung. Bei Timeout,
GitHub-Fehler, Rate-Limit oder gescheitertem Refresh bleibt der letzte gültige
Stand erhalten und wird innerhalb der konfigurierten Stale-Grenze mit
`stale: true` ausgeliefert. Ohne nutzbaren Cache folgt ein einheitlicher
503-Fehler. Eine fehlerhafte Antwort darf einen gültigen Cache nicht löschen.

`Retry-After` und GitHub-Rate-Limit-Reset bestimmen die früheste erneute
Anfrage. Sekundäre Limits erfordern begrenztes exponentielles Backoff.
Upstream-Abrufe werden kontrolliert und nicht gleichzeitig für jede
Seitenansicht ausgelöst. Verlauf und große Vergleiche werden paginiert und
zwischengespeichert.

## Authentifizierter Refresh

M4 spezifiziert vor Implementierung ein vollständiges, versioniertes Wire-
Format mit kanonischer Bytefolge und Testvektoren. Es enthält mindestens UTC-
Zeitstempel, allowlisted Repository, Release-Tag und eindeutige Event-ID.
HMAC-SHA256 wird über exakt diese Bytefolge gebildet und mittels konstantem
Vergleich geprüft. Body-Größe, Repository, Tag, Zeitfenster und Rate werden
begrenzt. Event-IDs werden für ein begrenztes Fenster dauerhaft und atomar
reserviert, damit parallele Wiederholungen abgewiesen werden. Storage-Ausfall
führt zu Ablehnung. Ablehnungen verraten keine Secrets.

Nach erfolgreicher Authentifizierung und Replayschutz wird nur das betroffene
Projekt invalidiert oder zur Aktualisierung markiert. Der letzte bestätigte
Stand bleibt bei fehlgeschlagenem erneuten Abruf verfügbar. Die Antwort
unterscheidet angenommene Invalidierung und tatsächlich erfolgreichen Abruf.

Der Aufruf erfolgt in einer später gesondert beauftragten Owner-Änderung nach
erfolgreich publiziertem GitHub Release. Fehlgeschlagener Refresh darf den
bereits erfolgten Release standardmäßig nicht als fehlgeschlagen markieren.
Weder ein Query-String-Secret noch ein unimplementierter GitHub-Webhook gilt
als Authentifizierung.

## Offene Betriebsentscheidungen

Exakte öffentliche Repositories, Slugs, Dokument-Overrides, tatsächliche
Release-Assets und Tag-Topologie, Kompatibilitätsquelle, Sprachen und
teilnehmende Release-Workflows sind noch zu erfassen. Auf `strato.WWW` meldete
die lesende Shell-Prüfung PHP-CGI 8.4.28 mit cURL, JSON, OpenSSL, PDO und
pdo_mysql. `risingworld/plugins` ist vorhanden und aus der Shell als
schreibbar erkennbar. Bei der Prüfung existierten dort weder `.htaccess`
noch `index.html` oder `php/rest.php`. Offen bleiben der tatsächlich für die
Domain aktive PHP-Webhandler, Dokument-Root, URL-Basis, Schutz und Zugriff
auf private Speicherorte, Datenbankzugang und Rewrite-Unterstützung.
Die SPA-Fallback-Regel muss API, Assets und reale Dateien ausschließen.
Deployment benötigt einen überprüften Staging-/Rollback-Plan und gesonderte
Freigabe. Das Portal hat keine Node-Runtime auf dem Webspace.

## Quellen

- [GitHub Releases REST API](https://docs.github.com/en/rest/releases/releases#list-releases)
- [GitHub REST API Best Practices](https://docs.github.com/en/rest/using-the-rest-api/best-practices-for-using-the-rest-api)
- [GitHub Compare Commits REST API](https://docs.github.com/en/rest/commits/commits#compare-two-commits)
