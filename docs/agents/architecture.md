# Architecture map

Where each concern lives. Before writing a helper, query, form, or page, find its home here and extend that. Vocabulary is in `GLOSSARY.md`; the money decisions are in `docs/adr/`.

## Money and the Ledger

- `app/Ledger/Ledger.php`: pure PHP, no database. `allocate()` (largest-remainder Shares), `splitBps()` (the Split Mode rules: each participant's bps for Default, Subset or Custom, throwing `SplitException` with the form field and translation key to blame), whose optional `frozen` input (an edited Bill's stored mode and bps) is returned as is while the Split Mode and participants are unchanged, so an edit never re-reads the Split Rules (ADR 0002), `balances()`, `transferPlan()`, and `FULL_BPS` (10000, the 100% constant).
- `app/Ledger/Hundredths.php`: the only decimal-string ↔ integer converter (`fromDecimal`, `toDecimal`), used for both piasters and basis points. `toDecimal` is the one server formatter (sign-aware, optional thousands grouping). `AMOUNT_RULE` and `PERCENT_RULE` (0 to 100.00) validate a typed amount or percentage; `normalize` turns Arabic-Indic/Persian digits and `٫` into ASCII.
- Typed input: `app/Concerns/HasTypedFields.php`. A form request uses the trait and declares each typed field once in `typedFields()` (`'amount' => 'money'`, `'percentages.*' => 'percent'`). The trait normalizes digits, adds the matching rule and makes `validated()` return piasters or basis points; never parse a typed decimal anywhere else.
- `resources/js/lib/hundredths.ts` (`normalizeDigits`, `parseHundredths`, `formatHundredths`, the one frontend formatter: sign-aware, `{ group: true }` for thousands) and `lib/split.ts` (`allocate`, `splitBps`, `FULL_BPS`) mirror these on the frontend. `splitBps` returns a `{ field, key }` error where PHP throws `SplitException`; both run the shared cases in `tests/fixtures/ledger-cases.json` (splits, allocation, split rules), `frozen-cases.json` (frozen-percentage edits) and `format-cases.json` (formatting; separate to stay under the commit size limit), so the BillSplit preview equals what is saved and both formatters agree.
- Display: `useI18n()` gives `money()` (`formatMoney` in `lib/hundredths.ts`: grouped amount, label after it in Arabic and before it in English) and `percent()`. Use them for every number shown on screen. `money()` wraps the Arabic number in its own LTR isolate, so never put it inside a `dir="ltr"` element; `ConventionsTest` allow-lists what a `dir="ltr"` element may show (dates, percentages, ids, inputs). Bidi rules: `DESIGN.md` → The LTR Figures Rule.
- Ledger Currency (ADR 0004): `app/Enums/Currency.php` lists the supported codes, and `Currency::ledger()` reads the one-row `settings` table. It reaches every page as the `currency` shared prop; `money()` and `useI18n().currency` turn it into the `currency.<CODE>` label. Amounts never carry their own currency. Admins change it on Settings → Ledger currency (the `updateLedgerCurrency` gate in `AppServiceProvider`, since a settings row has no model to hang a policy on).

## Reads

- `app/Queries/NetBalances.php`: all-time Net Balances, with optional `asOf` and an excluded Settlement.
- `app/Queries/PeriodReport.php`: `for(Period)` returns the whole report payload. The report page, PNG card, text summary and print view all read it.
- `Bill::toRow()` and `Settlement::toRow()`: the one row shape for lists and reports. `inPeriod` scopes filter a Period (`app/Queries/Period.php`: from–to days, kind, server-side label and filename).
- Rejected twice (#36, #43): a shared Member "standing" module (Members, Net Balances and Transfer Plan in one read). The Dashboard, Period report and Members lists filter differently on purpose, and it would save only about 10 lines per caller. Don't suggest it again.
- `app/Http/Requests/PeriodFilterRequest.php`: `period()`, used by every Period filter (`?from=…&to=…`, or the legacy `?month=`). A malformed or reversed value is dropped, not an error. `FilterBillsRequest` adds the category filter.
- Form requests: `StoreBillRequest` (`UpdateBillRequest` extends it), `StoreSettlementRequest` (`UpdateSettlementRequest` extends it). Each authorizes through its policy and uses `HasTypedFields`, so `validated()` already holds integers.

## Writes

- `app/Actions/Bills/BillForm.php`: both directions of the Bill form. `members()` is the Members payload for the create and edit pages, `values()` a Bill's values for the edit page (including `frozen_bps` for the preview), `bps()` the decode from form input to each participant's basis points (via `Ledger::splitBps`, passing the edited Bill's stored percentages as `frozen`; turning a `SplitException` into a validation error on its field). Extend it, don't re-query Members in the controller.
- `app/Actions/Bills/SaveBill.php`: the single create/edit Bill path. It takes integers (piasters, basis points), asks `BillForm::bps()` for the percentages, and owns persistence, receipts and the audit log.
- `app/Concerns/LogsActivity.php`: add this trait to any model whose changes belong in the audit log.
- Policies: `MemberPolicy` is the pattern for admin-only actions. Bills and Settlements can be edited by their creator or an admin.

## Frontend

- `useI18n()` (`resources/js/composables/useI18n.ts`): `t()`, `money()`, `percent()`, `locale`, `dir`.
- Translations are flat dotted keys in `lang/{ar,en}.json`. Account, auth, invitation and audit strings go in `lang/account/{ar,en}.json`, to keep each file under the commit size limit.
- Report pieces are in `resources/js/components/report/`. `lib/balanceStatus.ts` maps a balance to له / مكسور عليه / خالص and its colour. Reports always render light.
- `components/ui/` is vendored shadcn-vue: leave it unedited apart from RTL fixes.

## Gotchas

- Wayfinder output is gitignored. After changing routes, run `php artisan wayfinder:generate --with-form`, otherwise `types:check` cannot see `.form`.
- Test data: `Bill::factory()->sharedBy($a, $b)` gives Shares that sum to the Bill total. Hand-made `BillShare` rows that do not sum make `transferPlan()` throw, so the Dashboard returns 500.
- Browser: http://qisma.test/ is always up; don't start `php artisan serve`. Log in as `admin@example.test` / `password` (DemoSeeder). Take screenshots with the Playwright MCP's `browser_run_code_unsafe` after logging in: `impeccable shot` can't log in, and AppArmor blocks its Chrome ("No usable sandbox"). `viewer@example.test` is the non-admin. Run `npm run build` after frontend changes unless Vite dev is running. After an Inertia visit, wait with `page.waitForURL(...)` or a prop-driven selector; `networkidle` returns before the page swaps.
- `components/ui/input/Input.vue` passes its value to the parent's `v-model` one tick late: react to `@update:model-value`, since a native `@change` on `<Input>` still sees the old value.
- New git worktree (parallel agents): run `scripts/worktree-setup.sh` from its root before any test or check.
- Format with `npm run check:fix` (Vite+) for the frontend and `vendor/bin/pint` for PHP.
- `assertInertia` needs the page in the Vite manifest, so run `npm run build` before testing a new page.
- Mechanical house rules (logical RTL classes, no float maths in `app/`, matching ar/en keys, escaped bidi isolates, doc references that resolve) are enforced by `tests/Unit/ConventionsTest.php`. Judgement rules are in `CODING_STANDARDS.md`.
