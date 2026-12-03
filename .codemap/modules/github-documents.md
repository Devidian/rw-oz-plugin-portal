# GitHub-Dokumente
<!-- codemap-id: rw-oz-plugin-portal/github-documents -->

## Responsibility

Der Dokumentdienst liest die freigegebenen Pfade aus konfigurierten öffentlichen
Repos am aufgelösten Default-Branch-Commit. Die Vue-App rendert Markdown
mit überprüften URLs und Sanitisierung. Katalogliste und Navigation kommen
aus der lokalen Konfiguration.

Mitgelieferte Portal-Leitfäden verwenden denselben Parser und Sanitizer.
Für diese versionierten Texte gelten eigene Linkregeln für Portalseiten
und öffentliche HTTPS-Quellen.

## Source and tests

- [Inhaltsvertrag](../../docs/decisions/content-api-v1.md) — Dokumente, Metadaten und Fehler
- [GitHub-Transport](../../backend/private/src/github-client.php) und [Dokumentdienst](../../backend/private/src/content-service.php)
- [Vorschau-Konfiguration](../../backend/private/config/projects.php)
- [Markdown-Verarbeitung](../../frontend/src/services/markdown.ts) und [Projektansicht](../../frontend/src/views/project-view.vue)
- [Leitfaden-Ansicht](../../frontend/src/views/guide-view.vue) und [Inhalte](../../frontend/src/guides/)
- [PHP-Fixturetests](../../backend/tests/test_content.php) — feste Refs, Fallback und Upstream-Fehler
