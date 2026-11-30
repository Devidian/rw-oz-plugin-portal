# Inhalts-API v1

Der Vertrag umfasst GitHub-Dokumente und Projektmetadaten aus M2. Releases,
Patch Notes, Cache und Refresh sind Folgemeilensteine. Der Rahmen und die Fehlercodes des
[Katalogvertrags](catalog-api-v1.md) gelten weiterhin. Alle Zeitstempel sind
UTC nach RFC 3339, alle Felder sind verpflichtend, sofern hier nicht als
optional bezeichnet. `null` bedeutet unbekannt oder nicht vorhanden.

## Gemeinsame Antwort und Fehler

Erfolg: `{"apiVersion":1,"data":...,"updatedAt":null,"stale":false}`.
`updatedAt` ist der Zeitpunkt des letzten erfolgreichen Abrufs des
repräsentierten Inhalts und bei unbefülltem Cache `null`. `stale` zeigt
die Auslieferung eines über seine TTL hinaus verwendeten Cache-Stands an.
Interne Pfade und Zugangsdaten werden nicht ausgegeben.

Für paginierte Ressourcen ist `data` ein Objekt mit `items` und
`pagination`. `pagination` enthält `page` (positive Ganzzahl),
`pageSize` (positive Ganzzahl), `hasMore` (Boolean) und `snapshot`
(opake nichtleere Zeichenfolge). Der erste Abruf kann `snapshot` weglassen
und erhält einen neuen oder bestehenden Snapshot. Folgeseiten übergeben ihn
als Query-Parameter. Ein nicht mehr verfügbarer oder unpassender Snapshot
liefert HTTP 409 und Code `snapshot_expired`, damit der Client ab Seite 1 neu
laden kann. So verhindern Cache-Erneuerungen doppelte oder fehlende Einträge
zwischen Seiten. `page` fehlt standardmäßig oder ist eine positive
Dezimalzahl. Die Implementierung begrenzt Seitengrößen und Arbeit, setzt eine
dokumentierte Obergrenze und gibt tatsächlich verwendete Werte zurück.
Ungültige Parameter ergeben HTTP 400 `invalid_request`.

Ohne nutzbaren Cache ergibt ein temporärer Upstream-Ausfall HTTP 503
`upstream_unavailable` und gegebenenfalls einen `Retry-After`-Header.
Eine veröffentlichungsfähige Antwort enthält keine GitHub-Fehlerseiten.

## Projektmetadaten

`GET ?resource=projects` liefert weiterhin Katalogeinträge im M1-Format
ohne GitHub-Abruf. `GET ?resource=project&slug=<slug>` erweitert
den einzelnen Katalogeintrag um
`repositoryUrl: string|null`, `status: string|null`,
`category: string|null`, `compatibility: Compatibility|null`,
`dependencies: Dependency[]|null` und
`latestStableRelease: ReleaseSummary|null` erweitert. `null` bei
`dependencies` bedeutet keine geprüfte Angabe, `[]` eine ausdrücklich
leere gültige Liste. `Compatibility` enthält `game: string|null`,
`gameVersions: string[]|null` und `javaVersions: string[]|null`.
`Dependency` enthält `project: string`, `versionConstraint:
string|null`, `required: boolean` und `resolved: boolean`.
`resolved` belegt lediglich, dass die ID im Katalog enthalten ist.
`ReleaseSummary` enthält `tag: string`, `publishedAt: string` und
`url: string`. Ohne verifiziertes stabiles Release ist der Wert `null`.

## Dokumente

`GET ?resource=document&slug=<slug>&type=overview|installation|readme`
liefert in `data` ein `Document`:

| Feld | Typ und Bedeutung |
| --- | --- |
| `requestedType` | `overview`, `installation` oder `readme` |
| `sourceType` | gleicher Typ, `readme` bei Overview-Fallback oder `null` |
| `state` | `available` oder `missing` |
| `markdown` | roher Markdown-Text als String, bei `missing` `null` |
| `sourceUrl` | validierte GitHub-Quell-URL, sonst `null` |
| `sourcePath` | Repository-relativer Pfad, sonst `null` |
| `ref` | aufgelöster Commit-SHA, sonst `null` |

