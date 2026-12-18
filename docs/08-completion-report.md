# 8. Test completion report

## Recommendation: no-go

OpenCart 4.1.0.4 **should not be released against these requirements.**

1. **DEF-02 (High) is open.** Two customers can buy the same last unit. The shop confirms an order it cannot deliver.
2. **DEF-01 (High) exists in OpenCart as shipped.** Any order can jump to any status. Our order guard fixes it, so a release must include the guard.
3. The plan set the rule before testing: no open High or Critical defect. DEF-02 breaks it.

**What would change this to a go:** fix DEF-02 and confirm it with TC-IN-12 and TC-SY-14, and release with the order guard. DEF-03 to
DEF-06 are Medium. They could be accepted by the shop owner in writing, but DEF-05 shows customers two different totals and
should be fixed soon.

## What was done

| Level | Required | Automated | Passed | Failed because of a known defect |
|---|---|---|---|---|
| Component | 10 | 84 | 83 | 1 |
| Integration | 5 | 16 | 14 | 2 |
| System | 5 | 48 | 40 | 8 |
| Acceptance | 3 | 7 | 7 | 0 |
| **Total** | **23** | **155** | **144** | **11** |

Parameterized cases count individually. The 11 failures belong to DEF-02 to DEF-06. There is no unexplained failure.

| Area | Result | Details |
|---|---|---|
| Requirements | 6 of 11 met: FR-01, FR-02, FR-03, FR-05, FR-06, FR-07. BR-03 is also met, but only with our fix. 4 not met: FR-04, FR-08, BR-01, BR-02 | [Traceability](05-traceability.md) |
| White-box coverage | `getCoupon()` 100% of statements and branches, `getTotal()` 96.4% and 96.3% | [Test design](04-test-design.md) |
| Static analysis | 10 findings: 2 genuine and minor, 3 about maintainability, 5 irrelevant | [Static testing](03-static-testing.md) |
| Performance | All four criteria met up to 30 users | [Performance](07-performance.md) |
| Defects | 6 reported: 1 fixed and confirmed, 5 open | [Defects](06-defects.md) |

## Continuous integration

Every push runs: start the shop, static analysis, component, integration, system, acceptance. A failing stage stops the later ones.

| Run | Result | Evidence |
|---|---|---|
| Normal push | All stages passed | [GitHub run](https://github.com/Ahmed-Hekal-01/vvproj/actions/runs/50358671981), [saved copy](../evidence/ci/successful-run.txt) |
| Controlled failure: branch `ci-controlled-failure` permits Pending → Complete | Component stage failed, later stages were skipped | [GitHub run](https://github.com/Ahmed-Hekal-01/vvproj/actions/runs/50359277385), [saved copy](../evidence/ci/controlled-failing-run.txt) |

## Open risks

| Risk | Status |
|---|---|
| R-01 overselling | Happened: DEF-02, open |
| R-02 illegal status | Happened: DEF-01, fixed by the guard |
| R-04, R-05, R-06 coupon refused, invalid quantity, wrong total | Happened: DEF-04, DEF-03 and DEF-06, DEF-05, open |
| Others in the register | Not observed in our tests |

## Limitations

- Only cash on delivery, one currency, one language and products without options were tested.
- Some expected results depend on our reading of unclear requirements (RR-01, RR-02). Another reading would remove DEF-04 and DEF-06.
- The order guard uses the five agreed statuses. A shop that also uses Refunded or Denied must extend its table first.
  OpenCart sets Denied itself when a single-use coupon is used up, and the guard does not intercept that automatic change.
- The overselling test confirms the orders one after the other. Truly simultaneous requests were not tested.
- Performance was measured on one computer, up to 30 users.

## Retrospective

The technical part is below. The team should add how the cooperation went.

| Went well | Was difficult | Next time |
|---|---|---|
| A pinned version and seeded data made every run comparable | The shop's smooth scrolling broke clicks in the browser until we jumped to elements | Check the animation settings of a site first |
| Reading the code with the requirements in hand found the causes of all six defects; PHPStan found none of them | Some first expected results in our system tests were wrong, not the shop | Take exact messages from the product before writing the check |
| Writing the acceptance cases first showed precisely when the fix was finished | The first version of the fix still let a refused change reach the statistics | List who else listens to an event before changing it |
