"""HTTP client for the shop. No browser: used to prepare state and to check data."""
import os
import re

import pymysql
import requests

BASE = os.environ.get("SHOP_URL", "http://localhost:8411")

IPHONE, MACBOOK, HTC, GALAXY = 40, 43, 28, 49
PENDING, PROCESSING, SHIPPED, COMPLETE, CANCELED = 1, 2, 3, 5, 7

GUEST = {
    "account": 0, "customer_group_id": 1, "firstname": "Mona", "lastname": "Ali",
    "email": "mona@example.com", "telephone": "0100000000",
    "shipping_address_1": "10 Port Street", "shipping_city": "London",
    "shipping_postcode": "SW1A 1AA", "shipping_country_id": 222, "shipping_zone_id": 3563,
}


class Shop:
    """One customer session."""

    def __init__(self):
        self.http = requests.Session()
        self.http.get(BASE + "/index.php", timeout=30)

    def _post(self, route, data=None):
        r = self.http.post(f"{BASE}/index.php?route={route}", data=data or {}, timeout=30)
        r.raise_for_status()
        return r.json()

    def _get(self, route):
        r = self.http.get(f"{BASE}/index.php?route={route}", timeout=30)
        r.raise_for_status()
        return r

    def add(self, product_id, quantity=1):
        return self._post("checkout/cart.add", {"product_id": product_id, "quantity": quantity})

    def apply_coupon(self, code):
        return self._post("extension/opencart/checkout/coupon.save", {"coupon": code})

    def cart_html(self):
        return self._get("checkout/cart.list").text

    def quantities(self):
        return [int(q) for q in re.findall(r'name="quantity" value="(-?\d+)"', self.cart_html())]

    def save_guest(self, **overrides):
        return self._post("checkout/register.save", {**GUEST, **overrides})

    def choose_shipping_and_payment(self):
        self._get("checkout/shipping_method.quote")
        self._post("checkout/shipping_method.save", {"shipping_method": "flat.flat"})
        self._get("checkout/payment_method.getMethods")
        return self._post("checkout/payment_method.save", {"payment_method": "cod.cod"})

    def open_confirm(self):
        """Creates the (unconfirmed) order, exactly like the checkout page does."""
        return self._get("checkout/confirm.confirm").text

    def confirm(self):
        return self._post("extension/opencart/payment/cod.confirm")

    def prepare_order(self, product_id=IPHONE, quantity=1, coupon=None):
        self.add(product_id, quantity)
        if coupon:
            self.apply_coupon(coupon)
        self.save_guest()
        self.choose_shipping_and_payment()
        self.open_confirm()

    def place_order(self, **kwargs):
        """Places an order and returns its id."""
        self.prepare_order(**kwargs)
        result = self.confirm()
        assert "checkout/success" in result.get("redirect", ""), result
        return Db().value("SELECT MAX(order_id) FROM oc_order WHERE order_status_id > 0")


class Admin:
    """Back-office session."""

    def __init__(self):
        self.http = requests.Session()
        page = self.http.get(BASE + "/admin/index.php", timeout=30).text
        login = re.search(r"login_token=([0-9a-z]+)", page)
        r = self.http.post(
            f"{BASE}/admin/index.php?route=common/login.login&login_token={login.group(1)}",
            data={"username": "admin", "password": "admin123"}, timeout=30)
        self.token = re.search(r"user_token=([0-9a-z]+)", r.json()["redirect"]).group(1)

    def set_status(self, order_id, status_id, comment=""):
        r = self.http.post(
            f"{BASE}/admin/index.php?route=sale/order.call&user_token={self.token}"
            f"&call=history_add&store_id=0&language=en-gb&currency=USD&order_id={order_id}",
            data={"order_id": order_id, "order_status_id": status_id, "comment": comment}, timeout=30)
        r.raise_for_status()
        return r.json()


class Db:
    """Direct database access for oracles and fixtures."""

    def __init__(self):
        self.conn = pymysql.connect(
            host=os.environ.get("DB_HOST", "db"), user=os.environ.get("DB_USER", "opencart"),
            password=os.environ.get("DB_PASS", "opencart"), database=os.environ.get("DB_NAME", "opencart"),
            autocommit=True, client_flag=pymysql.constants.CLIENT.MULTI_STATEMENTS)

    def value(self, sql, *args):
        with self.conn.cursor() as cur:
            cur.execute(sql, args or None)
            row = cur.fetchone()
            return row[0] if row else None

    def rows(self, sql, *args):
        with self.conn.cursor(pymysql.cursors.DictCursor) as cur:
            cur.execute(sql, args or None)
            return cur.fetchall()

    def run(self, sql, *args):
        with self.conn.cursor() as cur:
            cur.execute(sql, args or None)
            while cur.nextset():
                pass

    def reset(self):
        with open("/vv/docker/seed/seed.sql", encoding="utf-8") as f:
            self.run(f.read())

    def stock(self, product_id):
        return self.value("SELECT quantity FROM oc_product WHERE product_id = %s", product_id)

    def order_status(self, order_id):
        return self.value("SELECT order_status_id FROM oc_order WHERE order_id = %s", order_id)
