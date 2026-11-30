# OZ Plugin Portal — Project Specification

Status: approved requirements and proposed implementation contract  
Target: `https://rw-plugins.omega-zirkel.de`  
Language: German UI by default; architecture must permit later localization.  
Audience: Rising World server administrators, players, plugin developers.

## 1. Purpose and scope

Build a public, read-only website documenting the OZ Java plugin ecosystem for Rising World. Each plugin has an overview and nested pages for installation, release notes, patch notes, and README. Data and documentation are sourced from the plugin's GitHub repository, not edited in a portal CMS. Downloadable artifacts link to official GitHub Release assets.

### Goals
- Single discoverable catalog of OZ plugin projects and dependencies.
- Accurate versioned release history and release assets.
- Markdown documentation maintained alongside plugin source code.
- Lightweight, responsive interface resembling the existing OZ Manager navigation structure (inspect the Manager first; do not assume its code or visual details).
- Deployable on STRATO PHP/MySQL shared web hosting with no persistent Node process.
- Automatic cache refresh after releases and graceful handling of GitHub outages.

### Non-goals (initial version)
- Login, admin UI, CMS, user comments, direct binary file hosting, telemetry, automatic installation into game servers, build execution on the hosting server.
- Replacing GitHub as the source of truth.
- Server-side Vue rendering or React.

## 2. Immutable constraints

- Vue 3, TypeScript strict, Vite, PrimeVue 4 styled mode, `@primeuix/themes`, Vue Router 4; Pinia only when justified.
- Vue SFCs with Composition API and `<script setup lang="ts">`.
- Yarn 4 with `nodeLinker: node-modules` for local build; Node only in development/CI.
- Frontend is compiled to static files and deployed in the webroot. **Never embed frontend code in PHP templates.**
- PHP is a JSON-only REST API; single public entrypoint `php/rest.php`.
- Hosting domain `rw-plugins.omega-zirkel.de`, target webspace base path `risingworld/plugins`, remote SSH alias `strato.WWW`.
- Existing remote content must not be overwritten or deleted without inspecting it and getting approval for destructive changes.
- Source documentation lives in each plugin's GitHub repository.
- Do not assume STRATO PHP version, extensions, MySQL access, rewrite rules, cron availability, or filesystem permissions: verify before choosing implementation details.

## 3. Information architecture

### Navigation
A persistent sidebar lists configured GitHub projects by display name. An expanded/active project reveals:
1. Overview (`/plugins/:slug`)
2. Installation (`/plugins/:slug/installation`)
3. Release Notes (`/plugins/:slug/releases`)
4. Patch Notes (`/plugins/:slug/patchnotes`)
5. README (`/plugins/:slug/readme`)

Homepage `/` introduces the ecosystem and displays a searchable plugin catalog. Unknown projects/pages return a meaningful 404. Deep links must survive page reloads. Preserve selection/expansion on navigation; mobile sidebar collapses appropriately. Inspect OZ Manager UI where available; adapt rather than copy blindly.

### Overview
Render each project's main overview Markdown document. Show repository link, current stable release (if any), status, basic metadata, and dependency summary. Explicit empty state if documents/releases are missing.

### Installation
Render `docs/installation.md`, display releases newest first with version, published date, release asset download links, prerelease indicator and compatibility/dependency table. Never invent download assets; no direct arbitrary URLs from user input.

### Release Notes
Display GitHub Release descriptions, newest first, with tag, timestamp, prerelease status and safe Markdown rendering. Use pagination / load more. Treat releases without a body as empty, not synthetic notes.

### Patch Notes
Show commits grouped by release boundaries (newest first), with short SHA, title, date and GitHub commit link. Prefer first-parent release history only if verified appropriate; define deterministic semantics and document tradeoffs for merges. Resolve release-tag boundaries using the GitHub compare endpoint and preserve API pagination. Exclude untagged/unreleased commits by default; optional separate 'unreleased' group later. Handle initial release, missing tags, rewritten history, compare truncation and very large histories explicitly. Do not assume commit messages equal public release notes.

