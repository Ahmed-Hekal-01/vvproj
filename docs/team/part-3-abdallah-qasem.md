# Part 3: quality risk and release (Abdallah Qasem)

You can explain which risks matter, how the modules work together, how fast the shop is, which defects exist and why
the recommendation follows from them.

## Your files

| Topic | Files |
|---|---|
| Test plan, risks | `docs/02-test-plan.md` |
| Integration tests | `tests/integration/`, `tests/support/RealShop.php`, `tests/support/ShopTestCase.php` |
| Performance | `performance/`, `docs/07-performance.md` |
| Defects and regression | `docs/06-defects.md`, `tools/reproduce_defects.py`, `evidence/defects/` |
| Completion report | `docs/08-completion-report.md` |

## How it works

1. **Integration tests** start OpenCart's real classes and database without a web page. Each test runs inside a
   database transaction that is undone at the end.
2. **The main data flow:** cart → order → stock. Stock falls when an order becomes Pending and returns when it is canceled.
3. **Performance.** JMeter plays 1, 10 and 30 customers who browse and buy. The criteria were committed before measuring.
   p95 means that 95 of 100 requests were at least this fast.
4. **Defects.** `./vv defects` switches our fix off, repeats the steps of all six reports, switches the fix on, and repeats
   DEF-01 as the confirmation test.

## Review it yourself

1. Run `./vv up`, `./vv integration` and `./vv defects`.
2. Repeat DEF-02 by hand: open the HTC Touch HD (stock 1) in two different browsers, reach the confirm button in both,
   then confirm both.
3. Run `./vv perf` on your computer and compare with our table. Explain why the numbers differ.
4. Decide whether you agree with each severity and with the no-go.

## Questions you should be able to answer

- Root cause of DEF-02? *Stock is checked when the review page is built, not when the customer confirms.*
- Confirmation or regression testing? *Confirmation repeats the failed test after a fix. Regression repeats the others
  to find side effects.*
- Why p95 and not the average? *An average hides the slow requests that some customers really get.*
- Why no-go although most tests pass? *The exit rule was set in advance: no open High defect. DEF-02 sells goods
  that do not exist.*
