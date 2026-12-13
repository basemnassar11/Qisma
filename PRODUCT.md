# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

One family. A **keeper** (one or two adults, usually admins) enters most **Bills** and **Settlements** and closes each **Period**. The other **Members** mostly look: their **Net Balance**, a Bill they were charged for, and the monthly report someone shares to the family WhatsApp group. Some **Members** (children, grandparents) have no login at all, but they still appear in every split and balance.

## Product Purpose

Qisma (قِسمة) records who paid for household costs and who repaid whom, and always knows what each Member owes or is owed. It works when nobody in the family argues about the numbers, and when anyone can see at a glance whether they are له (Creditor), مكسور عليه (Debtor) or خالص (Settled).

## Positioning

- **Private and self-hosted:** the family's money data lives on its own server (one VPS, one SQLite file), not with a third-party service.
- **Arabic-first:** built in Arabic with the family's own terms (له / مكسور عليه / خالص). English exists but it is the second language, not the original.
- **Exact, auditable math:** amounts are integer piasters and percentages are basis points. Shares are frozen when a Bill is saved, rounding uses largest-remainder allocation, and an audit log records changes (ADRs 0001–0003). Balances can be shown to be right.
- **Family split rules:** each Member has a default percentage (Split Rule), and a Bill can override it per Bill: Default, Subset or Custom (Split Mode).

## Operating Context

- Phones and laptops both. Quick checks and some entry happen on phones (installed PWA, RTL, `lang=ar`). Longer bookkeeping, such as month close and reports, happens on a laptop.
- The monthly **Period** report is rendered as an image and shared to WhatsApp (`reports/Show.vue`, `navigator.share` with a download fallback).
- Receipts are attached to Bills and stored on local disk.
- Access: email and password with optional 2FA and passkeys. New users join by single-use Invitation.

## Capabilities and Constraints

- Core objects: Members, Users, Invitations, Bills (Shares, receipt), Settlements, Split Rules, Periods, Transfer Plan, Ledger Currency, Audit Log. Terminology is fixed in `GLOSSARY.md`; UI copy must use those terms and avoid the listed synonyms.
- Roles: admins, or a Bill's creator, may change or remove that Bill. Other users read.
- One Ledger Currency for everything. Changing it renames the currency on all amounts and never converts them (ADR 0004).
- Locales: `ar` (default, RTL) and `en` (LTR). Every surface must work in both directions.
- Stack: Laravel + Inertia v3 + Vue 3 + Tailwind v4, reka-ui/shadcn-vue components, Lucide icons, IBM Plex Sans Arabic. PWA with an offline page and service worker.
- Single family per deployment. Multi-tenancy is not planned.

## Brand Commitments

- Name: قِسمة / Qisma.
- Logo and icon suite: "Split Coin Q-Arc" (`public/favicon.svg`, `public/icons/`).
- PWA theme color `#0f766e`.
- Voice: plain, familial Arabic. It reads like a relative keeping the household book, not like a bank.

## Evidence on Hand

- Demo data from `DemoSeeder` for browser checks.
- No testimonials, user counts or external claims exist, and none may be invented.

## Product Principles

1. **The numbers are never in doubt.** Show amounts exactly, explain where every Share came from, and never hide rounding.
2. **Arabic first, both directions always.** Design in RTL Arabic first, then confirm it in LTR English.
3. **Fast for the keeper, effortless for the viewers.** Entry flows serve the one person doing the bookkeeping. Read views serve everyone else at a glance.
4. **Built for the whole family.** Older relatives and low-end phones are real users, so screens need plain words, generous text, forgiving flows and light pages.
5. **Private by default.** Nothing leaves the family's server unless a member chooses to share it.

## Accessibility & Inclusion

- WCAG 2.2 AA as the baseline.
- Older, less tech-comfortable relatives: readable text sizes, large tap targets, plain wording, undo or confirm before destructive actions.
- Low-end Android phones and patchy connections: keep payloads light, keep the offline page useful, and avoid heavy effects.
