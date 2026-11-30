# Initial Codex Task — OZ Plugin Portal

Read `AGENTS.md` and `PROJECT_SPEC.md` in full before taking action.

We are building a new public documentation, release and download portal for the OZ Rising World Java plugin ecosystem. Frontend: Vue 3, TypeScript, Vite and PrimeVue 4. Backend: a separate PHP JSON REST API deployed on STRATO. GitHub repositories are the source of truth for documentation, releases, release assets and commit history.

## First session: discovery and implementation plan ONLY

1. Inspect the current repository, relevant installed Vue/PrimeVue skills, existing OZ Manager UI/code if accessible, and available GitHub repository metadata.
2. Verify the current PrimeVue 4 setup guidance; avoid legacy PrimeVue 3 patterns.
3. Check (read-only) what can be learned about `strato.WWW`, target `risingworld/plugins`, PHP version, URL document root and rewrite behavior. Do not assume SSH access or make remote modifications.
4. List the exact OZ GitHub repositories that should be in the portal; ask for the list if not reliably discoverable.
5. Evaluate release/tag conventions and whether GitHub Releases contain actual assets.
6. Produce an actionable milestone plan (M0–M5), API response schemas, data/cache design, metadata contract, threat model, and open questions.
7. Recommend a minimal MVP and identify which items can be deferred without breaking the specification.
8. Do **not** scaffold, install packages, write production code, deploy, or change remote files until the user approves the plan.

## Constraints

- Do not use React or server-render the Vue frontend through PHP.
- Preserve the required URL and deployment layout.
- Do not introduce MySQL merely because it is available; justify persistence choice.
- Do not invent compatibility claims or download links.
- Propose signed release refresh from existing GitHub Actions workflows.
- Keep secrets server-side and verify webhook signatures, timestamp and replay protection.
- Provide a concise report with findings, decisions needed and the proposed next implementation step.
