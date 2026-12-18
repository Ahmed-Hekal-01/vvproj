Feature: Buying a product
  As a customer
  I want to buy products with the discount I was promised
  so that I pay the right price and receive what I ordered.

  Scenario: AT-05 A guest buys with a valid coupon
    Given a visitor has 2 iPhones in the cart
    When the visitor uses the coupon "SAVE10"
    And completes the purchase as a guest
    Then the order is confirmed
    And the order contains a discount of 20.00
    And 8 iPhones are left in stock

  Scenario: AT-06 A coupon below its minimum gives no discount
    Given a visitor has 1 iPhone in the cart
    When the visitor uses the coupon "FIXED20"
    Then the coupon is refused
    And the cart total is "$122.00"

  Scenario: AT-07 More than the available stock cannot be bought
    Given a visitor has 10 iPhones in the cart
    And another customer has just bought 1 iPhone
    When the visitor goes to checkout
    Then the visitor is sent back to the cart with a stock warning
    And the visitor has no order
