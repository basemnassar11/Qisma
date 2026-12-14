## Agent skills

### Issue tracker

Issues live in GitHub Issues for `basemnassar11/Qisma`, managed with the `gh` CLI. See `docs/agents/issue-tracker.md`.

### Triage labels

Default vocabulary: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: one `GLOSSARY.md` and `docs/adr/` at the repo root, created lazily. See `docs/agents/domain.md`.

### Releases

Every change to the app ends in a release; docs- or agent-only changes skip it. Work lands directly on `main`; there are no feature branches.

Push the change, then run `scripts/release.sh patch|minor|major` (`patch` for fixes, `minor` for features, `major` for breaking changes). It waits for green CI on the pushed commit, bumps and tags, waits for the tag's CI, creates the GitHub release, and prints its URL.

## Local dev

- Test in the browser at http://qisma.test/ (served locally, always up). Don't start `php artisan serve`; run `npm run build` after frontend changes if Vite dev isn't running.
- Format, lint and fix with `npm run check:fix`; type check with `npm run types:check`.
- Before `migrate:fresh` or any destructive database command, check `fuser database/database.sqlite`. A running `boost:mcp` holds the file locked; reconnect it with `/mcp` first.

## Architecture map

Before adding a helper, query, form or page, read `docs/agents/architecture.md`: each concern already has one home, and you extend that home.
