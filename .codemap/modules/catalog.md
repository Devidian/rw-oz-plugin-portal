# Projektkatalog
<!-- codemap-id: rw-oz-plugin-portal/catalog -->

## Responsibility

Die Vue-Anwendung zeigt den Projektkatalog und die Übersicht eines einzelnen
Projekts. PHP liefert freigegebene Felder aus der privaten Konfiguration.
Statische Leitfäden und Projektlinks verwenden dieselbe Sidebar und bleiben
auch verfügbar, wenn die Katalog-API ausfällt.

## Source and tests

- [Vue-Anwendung](../../frontend/src/) — Layout, Routen und API-Client
- [Deutsch/Englisch und Installationstexte](../../frontend/src/i18n/index.ts)
- [Leitfaden-Katalog](../../frontend/src/guides/catalog.ts) und [statische Navigation](../../frontend/src/components/guide-navigation.vue)
- [Öffentlicher OZ-Katalog](../../backend/private/config/oz-catalog.php) — freigegebene Projekt- und Repository-Zuordnung
- [PHP-Einstieg](../../backend/public/php/rest.php) und [private Kataloglogik](../../backend/private/src/project-catalog.php)
- [Katalogvertrag v1](../../docs/decisions/catalog-api-v1.md) für die gleichursprüngliche API
- [HTTP-Tests](../../backend/tests/test_api.py) für Liste, Details und Fehler

Die [Projektmetadaten](../../backend/private/src/content-service.php) enthalten optionale GitHub-Funktionsfelder. [Navigationsgruppen](../../frontend/src/components/navigation-group.vue) öffnen statische Entwicklerseiten und Projektunterseiten bei Direktaufruf.
