# Releases und Patch Notes
<!-- codemap-id: rw-oz-plugin-portal/release-history -->

## Responsibility

Das Portal zeigt veröffentlichte Releases, offizielle GitHub-Downloads und
Commit-Gruppen zwischen veröffentlichten Release-Tags. PHP begrenzt den
Upstream-Aufwand, löst Release-Tags gebündelt auf und erzeugt Folgeseiten
aus derselben gespeicherten Historie. Die Vue-Ansichten
zeigen leere, fehlende und abgeschnittene Grenzen.

## Source and tests

- [Inhaltsvertrag v1](../../docs/decisions/content-api-v1.md) — Release-, Patch- und Snapshot-Daten
- [Release-Dienst](../../backend/private/src/release-service.php) und [GitHub-Transport](../../backend/private/src/github-client.php)
- [History-Komponente](../../frontend/src/components/history-list.vue) und [Komponententests](../../frontend/src/components/history-list.test.ts)
- [PHP-Fixtures](../../backend/tests/test_releases.php) und [HTTP-Vertragstests](../../backend/tests/test_api.py)
