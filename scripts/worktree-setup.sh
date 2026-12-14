#!/usr/bin/env bash
# Make a fresh git worktree runnable: copy the gitignored build state from the main checkout.
# Usage: run from the worktree root. vendor is hard-linked, not symlinked: through a symlink
# Pest resolves its root to the main checkout and Feature tests run without TestCase.
set -euo pipefail

main=$(dirname "$(git rev-parse --path-format=absolute --git-common-dir)")
[[ $main != "$PWD" ]] || { echo "run this inside a worktree, not the main checkout" >&2; exit 1; }

[[ -e vendor ]] || cp -al "$main/vendor" vendor 2>/dev/null || { rm -rf vendor; cp -a "$main/vendor" vendor; } # hard links need one filesystem
[[ -e node_modules ]] || ln -s "$main/node_modules" node_modules
[[ -e .env ]] || cp "$main/.env" .env
[[ -e public/build ]] || cp -r "$main/public/build" public/build # Vite manifest; tests need it
for d in actions routes wayfinder; do # Wayfinder codegen
    [[ -e resources/js/$d || ! -e $main/resources/js/$d ]] || cp -r "$main/resources/js/$d" resources/js/
done
echo "worktree ready"
