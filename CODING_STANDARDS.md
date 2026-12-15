# Coding standards

Judgement calls for review. Mechanical rules are enforced by `tests/Unit/ConventionsTest.php`, Pint, phpstan and `vp check`, so they are not repeated here. Where each concern lives is in `docs/agents/architecture.md`.

## One home per concern

Each of these has exactly one implementation. A second copy is a finding, even when it is small or local:

- Converting a decimal string to an integer (or back): `Hundredths` in PHP, `lib/hundredths.ts` in the frontend.
- The 100% total: `Ledger::FULL_BPS` / `FULL_BPS`. A literal `10000` is a finding.
- Splitting money into Shares: `Ledger::allocate()`. Shares are always derived from the basis points the Bill stores.
- Showing a number: `money()` and `percent()` from `useI18n()`.
- Writing a Bill: `SaveBill`.
- Filtering by Period (`?from=&to=`, legacy `?month=`): `PeriodFilterRequest::period()`.
- The row shape for a Bill or Settlement: `toRow()`.

## Money stays integer

Piasters and basis points are integers from the request to the database to the screen. Any `/ 100`, float cast or `toFixed` on money outside the two `hundredths` helpers is a finding.

## Glossary names

Classes, components, props and routes use the terms in `GLOSSARY.md` (Member, Bill, Share, Settlement, Net Balance, Transfer Plan, Period). Synonyms (user for Member, debt for Net Balance, month for Period) are findings in new names.

## Both languages, both directions

Every user-facing string goes through `t()`, with the key added to both the Arabic and English file. Layout must work in both RTL and LTR. Where a direction really matters (an icon arrow, a sidebar side), derive it from `dir`; never hardcode it.

## Migrations before the first deploy

Nothing is deployed yet. Change schema and seed values by editing the existing migration; a new migration for such a change is a finding. Once a deployed database exists, add new migrations instead, and delete this section.
