# STRATO-Paket und Laufzeit
<!-- codemap-id: rw-oz-plugin-portal/strato-deployment -->

## Responsibility

Die Paketierung trennt statische und öffentliche Dateien von privatem PHP.
Der Ziel-PHP-Handler lädt die private Konfiguration aus einem
benachbarten Verzeichnis. Cache und Replay-Zustand liegen separat vom
austauschbaren Code.

## Source and tests

- [Paketierung](../../scripts/package-strato.py) und [Pakettests](../../scripts/test_package_strato.py)
- [Apache-Regeln](../../deploy/strato/.htaccess) und [lokaler Staging-Test](../../scripts/test-strato-stage.py)
- [PHP-Einstieg](../../backend/public/php/rest.php) und [private Konfiguration](../../backend/private/config/runtime.php)
- [Installations- und Rückfalldokumentation](../../docs/policies/strato-deployment.md)
