# Qisma

Qisma (قِسمة) is a shared-expense ledger for one family. It records who paid for household costs and who repaid whom, and always knows what each person owes or is owed.

## Language

### People

**Member**:
A person in the family who pays or owes, whether or not they can sign in.
_Avoid_: Person, participant, payer, family member

**User**:
A person with a login to the app, linked to at most one **Member**. A **Member** such as a child or grandparent may have no **User**.
_Avoid_: Account, profile

**Invitation**:
A single-use, expiring link that lets one **Member** become a **User**.
_Avoid_: Invite link, signup link

### Money

**Ledger Currency**:
The single currency that every amount in the family's ledger is recorded in. Changing it renames the currency of all past amounts; it never converts them.
_Avoid_: App currency, default currency

### Splitting costs

**Bill**:
A cost paid by one **Member** on behalf of the family, divided among its participants as **Shares**.
_Avoid_: Expense, invoice, receipt, payment

**Share**:
The exact amount of a **Bill** that one **Member** owes. It is fixed when the **Bill** is saved, and the **Shares** of a **Bill** always add up to its total. Editing the **Bill** keeps each participant's percentage unless its **Split Mode** or its participants change; only then are the current **Split Rules** read again.
_Avoid_: Portion, cut, part

**Split Rule**:
A **Member**'s default percentage of family costs. The active **Members**' **Split Rules** always total 100%.
_Avoid_: Ratio, default percentage, weight

**Split Mode**:
How a **Bill** is divided: **Default** uses every active **Member**'s **Split Rule**; **Subset** uses only chosen **Members**, their **Split Rules** rescaled to 100%; **Custom** uses percentages entered for that **Bill**.
_Avoid_: Split type, division method

### Balances and repayment

**Settlement**:
A direct repayment from one **Member** to another, recorded outside the **Bills**.
_Avoid_: Payment, repayment, transfer

**Net Balance**:
What a **Member** is owed or owes overall: **Bills** they paid plus **Settlements** they sent, minus their **Shares** and **Settlements** they received. It covers all time; a **Period** is only a view of it.
_Avoid_: Balance, total, debt

**Creditor** (له):
A **Member** with a positive **Net Balance**: the family owes them.
_Avoid_: Lender, owed

**Debtor** (مكسور عليه):
A **Member** with a negative **Net Balance**: they owe the family.
_Avoid_: Borrower, owing

**Settled** (خالص):
A **Member** whose **Net Balance** is exactly zero.
_Avoid_: Even, paid up, cleared

**Transfer Plan**:
The fewest suggested **Settlements** that would bring every **Net Balance** to zero.
_Avoid_: Payoff plan, suggested payments

### Reporting

**Period**:
An inclusive span of whole days, from a start date to an end date, used to report **Bills**, **Settlements** and the **Net Balances** as they stand on its last day. It is picked as a calendar month, a calendar year, or a custom range; a calendar month is the default.
_Avoid_: Date range, window, statement, cycle