### README
Render `README.md` from the repository default branch. Provide a link to the original file and indicate retrieval/cached timestamp. Resolve relative links and images against the actual GitHub repository/ref with an allowlisted URL strategy; sanitize HTML and disallow scripts.

## 4. Repository content contract

Default conventions (overridable per configured repository):

```text
README.md
 docs/
   overview.md
   installation.md
 oz-plugin.json
```

`oz-plugin.json` is a proposed **portal metadata contract**, not assumed to exist already. Version the schema and validate it on ingestion. Example:

```json
{
  "schemaVersion": 1,
  "displayName": "OZ GPS",
  "summary": "Navigation and map marker plugin for Rising World",
  "category": "gameplay",
  "status": "active",
  "compatibility": {
    "game": "Rising World (Unity)",
    "gameVersions": [],
    "javaVersions": []
  },
  "dependencies": [
    { "project": "oztools", "versionConstraint": ">=1.0.0", "required": true }
  ]
}
```

Example values are illustrative, not factual release/compatibility claims. No metadata value should be fabricated for actual plugins. Missing optional metadata yields an explicit unknown/unspecified display. Validate dependency IDs against the configured catalog; do not assume all plugins use semantic versioning. The initial repository catalog should be an explicit server-side allowlist of `owner/repo`, public slug and optional display metadata, maintained in a non-public config file; do not infer repository names from plugin display names. Document fallback rules if `docs/overview.md` or `docs/installation.md` is absent. Read default branch dynamically from GitHub, not hardcoded `main`.

## 5. System architecture

```text
Browser
  -> static Vue/Vite assets (webroot)
  -> same-origin GET /php/rest.php?... (JSON)
                          |
                          +-> cache (filesystem or MySQL; choose after hosting inspection)
                          +-> GitHub REST API (server-side only)
                          +-> allowlisted repository configuration
GitHub Actions release job
  -> authenticated POST /php/rest.php?... (refresh specific project)
```

No GitHub tokens or webhook secrets in frontend bundles. No direct browser GitHub API dependency for core views. MySQL is available in principle but not mandatory: choose a simple persistent cache based on measured hosting capabilities. Separate HTTP transport, GitHub client, cache, normalization and controllers in PHP. PHP should not return raw GitHub error pages. Return consistent JSON errors and status codes.

### API contract (proposed, versioned)

Single entrypoint remains `php/rest.php`. Prefer query-parameter dispatch to avoid rewrite dependencies:

| Method | Example | Result |
| --- | --- | --- |
| GET | `/php/rest.php?resource=projects` | Catalog of configured projects |
| GET | `/php/rest.php?resource=project&slug=oz-gps` | Project metadata and overview |
| GET | `/php/rest.php?resource=document&slug=oz-gps&type=installation` | Markdown + source/ref metadata |
| GET | `/php/rest.php?resource=document&slug=oz-gps&type=readme` | README Markdown + source/ref metadata |
| GET | `/php/rest.php?resource=releases&slug=oz-gps&page=1` | Paginated releases and official assets |
| GET | `/php/rest.php?resource=patchnotes&slug=oz-gps&page=1` | Paginated release-grouped commits |
| POST | `/php/rest.php?resource=refresh` | Authenticated targeted refresh |

Document exact JSON schemas before implementation (success payload, pagination, `updatedAt`, `stale`, errors). Use stable `slug` identifiers; validate inputs and clamp pagination. `GET` is public read-only; `POST refresh` must be authenticated and rate-limited. Prefer project-specific invalidation plus subsequent refresh; if immediate refetch fails, keep last known good data.

### Cache and GitHub API behavior
- Cache normalized server-side results and retain last-known-good values.
- Establish per-resource TTLs and maximum stale age in configuration; do not invent operational guarantees.
- Use conditional requests (`ETag` / `If-None-Match`) where supported.
- Use a GitHub token only server-side when required; respect API rate limits and backoff.
- Avoid full history fetch on every page view; paginate and persist normalized data.
- Prevent concurrent cache stampedes with locks or atomic writes.
- Expose freshness state to frontend without exposing secrets or internal paths.
- Escape/sanitize remote Markdown and metadata. External images and links should follow explicit allowlists or safe URL schemes.

