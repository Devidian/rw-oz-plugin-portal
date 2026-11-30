# M3: GitHub Releases, Downloads und Patch Notes

## Ziel und Ownership

Das Portal zeigt veröffentlichte GitHub Releases, deren Beschreibungen und
echte Release-Assets. Die Installation bietet dieselbe Quelle für Downloads
sowie die bekannten Kompatibilitätsangaben. Patch Notes gruppieren GitHub-
Commits nach Release-Tags. Backend und Frontend arbeiten nach dem
[gemeinsamen Inhaltsvertrag](../decisions/content-api-v1.md) in getrennten
Verzeichnissen. Die Integrationsprüfung erfasst öffentliche Daten und
GitHub-API-Verhalten. Plugin-Owner bleiben für veröffentlichte Quellen zuständig.

## Arbeitsschritte

- [x] API-Ressourcen, DTOs und Behandlung von Snapshot-Wechseln festlegen.
- [x] Tatsächliche Releases, Assets und Tag-Topologie anhand der
  Vorschauprojekte verifizieren.
- [x] Veröffentlichte Releases und Assets normalisieren, Abfragen begrenzen
  und letztes stabiles Release für die Projektübersicht ermitteln.
- [x] Compare-Ergebnisse paginieren und Anfangsrelease, fehlende oder
  divergente Grenzen sowie abgeschnittene Historien unterscheidbar machen.
- [x] Installationsdownloads, Release Notes und Patch Notes mit Lade-, Leer-,
  Fehler- und Fortsetzungszuständen in Vue öffnen.
- [x] PHP-Fixtures und HTTP-Vertrag, Vue-Checks und Browser-Funktionspfade prüfen.

## GitHub-Stichprobe

| Repository | Release | Veröffentlichtes Asset | Commits seit dem vorigen Release-Tag |
| --- | --- | --- | --- |
| OZ Tools | [v0.31.1](https://github.com/Devidian/rw-plugin-oz-tools/releases/tag/v0.31.1) | `OZTools-0.31.1.zip` | 2 |
| OZ GPS | [v0.14.0](https://github.com/Devidian/rw-plugin-oz-gps/releases/tag/v0.14.0) | `OZGPS-0.14.0.zip` | 1 |
| OZ Marketplace | [v0.8.3](https://github.com/Devidian/rw-plugin-oz-marketplace/releases/tag/v0.8.3) | `OZMarketplace-0.8.3.zip` | 1 |

Die Stichprobe vom 30. November 2026 ergab 76, 39 und 31 veröffentlichte
Releases. In allen drei Repositories gibt es weitere Tags ohne Release.
Compare liefert Commits paginiert in chronologischer Reihenfolge. Der
Portal-Dienst muss die Reihenfolge erst nach dem Einlesen der Seiten für
die Darstellung umkehren. Als GitHub-Quellen dienen
[Releases](https://docs.github.com/en/rest/releases/releases#list-releases),
[Assets](https://docs.github.com/en/rest/releases/assets#list-release-assets),
[Compare](https://docs.github.com/en/rest/commits/commits#compare-two-commits)
und die [Pagination-Dokumentation](https://docs.github.com/en/rest/using-the-rest-api/using-pagination-in-the-rest-api).

## Grenzen und Rückfall

Die lokale API prüft die Konsistenz von Folgeseiten über einen Snapshot des
normalisierten Inhalts. Der persistente Cache, ETags und signierter Refresh
liegen in M4. Bis dahin können GitHub-Limits oder eine Änderung zwischen
zwei Seiten den Abruf unterbrechen. Der Portal-Commit lässt sich lokal
revertieren. Der Vorschaukatalog bleibt opt-in. Produktionsaktivierung
und Änderungen an Release-Workflows benötigen eigene Aufgaben.

## Akzeptanz

Nur bestätigte Release-Assets erscheinen als Downloads. Veröffentlichungsdaten
steuern die Sortierung, Prereleases bleiben sichtbar markiert, Entwürfe
werden ausgeschlossen. Ein GitHub-Ausfall erscheint als Fehler.
Patch Notes bleiben von Release-Beschreibungen getrennt. Bei fehlenden
Grenzen zeigt das Portal eine entsprechende Meldung. Auslassungen durch
Arbeitsgrenzen bleiben sichtbar und leere Daten haben einen eigenen Zustand.

## Ergebnis

- PHP-Syntax, Inhalts- und Release-Fixtures sowie acht HTTP-Vertragstests
  bestanden. Compare-Fixtures deckten paginierte, fehlende, annotierte und
  divergente Grenzen sowie das Initialrelease und abgeschnittene Ergebnisse ab.
- Yarn Immutable Install, ESLint, Vue-Typprüfung, 25 Vitest-Tests und
  Vite-Build bestanden. Die PrimeVue-internen Peer-Hinweise bleiben bestehen.
- Chromium mit lokalem PHP und GitHub-Fixtures bestätigte Asset-Links,
  Vorabversionen, Release Notes, Patch-Gruppen, Folgeseiten und Reload.
  Über dieselbe API wurden fehlende und nicht passende Snapshots mit HTTP 409
  sowie die Vergleichsgrenze zum neuntjüngsten Release geprüft.
- Die GitHub-Stichprobe wurde über den Connector verifiziert. Die anonyme
  GitHub-Quote war ausgeschöpft. Die integrierte Portalprüfung verwendete
  deshalb einen temporären Fixture-Transport.
