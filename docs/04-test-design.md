# 4. Test design

Black-box tables were derived from the requirements in [01](01-requirements.md).
Results of each case are in [05-traceability.md](05-traceability.md).

## A. Equivalence partitioning

### Input 1: cart quantity (BR-01). Product: iPhone, stock 10

| Partition | Class | Chosen value | Expected | Case |
|---|---|---|---|---|
| EP-Q1 | Valid: whole number 1 to 10 | 5 | Added, cart shows 5 | TC-EP-01 |
| EP-Q2 | Invalid: below 1 | -3 | Refused with an error | TC-EP-02 |
| EP-Q3 | Invalid: above stock | 50 | Refused with an error | TC-EP-03 |
| EP-Q4 | Invalid: decimal | 2.7 | Refused with an error | TC-EP-04 |
| EP-Q5 | Invalid: text | abc | Refused with an error | TC-EP-05 |
| EP-Q6 | Invalid: empty | (empty) | Refused with an error | TC-EP-06 |

### Input 2: coupon code (FR-05, BR-02). Cart subtotal 200

| Partition | Class | Chosen value | Expected | Case |
|---|---|---|---|---|
| EP-C1 | Valid percentage coupon | SAVE10 | Accepted, discount 20 | TC-EP-07 |
| EP-C2 | Valid fixed coupon | FIXED20 | Accepted, discount 20 | TC-EP-08 |
| EP-C3 | Invalid: unknown code | NOPE | Refused | TC-EP-09 |
| EP-C4 | Invalid: disabled | DISABLED | Refused | TC-EP-10 |
| EP-C5 | Invalid: expired | EXPIRED | Refused | TC-EP-11 |
| EP-C6 | Invalid: not started | FUTURE | Refused | TC-EP-12 |
| EP-C7 | Invalid: empty | (empty) | Refused | TC-EP-13 |

Why these inputs: quantity controls stock, and coupons control money. They are risks R-01, R-03 and R-05.
One value per partition is enough, because every value in a partition should be treated the same way.

## B. Boundary value analysis

Two values beside each limit and the limit itself.

### Input 1: cart quantity, limits 1 and 10 (BR-01)

| Value | Position | Expected | Case |
|---|---|---|---|
| 0 | below minimum | Refused | TC-BV-01 |
| 1 | minimum | Accepted | TC-BV-02 |
| 2 | above minimum | Accepted | TC-BV-03 |
| 9 | below maximum | Accepted | TC-BV-04 |
| 10 | maximum | Accepted | TC-BV-05 |
| 11 | above maximum | Refused | TC-BV-06 |

### Input 2: password length, limits 6 and 40 (FR-03)

| Length | Expected | Case |
|---|---|---|
| 5 | Refused | TC-BV-07 |
| 6 | Accepted | TC-BV-08 |
| 40 | Accepted | TC-BV-09 |
| 41 | Refused | TC-BV-10 |

### Input 3: coupon minimum 100.00 and validity dates (BR-02)

| Value | Expected | Case |
|---|---|---|
| subtotal 99.99 / 100.00 / 100.01 | Refused / Accepted / Accepted | TC-BV-11, 12, 13 |
| start date tomorrow / today | Refused / Accepted | TC-BV-14, 15 |
| end date today / yesterday | Accepted / Refused | TC-BV-16, 17 |

## C. Decision table: coupon (BR-02)

| | R1 | R2 | R3 | R4 | R5 | R6 | R7 | R8 |
|---|---|---|---|---|---|---|---|---|
| Coupon is enabled | Y | Y | Y | Y | N | N | N | N |
| Today is within its dates | Y | Y | N | N | Y | Y | N | N |
| Subtotal ≥ minimum | Y | N | Y | N | Y | N | Y | N |
| **Discount applied** | **Yes** | No | No | No | No | No | No | No |
| Case | TC-DT-01 | 02 | 03 | 04 | 05 | 06 | 07 | 08 |

All eight rules are feasible and all are tested, without merging. The component test gives the coupon
class a fake database, so a disabled coupon appears as "not found" there. TC-EP-10 covers the real
"disabled" check against the database.

## D. State transition: order (BR-03)

```mermaid
stateDiagram-v2
    [*] --> Pending: customer confirms
    Pending --> Processing
    Processing --> Shipped
    Shipped --> Complete
    Pending --> Canceled
    Complete --> [*]
    Canceled --> [*]
```

Rows are the current state, columns the requested state. **T** = permitted, S = same state (only a note), – = refused.

| From \ To | Pending | Processing | Shipped | Complete | Canceled |
|---|---|---|---|---|---|
| (new order) | **T** | – | – | – | – |
| Pending | S | **T** | – | – | **T** |
| Processing | – | S | **T** | – | – |
| Shipped | – | – | S | **T** | – |
| Complete | – | – | – | S | – |
| Canceled | – | – | – | – | S |

Every cell is tested at component level (TC-ST-C). The five valid transitions, and one refused
transition from each state, are tested on the running system (TC-ST-01 to TC-ST-10).

## E. White-box testing

Functions: `getCoupon()` in `catalog/model/marketing/coupon.php`, which decides if a coupon is eligible,
and `getTotal()` in `extension/opencart/catalog/model/total/coupon.php`, which calculates the discount.
Both decide money and have many branches. Measured with Xdebug. Run `./vv coverage` to repeat.

| Function | Measure | Initial: black-box tests only | Final: with added tests |
|---|---|---|---|
| `getCoupon()` | Statements | 17/34 = 50.0% | 34/34 = 100% |
| | Branches | 24/44 = 54.5% | 44/44 = 100% |
| `getTotal()` | Statements | 33/55 = 60.0% | 53/55 = 96.4% |
| | Branches | 26/54 = 48.1% | 52/54 = 96.3% |

**Gaps found after the first measurement, and the tests added for them**

| Never run at first | Added test |
|---|---|
| Usage limits, in total and per customer | limit reached, one use left, no limit |
| Coupons for logged-in customers only | guest refused, customer accepted |
| Coupons limited to products or categories | matching and non-matching cart |
| Tax reduced together with the discount | percentage tax reduced, fixed tax unchanged |
| Free-shipping coupon | shipping with and without tax |
| Discount larger than the order | capped at the order total |

**Remaining gap.** Lines 74 and 95 of `getTotal()` set a tax to zero if it is missing from the list.
With the shop's normal order of totals, that tax was always added earlier by the cart or by shipping,
so the lines are a safety net. We did not write an artificial test only to reach 100%.

**Coverage does not prove correctness.** Line 29 of `getCoupon()` was already covered by the first tests,
and it still contains DEF-04. The boundary test found it, not the coverage number.
