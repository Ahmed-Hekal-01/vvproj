"""System tests of the business rules over HTTP: EP, BVA and state transitions.

They use the same requests as the web page, without a browser, so many values run fast.
A known defect is marked xfail(strict): the requirement stays written as it should be,
and the run fails as soon as the defect disappears and the marker is out of date.
"""
import re

import pytest

from support.shop import (BASE, CANCELED, COMPLETE, IPHONE, PENDING, PROCESSING, SHIPPED)


def defect(number, reason):
    return pytest.mark.xfail(strict=True, raises=AssertionError, reason=f"DEF-{number:02d} {reason}")


INVALID = defect(3, "invalid quantity is answered with 'Success'")
OVER_STOCK = defect(6, "quantity above stock is accepted by the cart")


# --- BR-01: cart quantity, stock is 10 ---

@pytest.mark.parametrize("quantity", [
    pytest.param(5, id="TC-EP-01 inside the range"),
    pytest.param(1, id="TC-BV-02 minimum"),
    pytest.param(2, id="TC-BV-03 above minimum"),
    pytest.param(9, id="TC-BV-04 below maximum"),
    pytest.param(10, id="TC-BV-05 maximum"),
])
def test_valid_quantity_is_added(shop, quantity):
    assert "success" in shop.add(IPHONE, quantity)
    assert shop.quantities() == [quantity]


@pytest.mark.parametrize("quantity", [
    pytest.param("-3", id="TC-EP-02 negative", marks=INVALID),
    pytest.param("50", id="TC-EP-03 above stock", marks=OVER_STOCK),
    pytest.param("2.7", id="TC-EP-04 decimal", marks=INVALID),
    pytest.param("abc", id="TC-EP-05 text", marks=INVALID),
    pytest.param("", id="TC-EP-06 empty", marks=INVALID),
    pytest.param("0", id="TC-BV-01 below minimum", marks=INVALID),
    pytest.param("11", id="TC-BV-06 above maximum", marks=OVER_STOCK),
])
def test_invalid_quantity_is_refused(shop, quantity):
    answer = shop.add(IPHONE, quantity)
    assert "error" in answer, f"answer was: {list(answer)}"
    assert shop.quantities() == []


# --- FR-03: password length 6 to 40 ---

@pytest.mark.parametrize("length, accepted", [
    pytest.param(5, False, id="TC-BV-07 too short"),
    pytest.param(6, True, id="TC-BV-08 minimum"),
    pytest.param(40, True, id="TC-BV-09 maximum"),
    pytest.param(41, False, id="TC-BV-10 too long"),
])
def test_password_length(shop, db, length, accepted):
    page = shop.http.get(f"{BASE}/index.php?route=account/register").text
    token = re.search(r"register_token=([0-9a-f]+)", page).group(1)
    answer = shop._post(f"account/register.register&register_token={token}", {
        "customer_group_id": 1, "firstname": "New", "lastname": "User",
        "email": "new@example.com", "password": "a" * length, "agree": 1})

    created = db.value("SELECT COUNT(*) FROM oc_customer WHERE email = 'new@example.com'") == 1
    assert created == accepted
    assert ("password" in answer.get("error", {})) != accepted


# --- FR-05 and BR-02: coupon codes, subtotal 200 ---

@pytest.mark.parametrize("code, discount", [
    pytest.param("SAVE10", 20, id="TC-EP-07 percentage"),
    pytest.param("FIXED20", 20, id="TC-EP-08 fixed amount"),
])
def test_valid_coupon_is_accepted(shop, code, discount):
    shop.add(IPHONE, 2)
    assert "success" in shop.apply_coupon(code)
    assert f"$-{discount:.2f}" in shop.cart_html()


@pytest.mark.parametrize("code", [
    pytest.param("NOPE", id="TC-EP-09 unknown"),
    pytest.param("DISABLED", id="TC-EP-10 disabled"),
    pytest.param("EXPIRED", id="TC-EP-11 expired"),
    pytest.param("FUTURE", id="TC-EP-12 not started"),
    pytest.param("", id="TC-EP-13 empty"),
])
def test_invalid_coupon_is_refused(shop, code):
    shop.add(IPHONE, 2)
    assert "error" in shop.apply_coupon(code)
    assert "Coupon (" not in shop.cart_html()


# --- BR-03: order states ---

PATH_TO = {
    PENDING: [],
    PROCESSING: [PROCESSING],
    SHIPPED: [PROCESSING, SHIPPED],
    COMPLETE: [PROCESSING, SHIPPED, COMPLETE],
    CANCELED: [CANCELED],
}


@pytest.fixture
def order_in(shop, admin, db):
    """Places an order and brings it to the wanted state by permitted steps."""
    def make(state):
        order_id = shop.place_order()
        for step in PATH_TO[state]:
            assert "success" in admin.set_status(order_id, step)
        assert db.order_status(order_id) == state
        return order_id
    return make


@pytest.mark.parametrize("start, target", [
    pytest.param(PENDING, PROCESSING, id="TC-ST-02 Pending to Processing"),
    pytest.param(PROCESSING, SHIPPED, id="TC-ST-03 Processing to Shipped"),
    pytest.param(SHIPPED, COMPLETE, id="TC-ST-04 Shipped to Complete"),
    pytest.param(PENDING, CANCELED, id="TC-ST-05 Pending to Canceled"),
])
def test_permitted_transition(order_in, admin, db, start, target):
    order_id = order_in(start)
    assert "success" in admin.set_status(order_id, target)
    assert db.order_status(order_id) == target


def test_new_order_becomes_pending(order_in):
    """TC-ST-01: confirming the order takes it from new to Pending."""
    order_in(PENDING)


@pytest.mark.parametrize("start, target", [
    pytest.param(PENDING, COMPLETE, id="TC-ST-06 Pending to Complete"),
    pytest.param(PROCESSING, CANCELED, id="TC-ST-07 Processing to Canceled"),
    pytest.param(SHIPPED, PENDING, id="TC-ST-08 Shipped to Pending"),
    pytest.param(COMPLETE, PROCESSING, id="TC-ST-09 Complete to Processing"),
    pytest.param(CANCELED, PENDING, id="TC-ST-10 Canceled to Pending"),
    pytest.param(PENDING, 999, id="TC-ST-11 Pending to a status that does not exist"),
])
def test_forbidden_transition(order_in, admin, db, start, target):
    order_id = order_in(start)
    assert "cannot change" in admin.set_status(order_id, target)["error"]
    assert db.order_status(order_id) == start
