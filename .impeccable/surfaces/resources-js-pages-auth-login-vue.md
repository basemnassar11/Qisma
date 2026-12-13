---
version: 1
slug: 'resources-js-pages-auth-login-vue'
primary_target: 'resources/js/pages/auth/Login.vue'
related_targets:
    [
        'resources/js/pages/auth/ForgotPassword.vue',
        'resources/js/layouts/auth/AuthSimpleLayout.vue',
    ]
---

# Auth cover (Login, Forgot Password, shared AuthSimpleLayout)

- Mode: Operate. Audience: the keeper (laptop + PWA) and occasional Members arriving from a WhatsApp link or Invitation.
- Job: get in fast; feel it is the family's own book, not a bank portal.
- Scope: AuthSimpleLayout (cover for every auth screen), Login.vue, ForgotPassword.vue, PasskeyVerify placement prop, lang/account copy. Fortify logic untouched.
- Constraints: ar RTL default + en LTR; dark mode; no shadows; green only for balances; invitation-only (no sign-up link).
- Open decisions resolved by builder: copy drafted in family voice (user to review); teal accent = full-bleed band behind the mark.

## Direction contract

THESIS: The sign-in screen is the ledger book's cover: a full-bleed teal band carrying the Split Coin mark and the قِسمة wordmark, and a plain ruled page beneath it. Refuses the starter-kit centred-logo-plus-generic-heading login.

OWN-WORLD: Brand teal #0f766e only on the cover band, which continues the PWA theme-colour status bar. White mark and wordmark on teal. Below: the app's neutral tokens, Plex Sans Arabic 600 heading, existing Input/Button, 3px focus ring, bordered neutral notices, no shadows.

STORY: The visitor recognises their family's book, reads "Welcome back, see what you're owed and what you owe", logs in by email (passkey as a quiet alternative), or asks for a reset link and gets a calm confirmation that leads back.

FIRST VIEWPORT: Band ~180px mobile / ~220px desktop with mark (48px) + wordmark + tagline centred, language switcher at band's top end. Under it, max-w-sm column, start-aligned 1.5rem heading + subline, then email, password (forgot inline), remember, full-width primary submit, divider "or", outline passkey button, invitation note.

FORM: Cover band over single ruled column; position 1 of 1; seed: none (pinned) "Shared auth layout", "Email form leads, passkey secondary", "Feels generic, not Qisma".

FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
