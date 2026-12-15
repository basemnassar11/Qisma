# Shares are frozen when a Bill is saved

Each Bill stores its own Shares (member, percentage, amount) at save time, and they are recomputed only when that Bill itself is edited. Changing a Member's default percentage, or deactivating a Member, never rewrites past Bills. Deriving Shares from current Split Rules on read would silently change old balances and previously shared statements, which a ledger the family relies on for money cannot allow.

Editing a Bill follows the same rule: an edit keeps each participant's stored percentage, including for Members who have since become inactive. A changed amount is reallocated with those percentages (largest-remainder, ADR 0003). The current Split Rules are read again only when the Split Mode or the participants change. Custom Bills already post their own percentages.

## Considered Options

- **Compute Shares from current Split Rules at read time**: rejected; any Split Rule change would retroactively alter every past balance and report.
- **Version the Split Rules and look up the one in effect on the Bill date**: rejected; more machinery than needed, and it still could not represent Subset or Custom Bills.
