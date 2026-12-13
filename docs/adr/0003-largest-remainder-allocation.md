# Shares are allocated with the largest-remainder method

A Bill total rarely divides evenly, so each participant first gets the floor of their exact Share, and the leftover piasters go one at a time in descending order of fractional remainder. Ties go to the higher basis points first, then to the lower member id, so the same input always gives the same output. Every Share ends within 1 piaster of its exact value and the Shares always sum to the Bill total exactly. The same method rescales Subset percentages to 10000 basis points.

## Considered Options

- **Round each Share and give the difference to the payer or the largest Member**: rejected; it systematically biases one Member and can shift a Share by more than 1 piaster.
- **Round half-up on every Share**: rejected; the Shares may not sum to the total.
