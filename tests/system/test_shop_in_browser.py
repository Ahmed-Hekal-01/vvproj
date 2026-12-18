"""System tests in a real browser: complete behaviour as customers and managers see it."""
import pytest
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as ec

from support.shop import HTC, IPHONE, MACBOOK, Shop


def test_tc_sy_01_product_page_shows_name_price_and_description(browser):
    browser.open_product(IPHONE)
    assert browser.find("#content h1").text == "iPhone"
    assert browser.find("#content .price-new").text == "$122.00"  # 100 + 20 % VAT + 2 eco tax
    assert "revolutionary new mobile phone" in browser.find("#tab-description").text


def test_tc_sy_02_search_returns_only_matching_products(browser):
    browser.search("mac")
    names = browser.result_names()
    assert sorted(names) == ["MacBook", "MacBook Air", "MacBook Pro", "iMac"]


def test_tc_sy_03_search_without_result_says_so(browser):
    browser.search("no-such-thing")
    assert browser.result_names() == []
    browser.wait_for_text("#content", "There is no product that matches the search criteria.")


def test_tc_sy_04_new_customer_can_register_and_is_logged_in(browser, db):
    browser.open("account/register")
    for field, value in {"firstname": "Sara", "lastname": "Adel", "email": "sara@example.com", "password": "secret1"}.items():
        browser.type(f"#input-{field}", value)
    browser.click("#form-register input[name=agree][type=checkbox]")
    browser.click("#form-register button[type=submit]")
    browser.wait_for_text("#content h1", "Your Account Has Been Created!")
    assert db.value("SELECT COUNT(*) FROM oc_customer WHERE email = 'sara@example.com'") == 1
    assert browser.is_logged_in()


def test_tc_sy_05_login_with_valid_credentials(browser):
    browser.login("customer@example.com", "Passw0rd!")
    browser.wait.until(ec.url_contains("account/account"))
    assert browser.is_logged_in()


@pytest.mark.parametrize("email, password", [
    pytest.param("customer@example.com", "wrong-password", id="TC-SY-06 wrong password"),
    pytest.param("nobody@example.com", "Passw0rd!", id="TC-SY-07 unknown e-mail"),
])
def test_login_with_invalid_credentials_is_refused(browser, email, password):
    browser.login(email, password)
    assert "No match for E-Mail Address and/or Password" in browser.message()
    assert not browser.is_logged_in()


def test_tc_sy_08_changing_quantity_updates_the_total(browser):
    browser.open_product(MACBOOK)
    browser.add_open_product(1)
    browser.open_cart()
    assert browser.cart_total() == "$602.00"

    browser.set_cart_quantity(3)

    browser.wait.until(lambda d: browser.cart_total() == "$1,802.00")  # 1500 + 300 VAT + 2 eco tax


def test_tc_sy_09_removing_the_last_product_empties_the_cart(browser):
    browser.open_product(IPHONE)
    browser.add_open_product(1)
    browser.open_cart()
    browser.remove_from_cart()
    browser.wait_for_text("#content", "Your shopping cart is empty!")


@pytest.mark.parametrize("field, message", [
    pytest.param("firstname", "First Name must be between 1 and 32 characters!", id="TC-SY-10 first name"),
    pytest.param("email", "E-Mail address does not appear to be valid!", id="TC-SY-11 e-mail"),
    pytest.param("shipping-address-1", "Address 1 must be between 3 and 128 characters!", id="TC-SY-12 address"),
])
def test_checkout_names_the_missing_field(browser, db, field, message):
    browser.open_product(IPHONE)
    browser.add_open_product(1)
    browser.fill_guest(**{field: ""})
    browser.wait_for_text(f"#error-{field}", message)
    assert not browser.driver.find_elements(By.ID, "button-confirm"), "the order must not be confirmable"


def test_tc_sy_13_manager_finds_the_order_and_updates_it(browser, shop):
    order_id = shop.place_order(product_id=IPHONE, quantity=1)
    browser.admin_login()
    browser.open(f"sale/order&user_token={browser.token}", admin=True)
    browser.wait_for_text("#order, #content", "Mona Ali")
    assert "Success" in browser.admin_set_status(order_id, "Processing")
    browser.wait.until(lambda d: sorted(browser.admin_history()) == ["Pending", "Processing"])


@pytest.mark.xfail(strict=True, raises=AssertionError, reason="DEF-02 the last unit is sold twice")
def test_tc_sy_14_last_unit_is_sold_only_once(db):
    """Two customers are both on the last checkout step with the only unit."""
    first, second = Shop(), Shop()
    first.prepare_order(product_id=HTC)
    second.prepare_order(product_id=HTC)
    first.confirm()
    second.confirm()
    assert db.stock(HTC) == 0
