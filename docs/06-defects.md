# 6. Defect register

Environment for all: OpenCart 4.1.0.4 (`3b0597e`), PHP 8.3, MariaDB 11.4, the project's Docker setup and seed data.
`./vv defects` repeats every reproduction. Its output is the evidence:
[as shipped](../evidence/defects/reproduction-as-shipped.txt),
[confirmation of DEF-01](../evidence/defects/confirmation-DEF-01.txt).

| ID | Defect | Requirement | Tests | Severity | Status |
|---|---|---|---|---|---|
| DEF-01 | An order can be moved to any status, even one that does not exist | BR-03, FR-07 | TC-ST-06 to 11, AT-02, AT-04 | High | Fixed by the order guard, confirmed |
| DEF-02 | The last unit can be sold twice, stock becomes -1 | FR-08 | TC-IN-12, TC-SY-14 | High | Open |
| DEF-03 | Quantities 0, -3, 2.7, abc and empty are answered with "Success" | BR-01 | TC-EP-02, 04, 05, 06, TC-BV-01 | Medium | Open |
| DEF-04 | A coupon stops working at the start of its last day | BR-02 | TC-BV-16 | Medium | Open |
| DEF-05 | Line totals and the order total disagree when a fixed tax applies | FR-04 | TC-IN-07 | Medium | Open |
| DEF-06 | The cart accepts more than the available stock | BR-01, FR-08 | TC-EP-03, TC-BV-06 | Medium | Open |

DEF-03, DEF-04 and DEF-06 depend on how the requirement is read: see RR-01 and RR-02 in
[03-static-testing.md](03-static-testing.md).

## Details

### DEF-01: an order can be moved to any status

- **Steps:** place an order. In the admin, open it, choose Complete, then Pending, and add each to the history.
- **Expected:** refused, because BR-03 permits only Pending → Processing → Shipped → Complete and Pending → Canceled.
- **Actual:** "Success: You have modified orders!" each time. Through a direct request even status 999 is stored,
  which no screen can display.
- **Root cause:** `addHistory()` in `catalog/model/checkout/order.php:789` saves the status it receives. No code compares
  it with the current one.
- **Fix:** the extension `extension/ejust` checks each change before OpenCart saves it. OpenCart's files are not edited.
- **Confirmation:** the same steps were repeated with the fix and are refused. TC-ST-06 to 11, AT-02 and AT-04 pass.

### DEF-02: the last unit can be sold twice

- **Steps:** set stock to 1. Two customers add the product and both reach the last checkout step. Both confirm.
- **Expected:** the second order is refused and stock is 0.
- **Actual:** both see "Your order has been placed!" and stock is -1.
- **Root cause:** stock is checked when the review page is built (`catalog/controller/checkout/confirm.php`), but not when the
  customer presses Confirm (`extension/opencart/catalog/controller/payment/cod.php:55`). The update in `addHistory()` subtracts
  without a lower limit.
- **Proposed fix:** inside one database transaction, update with `WHERE quantity >= ordered`, and refuse the order if
  no row changed. Checking again in `cod.php` alone is not enough, because two requests can still overlap.

### DEF-03: invalid quantities are answered with "Success"

- **Steps:** on a product page enter 0, -3, 2.7, abc or nothing, then press Add to Cart.
- **Expected:** an error, and the cart does not change.
- **Actual:** "Success: You have added iPhone to your shopping cart!" The cart stays empty, or holds 2 for 2.7.
- **Root cause:** `(int)` in `catalog/controller/checkout/cart.php:222` turns text into 0 and cuts decimals. The result is
  not validated. The same happens when a cart line is edited (line 321).
- **Proposed fix:** accept only whole numbers of at least 1, otherwise return an error.

### DEF-04: a coupon stops working at the start of its last day

- **Steps:** use a coupon whose end date is today.
- **Expected:** accepted (RR-02).
- **Actual:** "Coupon is either invalid, expired or reached its usage limit!"
- **Cause:** `catalog/model/marketing/coupon.php:29` compares the end date, read as 00:00, with the current time.
- **Proposed fix:** compare dates only: `date_end >= today`.

### DEF-05: line totals and the order total disagree

- **Steps:** add 2 iPhones (100.00 each, 20% VAT and a fixed tax of 2.00). Open the cart.
- **Expected:** the line total equals the order total, as there is no shipping or coupon.
- **Actual:** the line shows $244.00, the order total $242.00.
- **Cause:** the line multiplies the fixed tax by the quantity. `getTaxes()` in `system/library/cart/cart.php:483` counts it once.
- **Proposed fix:** decide whether a fixed tax is per unit or per line, then use one calculation for both.

### DEF-06: the cart accepts more than the available stock

- **Steps:** with stock 10, add 11.
- **Expected:** refused (RR-01).
- **Actual:** "Success", and the cart holds 11. The cart page then shows a warning and checkout is blocked (AT-07), so no
  oversized order results.
- **Cause:** `cart.php:286` adds the quantity without comparing it with stock.
- **Proposed fix:** compare the requested quantity plus the quantity already in the cart with the stock.

## Regression

After the fix for DEF-01, all four levels were run again. Results are in [05-traceability.md](05-traceability.md) and the
logs in [`evidence/logs`](../evidence/logs). No test that passed before the fix fails now. The fix itself was tested for side effects:
TC-IN-16 found that OpenCart's statistics still counted a refused change, which was corrected in the fifth TDD cycle.
