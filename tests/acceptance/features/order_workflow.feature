Feature: Orders follow the agreed workflow
  As a shop manager
  I want an order to move only through the agreed steps
  so that stock, delivery and sales reports can be trusted.

  # ATDD cases AT-01 to AT-04. Written before the order guard existed.

  Scenario: AT-01 An order is prepared in the normal order
    Given a customer has placed an order
    When the manager changes the order to "Processing"
    Then the change is accepted
    And the order is "Processing"

  Scenario: AT-02 Steps cannot be skipped
    Given a customer has placed an order
    When the manager changes the order to "Complete"
    Then the change is refused
    And the order is "Pending"

  Scenario: AT-03 A waiting order can be canceled and its stock returns
    Given a customer has placed an order
    When the manager changes the order to "Canceled"
    Then the change is accepted
    And the order is "Canceled"
    And all 10 iPhones are available again

  Scenario: AT-04 A canceled order stays canceled
    Given a customer has placed an order
    And the manager has canceled it
    When the manager changes the order to "Processing"
    Then the change is refused
    And the order is "Canceled"
