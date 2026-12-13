# One Ledger Currency, relabelled and never converted

The whole ledger is in one currency, the Ledger Currency, chosen by an admin from a fixed list (EGP, SAR, AED, QAR, JOD, USD, EUR, GBP) and stored in a one-row settings table. Amounts carry no currency of their own. Changing the Ledger Currency only changes the label shown next to every amount, past amounts included: nothing is converted, because a family switches currency when it moves, and the old numbers mean what they meant. Every listed currency is handled with two decimals, so ADR 0001's integer hundredths stay valid as they are; for JOD, whose minor unit is the fils (0.001), amounts go in steps of 0.01 (one qirsh), which household bills do not need finer than.

## Considered Options

- **A currency per Bill and Settlement**: rejected; Net Balances and the Transfer Plan would need either one balance per currency or exchange rates, which is a different product.
- **Convert stored amounts when the currency changes**: rejected; it needs a rate the app does not have, and it would rewrite a ledger the family relies on.
- **Any ISO 4217 code with its own number of decimals**: rejected; three-decimal currencies (KWD, BHD, OMR, JOD) and zero-decimal ones would need a minor-unit size per currency through `Hundredths`, validation and display, for no household benefit.
- **An `.env` value instead of a settings row**: rejected; admins change it from the app, not the server.
