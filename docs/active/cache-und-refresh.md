# M4: Persistenter GitHub-Cache und signierter Refresh

## Ziel und Ownership

Die Portal-API speichert normalisierte Dokumente, Metadaten, Releases und
Patch Notes. Ein GitHub-Ausfall darf innerhalb der konfigurierten Höchstdauer
den letzten gültigen Stand ausliefern. Ein signierter Request markiert
genau das zugelassene Projekt zur erneuten Prüfung. PHP, UI und
Sicherheitsprüfungen gehören zum Portal. Aufrufende Release-Workflows
werden später über die jeweiligen Plugin-Owner angebunden.

## Arbeitsschritte

- [x] [Refresh-Vertrag, Schlüssel und Ablauffristen](../decisions/cache-refresh-v1.md)
  für Cache, HTTP und Release-Produzenten vereinbaren.
- [x] Dateispeicher, Locks, atomaren Schreibvorgang, Stale-Fallback und
  GitHub-Konditionalrequests umsetzen.
- [x] HMAC-Prüfung, Replay-Schutz und Rate-Limits mit atomarer
  projektbezogener Invalidierung anbinden.
- [x] Hinweis auf gespeicherte Inhalte im Frontend für alle betroffenen
  Routen prüfen.
- [x] Lokale PHP-Fixtures, HTTP-Pfade, Ausfallszenarien und Vue-Tests ausführen.

## Grenzen und Rückfall

Dateisystem-Cache und Refresh-Zustand liegen gemeinsam in einem geprüften
privaten Pfad. Vor dem Einsatz müssen STRATO-PHP, Webroot-Grenzen,
Schreibrechte und Lock-/Rename-Verhalten für den gewählten Pfad bestätigt
werden. Ein sauberer Rückfall erhält den privaten Cache- und Refresh-Zustand.
Die Refresh-Annahme kann durch Entfernen des konfigurierten Secrets
deaktiviert werden. GitHub-Release-Workflows sind außerhalb dieses Commits.

## Ergebnis

- PHP-Syntax, Releases-, Cache- und Refresh-Fixtures sowie elf HTTP-Tests
  bestanden. Die Tests bestätigten ETag-Revalidierung, Erhalt der
  zuletzt gültigen Inhalte, kalten Ausfall mit HTTP 503,
  projektspezifische Invalidierung, Snapshot-Wechsel und Replay-Ablehnung.
  Parallele Zustellungen derselben ID führten zu genau einer Annahme.
- Yarn Immutable Install, ESLint, Vue-Typprüfung, Vite-Build und 28
  Vitest-Tests bestanden. Die PrimeVue-internen Peer-Hinweise bleiben bestehen.
- Chromium gegen PHP mit simuliertem GitHub-Ausfall zeigte Projektmetadaten
  und README aus dem vorherigen gültigen Stand an und kennzeichnete sie
  als gespeichert.
