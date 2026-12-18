<?php
namespace Tests\Component;

use Opencart\System\Engine\Registry;
use Opencart\System\Library\Cart\Tax;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/** Tax library: the price customers see (FR-01, FR-04). */
final class TaxTest extends TestCase {
	private function tax(array $rates): Tax {
		$registry = new Registry();
		$registry->set('config', new class() {
			public function get(string $key): int { return 1; }
		});
		$registry->set('db', new class($rates) {
			public function __construct(private array $rates) {}
			public function query(string $sql): object { return (object)['rows' => $this->rates]; }
		});
		$tax = new Tax($registry);
		$tax->setShippingAddress(222, 3563);

		return $tax;
	}

	private static function rate(int $id, string $type, float $rate): array {
		return ['tax_class_id' => 9, 'tax_rate_id' => $id, 'name' => "rate $id", 'rate' => $rate, 'type' => $type, 'priority' => 1];
	}

	public static function prices(): array {
		return [
			'TC-TX-01 percentage only'      => [[self::rate(1, 'P', 20)], 100, 120],
			'TC-TX-02 fixed only'           => [[self::rate(2, 'F', 2)], 100, 102],
			'TC-TX-03 percentage and fixed' => [[self::rate(1, 'P', 20), self::rate(2, 'F', 2)], 100, 122],
			'TC-TX-04 price zero'           => [[self::rate(1, 'P', 20)], 0, 0],
			'TC-TX-05 no tax rule'          => [[], 100, 100]
		];
	}

	#[DataProvider('prices')]
	public function testPriceWithTax(array $rates, float $price, float $expected): void {
		$this->assertEqualsWithDelta($expected, $this->tax($rates)->calculate($price, 9), 0.0001);
	}

	#[TestDox('TC-TX-06 tax can be switched off')]
	public function testTaxSwitchedOff(): void {
		$this->assertSame(100.0, $this->tax([self::rate(1, 'P', 20)])->calculate(100, 9, false));
	}
}
