"""Turns the raw JMeter files into summary.md and chart.svg. Standard library only."""
import csv
import math
import pathlib

RESULTS = pathlib.Path(__file__).parent / "results"
LEVELS, RUNS = (1, 10, 30), (1, 2, 3)
LIMIT = {1: 500, 10: 500, 30: 1000}


def p95(values):
    """Nearest-rank percentile: 95% of requests were at least this fast."""
    return sorted(values)[math.ceil(0.95 * len(values)) - 1]


def read(users, run):
    with open(RESULTS / f"users-{users}-run-{run}.csv", newline="", encoding="utf-8") as f:
        rows = list(csv.DictReader(f))
    start = min(int(r["timeStamp"]) for r in rows)
    end = max(int(r["timeStamp"]) + int(r["elapsed"]) for r in rows)
    return {
        "rows": rows, "requests": len(rows), "p95": p95([int(r["elapsed"]) for r in rows]),
        "errors": 100 * sum(r["success"] != "true" for r in rows) / len(rows),
        "throughput": len(rows) / ((end - start) / 1000),
    }


data = {(u, r): read(u, r) for u in LEVELS for r in RUNS}
mean = {u: {k: sum(data[u, r][k] for r in RUNS) / 3 for k in ("p95", "errors", "throughput")} for u in LEVELS}

out = ["| Users | Run | Requests | p95 (ms) | Throughput (req/s) | Errors |", "|---|---|---|---|---|---|"]
for u in LEVELS:
    for r in RUNS:
        d = data[u, r]
        out.append(f"| {u} | {r} | {d['requests']} | {d['p95']} | {d['throughput']:.1f} | {d['errors']:.2f}% |")
    m = mean[u]
    out.append(f"| **{u}** | **mean** | | **{m['p95']:.0f}** | **{m['throughput']:.1f}** | **{m['errors']:.2f}%** |")

out += ["", "p95 of each step in ms, all three runs together:", "", "| Step | 1 user | 10 users | 30 users |", "|---|---|---|---|"]
for label in sorted({r["label"] for r in data[30, 1]["rows"]}):
    cells = [p95([int(x["elapsed"]) for r in RUNS for x in data[u, r]["rows"] if x["label"] == label]) for u in LEVELS]
    out.append(f"| {label} | " + " | ".join(map(str, cells)) + " |")

ratio = mean[30]["throughput"] / mean[10]["throughput"]
worst = {u: max(data[u, r]["p95"] for r in RUNS) for u in LEVELS}
errors = max(d["errors"] for d in data.values())
verdict = lambda ok: "Met" if ok else "**Not met**"
out += ["", "| Criterion | Worst measured value | Result |", "|---|---|---|",
        f"| PC-1: p95 ≤ 500 ms at 1 and 10 users | {max(worst[1], worst[10])} ms | {verdict(max(worst[1], worst[10]) <= 500)} |",
        f"| PC-2: p95 ≤ 1000 ms at 30 users | {worst[30]} ms | {verdict(worst[30] <= 1000)} |",
        f"| PC-3: errors below 1% | {errors:.2f}% | {verdict(errors < 1)} |",
        f"| PC-4: throughput grows at least 2.4 times from 10 to 30 users | {ratio:.2f} times | {verdict(ratio >= 2.4)} |"]
(RESULTS / "summary.md").write_text("\n".join(out) + "\n", encoding="utf-8")


def panel(x, title, key, digits):
    top = max(data[k][key] for k in data) * 1.15
    y = lambda v: 250 - 170 * v / top
    s = [f'<text x="{x}" y="50" class="t">{title}</text>', f'<line x1="{x}" y1="250" x2="{x + 300}" y2="250" stroke="#c3c2b7"/>']
    for i, u in enumerate(LEVELS):
        cx, value = x + 50 + i * 100, mean[u][key]
        h = 250 - y(value)
        s.append(f'<path d="M{cx - 12} 250V{250 - h + 4:.1f}q0 -4 4 -4h16q4 0 4 4V250z" fill="#257de0"/>')
        high = min(y(data[u, r][key]) for r in RUNS)
        s += [f'<circle cx="{cx + 24}" cy="{y(data[u, r][key]):.1f}" r="4" fill="none" stroke="#666666" stroke-width="1.5"/>' for r in RUNS]
        s.append(f'<text x="{cx}" y="{min(high, y(value)) - 10:.1f}" class="v">{value:.{digits}f}</text>')
        s.append(f'<text x="{cx}" y="270" class="a">{u} user{"s" if u > 1 else ""}</text>')
    return "".join(s)


svg = ('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 720 310" font-family="system-ui, sans-serif">'
       '<style>.t{font-size:14px;font-weight:600;fill:#191919}.v{font-size:13px;fill:#191919;text-anchor:middle}'
       '.a{font-size:12px;fill:#666666;text-anchor:middle}</style><rect width="720" height="310" fill="#ffffff"/>'
       + panel(30, "p95 response time (ms)", "p95", 0) + panel(390, "Throughput (requests per second)", "throughput", 1)
       + '<text x="360" y="298" class="a">Bar and number: mean of three runs. Circles: the individual runs.</text></svg>')
(RESULTS / "chart.svg").write_text(svg, encoding="utf-8")
print((RESULTS / "summary.md").read_text(encoding="utf-8"))
