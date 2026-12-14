#!/usr/bin/env bash
# Release from a pushed, clean main. Usage: scripts/release.sh patch|minor|major
set -euo pipefail

bump=${1:?usage: scripts/release.sh patch|minor|major}
[[ $bump =~ ^(patch|minor|major)$ ]] || { echo "bump must be patch, minor or major" >&2; exit 1; }
[[ $(git branch --show-current) == main ]] || { echo "not on main" >&2; exit 1; }
[[ -z $(git status --porcelain) ]] || { echo "working tree is not clean" >&2; exit 1; }
git fetch -q origin main
[[ $(git rev-parse HEAD) == $(git rev-parse origin/main) ]] || { echo "push main first" >&2; exit 1; }

# Watch the CI run for this exact commit; the run can take a few seconds to appear after a push.
watch_ci() {
    local run=""
    for _ in {1..30}; do
        run=$(gh run list --commit "$1" --limit 1 --json databaseId -q '.[0].databaseId')
        [[ -n $run ]] && break
        sleep 2
    done
    [[ -n $run ]] || { echo "no CI run for $1" >&2; exit 1; }
    gh run watch --exit-status "$run" >/dev/null || {
        echo "CI failed: $(gh run view "$run" --json url -q .url)" >&2
        gh run view "$run" --log-failed | tail -30 >&2
        exit 1
    }
}

watch_ci "$(git rev-parse HEAD)"
npm version "$bump" -m "Release v%s" >/dev/null
tag=v$(node -p 'require("./package.json").version')
git push -q --follow-tags
watch_ci "$(git rev-parse HEAD)"
gh release create "$tag" --generate-notes >/dev/null
gh release view "$tag" --json url -q .url
