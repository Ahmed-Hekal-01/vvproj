# Testing OpenCart end to end

CSC411 Software Verification and Validation, E-JUST. The team tests **OpenCart 4.1.0.4**
(commit `3b0597ec91cae3de040a63fee3834a6d910372ea`) against eleven documented requirements.

**Recommendation: no-go** for OpenCart as shipped. The reasons are in the [completion report](docs/08-completion-report.md).

## Run it

You need Docker with Compose. Nothing else, except JMeter 5.6 for the performance experiment.

```bash
./vv test        # starts the shop and runs every functional test
```

The first run downloads and builds the images, which takes several minutes.

| Command | What it does |
|---|---|
| `./vv up` | Start the shop: http://localhost:8411, admin at `/admin` (admin / admin123) |
| `./vv component`, `integration`, `system`, `acceptance` | One test level |
| `./vv static` | Static analysis |
| `./vv coverage` | White-box coverage, initial and final |
| `./vv defects` | Reproduce every reported defect |
| `./vv perf` | Performance experiment, about 12 minutes |
| `./vv evidence` | Full run that also updates the logs and the traceability document |
| `./vv reset` / `./vv down` | Restore the test data / delete everything |

Watch the browser tests live at http://localhost:7900 (password `secret`). On Windows, run the commands in WSL.

A test that shows a reported, open defect appears as "incomplete" (`∅`) or `XFAIL` and does not stop the run.
If such a defect disappears, the run fails, so the marker cannot become outdated.

## Documents

| Artifact | Where |
|---|---|
| Requirements and architecture | [docs/01](docs/01-requirements.md) |
| Test plan, risk register | [docs/02](docs/02-test-plan.md) |
| Requirements review, static analysis | [docs/03](docs/03-static-testing.md) |
| EP, BVA, decision table, state model, white-box | [docs/04](docs/04-test-design.md) |
| Test cases, results, traceability | [docs/05](docs/05-traceability.md) |
| Defects, root causes, confirmation, regression | [docs/06](docs/06-defects.md) |
| Performance | [docs/07](docs/07-performance.md) |
| Completion report, CI evidence, retrospective | [docs/08](docs/08-completion-report.md) |
| ATDD cases and BDD scenarios | [tests/acceptance/features](tests/acceptance/features) |
| TDD history | Commits that start with "TDD", outputs in [evidence/tdd](evidence/tdd) |
| Approved SUT document, project brief | [docs/submitted](docs/submitted) |

## Folders

| Folder | Content |
|---|---|
| `docker/` | The test environment and its seed data |
| `extension/ejust/` | The order guard: our fix for DEF-01, written test-first |
| `tests/` | Automated tests by level |
| `performance/` | JMeter script and measurements |
| `evidence/` | Output of our own runs |
| `tools/` | Scripts behind `./vv` |

## Team

| Member | ID | Responsible for | Guide |
|---|---|---|---|
| Ahmed Hekal | 320230170 | Part 1: code-level testing | [part-1](docs/team/part-1-ahmed-hekal.md) |
| Mostafa Eissa | 320230181 | Part 2: behaviour-level testing | [part-2](docs/team/part-2-mostafa-eissa.md) |
| Abdallah Qasem | 320230213 | Part 3: quality risk and release | [part-3](docs/team/part-3-abdallah-qasem.md) |
