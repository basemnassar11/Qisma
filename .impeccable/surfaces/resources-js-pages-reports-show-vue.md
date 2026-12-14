---
version: 1
slug: "resources-js-pages-reports-show-vue"
primary_target: "resources/js/pages/reports/Show.vue"
related_targets: ["resources/js/components/report/ReportCard.vue","resources/js/components/MonthStepper.vue"]
---

# Reports surface brief

Scope: resources/js/pages/reports/Show.vue, components/report/{ReportKpis,ReportMembers,ReportPlan,ReportItems,ReportCard,ReportPrint}.vue, new components/MonthStepper.vue + lib/month.ts (Bills and Settlements Index adopt it), reports.* keys. Mode: Operate.
Audience: the keeper, at month end, on a phone, Arabic RTL. Checks the month, then shares the PNG card to the family WhatsApp group; other Members mostly see only that PNG.
Job: check who ends the month له / مكسور عليه / خالص and who pays whom, then share in one tap.
Constraints: Family Ledger Book world unchanged; green/red only via balanceStatus(); dir="ltr" + tabular figures on every amount/date; Ruled List; max-w-2xl column; PeriodReport, controller, routes, Report type, reportText, PNG pre-render timing (iOS gesture) untouched; data-test hooks kept (report-kpis, kpi-*, report-members, report-plan, report-items, report-card, report-print, month-prev/next).
Open decisions: none. Share = the PNG via the OS share sheet (download fallback); copy text stays in the menu.

## Direction contract

THESIS: The report is a check-then-share sheet: closing balances lead, the share action is the one primary button, and the PNG is the same sheet at phone width. Refuses the KPI-box hero, the six-column table, and a row of four equal export buttons.

OWN-WORLD: Existing Qisma ledger: neutral ink, IBM Plex Sans Arabic, bordered divide-y Ruled Lists, semibold tabular figures in dir="ltr", no teal, no card shadows, status colour only from balanceStatus().

STORY: Keeper opens Reports, steps ‹ month ›, reads the totals strip and each Member's closing balance with badge, scans the transfer plan, taps Share, the native sheet opens with the PNG, sends to WhatsApp. Members open the PNG and read their line at true phone size.

FIRST VIEWPORT: Title with Share (primary) + ⋯ menu (Download PNG, Copy text, Print) at the end; month stepper row; "Closing balances" bordered section whose header is the three-figure totals strip, joined to one Ruled List row per Member (name + muted paid · share · default %, balance + badge at end).

FORM: Extension of existing surface (sibling of Settlements), no roll. seed: none (pinned) "Closing balances (Recommended)", "Keeper, to share (Recommended)", "Use the Settlements month stepper", "Group the export actions", "Also the PNG card".

FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
