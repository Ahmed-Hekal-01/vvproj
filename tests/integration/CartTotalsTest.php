<?php
namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\ShopTestCase;

/** Cart, Tax and Coupon together produce the order totals (FR-04, FR-05, BR-02). */
final class CartTotalsTest extends ShopTestCase {
	#[TestDox('TC-IN-05 coupon reduces subtotal and tax')]
	public function testCouponReducesSubtotalAndTax(): void {
		$this->shop->get('cart')->add(self::IPHONE, 2);
		$this->shop->get('session')->data['coupon'] = 'SAVE10';

		$totals = $this->totals();

		$this->assertEqualsWithDelta(200, $totals['sub_total'], 0.0001);
		$this->assertEqualsWithDelta(-20, $totals['coupon'], 0.0001);
		// VAT 20 % of 180 = 36, plus the fixed eco tax of 2
		$this->assertEqualsWithDelta(38, $totals['tax'], 0.0001);
		$this->assertEqualsWithDelta(218, $totals['total'], 0.0001);
	}

	#[TestDox('TC-IN-06 coupon stops working when cart drops below minimum')]
	public function testCouponStopsWorkingWhenCartDropsBelowMinimum(): void {
		$cart = $this->shop->get('cart');
		$cart->add(self::IPHONE, 2);
		$this->shop->get('session')->data['coupon'] = 'FIXED20'; // needs 200
		$this->assertArrayHasKey('coupon', $this->totals());

		$cart->update((int)array_key_first($cart->getProducts()), 1);

		$this->assertArrayNotHasKey('coupon', $this->totals());
	}

	#[TestDox('TC-IN-07 line prices add up to the order total')]
	public function testLinePricesAddUpToTheOrderTotal(): void {
		$this->shop->get('cart')->add(self::IPHONE, 2);

		$linePrices = $this->shop->get('cart')->getTotal(); // price with tax × quantity, as shown on each line

		$this->knownDefect('DEF-05', fn () => $this->assertEqualsWithDelta($linePrices, $this->totals()['total'], 0.0001));
	}
}
