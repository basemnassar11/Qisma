---
name: Qisma
description: A family's shared-expense ledger, kept like a quiet household account book.
colors:
  ink: "oklch(0.145 0 0)"
  ink-strong: "oklch(0.205 0 0)"
  paper: "oklch(1 0 0)"
  paper-tint: "oklch(0.97 0 0)"
  pencil: "oklch(0.556 0 0)"
  rule-line: "oklch(0.922 0 0)"
  focus-ring: "oklch(0.205 0 0)"
  destructive: "oklch(0.577 0.245 27.325)"
  creditor-green: "oklch(0.527 0.154 150.069)"
  creditor-green-wash: "oklch(0.962 0.044 156.743)"
  creditor-green-deep: "oklch(0.448 0.119 151.328)"
  debtor-red: "oklch(0.505 0.213 27.518)"
  debtor-red-wash: "oklch(0.936 0.032 17.717)"
  debtor-red-deep: "oklch(0.444 0.177 26.899)"
  brand-teal: "#0f766e"
typography:
  display:
    fontFamily: "IBM Plex Sans Arabic, ui-sans-serif, system-ui, sans-serif"
    fontSize: "2.25rem"
    fontWeight: 600
    lineHeight: 1.1
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "IBM Plex Sans Arabic, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.33
  title:
    fontFamily: "IBM Plex Sans Arabic, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 600
    lineHeight: 1.5
  body:
    fontFamily: "IBM Plex Sans Arabic, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.875rem"
    fontWeight: 400
    lineHeight: 1.43
  label:
    fontFamily: "IBM Plex Sans Arabic, ui-sans-serif, system-ui, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 500
    lineHeight: 1.33
rounded:
  sm: "6px"
  md: "8px"
  lg: "10px"
  xl: "12px"
  full: "9999px"
spacing:
  page-x: "16px"
  page-y: "24px"
  section-gap: "24px"
  row-x: "16px"
  row-y: "12px"
  card-pad: "20px"
components:
  button-primary:
    backgroundColor: "{colors.ink-strong}"
    textColor: "{colors.paper}"
    typography: "{typography.body}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "36px"
  button-outline:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "8px 16px"
    height: "36px"
  button-outline-hover:
    backgroundColor: "{colors.paper-tint}"
  button-fab:
    backgroundColor: "{colors.ink-strong}"
    textColor: "{colors.paper}"
    rounded: "{rounded.full}"
    size: "56px"
  input:
    backgroundColor: "{colors.paper}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "4px 12px"
    height: "36px"
  ledger-list:
    backgroundColor: "{colors.paper}"
    rounded: "{rounded.xl}"
    padding: "12px 16px"
  balance-card:
    backgroundColor: "{colors.paper}"
    rounded: "{rounded.xl}"
    padding: "20px"
  badge-creditor:
    backgroundColor: "{colors.creditor-green-wash}"
    textColor: "{colors.creditor-green-deep}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "2px 8px"
  badge-debtor:
    backgroundColor: "{colors.debtor-red-wash}"
    textColor: "{colors.debtor-red-deep}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "2px 8px"
  badge-settled:
    backgroundColor: "{colors.paper-tint}"
    textColor: "{colors.pencil}"
    typography: "{typography.label}"
    rounded: "{rounded.full}"
    padding: "2px 8px"
  tab-bar-item:
    textColor: "{colors.pencil}"
    typography: "{typography.label}"
    padding: "8px 4px"
  tab-bar-item-active:
    textColor: "{colors.ink}"
---

# Design System: Qisma

## Overview

**Creative North Star: "The Family Ledger Book"**

Qisma looks like the account book one relative keeps for the whole household. Pages are white, figures are in dark ink, and lists are separated by fine ruled lines. Nothing on the page competes with the numbers. The interface is almost entirely grayscale, so the two colors it does use, له green and عليه red, always carry meaning: they show who is owed and who owes. A reader should be able to scan down a column of names and see the family's position before reading a single figure.

