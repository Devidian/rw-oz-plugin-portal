# OZ Plugin Portal
<!-- codemap-id: rw-oz-plugin-portal -->

## Purpose

Eigenständiges Vue/PHP-Webprojekt für öffentliche Plugin-Dokumentation,
GitHub Releases und Downloads. Die Plugin-Repositories besitzen ihre
Quelldokumente und Releases. Die [Roadmap](../docs/roadmaps/portal.md) ordnet
GitHub-Ingestion und Hosting-Freigaben ein.

## Modules

- [Katalog](modules/catalog.md) — Vue-Navigation und PHP-REST-Katalog
- [GitHub-Dokumente](modules/github-documents.md) — Inhaltsabruf, Metadaten und Markdown-Darstellung
- [Releases und Patch Notes](modules/release-history.md) — Download-Assets und Tag-Grenzen
- [Cache und Refresh](modules/cache-refresh.md) — Aktualität, GitHub-Rate-Limits und signierte Invalidierung

## Build and tests

Siehe [lokale Start- und Prüfkommandos](../README.md).
