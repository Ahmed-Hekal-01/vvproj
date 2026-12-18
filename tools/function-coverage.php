<?php
// Prints statement and branch coverage of the two white-box functions.
// Usage: function-coverage.php <label> <file made by phpunit --coverage-php>
require '/opt/vv/vendor/autoload.php';

[, $label, $file] = $argv;
$coverage = require $file;
$coverage = is_array($coverage) ? $coverage['codeCoverage'] : $coverage;
$data = $coverage instanceof \SebastianBergmann\CodeCoverage\CodeCoverage ? $coverage->getData() : $coverage;
$lines = $data->lineCoverage();
$functions = $data->functionCoverage();

$targets = [
	'Coupon::getCoupon (eligibility)' => ['/var/www/html/catalog/model/marketing/coupon.php', 'getCoupon'],
	'Coupon::getTotal (discount)'     => ['/var/www/html/extension/opencart/catalog/model/total/coupon.php', 'getTotal']
];

echo "White-box coverage: $label (" . date('Y-m-d') . ")\n";

foreach ($targets as $name => [$path, $method]) {
	foreach ($functions[$path] as $key => $function) {
		if (!str_ends_with($key, "->$method")) {
			continue;
		}

		$branches = array_map(fn (object $b): array => get_object_vars($b), $function->branches);
		$first = min(array_column($branches, 'line_start'));
		$last = max(array_column($branches, 'line_end'));
		$statements = array_filter($lines[$path], fn (?array $tests, int $line): bool => $tests !== null && $line >= $first && $line <= $last, ARRAY_FILTER_USE_BOTH);
		$missedLines = array_keys(array_filter($statements, fn (array $tests): bool => !$tests));
		$missedBranches = array_filter($branches, fn (array $b): bool => !$b['hit']);

		printf(
			"\n%s\n  statements %d/%d = %.1f%%\n  branches   %d/%d = %.1f%%\n  lines never run: %s\n  branches never run (by line): %s\n",
			$name,
			count($statements) - count($missedLines), count($statements), 100 * (1 - count($missedLines) / count($statements)),
			count($branches) - count($missedBranches), count($branches), 100 * (1 - count($missedBranches) / count($branches)),
			implode(', ', $missedLines) ?: 'none',
			implode(', ', array_map(fn (array $b): string => $b['line_start'] . '-' . $b['line_end'], $missedBranches)) ?: 'none'
		);
	}
}
