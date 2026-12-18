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

| Criterion | Worst measured value | Result |
|---|---|---|
| PC-1: p95 ≤ 500 ms at 1 and 10 users | 53 ms | Met |
| PC-2: p95 ≤ 1000 ms at 30 users | 59 ms | Met |
| PC-3: errors below 1% | 0.00% | Met |
| PC-4: throughput grows at least 2.4 times from 10 to 30 users | 2.94 times | Met |