### Refresh security
Use a server-to-server POST from GitHub Actions after **successful published release**. Sign a canonical payload (timestamp, repository identifier, release tag and event ID) using HMAC-SHA256 with a shared secret stored in GitHub Actions secrets and server-side protected configuration. Verify using constant-time comparison, enforce freshness and replay protection (persist event IDs within a bounded window), require an allowlisted repository, apply request size/rate limits, and log outcomes without secrets. A GitHub-native webhook is an alternative only if its signature and delivery model are explicitly implemented. Do not treat an unauthenticated query-string 'hook link' as secure. Refresh failure must not fail the release publishing step unless explicitly configured.

## 6. Frontend implementation

- PrimeVue 4 Styled Mode with `@primeuix/themes` (initially Aura or selected preset); use design tokens for customization.
- Do not use legacy PrimeVue 3 CSS theme imports, React, Next.js, or unnecessary UI libraries.
- Prefer PrimeVue PanelMenu/Tree for navigation after usability evaluation; DataTable for compatibility and dependency tables if warranted.
- Route-level lazy loading, skeleton/loading states, meaningful errors and empty states.
- Responsive desktop/mobile layout, accessible keyboard navigation, semantic headings, light/dark theme.
- Markdown rendering with a maintained parser and sanitizer; never trust arbitrary HTML from GitHub content. Handle relative image links safely.
- Keep API transport in `src/services/`, DTOs/types in `src/interfaces/`, reusable logic in `src/composables/`, route views in `src/views/`, reusable UI in `src/components/`, router in `src/router/`.
- Filenames kebab-case; component identifiers PascalCase; avoid unnecessary Pinia stores.
- SEO: inspect requirements and hosting. Use appropriate titles/meta and optionally prerender public routes at build time if beneficial, without introducing an always-running SSR service. Do not assume SPA-only SEO is equivalent to prerendered HTML.

## 7. Proposed source layout

```text
/
  AGENTS.md
  PROJECT_SPEC.md
  CODEX_TASK.md
  frontend/
    package.json
    .yarnrc.yml
    src/
      components/
      composables/
      interfaces/
      router/
      services/
      views/
  backend/
    php/
      rest.php
      src/
      config/             # public-safe templates only; actual secrets excluded
  scripts/
  docs/
  .github/workflows/
```

Build/deploy output (not source layout):

```text
risingworld/plugins/
  index.html
  assets/...
  php/
    rest.php
    src/...
  .htaccess                # only if hosting rewrite rules verified
```

Actual secrets and cache storage must be outside publicly served paths if possible; otherwise enforce verified webserver deny rules. Never deploy source maps, `.env`, `.git`, test fixtures, secrets or development dependencies by default. `php/rest.php` is the only public PHP endpoint; other PHP modules must not be independently callable (protect by placement/configuration).

## 8. Deployment

1. Inspect local repository, remote target and existing OZ Manager conventions (read-only initially).
2. Probe STRATO PHP version/extensions, document root, file permissions, MySQL availability, `.htaccess` rewrite behavior and SSH access. Do not expose credentials in logs.
3. Build Vue locally or in CI with Yarn 4. Ensure Vite `base` matches the actual URL mapping; do not infer that the physical path `risingworld/plugins` is part of the public URL.
4. Run PHP validation and frontend quality gates before deployment.
5. Stage artifacts and preview rsync/SSH changes; protect persistent config/cache and existing remote content.
6. Request explicit approval before first production deployment or destructive changes.
7. Upload frontend build to the root and PHP API under `php/` via `strato.WWW`.
8. Verify deep-link routing, JSON endpoints, caching, webhook authentication, security headers and HTTPS.
9. Provide rollback procedure for both frontend assets and backend code.

