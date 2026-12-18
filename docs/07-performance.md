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

## Result: all four criteria are met

| Criterion | Worst measured value | Result |
|---|---|---|
| PC-1: p95 ≤ 500 ms at 1 and 10 users | 53 ms | Met |
| PC-2: p95 ≤ 1000 ms at 30 users | 59 ms | Met |
| PC-3: errors below 1% | 0.00% | Met |
| PC-4: throughput grows at least 2.4 times from 10 to 30 users | 2.94 times | Met |

![Mean p95 response time and throughput at 1, 10 and 30 users](../performance/results/chart.svg)

| Users | Run | Requests | p95 (ms) | Throughput (req/s) | Errors |
|---|---|---|---|---|---|
| 1 | 1 | 55 | 51 | 0.9 | 0.00% |
| 1 | 2 | 57 | 53 | 1.0 | 0.00% |
| 1 | 3 | 52 | 52 | 0.9 | 0.00% |
| **1** | **mean** | | **52** | **0.9** | **0.00%** |
| 10 | 1 | 564 | 53 | 9.5 | 0.00% |
| 10 | 2 | 555 | 51 | 9.4 | 0.00% |
| 10 | 3 | 561 | 51 | 9.6 | 0.00% |
| **10** | **mean** | | **52** | **9.5** | **0.00%** |
| 30 | 1 | 1652 | 59 | 27.8 | 0.00% |
| 30 | 2 | 1671 | 55 | 28.3 | 0.00% |
| 30 | 3 | 1657 | 54 | 27.9 | 0.00% |
| **30** | **mean** | | **56** | **28.0** | **0.00%** |

p95 of each step in ms, all three runs together:

| Step | 1 user | 10 users | 30 users |
|---|---|---|---|
| 01 Home | 58 | 45 | 779 |
| 02 Search | 53 | 56 | 63 |
| 03 Product | 43 | 44 | 49 |
| 04 Add to cart | 14 | 13 | 12 |
| 05 Cart | 56 | 55 | 63 |
| 06 Checkout | 43 | 44 | 47 |
| 07 Save guest | 14 | 14 | 14 |
| 08 Shipping quote | 12 | 12 | 12 |
| 09 Save shipping | 13 | 11 | 10 |
| 10 Payment methods | 15 | 14 | 14 |
| 11 Save payment | 10 | 11 | 11 |
| 12 Review order | 18 | 17 | 16 |
| 13 Place order | 26 | 26 | 25 |

Raw measurements: [`performance/results`](../performance/results), one CSV file per run. 6824 requests in total.

## Interpretation

- **Response time stays flat.** Mean p95 goes from 52 ms at 1 user to 56 ms at 30 users.
- **Throughput grows with the users**, 2.94 times from 10 to 30. The shop was not at its limit, so this
  experiment does not show where the limit is.
- **One weak spot.** At 30 users the home page has a p95 of 779 ms. All 45 requests slower than 200 ms were home page
  requests in the first 6 seconds, while the users arrived. After that, no home page took longer than 56 ms. A likely cause is
  Apache starting new worker processes for the sudden arrivals. We did not verify this.
- The overall p95 hides that weak spot, because the home page is only one of thirteen steps. This is why the table per step matters.

## Limits

JMeter and the shop ran on the same computer (16 CPU threads, 15 GB memory), so network time is missing. The catalog is
small and each run is one minute. The results allow comparison between levels, but do not predict a production server.
The order guard was on.
