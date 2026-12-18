# Part 2: behaviour-level testing (Mostafa Eissa)

You can explain what the requirements mean, how test values were chosen, and how the system and acceptance tests
use the shop like a person.

## Your files

| Topic | Files |
|---|---|
| Requirements, architecture | `docs/01-requirements.md` |
| Requirements review | `docs/03-static-testing.md` section A |
| EP, BVA, decision table, states | `docs/04-test-design.md` sections A to D |
| System tests | `tests/system/`, `tests/support/pages.py`, `tests/support/shop.py` |
| ATDD and BDD | `tests/acceptance/` |
| Traceability | `tests/cases.csv`, `tools/traceability.py`, `docs/05-traceability.md` |

## How it works

1. **Equivalence partitioning** splits an input into groups that should behave the same and tests one value of each.
2. **Boundary values** test the edges, where mistakes are common: 0, 1, 2 and 9, 10, 11 for a stock of 10.
3. **Decision table.** Three yes/no conditions give 2³ = 8 rules. Only one gives a discount.
4. **State transition.** Five changes are permitted. Every other pair must be refused.
5. **System tests** come in two kinds. `test_business_rules.py` sends the page's requests directly, so many values run fast.
   `test_shop_in_browser.py` drives Firefox. `pages.py` holds the clicks, so the tests read like a story.
6. **BDD.** The `.feature` files are plain English. `test_acceptance.py` connects each sentence to code.
   AT-01 to AT-04 were written before the fix (ATDD): AT-02 and AT-04 failed first and pass now.

## Review it yourself

1. Run `./vv up`, then `./vv system` while watching http://localhost:7900 (password `secret`).
2. Open the shop and enter 0, then abc, as the quantity of the iPhone. Compare with TC-BV-01 and TC-EP-05.
3. Read `evidence/tdd/0-atdd-before-implementation.txt`, then `6-atdd-after-implementation.txt`.
4. Add one scenario to `buying.feature` using sentences that exist already, and run `./vv acceptance`.

## Questions you should be able to answer

- Why one value per partition? *All values in a partition should be handled the same way, so more add cost, not information.*
- Why does a test for an open defect not stop the run? *It is marked `xfail(strict)`. It states the requirement, names the
  defect, and fails as soon as the defect is gone.*
- What is the difference between system and acceptance tests here? *System tests check complete behaviour in detail;
  acceptance tests check business needs in words a shop manager understands.*
- Why does each test reset the database? *So that no test depends on what another one left behind.*
