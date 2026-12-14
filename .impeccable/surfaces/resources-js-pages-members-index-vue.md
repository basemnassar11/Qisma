---
version: 1
slug: "resources-js-pages-members-index-vue"
primary_target: "resources/js/pages/members/Index.vue"
related_targets: ["resources/js/pages/members/SplitRules.vue","resources/js/components/MemberRow.vue"]
---

# Members surface

- Mode: Operate. Audience: the keeper (admins), occasional setup; non-admins read the roster only.
- Job: see who is in the split, at what default %, and who can log in; act on one Member without cluttering the list.
- Scope: members/Index.vue (roster + per-Member sheet + add dialog), members/SplitRules.vue (bulk share editor), MemberRow.vue. No backend changes.
- Decisions: add-member in a dialog; deactivation routes to the share editor (it means redistributing); non-admin rows are not tappable.

## Direction contract

THESIS: The family roster is a calm index; every Member's controls live on that Member's own sheet. Refuses the admin-table default of badges and icon buttons crowding every row.

OWN-WORLD: Family Ledger Book unchanged: white page, ink neutrals, one bordered divide-y Ruled List, IBM Plex Sans Arabic, first-letter avatars in muted discs, green/red only for money. The sheet is the one floating element and carries the shadow.

STORY: The keeper scans names, shares and one access line, taps a Member, and in their sheet invites, copies the link, grants admin, or deletes. Shares are rebalanced in one editor whose neutral running total says how far from 100.00% they are.

FIRST VIEWPORT: Title with "N members · total 100.00%", the roster rows (avatar, name, access line, ltr %, chevron), then Add member (primary) and Edit shares (outline). Tapping a row opens a bottom sheet on phones, a side sheet from sm up.

FORM: Member page as sheet, dealt lead, list position 6; seed:f84036491d496f71.

FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"