For SPA routing, configure a tested fallback to `index.html` while excluding `/php/`, real files and assets. If rewrite rules are unavailable, evaluate hash-based routing or static prerendering rather than silently breaking deep links.

## 9. Quality and security

### Tests
- Frontend: ESLint, `vue-tsc`, Vitest/Vue Test Utils, production build.
- PHP: syntax checks and API unit/integration tests using a supported PHP test toolchain.
- Contract tests for catalog, documents, releases, patchnote pagination, cache freshness and error responses.
- GitHub fixture tests: no releases, prereleases, missing docs, missing tags, unusual commit histories, rate limiting, 404 and network outage.
- Security tests: unknown slug, URL injection/SSRF attempts, XSS in Markdown, invalid HMAC, expired/replayed payload, path traversal, secret exposure.
- Smoke tests: homepage, deep link reload, mobile navigation, official asset links, theme toggle, GitHub outage with cached data.

### Security requirements
- Strict allowlisted repositories; never accept arbitrary upstream URLs from clients.
- Server-side credentials only, least-privilege GitHub token, secure secret management.
- Safe Markdown rendering and URL protocol filtering.
- Limit request sizes, pagination and upstream fetch costs; enforce timeouts.
- No detailed stack traces or secrets in public responses.
- Same-origin API, HTTPS, appropriate response/content security headers where hosting supports them.
- Validate caching paths and prevent access to PHP internals.

## 10. Implementation milestones

**M0 — Discovery and decisions**: inspect existing OZ Manager (if accessible), repository inventory, GitHub release/tag conventions, STRATO capabilities, and confirm open questions. Deliver architecture decisions and acceptance criteria; do not deploy.

**M1 — Skeleton and contracts**: Vue/PrimeVue scaffold, PHP entrypoint, config-driven repository catalog, typed API contracts, basic navigation and test harness.

**M2 — Documents and catalog**: overview, installation and README ingestion, metadata schema validation, Markdown rendering, fallback behavior and responsive navigation.

**M3 — Releases and patch notes**: GitHub Releases/asset links, release descriptions, tag-to-tag commit groups, pagination, edge-case handling.

**M4 — Cache and automation**: persistent cache, conditional GitHub requests, signed refresh endpoint, GitHub Actions integration, stale-data behavior.

**M5 — Production readiness**: security audit, accessibility checks, tests, remote deployment plan, approval, deployment, smoke tests and rollback documentation.

Each milestone ends with a working validation report and updated documentation. Do not move to production without explicit approval.

## 11. Open questions for M0 (do not guess)

1. Exact allowlisted GitHub repositories, project display names and public slugs.
2. Access to existing Manager UI/code for visual reference.
3. STRATO PHP version, extensions, rewrite support, public document root and ability to store secrets outside it.
4. Whether releases are GitHub Releases with binary assets, tags alone, or both for each repo.
5. Current release-tag patterns and commit history topology; which branches count as release history.
6. Compatibility matrix source: metadata file per repository versus separate versioned manifest; what counts as compatible Rising World version.
7. Whether all content is public and whether bilingual UI/docs are desired in phase one.
8. Which CI/release workflows should call the refresh endpoint.
9. Whether production deployments are manual or explicitly approved CI jobs.

## 12. Acceptance criteria

- Every configured plugin appears in navigation and exposes the five requested views.
- All displayed documentation comes from the configured repository and renders safely.
- Release lists sort descending and link only to real GitHub Release assets.
- Patch notes are grouped by real release boundaries with correct source commit links.
- Installation view includes a truthful compatibility/dependency table or an explicit 'not specified' state.
- UI is responsive, keyboard-usable, and works after deep-link refresh.
- Frontend is independent static Vue output; PHP returns JSON only.
- Hosted solution needs no Node process and matches the specified domain/path layout.
- A successful signed release refresh updates affected cached data; invalid/replayed requests are rejected.
- Cached content remains available during temporary GitHub outages.
- All required checks pass and no remote production files are modified without approval.
