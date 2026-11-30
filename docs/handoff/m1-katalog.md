# Übergabe M1: Lokaler Projektkatalog

Das Frontend lädt Liste und Detail über den PHP-Einstieg
`/php/rest.php`. PrimeVue und Vue Router zeigen eine suchbare Liste,
Projektlinks und die Übersicht des ausgewählten Projekts. Lokal
aktivierbare Beispiele sind gekennzeichnet. Die Standardliste ist leer.

Frontend- und Backend-Arbeit liefen nach Festlegung des gemeinsamen
[Katalogvertrags](../decisions/catalog-api-v1.md) parallel. Der Integrations-
entwurf beschreibt die späteren [Inhaltsendpunkte](../decisions/content-api-v1.md)
sowie [GitHub-Abruf, Cache und Refresh](../decisions/github-integration.md).

## Geprüft

- Yarn 4.18.1: Immutable Install, ESLint, Vue-Typprüfung, sechs Vitest-Tests
  und Vite-Produktionsbuild. Ein transitiver Peer-Hinweis zu `@primevue/icons`
  bleibt bestehen.
- Lokales PHP 5.6.40: Syntaxprüfung und sechs HTTP-Vertragstests.
- Chromium: Projekteinstieg über die PrimeVue-Navigation, Deep-Link-Reload,
  unbekannter Slug und unbekannte Route, mobile Navigation sowie API-Ausfall,
  Wiederholen und leerer Katalog.
- Workspace: Bash-Syntax, Git-Aufrufe mit Stub, CodeMap für Root und Portal.

## Offen

Allowlist und echte Inhaltsdaten für M2 mit den Plugin-Ownern bestätigen.
Die STRATO-Shell meldet PHP-CGI 8.4.28. Der Domain-Webhandler, Dateizugriff
außerhalb des Webroots und Rewrite-Regeln sind vor dem Hosting zu prüfen.
Build und PHP werden lokal validiert. Für den Upload gilt die Freigabe aus
der [Roadmap](../roadmaps/portal.md).
