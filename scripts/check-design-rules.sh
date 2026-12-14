#!/usr/bin/env bash
# DESIGN.md / CODING_STANDARDS.md rules a grep can enforce. Usage: check-design-rules.sh [files...]
# (default: all of resources/js). Non-.vue/.ts arguments are ignored.
set -uo pipefail

if [ "$#" -eq 0 ]; then set -- resources/js; fi
targets=()
for f in "$@"; do
    case "$f" in resources/js/actions/*|resources/js/routes/*|resources/js/wayfinder/*) continue ;; esac
    if [ -d "$f" ] || [[ "$f" == *.vue || "$f" == *.ts ]]; then targets+=("$f"); fi
done
[ "${#targets[@]}" -eq 0 ] && exit 0

status=0
check() { # pattern, message, [file name the rule's one home may use it in]
    # Comment lines are skipped: the rules govern what renders, not what a comment says.
    if grep -rnHF --include='*.vue' --include='*.ts' --exclude-dir=actions --exclude-dir=routes --exclude-dir=wayfinder --exclude="${3:-}" -- "$1" "${targets[@]}" \
        | grep -vE '^[^:]+:[0-9]+:[[:space:]]*(//|/?\*|<!--)'; then
        echo "  ^ $2" >&2
        status=1
    fi
}
check '→' 'A text arrow does not flip in RTL: use <TransferParties> (or t("dashboard.pays") in plain text).'
check 'font-bold' 'Weight 700 is not loaded (DESIGN.md): use font-semibold.'
check 'green-' 'Green means a Creditor balance (DESIGN.md, Colour Means Money): take it from balanceStatus().' balanceStatus.ts
exit $status
