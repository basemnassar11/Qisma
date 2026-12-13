---
version: 1
slug: "resources-js-pages-dashboard-vue"
primary_target: "resources/js/pages/Dashboard.vue"
related_targets: ["app/Http/Controllers/DashboardController.php"]
---

# Dashboard surface brief

Scope: resources/js/pages/Dashboard.vue + one controller prop (`my_member_id`) + `dashboard.*` keys. Mode: Operate.
Audience: viewer Members glancing on a phone (RTL Arabic); keeper (admin) gets extra actions on the same page.
Job: answer in seconds "am I له / مكسور عليه / خالص, and whom do I pay or who pays me?"
Constraints: Family Ledger Book world unchanged; balanceStatus() single source; dir="ltr" on figures; Ruled List; data-test hooks kept; FAB for everyone (BillPolicy/SettlementPolicy allow all).
Open decisions: none (Period context deferred: needs backend data).

## Direction contract

THESIS: The dashboard is my page of the family book first: my balance and my own suggested Settlements lead, the family's ledger follows. Refuses the flat equal-weight stack of four sections.

OWN-WORLD: Existing Qisma ledger: neutral ink, IBM Plex Sans Arabic, bordered divide-y Ruled Lists, status colour only from balanceStatus(), no teal, no card shadows.

STORY: Viewer sees their amount and status, reads "تدفع لـ أحمد ١٥٠" sentences, taps Record on their own line; then scans the rest of the plan, everyone's balances, recent Bills. Keeper may record any line.

FIRST VIEWPORT: Balance Card at top (amount semibold 4xl + status badge), its own Settlement lines ruled inside the card with an outline Record action each; plan section starts directly below. FAB bottom-end.

FORM: Extension of existing surface, no roll. seed: none (pinned) "Restructure in-world… Frontend only… Add my_member_id only… Same page, plus actions".

FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
