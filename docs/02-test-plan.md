# 2. Test plan and risk register

## Objectives

1. Find out whether OpenCart 4.1.0.4 meets FR-01 to FR-08 and BR-01 to BR-03.
2. Report every genuine defect with evidence that anyone can reproduce.
3. Give an evidence-based go/no-go recommendation.

## Scope

| In scope | Out of scope, and why |
|---|---|
| Catalog browsing and search, cart, coupon, guest and account checkout, order status changes, stock | Real payment gateways: they need third-party accounts. Cash on delivery is used. |
| One small fix built with TDD: the order-transition guard | Email delivery, SEO, multi-store, languages, subscriptions, rewards: not in the approved requirements |
| Local performance of browsing, cart and checkout | Security testing and production-size load: no approval and no production-like hardware |

## Test levels and tools

| Level | What it proves | Tool | Location |
|---|---|---|---|
| Static | Code problems without running it | PHPStan 2 | `tools/static-analysis.sh` |
| Component | One class alone, with fake collaborators | PHPUnit 12 | `tests/component` |
| Integration | Real modules and a real database together | PHPUnit 12 | `tests/integration` |
| System | The whole running shop, over HTTP and in Firefox | pytest, Selenium | `tests/system` |
| Acceptance | Business needs in plain language | pytest-bdd, Selenium | `tests/acceptance` |
| Performance | Speed under 1, 10 and 30 users | JMeter 5.6 | `performance` |

## Environment and test data

Everything except JMeter runs in Docker, so every machine tests the same thing: PHP 8.3 with Apache,
MariaDB 11.4 and Firefox. The database lives in memory and is installed again at every start.
`docker/seed/seed.sql` sets known products, coupons and one customer, and `./vv reset` restores them.

## Responsibilities

Each member owns one part: understands it, reviews it, reruns it and can defend it.
The detailed guides are in [docs/team](team/).

| Part | Owner | ID | Covers |
|---|---|---|---|
| 1. Code-level testing | Ahmed Hekal | 320230170 | Environment, static analysis, component tests, white-box coverage, TDD fix, CI |
| 2. Behaviour-level testing | Mostafa Eissa | 320230181 | Requirements, black-box design, system tests, ATDD and BDD, traceability |
| 3. Quality risk and release | Abdallah Qasem | 320230213 | Risks, integration tests, performance, defects, regression, completion report |

## Schedule

Stages run in this order. Actual dates are in the Git history.

| Stage | Output | Finished when |
|---|---|---|
| 1 | Plan, requirements, risks | Documents reviewed |
| 2 | Static testing | Findings classified |
| 3 | Black-box design, before reading the code for that feature | Tables complete |
| 4 | Component and integration tests, coverage | Initial and final coverage recorded |
| 5 | ATDD cases, then the TDD fix | Three red-green-refactor cycles in Git |
| 6 | System and acceptance tests | All run from one command |
| 7 | Performance | Three levels, three runs each |
| 8 | Defects, regression, completion | Recommendation written |

## Entry criteria

- The approved requirements are numbered and reviewed.
- `./vv up` starts a healthy shop and `./vv reset` restores the data.

## Exit criteria

- All planned tests have run, and every failure is explained by a reported defect.
- The minimum counts are met: 10 component, 5 integration, 5 system, 3 acceptance.
- Every requirement has at least one test in the traceability matrix.
- Performance results are judged against criteria written before the run.

For a **go** decision: no open defect of Critical or High severity against an approved requirement.

## Risk register

Likelihood (L) and impact (I) run from 1 to 5. Priority = L × I: 15 or more is High, 8 to 14 Medium, below 8 Low.

| ID | Risk | L | I | Score | Priority | Testing response |
|---|---|---|---|---|---|---|
| R-01 | Stock is oversold when two customers buy the last unit | 3 | 5 | 15 | High | Integration and system test with two sessions and one unit |
| R-02 | Orders jump to an illegal status, so stock and reports become wrong | 4 | 4 | 16 | High | State transition tests over every pair of states; TDD fix |
| R-03 | Coupon discount applied when it should not be, losing revenue | 3 | 5 | 15 | High | Decision table, boundary tests on the minimum |
| R-04 | Valid coupon refused, so customers complain | 3 | 3 | 9 | Medium | Date boundaries: first day and last day |
| R-05 | Invalid quantities (0, negative, text) reach the cart | 4 | 3 | 12 | Medium | EP and BVA on quantity |
| R-06 | Wrong tax or total shown or charged | 3 | 5 | 15 | High | Component tests on tax, integration test on totals |
| R-07 | Order accepted with missing customer or address data | 2 | 4 | 8 | Medium | Checkout field validation tests |
| R-08 | Cancelling an order does not return the stock | 2 | 4 | 8 | Medium | Integration test on cancel |
| R-09 | Checkout becomes slow or fails under load | 3 | 4 | 12 | Medium | JMeter at 1, 10 and 30 users |
| R-10 | Login accepts wrong credentials | 1 | 5 | 5 | Low | Negative login tests |
| R-11 | Browser tests fail at random and hide real failures | 4 | 3 | 12 | Medium | Explicit waits only, fresh data for each test |
| R-12 | Results differ between team machines | 3 | 3 | 9 | Medium | Docker, pinned versions, seeded data |
| R-13 | A fix breaks working behaviour | 3 | 4 | 12 | Medium | Full regression after every change, CI on each push |