Bei bestätigt fehlendem Dokument lautet die Antwort HTTP 200 mit
`state: "missing"`. `updatedAt` kennzeichnet auch bei diesem Ergebnis den
Zeitpunkt der erfolgreichen Feststellung. Fehler beim Abrufen sind keine
Bestätigung fehlenden Inhalts. Markdown wird erst nach sicherer Verarbeitung
gerendert.

## Releases

`GET ?resource=releases&slug=<slug>&page=<n>&snapshot=<id>` liefert
`data.items: Release[]`. Jeder `Release` enthält `id: string`,
`tag: string`, `name: string|null`, `publishedAt: string`,
`prerelease: boolean`, `bodyMarkdown: string|null`,
`url: string` und `assets: Asset[]`. Ein `Asset` enthält
`name: string`, `url: string`, `sizeBytes: integer` und
`contentType: string|null`. Leere Beschreibungen oder Assets werden nicht
erfunden. Die Reihenfolge ist absteigend nach tatsächlichem
`publishedAt`, bei Gleichstand nach stabiler Release-ID. Nur veröffentlichte
Releases erscheinen. Alle benötigten Upstream-Seiten und Asset-Seiten müssen
für die tatsächlich ausgegebenen Daten berücksichtigt werden.

## Release-basierte Patch Notes

`GET ?resource=patchnotes&slug=<slug>&page=<n>&snapshot=<id>` liefert
`data.items: PatchGroup[]`. Ein `PatchGroup` enthält `release:
ReleaseSummary`, `previousTag: string|null`,
`boundaryState: "complete"|"unavailable"|"truncated"`,
`commits: Commit[]`, `continuedFromPrevious: boolean` und
`continuesOnNext: boolean`. `Commit` enthält `sha: string`,
`shortSha: string`, `title: string`, `date: string` und `url: string`.
Die Kurzform ist eine reine Anzeige des SHA. Kein Commit-Titel wird als
Release-Note ausgegeben.

Die Seitengröße zählt Commits. Eine große Release-Gruppe darf aufeinander
folgende Seiten belegen und wird durch die beiden Fortsetzungsfelder
gekennzeichnet. Eine Gruppe ohne darstellbare Commits belegt einen
Seiteneintrag, damit fehlende Grenzen nicht verschwinden. `hasMore`
berücksichtigt beide Fälle.

Releases werden nach Veröffentlichungszeit und stabiler ID sortiert.
Für benachbarte Release-Tags wird der ältere Tag als Base und der neuere als
Head über GitHubs Compare-Endpunkt aufgelöst. Die Ergebnisse werden vollständig
paginiert und in deterministischer umgekehrt chronologischer Reihenfolge
ausgegeben. Sie enthalten alle von GitHub für diesen Vergleich gelieferten
erreichbaren Commits einschließlich Merge-Commits und berücksichtigen keine
angenommene First-Parent-Filterung. Unveröffentlichte Commits hinter dem
neuesten Tag werden ausgelassen. Dieses Modell ist keine Aussage, dass alle
aufgeführten Commits direkte produktbezogene Änderungen sind.

Die erste Release-Grenze nutzt die paginierte, am aufgelösten Tag-Commit
beginnende Commit-Historie bis zum Wurzelcommit. Fehlende Tags, nicht
auflösbare oder divergente Grenzen erhalten `unavailable`. Wenn GitHub oder
die konfigurierte Arbeitsgrenze eine vollständige Ermittlung verhindert, folgt
`truncated`. Diese Zustände werden nie als vollständige leere Liste
ausgegeben. Force-Pushes und geänderte Tags erzeugen bei Neubefüllung einen
neuen Snapshot. Für Release-Reihenfolge, gleiche Tags und divergente Historien
sind vor Umsetzung repräsentative Repositories und Fixtures zu prüfen.

## Refresh

`POST ?resource=refresh` ist erst nach Festlegung des signierten Byteformats
und nach Implementierung von Authentifizierung, Replayschutz, Rate-Limit und
persistenter Invalidierung verfügbar. Zielantwort HTTP 202 enthält in `data`
`accepted: true` und `slug: string`. Sie bestätigt die angenommene
Invalidierung, keinen erfolgreichen GitHub-Abruf. Ungültige oder wiederholte
Signaturen liefern eine einheitliche Authentifizierungsantwort ohne Details.
Das genaue Wire- und Fehlerformat wird vor Implementierung mit Testvektoren
ergänzt.
