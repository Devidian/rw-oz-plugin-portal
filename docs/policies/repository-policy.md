# Repository-Konventionen

[AGENTS.md](../../AGENTS.md) und [PROJECT_SPEC.md](../../PROJECT_SPEC.md) gelten
auch im eigenständigen Checkout. Der historische Auftrag in
[CODEX_TASK.md](../../CODEX_TASK.md) bleibt erhalten. Für die Initialisierung
hat der Folgeauftrag M1 einschließlich Architektur und lokaler Tests freigegeben.

- Frontend besitzt `frontend/`, Backend besitzt `backend/`. Änderungen am
  gemeinsamen Vertrag werden vor paralleler Umsetzung in `docs/decisions/`
  abgestimmt. Die Integration verantwortet GitHub- und Metadaten-Konventionen.
- Plugin-Dokumentation, Java-Code und Release-Workflows verantworten die
  jeweiligen Plugin-Repositories. Bedarf dokumentieren und über den
  Root-Orchestrator an den Owner routen.
- Yarn 4 mit dem versionierten Lockfile ausführen. PHP-Module und private
  Konfiguration außerhalb des öffentlichen Webroots ablegen. Secrets und
  generierte Dateien lokal halten.
- Frontend-Lint, Typprüfung, Tests und Build sowie PHP-Syntax und REST-Tests
  vor Abschluss ausführen. Vertragsänderungen mit beiden Seiten prüfen.
- Conventional Commits verwenden. Releases und Hosting-Änderungen unterliegen
  den Freigaben und dem Rückfallverfahren der Projektspezifikation.
