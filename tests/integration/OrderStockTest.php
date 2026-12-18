<?php
namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\RealShop;
use Tests\Support\ShopTestCase;

/** Cart, Order and Catalog stock (FR-06, FR-07, FR-08). */
final class OrderStockTest extends ShopTestCase {
	#[TestDox('TC-IN-08 confirming an order reduces stock')]
	public function testConfirmingAnOrderReducesStock(): void {
		$this->shop->get('cart')->add(self::IPHONE, 3);
		$order = $this->createOrder();
		$this->assertSame(10, $this->stock(self::IPHONE), 'an unconfirmed order reserves nothing');

		$this->setStatus($order, self::PENDING);

		$this->assertSame(7, $this->stock(self::IPHONE));
	}

	#[TestDox('TC-IN-09 cancelling an order returns stock')]
	public function testCancellingAnOrderReturnsStock(): void {
		$this->shop->get('cart')->add(self::IPHONE, 3);
		$order = $this->createOrder();
		$this->setStatus($order, self::PENDING);

		$this->setStatus($order, self::CANCELED);

		$this->assertSame(10, $this->stock(self::IPHONE));
	}

	#[TestDox('TC-IN-10 processing an order does not reduce stock twice')]
	public function testProcessingAnOrderDoesNotReduceStockTwice(): void {
		$this->shop->get('cart')->add(self::IPHONE, 3);
		$order = $this->createOrder();

		foreach ([self::PENDING, self::PROCESSING, self::SHIPPED, self::COMPLETE] as $status) {
			$this->setStatus($order, $status);
		}

		$this->assertSame(7, $this->stock(self::IPHONE));
		$this->assertSame(self::COMPLETE, $this->orderStatus($order));
	}

	#[TestDox('TC-IN-11 coupon use is recorded and released on cancel')]
	public function testCouponUseIsRecordedAndReleasedOnCancel(): void {
		$this->shop->get('cart')->add(self::IPHONE, 2);
		$this->shop->get('session')->data['coupon'] = 'ONCE';
		$order = $this->createOrder();
		$uses = fn (): int => (int)RealShop::db()->query('SELECT COUNT(*) AS n FROM oc_coupon_history')->row['n'];

		$this->setStatus($order, self::PENDING);
		$this->assertSame(1, $uses());

		$this->setStatus($order, self::CANCELED);
		$this->assertSame(0, $uses());
	}

	#[TestDox('TC-IN-12 last unit cannot be sold twice')]
	public function testLastUnitCannotBeSoldTwice(): void {
		$first = RealShop::visitor();
		$second = RealShop::visitor();
		$orders = [];

		foreach ([$first, $second] as $visitor) {
			$visitor->get('cart')->add(self::HTC, 1);
			$this->assertTrue($visitor->get('cart')->hasStock());
			$orders[] = $this->createOrder($visitor);
		}

		foreach ($orders as $order) {
			$this->setStatus($order, self::PENDING);
		}

		$this->knownDefect('DEF-02', fn () => $this->assertGreaterThanOrEqual(0, $this->stock(self::HTC), 'stock must not become negative'));
	}
}