The system is built on shadcn-vue with Tailwind v4, using the neutral base theme largely unchanged. That restraint is part of the ledger: no ornaments, no gradients, no decorative illustration. Pages are a single centred column, the same on phone and laptop, with a bottom tab bar on phones and a sidebar from `md` up. Arabic and right-to-left are the default; layout uses logical properties (`start`/`end`) so English mirrors cleanly.

The brand teal (`#0f766e`) lives only on the logo mark, favicon, app icons, PWA theme colour, the cover band of the sign-in screens (`AuthSimpleLayout`), and the cover band of the exported Report Card. The UI itself stays in ink and paper.

**Key Characteristics:**
- Grayscale ink-on-paper surfaces; colour is reserved for balance status and destructive actions.
- Flat, bordered containers with fine ruled dividers between rows.
- One centred reading column (max 42rem) on every screen size.
- Amounts always rendered left-to-right inside RTL text.
- Light and dark themes, with `.light` pinning exported report cards to paper.

## Colors

Ink and paper, plus two status colours that mean money.

### Primary
- **Ink Strong** (`oklch(0.205 0 0)`): primary buttons, the add-Bill FAB, selection highlight. In dark mode it inverts to near-white (`oklch(0.985 0 0)`).

### Status
- **Creditor Green** (له, `oklch(0.527 0.154 150.069)`): text of a positive Net Balance. Badge uses **Creditor Green Wash** background with **Creditor Green Deep** text.
- **Debtor Red** (عليه / مكسور عليه, `oklch(0.505 0.213 27.518)`): text of a negative Net Balance. Badge uses **Debtor Red Wash** with **Debtor Red Deep**.
- **Settled Gray** (خالص): uses **Paper Tint** and **Pencil**, no hue. Settled is the calm, neutral state.
- **Status Wash** (Balance Card only): a region that *is* one Member's status takes the status hue as its surface: Creditor `green-50` with `green-200` rules and `green-800` secondary text, Debtor the same steps in red, Settled stays plain Paper. Dark mode uses the 950 step at 50% over Ink. Comes from `balanceStatus().surface`, `.rule` and `.muted`.
- **Destructive** (`oklch(0.577 0.245 27.325)`): delete actions and validation errors only.

### Neutral
- **Ink** (`oklch(0.145 0 0)`): body text and headings; dark-mode page background.
- **Paper** (`oklch(1 0 0)`): page, card and popover background.
- **Paper Tint** (`oklch(0.97 0 0)`): secondary, muted and hover fills.
- **Pencil** (`oklch(0.556 0 0)`): secondary text such as dates, payer lines and empty states.
- **Rule Line** (`oklch(0.922 0 0)`): every border, divider and input outline.

### Brand
- **Brand Teal** (`#0f766e`): logo mark, favicon, app icons, `theme_color`, the auth cover band and the Report Card cover band only.
- **Cover ramp** (on cover bands only): Teal Deep `#115e59` for the language switcher track, Teal Tint `#ccfbf1` for secondary text and focus rings on teal (4.9:1), white for the mark, wordmark and the selected chip (5.5:1).

### Named Rules

**The Colour Means Money Rule.** Green and red appear only to show a Member's balance status (له, عليه); red additionally marks destructive actions. A green or red element that isn't a balance or a delete is a bug.

**The Single Source Rule.** Balance colours come from `balanceStatus()` in `resources/js/lib/balanceStatus.ts`. Never hand-write `text-green-*` or `text-red-*` for a balance.

**The Teal Stays on the Cover Rule.** Brand teal marks the book's cover (icon, splash, theme colour, the full-bleed band atop every sign-in screen, which continues the theme-colour status bar, and the band atop the exported Report Card, which marks it as Qisma's once it leaves the app), not its pages.

## Typography

