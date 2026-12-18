"""Executes the steps of each defect report and prints expected and actual results."""
import datetime
import re
import sys

sys.path.insert(0, "/vv/tests")
from support.shop import COMPLETE, HTC, IPHONE, PENDING, Admin, Db, Shop  # noqa: E402


def report(expected, actual, defective):
    print(f"  expected: {expected}\n  actual:   {actual}\n  => {'DEFECT PRESENT' if defective else 'OK, not present'}")


def def_01(db):
    """An order can be moved to any status"""
    order = Shop().place_order()
    admin = Admin()
    for target in (COMPLETE, PENDING, 999):
        before = db.order_status(order)
        answer = admin.set_status(order, target)
        after = db.order_status(order)
        print(f"  status {before} -> {target}: answer {answer}, stored status {after}")
    report("every change refused, order stays Pending (1)", f"stored status {after}", after != PENDING)


def def_02(db):
    """The last unit can be sold twice"""
    print(f"  stock before: {db.stock(HTC)}")
    first, second = Shop(), Shop()
    first.prepare_order(product_id=HTC)
    second.prepare_order(product_id=HTC)
    for name, customer in (("first", first), ("second", second)):
        print(f"  {name} customer confirms: {customer.confirm()}")
    orders = db.value("SELECT COUNT(*) FROM oc_order WHERE order_status_id = 1")
    report("second order refused, stock 0", f"{orders} orders accepted, stock {db.stock(HTC)}", db.stock(HTC) < 0)


def def_03(db):
    """Invalid quantities are answered with 'Success'"""
    wrong = 0
    for quantity in ("0", "-3", "2.7", "abc", ""):
        shop = Shop()
        answer = shop.add(IPHONE, quantity)
        wrong += "success" in answer
        print(f"  quantity {quantity!r}: answer {'success' if 'success' in answer else answer}, cart {shop.quantities()}")
    report("5 of 5 refused", f"{wrong} of 5 answered with success", wrong > 0)


def def_04(db):
    """A coupon stops working at the start of its last day"""
    print(f"  now {datetime.datetime.now(datetime.timezone.utc):%Y-%m-%d %H:%M} UTC, coupon LASTDAY ends "
          f"{db.value('SELECT date_end FROM oc_coupon WHERE code = %s', 'LASTDAY')}")
    shop = Shop()
    shop.add(IPHONE, 2)
    answer = shop.apply_coupon("LASTDAY")
    report("accepted", answer, "error" in answer)


def def_05(db):
    """Line totals and order total disagree when a fixed tax applies"""
    shop = Shop()
    shop.add(IPHONE, 2)
    amounts = re.findall(r"\$([\d,]+\.\d\d)", shop.cart_html())
    line, total = amounts[1], amounts[-1]
    report("the line total equals the order total (no shipping or coupon)", f"line ${line}, order ${total}", line != total)


def def_06(db):
    """The cart accepts more than the available stock"""
    shop = Shop()
    answer = shop.add(IPHONE, 11)
    report("11 refused, stock is 10", f"answer {'success' if 'success' in answer else answer}, cart {shop.quantities()}", "success" in answer)


wanted = sys.argv[1]
print(f"OpenCart 4.1.0.4, run {datetime.datetime.now():%Y-%m-%d %H:%M}")
for function in (def_01, def_02, def_03, def_04, def_05, def_06):
    name = function.__name__.upper().replace("_", "-")
    if wanted in ("all", name):
        database = Db()
        database.reset()
        print(f"\n{name}: {function.__doc__}")
        function(database)
        database.reset()
