# 7. Performance

## Acceptance criteria

Written and committed before the first measured run.

| ID | Criterion | Applies at |
|---|---|---|
| PC-1 | p95 response time ≤ 500 ms | 1 and 10 users |
| PC-2 | p95 response time ≤ 1000 ms | 30 users |
| PC-3 | Error rate below 1% | every level |
| PC-4 | Throughput at 30 users at least 2.4 times the throughput at 10 users (80% of the ideal 3 times) | 30 users |

## Workload

One virtual customer opens the home page, searches, opens a product, adds it to the cart and buys it as a
guest: 13 requests, each checked for its expected content. Between requests the customer waits 0.5 to 1.5
seconds. Every loop is a new visitor.

| Level | Why |
|---|---|
| 1 user | Baseline without competition |
| 10 users | A normal busy hour of a small shop |
| 30 users | A sale campaign, three times normal |

Each level runs for 60 seconds, three times, with fresh data and a warm-up. Script: `performance/shop.jmx`.
Only the local shop is contacted.