**Font:** IBM Plex Sans Arabic (self-hosted via Fontsource, Arabic and Latin subsets, weights 400/500/600), falling back to `ui-sans-serif, system-ui`. One family for both scripts, so Arabic and Latin figures share a baseline and weight.

### Hierarchy
- **Display** (600, 2.25rem, tight tracking): the user's own Net Balance on the dashboard. Only one per screen.
- **Headline** (700, 1.5rem): page-level headings.
- **Title** (600, 1rem): section headings such as Closing Balances, Transfer Plan, Recent Bills.
- **Body** (400, 0.875rem): almost everything: list rows, descriptions, buttons (500).
- **Label** (500, 0.75rem): badges, tab bar labels, inactive markers.

Row primary text (names, Bill titles) is Body at weight 500; amounts at the row end are 600.

Inputs use 1rem on phones and drop to 0.875rem from `md` up, which stops iOS from zooming on focus.

**The LTR Figures Rule.** Every date and percentage is wrapped in `dir="ltr"`, even inside Arabic text, so the minus sign and digits read correctly. Money is the exception: `money()` isolates the number itself so Arabic reads number then label ("100.00 د.أ"), and it must never sit inside a `dir="ltr"` wrapper.

## Layout

- **Column:** `max-w-2xl` (42rem), centred, `px-4` (16px) and `py-6` (24px). The same column on phone and desktop.
- **Section rhythm:** 24px between sections; 8px between a section heading and its list.
- **Rows:** 16px inline, 12px block padding; name at the start, amount and badge at the end, `justify-between`.
- **Navigation:** below `md` (768px), a fixed bottom tab bar of five items with `safe-area-inset-bottom` padding; at `md` and above, a collapsible sidebar.
- **Floating action:** the add-Bill FAB sits fixed at `end-4`, 80px from the bottom on phones (clearing the tab bar) and 24px from `md` up. Pages pad 112px at the bottom so nothing hides behind it.
- **Direction:** layout uses logical utilities (`start`, `end`, `ms`, `me`) throughout. The document's `dir` follows the locale.

## Elevation & Depth

Flat. Depth comes from 1px Rule Line borders and tonal fills, not shadows. Cards and lists have a border and no shadow.

**Shadow Vocabulary:**
- `shadow-xs` (`0 1px 2px 0 rgb(0 0 0 / 0.05)`): outline buttons and inputs, barely there.
- `shadow-lg` (`0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1)`): only on floating things: the FAB, dialogs, dropdowns, sheets.

**The Nothing Floats But Tools Rule.** A shadow means the element floats above the page (an action button or an overlay). Content never casts one.

## Shapes

Gently rounded, from one base radius of 0.625rem (10px): `sm` 6px, `md` 8px, `lg` 10px.
- Cards and ruled lists: 12px (`rounded-xl`).
- Buttons and inputs: 8px (`rounded-md`).
- Badges and the FAB: fully round pills and circles.

Lists are one rounded, bordered container with `divide-y` rules between rows, never separate cards per row.

## Components

### Ruled List (signature)
*The ledger page.* One bordered container (12px radius) with 1px Rule Line dividers. Each row: primary text (500) at the start, with an optional Pencil sub-line for date and payer, and the amount (600, LTR) at the end. Linked rows make the whole row the link target. Used for Members, Transfer Plan, Recent Bills, Bills and Settlements.

### Balance Card (signature)
*Your page in the book.* A bordered 12px card with 20px padding: a Pencil label, then the Net Balance in Display, coloured by status, then a status badge. The card wears the Status Wash. Below them, the user's own Transfer Plan lines are ruled inside the card (full-bleed `divide-y` rows, "تدفع لـ …" / "… يدفع لك" with the amount beneath in its debit/credit colour and an Outline "Record transfer"). The plan section after the card then lists only everyone else's lines. If the user has no linked Member, it shows a Pencil sentence instead of a figure.

### Status Badge
Pill (full radius, 2px × 8px, Label). Three variants (creditor, debtor, settled) from `balanceStatus()`. The badge always has text (له / عليه / خالص), so status never depends on colour alone.

