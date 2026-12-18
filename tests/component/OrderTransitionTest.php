<?php
namespace Tests\Component;

use Opencart\System\Library\Extension\Ejust\OrderTransition;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** BR-03: which order status changes are permitted. Developed test-first. */
final class OrderTransitionTest extends TestCase {
	private const NEW = 0;
	private const PENDING = 1;
	private const PROCESSING = 2;
	private const SHIPPED = 3;
	private const COMPLETE = 5;
	private const CANCELED = 7;

	private const PERMITTED = [
		[self::NEW, self::PENDING],
		[self::PENDING, self::PROCESSING],
		[self::PENDING, self::CANCELED],
		[self::PROCESSING, self::SHIPPED],
		[self::SHIPPED, self::COMPLETE]
	];

	/** Every pair of different states: 6 states × 5 others = 30 cells of the state table. */
	public static function everyTransition(): array {
		$states = ['new' => self::NEW, 'Pending' => self::PENDING, 'Processing' => self::PROCESSING, 'Shipped' => self::SHIPPED, 'Complete' => self::COMPLETE, 'Canceled' => self::CANCELED];
		$cases = [];

		foreach ($states as $fromName => $from) {
			foreach ($states as $toName => $to) {
				if ($from !== $to) {
					$cases["TC-ST-C $fromName to $toName"] = [$from, $to, in_array([$from, $to], self::PERMITTED)];
				}
			}
		}

		return $cases;
	}

	#[DataProvider('everyTransition')]
	public function testEveryTransitionBetweenStates(int $from, int $to, bool $permitted): void {
		$this->assertSame($permitted, (new OrderTransition())->isPermitted($from, $to));
	}
}
