# Part 1: code-level testing (Ahmed Hekal)

You can explain how the environment works, what static analysis found, how the component tests isolate code,
what coverage means, and how the fix was built test-first.

## Your files

| Topic | Files |
|---|---|
| Environment | `docker-compose.yml`, `docker/`, `vv` |
| Static analysis | `docs/03-static-testing.md` sections B and C, `phpstan-*.neon` |
| Component tests | `tests/component/`, `tests/support/FakeShop.php` |
| White-box coverage | `docs/04-test-design.md` section E, `tools/coverage.sh`, `evidence/coverage/` |
| TDD fix | `extension/ejust/`, `evidence/tdd/`, commits that start with "TDD" |
| CI | `.github/workflows/ci.yml` |

## How it works

1. **Environment.** The Dockerfile downloads one exact OpenCart commit. At each start the shop is installed into an
   in-memory database and `seed.sql` adds known data. Everyone therefore tests the same thing.
2. **Component tests** run one class without a database. `FakeShop` plays the cart, customer and database,
   and each test sets only the values it needs.
3. **Coverage** is measured twice: with the black-box tests only, then with the tests we added for the gaps.
4. **The order guard.** `OrderTransition` holds the table of permitted changes. OpenCart announces an event before it
   saves a status; `event/order_guard.php` listens, asks the table, and redirects a forbidden call to a method that saves nothing.

## Review it yourself

1. Run `./vv up`, `./vv static`, `./vv component` and `./vv coverage`.
2. In `OrderTransition`, allow Pending → Complete. Run `./vv component`: which tests fail? Undo it.
3. Read the TDD commits in order: `git log --reverse --oneline --grep TDD`. Open one red commit with `git show`.
4. Check three rows of the PHPStan table against the source and decide if you agree with the verdict.

## Questions you should be able to answer

- Why does 100% branch coverage of `getCoupon()` still leave a defect? *Coverage shows that a line ran, not that
  its rule is right. DEF-04 is on a covered line.*
- Why are two branches of `getTotal()` not covered? *They are a safety net that the normal order of totals never reaches.*
- Why does the guard run at sort order -1? *OpenCart's e-mail and statistics listeners use the same event. They must
  not see a refused change (TDD cycle 5).*
- Why is the fix an extension? *OpenCart stays unmodified, so we can switch the fix off and show the original defect.*
