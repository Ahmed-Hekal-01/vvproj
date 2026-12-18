# 1. Requirements and architecture

System under test: **OpenCart 4.1.0.4**, commit `3b0597ec91cae3de040a63fee3834a6d910372ea`.
Requirements FR-01 to FR-08 and BR-01 to BR-03 come from the approved SUT document
(`docs/submitted/`). The "precise rule" column records how the team reads each
requirement after the review in [03-static-testing.md](03-static-testing.md). Tests check the precise rule.

## Functional requirements

| ID | Requirement | Precise rule used as the test oracle |
|---|---|---|
| FR-01 | Customers browse products and see name, price and description. | The product page shows all three. |
| FR-02 | Customers search by product name or keyword. | Every result contains the keyword; an unknown keyword shows a "no product" message. |
| FR-03 | Customers create accounts and log in with valid credentials. | Password length is 6 to 40 characters (shop setting). A wrong password is refused. |
| FR-04 | Customers add products, change quantities and remove products. | Cart contents and totals follow each action. |
| FR-05 | Customers apply eligible coupons and the discount follows the coupon's rules. | Percentage: discount = eligible subtotal × rate. Fixed: discount = the amount, never above the eligible subtotal. |
| FR-06 | Customers submit orders when required customer, shipping and payment fields are valid. | Missing required data blocks the order and names the field. |
| FR-07 | Administrators view orders and update their status. | A permitted change is stored and added to the order history. |
| FR-08 | Quantities above available stock are rejected, in cart and in order. | Stock never becomes negative. Rejection happens when the order is confirmed as well as in the cart. |

## Business rules

| ID | Rule | Precise rule |
|---|---|---|
| BR-01 | Bounded cart quantity | A whole number from 1 to available stock. Anything else is refused with an error and the cart does not change. |
| BR-02 | Coupon conditions | Applied only if enabled **and** today is within the start and end dates, both included, **and** cart subtotal (before tax) ≥ minimum. |
| BR-03 | Order states | Pending → Processing → Shipped → Complete, and Pending → Canceled. Every other change is refused and the order keeps its status. Adding a note without changing the status is allowed. |

## Architecture

Checked against the source code. File paths are relative to OpenCart's `upload/` folder.

```mermaid
flowchart LR
    C([Customer]) --> CAT & CART & CHK & ACC
    A([Administrator]) --> ADM

    subgraph M1[Module 1: Catalog]
        CAT["product pages, search<br/>catalog/model/catalog/product.php"]
    end
    subgraph M2[Module 2: Cart]
        CART["Cart library<br/>system/library/cart/cart.php"]
        TAX["Tax library<br/>system/library/cart/tax.php"]
    end
    subgraph M3[Module 3: Checkout and orders]
        CHK["checkout steps<br/>catalog/controller/checkout/"]
        COUP["Coupon<br/>catalog/model/marketing/coupon.php<br/>extension/.../total/coupon.php"]
        ORD["Order model<br/>catalog/model/checkout/order.php"]
    end
    ACC["Customer account"]
    ADM["Admin order page<br/>admin/controller/sale/order.php"]
    DB[(MariaDB)]

    CAT -- "product id, quantity" --> CART
    CART -- "price, tax class" --> TAX
    CHK -- "reads lines and stock status" --> CART
    CHK -- "coupon code" --> COUP
    COUP -- "reads subtotal" --> CART
    CHK -- "lines, totals" --> ORD
    ADM -- "new status" --> ORD
    ORD -- "reduces or restores stock" --> DB
    CAT & CART & COUP & ORD & ACC --> DB
```

| From → to | Data exchanged |
|---|---|
| Catalog → Cart | product id, quantity, options |
| Cart → Catalog tables | reads price, stock and tax class on every request |
| Coupon → Cart | subtotal and line totals, to check the minimum and share the discount |
| Checkout → Order | customer, address, lines, totals, coupon code |
| Order → Catalog tables | stock decreases when the order enters Pending, increases on cancellation |
| Admin → Order | order id, new status, comment |
