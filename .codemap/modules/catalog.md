# Projektkatalog
<!-- codemap-id: rw-oz-plugin-portal/catalog -->

## Responsibility

Die Vue-Anwendung zeigt den Projektkatalog und die Übersicht eines einzelnen
Projekts. PHP liefert freigegebene Felder aus der privaten Konfiguration.

## Source and tests

- [Vue-Anwendung](../../frontend/src/) — Layout, Routen und API-Client
- [PHP-Einstieg](../../backend/public/php/rest.php) und [private Kataloglogik](../../backend/private/src/project-catalog.php)
- [Katalogvertrag v1](../../docs/decisions/catalog-api-v1.md) für die gleichursprüngliche API
- [HTTP-Tests](../../backend/tests/test_api.py) für Liste, Details und Fehler