### Buttons
*Quiet until pressed.* 8px radius, 36px tall (`sm` 32px, `lg` 40px), Body 500.
- **Primary:** Ink Strong fill, Paper text, 90% fill on hover.
- **Outline:** Paper fill, Rule Line border, `shadow-xs`, Paper Tint on hover. Used for in-row actions such as "Record transfer".
- **Destructive:** Destructive fill, white text.
- **Ghost / Link:** no fill; ghost tints on hover, link underlines.
- **Focus:** border turns to the ring colour, plus a 3px ring at 50% opacity. The ring is Ink Strong (light) and `oklch(0.87 0 0)` (dark), so it clears 3:1 against the page at that opacity.
- **Disabled:** 50% opacity, no pointer events.

### FAB
56px circle, Ink Strong, Plus icon at 24px, `shadow-lg`. It is the one add-Bill entry point on the dashboard.

### Inputs
36px tall, 8px radius, Rule Line border, transparent fill (`input/30` in dark mode), `shadow-xs`. They share the button focus ring. Invalid fields get a Destructive border and ring, with `InputError` text below.

### Bottom Tab Bar
Fixed to the bottom, Paper background, top Rule Line, five equal columns. Each item is a 20px icon above a Label. Active items are Ink at 500 with `aria-current="page"`; inactive items are Pencil.

### Closing Balances
*The month's tally.* A Ruled List whose first row is a totals strip: a `bg-muted/40` header of three figures (bills, settled, unsettled; Label-size Pencil caption over a 600 amount) that sit in one row and wrap whole, never breaking a figure, when an amount is too wide heading one bordered `divide-y` container. Below it, one row per Member: name (500) over a Pencil Label line of paid · share · default %, and at the end the balance in 1.125rem 600, coloured by `balanceStatus()`, above a Status Badge. Inactive Members' names are Pencil. The same component is used on the Reports page and inside the Report Card.

### Month Stepper
*One month control.* A ghost icon button (chevron, mirrored in RTL), a native `type="month"` Input (`dir="ltr"`, 10rem wide from `sm`, fills the row on phones), and the next chevron. It is the only month picker, shared by Bills, Settlements and Reports.

### Report Card
A 440px-wide image (phone width), rendered at 3x so WhatsApp shows it near true size, pinned to light with `.light`. It opens on a full-bleed Brand Teal cover band: the white logo mark and wordmark (قِسمة, 1.25rem 600) at the start, and at the end a Teal Tint Label caption (the report title) over the month name in white (1.25rem, 600). Two Title sections follow, Closing Balances and Transfer Plan, reusing the page's own components with no size variant. It is shared to WhatsApp as a PNG.

## Do's and Don'ts

### Do:
- **Do** get every balance colour and label from `balanceStatus()`.
- **Do** wrap every amount and date in `dir="ltr"`.
- **Do** use one bordered, `divide-y` Ruled List for any list of records, with 16px × 12px rows.
- **Do** keep pages in the centred `max-w-2xl` column with `px-4 py-6`.
- **Do** use logical spacing and position utilities (`start`/`end`, `ms`/`me`) so RTL and LTR both work.
- **Do** pin exported or printed surfaces to `.light`.
- **Do** keep the 3px ring focus style on every interactive element.

### Don't:
- **Don't** use green or red for anything other than balance status (and red for destructive actions).
- **Don't** put brand teal (`#0f766e`) in UI chrome; it belongs to the icon, theme colour, the auth cover band and the Report Card cover band.
- **Don't** add shadows to cards, lists or other content; shadows are for the FAB and overlays.
- **Don't** use `font-bold` on new text: weight 700 isn't loaded, so the browser fakes it. Use 600 (`font-semibold`).
- **Don't** split a list into separate cards per row.
- **Don't** use `left`/`right`, `ml`/`mr` or `pl`/`pr` for layout that should mirror.
