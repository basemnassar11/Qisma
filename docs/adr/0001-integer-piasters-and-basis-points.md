# Money is integer piasters and percentages are integer basis points

Every amount is stored and computed as an integer number of hundredths of the Ledger Currency (piasters for EGP; see ADR 0004), and every percentage as an integer number of basis points (50.00% = 5000). SQLite has no exact decimal type, and floats cannot guarantee that Shares sum to the Bill total. With integers, "Shares sum to total" and "active default percentages sum to 10000" are exact comparisons that can be enforced in CHECK constraints and tests. Formatting happens only at the edges: the server sends integers and the client formats them.

## Considered Options

- **Decimal or float columns**: rejected; SQLite stores them as floating point, so sums drift and equality checks are unreliable.
- **Decimal strings in the database**: rejected; arithmetic and aggregation would need custom code everywhere.
