"""Steps that connect the feature files to the real shop in a real browser."""
from pytest_bdd import given, parsers, scenarios, then, when
from selenium.webdriver.support import expected_conditions as ec

from support.shop import IPHONE, PENDING, CANCELED

scenarios("features")


# --- order workflow ---

@given("a customer has placed an order", target_fixture="order_id")
def placed_order(shop, db):
    order_id = shop.place_order(product_id=IPHONE, quantity=1)
    assert db.order_status(order_id) == PENDING
    return order_id


@given("the manager has canceled it")
def already_canceled(admin, order_id, db):
    admin.set_status(order_id, CANCELED)
    assert db.order_status(order_id) == CANCELED


@when(parsers.parse('the manager changes the order to "{status}"'), target_fixture="answer")
def change_status(browser, order_id, status):
    browser.admin_login()
    return browser.admin_set_status(order_id, status)


@then("the change is accepted")
def accepted(answer):
    assert "Success" in answer


@then("the change is refused")
def refused(answer):
    assert "Success" not in answer and "cannot" in answer


@then(parsers.parse('the order is "{status}"'))
def order_is(db, order_id, status):
    actual = db.value("SELECT s.name FROM oc_order o JOIN oc_order_status s USING (order_status_id) WHERE order_id = %s", order_id)
    assert actual == status


@then(parsers.parse("all {count:d} iPhones are available again"))
@then(parsers.parse("{count:d} iPhones are left in stock"))
def stock_is(db, count):
    assert db.stock(IPHONE) == count


# --- buying ---

@given(parsers.re(r"a visitor has (?P<count>\d+) iPhones? in the cart"), converters={"count": int})
def cart_with_iphones(browser, count):
    browser.open_product(IPHONE)
    assert "Success" in browser.add_open_product(count)


@given("another customer has just bought 1 iPhone")
def other_customer_buys(shop):
    shop.place_order(product_id=IPHONE, quantity=1)


@when(parsers.parse('the visitor uses the coupon "{code}"'), target_fixture="answer")
def use_coupon(browser, code):
    browser.open_cart()
    return browser.apply_coupon(code)


@when("completes the purchase as a guest")
def purchase(browser):
    browser.fill_guest()
    browser.message()
    browser.choose_delivery_and_payment()
    browser.confirm_order()


@then("the order is confirmed")
def confirmed(browser):
    browser.wait_for_text("h1", "Your order has been placed!")


@then(parsers.parse("the order contains a discount of {amount:f}"))
def discount(db, amount):
    assert float(db.value("SELECT -value FROM oc_order_total WHERE code = 'coupon'")) == amount


@then("the coupon is refused")
def coupon_refused(answer):
    assert "Coupon is either invalid" in answer


@then(parsers.parse('the cart total is "{amount}"'))
def cart_total(browser, amount):
    browser.open_cart()
    assert browser.cart_total() == amount


@when("the visitor goes to checkout")
def go_to_checkout(browser):
    browser.open("checkout/checkout")


@then("the visitor is sent back to the cart with a stock warning")
def back_to_cart(browser):
    browser.wait.until(ec.url_contains("checkout/cart"))
    browser.wait_for_text("#shopping-cart", "not available in the desired quantity")


@then("the visitor has no order")
def no_order(db):
    assert db.value("SELECT COUNT(*) FROM oc_order") == 1, "only the other customer's order may exist"
