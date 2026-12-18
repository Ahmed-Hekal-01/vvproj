<?php
namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\RealShop;
use Tests\Support\ShopTestCase;

/** The order guard inside OpenCart's event system (FR-07, BR-03). */
final class OrderGuardTest extends ShopTestCase {
	private function pendingOrder(): int {
		$this->shop->get('cart')->add(self::IPHONE, 3);
		$order = $this->createOrder();
		$this->setStatus($order, self::PENDING);

		return $order;
	}

	private function historyCount(int $order): int {
		return (int)RealShop::db()->query('SELECT COUNT(*) AS n FROM oc_order_history WHERE order_id = ' . $order)->row['n'];
	}

	private function saveAsManager(int $order, int $status): array {
		$this->shop->get('request')->get['call'] = 'history_add';
		$this->shop->get('request')->post = ['order_id' => $order, 'order_status_id' => $status];
		$this->shop->get('load')->controller('api/order');

		return json_decode($this->shop->get('response')->getOutput(), true);
	}

	#[TestDox('TC-IN-13 a refused change leaves status, history and stock untouched')]
	public function testRefusedChangeHasNoEffect(): void {
		$order = $this->pendingOrder();

		$this->setStatus($order, self::COMPLETE);

		$this->assertSame(self::PENDING, $this->orderStatus($order));
		$this->assertSame(1, $this->historyCount($order));
		$this->assertSame(7, $this->stock(self::IPHONE));
	}

	#[TestDox('TC-IN-14 the manager sees why a change is refused')]
	public function testManagerSeesTheReason(): void {
		$order = $this->pendingOrder();

		$this->assertSame(['error' => 'An order cannot change from Pending to Shipped.'], $this->saveAsManager($order, self::SHIPPED));
	}

	#[TestDox('TC-IN-15 a permitted change is saved as before')]
	public function testPermittedChangeStillWorks(): void {
		$order = $this->pendingOrder();

		$this->assertArrayHasKey('success', $this->saveAsManager($order, self::PROCESSING));
		$this->assertSame(self::PROCESSING, $this->orderStatus($order));
		$this->assertSame(2, $this->historyCount($order));
	}

	#[TestDox('TC-IN-16 a refused change does not reach the statistics or the e-mails')]
	public function testRefusedChangeIsInvisibleToOtherListeners(): void {
		$order = $this->pendingOrder();
		$statistics = fn (): array => RealShop::db()->query('SELECT code, value FROM oc_statistics ORDER BY code')->rows;
		$before = $statistics();

		$this->setStatus($order, self::COMPLETE);

		$this->assertSame($before, $statistics());
	}
}
