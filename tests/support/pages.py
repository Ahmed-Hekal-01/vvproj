"""What a person does in the browser. Tests use these actions instead of raw selectors."""
from selenium.common.exceptions import StaleElementReferenceException
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as ec
from selenium.webdriver.support.ui import Select, WebDriverWait

from support.shop import BASE


class Browser:
    def __init__(self, driver):
        self.driver = driver
        self.wait = WebDriverWait(driver, 15, ignored_exceptions=[StaleElementReferenceException])

    # --- helpers ---

    def open(self, route, admin=False):
        self.driver.get(f"{BASE}/{'admin/' if admin else ''}index.php?route={route}")

    def find(self, css):
        return self.wait.until(ec.presence_of_element_located((By.CSS_SELECTOR, css)))

    def scroll_to(self, element):
        """The shop scrolls smoothly, which confuses Selenium. Jump there instead."""
        self.driver.execute_script("arguments[0].scrollIntoView({block: 'center', behavior: 'instant'})", element)
        return element

    def click(self, css):
        """Clicks by script, because pop-up messages may cover a button."""
        element = self.wait.until(ec.element_to_be_clickable((By.CSS_SELECTOR, css)))
        self.driver.execute_script("arguments[0].click()", self.scroll_to(element))

    def select(self, css, text):
        Select(self.scroll_to(self.find(css))).select_by_visible_text(text)

    def type(self, css, text):
        element = self.scroll_to(self.wait.until(ec.visibility_of_element_located((By.CSS_SELECTOR, css))))
        element.clear()
        element.send_keys(str(text))

    def wait_for_text(self, css, text):
        self.wait.until(lambda d: text in d.find_element(By.CSS_SELECTOR, css).text,
                        f"'{text}' did not appear in {css}")

    def message(self):
        """Text of the newest message at the top of the page."""
        return self.wait.until(lambda d: next((e.text for e in d.find_elements(By.CSS_SELECTOR, "#alert .alert") if e.text), None),
                               "no message appeared")

    def clear_messages(self):
        self.driver.execute_script("document.querySelectorAll('#alert .alert').forEach(e => e.remove())")

    # --- catalog ---

    def search(self, text):
        self.open("common/home")
        self.type("input[name=search]", text)
        self.click("form[action*='common/search'] button[type=submit]")
        self.wait.until(ec.url_contains("search="))

    def result_names(self):
        return [e.text for e in self.driver.find_elements(By.CSS_SELECTOR, "#content .product-thumb h4")]

    def open_product(self, product_id):
        self.open(f"product/product&product_id={product_id}")

    def add_open_product(self, quantity):
        self.type("#input-quantity", quantity)
        self.clear_messages()
        self.click("#button-cart")
        return self.message()

    # --- cart ---

    def open_cart(self):
        self.open("checkout/cart")

    def set_cart_quantity(self, quantity):
        self.type("#shopping-cart input[name=quantity]", quantity)
        self.clear_messages()
        self.click("#shopping-cart button[formaction*='cart.edit']")

    def remove_from_cart(self):
        self.click("#shopping-cart a.btn-danger")

    def cart_total(self):
        rows = self.driver.find_elements(By.CSS_SELECTOR, "#checkout-total tr")
        return rows[-1].find_elements(By.TAG_NAME, "td")[-1].text

    def apply_coupon(self, code):
        self.driver.execute_script(
            "document.querySelectorAll('#accordion .collapse').forEach(e => e.classList.add('show'))")
        self.type("#input-coupon", code)
        self.clear_messages()
        self.click("button[formaction*='coupon.save']")
        return self.message()

    # --- checkout ---

    def fill_guest(self, **fields):
        self.open("checkout/checkout")
        self.click("#input-guest")
        values = {"firstname": "Mona", "lastname": "Ali", "email": "mona@example.com",
                  "shipping-address-1": "10 Port Street", "shipping-city": "London", "shipping-postcode": "SW1A 1AA"} | fields
        for name, value in values.items():
            self.type(f"#input-{name}", value)
        self.select("#input-shipping-country", "United Kingdom")
        self.wait.until(lambda d: len(Select(d.find_element(By.ID, "input-shipping-zone")).options) > 10)
        self.select("#input-shipping-zone", "Lancashire")
        self.clear_messages()
        self.click("#button-register")

    def choose_delivery_and_payment(self):
        for kind in ("shipping", "payment"):
            self.clear_messages()
            self.click(f"#button-{kind}-methods")
            self.click(f"#button-{kind}-method")
            self.wait.until(lambda d: d.find_element(By.ID, f"input-{kind}-method").get_attribute("value"))
            self.wait.until(ec.invisibility_of_element_located((By.ID, f"modal-{kind}")))

    def confirm_order(self):
        self.click("#button-confirm")
        self.wait.until(ec.url_contains("checkout/success"))

    # --- accounts ---

    def login(self, email, password):
        self.open("account/login")
        self.type("#input-email", email)
        self.type("#input-password", password)
        self.click("#form-login button[type=submit]")

    def is_logged_in(self):
        """Only logged-in customers have a logout link in the page header."""
        self.open("common/home")
        self.find("input[name=search]")
        return bool(self.driver.find_elements(By.CSS_SELECTOR, "#top a[href*='account/logout']"))

    # --- back office ---

    def admin_login(self):
        self.open("common/login", admin=True)
        self.type("#input-username", "admin")
        self.type("#input-password", "admin123")
        self.click("button[type=submit]")
        self.wait.until(ec.url_contains("user_token="))
        self.token = self.driver.current_url.split("user_token=")[1].split("&")[0]

    def admin_set_status(self, order_id, status):
        self.open(f"sale/order.info&user_token={self.token}&order_id={order_id}", admin=True)
        self.select("#input-order-status", status)
        self.clear_messages()
        self.click("#button-history")
        return self.message()

    def admin_history(self):
        return [r.find_elements(By.TAG_NAME, "td")[2].text
                for r in self.driver.find_elements(By.CSS_SELECTOR, "#history tbody tr")]
