---
version: 1
slug: "resources-js-pages-bills-index-vue"
primary_target: "resources/js/pages/bills/Index.vue"
related_targets: ["resources/js/pages/bills/Show.vue","resources/js/pages/bills/Create.vue","resources/js/pages/bills/Edit.vue","resources/js/components/BillForm.vue","resources/js/components/BillSplit.vue","app/Http/Controllers/BillController.php"]
---

# Bills surface brief

Scope: resources/js/pages/bills/{Index,Show,Create,Edit}.vue + BillForm, BillSplit, BillReceiptField + BillController props (my_member_id, totals, my_share per row) + bills.* keys. Mode: Operate.
Audience: keeper entering a fresh receipt on a phone (form); any Member checking "what was I charged, and why" (list, detail). Arabic RTL first.
Job: Index = this month's spend and my part of it; Show = why I was charged; Form = get a Bill in fast and right.
Constraints: Family Ledger Book world unchanged; green/red only via balanceStatus() or destructive; dir="ltr" on every figure; Ruled List; data-test hooks kept; SaveBill/allocation/policies/routes untouched.
Open decisions: none.

## Direction contract

THESIS: A Bill is read from my seat: the list opens on the month's total and my part of it, the detail marks my row, the form shows each person's share as you type. Refuses the generic CRUD list + detached preview box.

OWN-WORLD: Existing Qisma ledger: neutral ink, IBM Plex Sans Arabic, bordered divide-y Ruled Lists, semibold tabular figures in dir="ltr", no teal, no card shadows, status colour only from balanceStatus().

STORY: Member opens Bills, reads "December: 4,210 total · my part 812", steps months with ‹ ›, taps a row, finds their pinned "أنت" share line. Keeper taps Add, types amount first, picks split, sees the ruled share list fill live, saves.

FIRST VIEWPORT: Index: month stepper row (‹ month ›, category select at end), then a bordered month-summary ledger header joined to the Ruled List of bills; Add button top-end. Form: amount input first, large.

FORM: Extension of existing surface, no roll. seed: none (pinned) "All four … Both, split by page … In-world, small backend props".

FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
