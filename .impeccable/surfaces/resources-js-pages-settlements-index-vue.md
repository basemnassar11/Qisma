---
version: 1
slug: "resources-js-pages-settlements-index-vue"
primary_target: "resources/js/pages/settlements/Index.vue"
related_targets: ["resources/js/pages/settlements/Form.vue","app/Http/Controllers/SettlementController.php"]
---

# Settlements surface brief

Scope: resources/js/pages/settlements/{Index,Form}.vue + SettlementController props (my_member_id, totals, row `mine`) + settlements.* keys. Mode: Operate.
Audience: any Member checking who paid whom this month and whether they took part (list); keeper recording a transfer that just happened, often prefilled from a Transfer Plan line, on a phone (form). Arabic RTL first.
Job: Index = this month's repayments and my part in them; Form = record a transfer fast and see what it does to both balances before saving.
Constraints: Family Ledger Book world unchanged; green/red only via balanceStatus() or destructive; dir="ltr" on every figure; Ruled List; data-test hooks kept (add-settlement, save-settlement, overpay-warning); Settlement model, NetBalances, SettlementRequest, policies, routes, overpaid toast, prefill query format untouched.
Open decisions: none.

## Direction contract

THESIS: A Settlement is read from my seat and recorded with its consequence in view: the list opens on the month's settled total and what I paid / received, the form shows both parties' balance before → after as you type. Refuses the bare CRUD list + after-the-fact overpay alert.

OWN-WORLD: Existing Qisma ledger: neutral ink, IBM Plex Sans Arabic, bordered divide-y Ruled Lists, semibold tabular figures in dir="ltr", no teal, no card shadows, status colour only from balanceStatus().

STORY: Member opens Settlements, reads "December: 1,450 settled · I paid 300 · I received 0", steps months with ‹ ›, sees rows they're in named أنت. Keeper arrives prefilled or taps Record, types the amount (or taps Full amount), checks from ⇄ to, reads "سارة مكسور عليه 300 → خالص", saves.

FIRST VIEWPORT: Index: title + Record button top-end, month stepper row, bordered month-summary header joined to the Ruled List. Form: large amount input first with Full amount at its end, then from ⇄ to, then the ruled balance-effect list.

FORM: Extension of existing surface (sibling of Bills), no roll. seed: none (pinned) "Mirror Bills (Recommended)", "Live balance effect, Amount first, Swap from/to, 'Full amount' fill".

FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
