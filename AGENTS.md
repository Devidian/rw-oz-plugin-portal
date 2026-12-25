# OZ Plugin Portal — Codex Instructions

## Mission and authority

Implement the OZ Plugin Portal according to `PROJECT_SPEC.md`. Read that document before planning or changing code. The specification and explicit user instructions outrank agent defaults or third-party examples. Record unresolved decisions rather than inventing facts. Follow repository-local instructions where they do not conflict with this file.

## Required stack

- Vue 3 + Vite + strict TypeScript + PrimeVue 4 Styled Mode with `@primeuix/themes`.
- Vue Router 4; Pinia only when a demonstrated shared-state need exists.
- Vue SFCs, Composition API, `<script setup lang="ts">`.
- Yarn 4 with `nodeLinker: node-modules`.
- PHP JSON REST backend, public entrypoint `php/rest.php`; use only PHP capabilities verified on STRATO.
- No React, Next.js, PHP-rendered frontend, Node.js production server or unnecessary frontend UI frameworks.
- Use current official Vue/PrimeVue 4 documentation and installed PrimeVue skills where available. Never copy PrimeVue 3 theme imports or APIs without verifying compatibility.

## Architecture boundaries

- Frontend is a static production build, independent of PHP rendering.
- PHP exposes same-origin JSON endpoints, reads allowlisted GitHub repositories, normalizes and caches data.
- Plugin docs and version metadata are maintained in the respective GitHub repositories.
- The portal is read-only to visitors; no CMS or login in initial scope.
- No secrets or GitHub tokens in frontend code. No user-controlled arbitrary upstream URLs.
- Never fabricate releases, dependencies, compatibility data, changelogs, repository names or download URLs.

## Code conventions

- Use kebab-case filenames and PascalCase Vue component identifiers.
- Put Vue components in `src/components/`, pages in `src/views/`, API access in `src/services/`, TypeScript contracts in `src/interfaces/`, composables in `src/composables/`, routes in `src/router/`.
- Keep controllers, GitHub client, cache and data normalization separate in PHP.
- Use typed props/emits and small focused components; avoid unnecessary watchers, global state and abstractions.
- Use PrimeVue design tokens for themes; avoid brittle overrides of internal CSS selectors.
- Sanitize remote Markdown, validate all external URLs and handle missing content explicitly.
- Add tests for behavior and failure paths, not only happy paths.

## Hosting and deployment guardrails

- Domain: `rw-plugins.omega-zirkel.de`.
- Remote SSH alias: `strato.WWW`.
- Remote webspace base path: `risingworld/plugins`.
- Public PHP API entrypoint: `php/rest.php`.
- Built frontend files go into the target root; PHP API files under `php/`.
- Verify document root, PHP version, filesystem access, rewrite support and actual URL base before implementation assumptions.
- Inspect remote files read-only first. Do not delete, overwrite, deploy, change credentials, or modify production infrastructure without explicit approval.
- Keep secrets and cache outside webroot if possible; otherwise enforce and test access restrictions.

## Workflow

1. Read `PROJECT_SPEC.md` and inspect relevant existing code and installed skills.
2. Identify assumptions and unresolved questions; request clarification for blocking choices.
3. Propose a concise plan and work milestone by milestone.
4. Implement the smallest complete vertical slice with tests.
5. Run frontend lint, typecheck, tests and production build; run PHP syntax/tests as available.
6. Report changed files, architecture decisions, test results and remaining issues.
7. Do not claim validation or deployment occurred unless it actually occurred.

## Definition of done

A feature is complete only when its API contract, frontend states, error handling, security checks, tests and relevant documentation are updated. Production release additionally requires explicit approval, remote verification and a rollback path.

## Temporary resources — definition of done

- Every agent owns its scratch files, processes and delegated work. Pass these
  rules to every delegate. Use a private `mktemp -d` run under an absolute
  `RW_TEMP_ROOT` (default `${XDG_CACHE_HOME:-$HOME/.cache}/risingworld/runs`)
  outside Git or explicitly ignored. Record task, owner and state in RUN,
  assign unique subdirectories and track shared users until the last exits.
- Reuse safe persistent Maven, Yarn and npm caches. Serialize conflicting
  installs or isolate divergent artifacts, SNAPSHOTs and clean verification.
  Never routinely copy whole caches. Remove temporary stores after use.
- At last use, including failure or cancellation, stop owned services and
  remove disposable outputs. Use teardown where safe. Automate deletion only
  inside verified owned scratch areas. Never sweep TMPDIR, shared caches,
  active or foreign runs, or delete by age. Before removing clones or worktrees
  verify delivery, dirty files, local-only history and other users. Preserve
  needed work and branches. Use `git worktree remove`, never recursive deletion
  of registered trees. Review stale registrations before pruning.
- Verify delegates finished, cleanup and Git registrations before closing.
  Report cleanup even if empty. List each required recovery item or blocker
  with absolute path, task, owner, reason, approximate size and cleanup date
  or trigger. Recheck at that point. Unresolved cleanup stays open.
