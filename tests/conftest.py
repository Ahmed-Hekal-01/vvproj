import os
import pathlib
import sys

import pytest
from selenium import webdriver

sys.path.insert(0, str(pathlib.Path(__file__).parent))

from support.pages import Browser  # noqa: E402
from support.shop import Admin, Db, Shop  # noqa: E402

SCREENSHOTS = pathlib.Path("/vv/build/screenshots")


@pytest.fixture(autouse=True)
def db():
    """Every test starts from the same seeded data."""
    database = Db()
    database.reset()
    yield database
    database.conn.close()


@pytest.fixture
def shop():
    return Shop()


@pytest.fixture
def admin():
    return Admin()


@pytest.fixture(scope="session")
def driver():
    options = webdriver.FirefoxOptions()
    options.set_capability("se:name", "csc411")
    d = webdriver.Remote(os.environ.get("SELENIUM_URL", "http://localhost:4444/wd/hub"), options=options)
    d.set_window_size(1400, 1000)
    yield d
    d.quit()


@pytest.fixture
def browser(driver, request):
    """A clean browser: no cookies from the previous test."""
    driver.delete_all_cookies()
    yield Browser(driver)
    if getattr(request.node, "failed", False):
        SCREENSHOTS.mkdir(parents=True, exist_ok=True)
        driver.save_screenshot(str(SCREENSHOTS / f"{request.node.name[:80].replace('/', '_')}.png"))


@pytest.hookimpl(hookwrapper=True)
def pytest_runtest_makereport(item, call):
    report = (yield).get_result()
    if report.when == "call":
        item.failed = report.failed or hasattr(report, "wasxfail")
