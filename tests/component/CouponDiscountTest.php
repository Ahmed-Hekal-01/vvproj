<?php
namespace Tests\Component;

use Opencart\Catalog\Model\Extension\Opencart\Total\Coupon;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeShop;

/**
 * Coupon::getTotal() calculates the discount line of an order (FR-05).
 */
final class CouponDiscountTest extends TestCase {
	private array $totals;
	private array $taxes;
	private float $total;

	private function shop(array $coupon, array $lines): FakeShop {
		$shop = new FakeShop();
		$shop->coupon = FakeShop::coupon($coupon);
		$shop->cartLines = $lines;
		$shop->session = ['coupon' => 'SAVE10'];

		return $shop;
	}

	private function calculate(FakeShop $shop, float $orderTotal, array $taxes = []): void {
		$this->totals = [];
		$this->taxes = $taxes;
		$this->total = $orderTotal;
		(new Coupon($shop->registry()))->getTotal($this->totals, $this->taxes, $this->total);
	}

	private function discount(): float {
		return array_sum(array_column($this->totals, 'value'));
	}

	// ---- Black-box ----

	#[Group('blackbox')]
	#[TestDox('TC-CD-01 10 percent of 200 is 20')]
	public function testPercentageDiscount(): void {
		$this->calculate($this->shop(['discount' => 10.0], [FakeShop::line(40, 200)]), 200);

		$this->assertEqualsWithDelta(-20, $this->discount(), 0.0001);
		$this->assertEqualsWithDelta(180, $this->total, 0.0001);
	}

	#[Group('blackbox')]
	#[TestDox('TC-CD-02 fixed 20 off 200 leaves 180')]
	public function testFixedDiscount(): void {
		$this->calculate($this->shop(['type' => 'F', 'discount' => 20.0], [FakeShop::line(40, 200)]), 200);

		$this->assertEqualsWithDelta(180, $this->total, 0.0001);
	}

	#[Group('blackbox')]
	#[TestDox('TC-CD-03 fixed discount is shared between lines and stays 20 in total')]
	public function testFixedDiscountOverSeveralLines(): void {
		$this->calculate($this->shop(['type' => 'F', 'discount' => 20.0], [FakeShop::line(40, 100), FakeShop::line(43, 500)]), 600);

		$this->assertEqualsWithDelta(-20, $this->discount(), 0.0001);
	}

	#[Group('blackbox')]
	#[TestDox('TC-CD-04 fixed discount larger than the cart never goes below zero')]
	public function testFixedDiscountIsCappedAtSubtotal(): void {
		$this->calculate($this->shop(['type' => 'F', 'discount' => 500.0], [FakeShop::line(40, 100)]), 100);

		$this->assertEqualsWithDelta(0, $this->total, 0.0001);
	}

	// ---- White-box: added after the first coverage measurement ----

	#[Group('whitebox')]
	public function testNothingHappensWithoutCouponInSession(): void {
		$shop = $this->shop([], [FakeShop::line(40, 200)]);
		$shop->session = [];
		$this->calculate($shop, 200);

		$this->assertSame([], $this->totals);
		$this->assertSame(200.0, $this->total);
	}

	#[Group('whitebox')]
	public function testRefusedCouponGivesNoDiscount(): void {
		$shop = $this->shop([], [FakeShop::line(40, 200)]);
		$shop->coupon = [];
		$this->calculate($shop, 200);

		$this->assertSame([], $this->totals);
	}

	#[Group('whitebox')]
	public function testCouponLimitedToOneProductDiscountsOnlyThatLine(): void {
		$shop = $this->shop(['discount' => 10.0], [FakeShop::line(40, 100), FakeShop::line(43, 500)]);
		$shop->couponProducts = [43];
		$this->calculate($shop, 600);

		$this->assertEqualsWithDelta(-50, $this->discount(), 0.0001);
	}

	#[Group('whitebox')]
	public function testPercentageTaxIsReducedButFixedTaxIsNot(): void {
		$shop = $this->shop(['discount' => 10.0], [FakeShop::line(40, 200, 9)]);
		$shop->taxRates = [['tax_rate_id' => 86, 'type' => 'P', 'rate' => 20], ['tax_rate_id' => 87, 'type' => 'F', 'rate' => 2]];
		$this->calculate($shop, 200, [86 => 40.0, 87 => 2.0]);

		$this->assertEqualsWithDelta([86 => 36.0, 87 => 2.0], $this->taxes, 0.0001);
	}

	#[Group('whitebox')]
	public function testFreeShippingCouponAlsoRemovesShippingCostAndItsTax(): void {
		$shop = $this->shop(['discount' => 0.0, 'shipping' => 1], [FakeShop::line(40, 200)]);
		$shop->session['shipping_method'] = ['cost' => 5.0, 'tax_class_id' => 9];
		$shop->taxRates = [['tax_rate_id' => 86, 'type' => 'P', 'rate' => 20], ['tax_rate_id' => 87, 'type' => 'F', 'rate' => 2]];
		$this->calculate($shop, 205, [86 => 41.0]);

		$this->assertEqualsWithDelta(200, $this->total, 0.0001);
		$this->assertEqualsWithDelta(40, $this->taxes[86], 0.0001);
	}

	#[Group('whitebox')]
	public function testFreeShippingWithoutShippingTax(): void {
		$shop = $this->shop(['discount' => 0.0, 'shipping' => 1], [FakeShop::line(40, 200)]);
		$shop->session['shipping_method'] = ['cost' => 5.0, 'tax_class_id' => 0];
		$this->calculate($shop, 205);

		$this->assertEqualsWithDelta(200, $this->total, 0.0001);
	}

	#[Group('whitebox')]
	public function testDiscountIsCappedAtOrderTotal(): void {
		$this->calculate($this->shop(['discount' => 100.0], [FakeShop::line(40, 200)]), 150);

		$this->assertEqualsWithDelta(0, $this->total, 0.0001);
	}
}
