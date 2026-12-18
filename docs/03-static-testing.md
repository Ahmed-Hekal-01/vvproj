# 3. Static testing

## A. Requirements review

Reviewed before any test was designed. "Decision" is what the tests use. The team should confirm
the decisions with the instructor, because they decide whether some defects are valid.

| ID | Requirement | Problem | Type | Decision |
|---|---|---|---|---|
| RR-01 | BR-01, FR-08 | "Reject" does not say where: in the cart, at checkout, or both. | Ambiguity | Both. The cart refuses the quantity, and the order refuses it again at confirmation. |
| RR-02 | BR-02 | "Within its validity dates" does not say whether the end date itself counts. | Ambiguity | It counts. Customers read "valid until 31 May" as including 31 May. |
| RR-03 | BR-02 | "Subtotal" does not say before or after tax. | Ambiguity | Before tax, as labelled in the shop. |
| RR-04 | BR-02 | Coupon usage limits and customer-only coupons exist in the product but not in the rule. | Missing rule | Covered as white-box tests, not as requirements. |
| RR-05 | BR-03 | OpenCart has 14 statuses; the rule names five. | Missing rule | Only the named transitions are permitted. Any other status is refused. |
| RR-06 | BR-03 | Saving a note without changing the status is not mentioned. | Missing rule | Allowed, since it is not a transition. |
| RR-07 | BR-03 | Says "Cancelled", the product says "Canceled". | Inconsistent term | Same state. |
| RR-08 | FR-08 | Two customers buying at the same time is not mentioned. | Missing rule | Stock must never become negative. |
| RR-09 | FR-03 | "Valid credentials" gives no password rule, so it cannot be tested at its limits. | Untestable | 6 to 40 characters, from the shop's setting and message. |
| RR-10 | FR-02 | Does not say what an unsuccessful search shows. | Missing rule | A "no product" message. |
| RR-11 | FR-05 | Says coupons are applied "during checkout", but OpenCart applies them on the cart page. | Contradiction with product | Accepted: the cart page is the first step of buying. |
| RR-12 | FR-08, BR-01 | Both state the stock limit. | Duplicate | Traced together. |

## B. Static analysis with PHPStan

- Tool: PHPStan 2 at level 6, the level OpenCart's own project uses. Configuration: `phpstan-sut.neon`.
- OpenCart's own configuration hides nine kinds of message. We removed that list so nothing is hidden.
- Raw output: [`evidence/static/phpstan-raw.txt`](../evidence/static/phpstan-raw.txt). Command: `./vv static raw`.
- `./vv static` fails if a finding appears that is not in this table.

| # | Location | Message (short) | Verdict | Reason and proposed resolution |
|---|---|---|---|---|
| S-01 | `controller/api/order.php:568` | Undefined property `$getTotals` on Proxy | Irrelevant | The proxy stores model methods as properties on purpose, to pass values by reference. The code works. |
| S-02 | `controller/checkout/cart.php:173` | Same | Irrelevant | Same |
| S-03 | `controller/checkout/confirm.php:27` | Same | Irrelevant | Same |
| S-04 | `controller/checkout/cart.php:175` | Empty array passed to foreach | Irrelevant | The array is filled by reference through the proxy, which PHPStan cannot see. |
| S-05 | `controller/checkout/confirm.php:329` | Same | Irrelevant | Same |
| S-06 | `controller/checkout/payment_method.php:155` | `isset()` always true | Genuine, minor | `explode()` always returns item 0, so the check does nothing. Remove it. No effect on behaviour. |
| S-07 | `controller/checkout/shipping_method.php:113` | Same | Genuine, minor | Same |
| S-08 | `controller/checkout/register.php:517` | `$payment_country_info` might not be defined | Maintainability | The variable is set and read under the same setting, so it is defined today. A later edit could break it. Set it to `[]` at the top. |
| S-09 | `controller/checkout/register.php:609` | `$shipping_country_info` might not be defined | Maintainability | Same |
| S-10 | `controller/checkout/register.php:693` | `$password` might not be defined | Maintainability | Same, set to `''` at the top |

PHPStan found no defect that a customer would notice. That is expected: it checks types, not business rules.

## C. Manual code review

Reading the same modules with the requirements in hand gave the important findings.
Each suspicion was then checked by running the system (see [06-defects.md](06-defects.md)).

| # | Location | Observation | Confirmed as |
|---|---|---|---|
| M-01 | `catalog/model/checkout/order.php:789` `addHistory()` | Stores any status id. Nothing compares it with the current status. | DEF-01 |
| M-02 | `extension/opencart/catalog/controller/payment/cod.php:55` | Confirms the order without checking stock again, and the stock update has no lower limit. | DEF-02 |
| M-03 | `catalog/controller/checkout/cart.php:222` and `:321` | `(int)` turns `abc` into 0 and `2.7` into 2. The result is never validated. | DEF-03 |
| M-04 | `catalog/model/marketing/coupon.php:29` | The end date is read as 00:00 at the start of that day. | DEF-04 |
| M-05 | `system/library/cart/cart.php:483` | A fixed tax is counted once per line here, but once per unit in the line price. | DEF-05 |
| M-06 | `catalog/controller/checkout/cart.php:286` | Quantity is never compared with stock before it is added. | DEF-06 |
| M-07 | `system/library/cart/tax.php:201` | The "already set" branch can never run, because the array key is unique. | Dead code, no effect |
