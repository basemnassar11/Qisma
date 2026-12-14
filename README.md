# Qisma · قِسمة

**A self-hosted, Arabic-first ledger for one family's shared expenses.**

Who paid the rent, who owes whom, and is everyone square yet? Qisma answers in the family's own words. Each Member is always one of:

- **له**: is owed money (Creditor)
- **مكسور عليه**: owes money (Debtor)
- **خالص**: all square (Settled)

Built with Laravel, Vue and one SQLite file. It runs on a small VPS, and your money data stays on it.

## Screenshots

<p align="center">
  <img src="docs/screenshots/balances.png" width="260" alt="Dashboard: each Member's Net Balance, marked له or مكسور عليه, and who should pay whom">
  <img src="docs/screenshots/bill-shares.png" width="260" alt="A 96.45 Bill split into five Shares that add up exactly">
  <img src="docs/screenshots/period-report.png" width="260" alt="The monthly Period report image, ready to share to WhatsApp">
</p>

## What it does

- **Bills**: record who paid for a household cost. Each Bill is split into **Shares**, one per Member who should carry part of it.
- **Split Rules and Split Modes**: every Member has a Split Rule, their default percentage of each Bill. A Bill can use the default (Default), split among some Members with their percentages rescaled to 100% (Subset), or use its own percentages (Custom).
- **Settlements**: record a repayment from one Member to another. The dashboard shows the Transfer Plan: the fewest Settlements that would bring everyone to خالص.
- **Net Balances**: what each Member is owed or owes, across every Bill and Settlement.
- **Periods**: a monthly report with totals, closing balances and the Transfer Plan. You can share it as an image (straight to the family WhatsApp group), copy it as text, or print it.
- **Members without a login**: children and grandparents still appear in every split. Admins send Invitations to the Members who do log in.
- **Sign-in**: passkeys, two-factor authentication and an installable PWA.
- **Backups**: a nightly copy of the SQLite database to any S3-compatible bucket.
- **Ledger Currency**: one currency for the whole ledger (EGP, SAR, AED, QAR, JOD, USD, EUR, GBP). Changing it relabels amounts and never converts them.
- **Languages**: Arabic and right-to-left first. English is also available.

Qisma serves **one family per install**. There is no multi-tenancy and no sign-up page.

## Why the math is exact

Family money arguments are about the last piaster, so Qisma never uses floats for money:

- Amounts are integer piasters, and percentages are integer basis points ([ADR 0001](docs/adr/0001-integer-piasters-and-basis-points.md)).
- Shares are frozen when a Bill is saved. Changing a Split Rule later doesn't rewrite history ([ADR 0002](docs/adr/0002-shares-frozen-at-save.md)).
- Rounding uses largest-remainder allocation, so Shares always add up exactly to the Bill total ([ADR 0003](docs/adr/0003-largest-remainder-allocation.md)).
- The whole ledger is in one Ledger Currency, so there are no exchange rates ([ADR 0004](docs/adr/0004-one-ledger-currency.md)).

The domain vocabulary is defined in [GLOSSARY.md](GLOSSARY.md).

## Self-host it

You need PHP 8.3+ (with the `pdo_sqlite` extension), Composer and Node.js.

```bash
git clone https://github.com/basemnassar11/Qisma.git
cd Qisma
composer run setup          # installs PHP and JS dependencies, creates .env and the SQLite database, migrates, builds assets
php artisan qisma:install   # creates the first admin and their Member
php artisan serve           # then open http://localhost:8000 and log in
```

The admin can then add the other Members, set the Split Rule and invite whoever should log in.

For a real server you'll also need environment settings, SQLite WAL mode, the scheduler cron, SMTP for invitations and password resets, and off-site backups. All of that is covered in **[docs/operations.md](docs/operations.md)**.

There is no support for this project and no CONTRIBUTING guide for now. It's shared as-is, for families who want to run it themselves and developers who want to read it.

## Built with Claude Code

Qisma was built in about two days with [Claude Code](https://claude.com/claude-code). Every feature started as a spec and a set of tickets, the domain was pinned down in a glossary and ADRs, and every change shipped through CI-gated releases. The agent setup is part of the repo:

- [CLAUDE.md](CLAUDE.md) and [AGENTS.md](AGENTS.md): the instructions agents follow in this repo.
- [docs/agents/](docs/agents/): the architecture map, issue tracker and domain conventions.
- [CODING_STANDARDS.md](CODING_STANDARDS.md): the judgement rules for code review.
- [skills-lock.json](skills-lock.json): the skills behind the workflow (grilling, spec, tickets, TDD, code review), installed from their upstream repos.

## License

[MIT](LICENSE) © 2026 Basem Nassar
