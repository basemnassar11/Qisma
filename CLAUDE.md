## Agent skills

### Issue tracker

Issues live in GitHub Issues for `basemnassar11/Qisma`, managed with the `gh` CLI. See `docs/agents/issue-tracker.md`.

### Triage labels

Default vocabulary: `needs-triage`, `needs-info`, `ready-for-agent`, `ready-for-human`, `wontfix`. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: one `GLOSSARY.md` and `docs/adr/` at the repo root, created lazily. See `docs/agents/domain.md`.

### Releases

Every change to the app ends in a release; docs- or agent-only changes skip it.

1. Pick the bump from the change: `patch` for fixes, `minor` for features, `major` for breaking changes.
2. Push the change and run `gh run watch --exit-status` on its CI run; release only from a green `main`.
3. On a clean `main`, run `npm version <bump> -m "Release v%s"`: it bumps `package.json` and `package-lock.json`, commits, and tags `vX.Y.Z`.
4. Run `git push --follow-tags`, then `gh release create vX.Y.Z --generate-notes`.

The release is done when the tag's CI run is green and `gh release view vX.Y.Z` shows the release.

## Architecture map

Before adding a helper, query, form or page, read `docs/agents/architecture.md`: each concern already has one home, and you extend that home.
