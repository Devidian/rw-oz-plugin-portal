# Cache und Refresh
<!-- codemap-id: rw-oz-plugin-portal/cache-refresh -->

## Responsibility

Der Dateicache speichert bestätigte Portal-Antworten und GitHub-ETags
außerhalb des Webroots. Refresh-Zustand und Replay-Schutz werden atomar
pro Zustellung aktualisiert. Vue kennzeichnet gespeicherte Inhalte.

## Source and tests

- [Cache- und Refresh-Vertrag](../../docs/decisions/cache-refresh-v1.md)
- [Privater Speicherpfad](../../backend/private/src/cache-directory.php) und [TTL-Policy](../../backend/private/config/cache.php)
- [Dateicache](../../backend/private/src/cache-store.php), [Portal-Antworten](../../backend/private/src/cached-content.php) und [GitHub-Revalidierung](../../backend/private/src/github-client.php)
- [Refresh-Controller](../../backend/private/src/refresh-controller.php) und [signierter Zustand](../../backend/private/src/refresh-service.php)
- [Cache-Fixtures](../../backend/tests/test_cache.php), [Refresh-Fixtures](../../backend/tests/test_refresh.php) und [HTTP-Integration](../../backend/tests/test_cache_http.py)
