<?php
namespace Tests\Component;

use Opencart\Catalog\Model\Marketing\Coupon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeShop;
use Tests\Support\KnownDefect;

/**
 * Coupon::getCoupon() decides whether a coupon may be used (FR-05, BR-02).
 * It returns the coupon, or an empty array when the coupon is refused.
 */
final class CouponEligibilityTest extends TestCase {
	use KnownDefect;

	private function isAccepted(FakeShop $shop): bool {
		return (bool)(new Coupon($shop->registry()))->getCoupon('SAVE10');
	}

	private function shopWithSubtotal(float $subtotal, array $coupon = []): FakeShop {
		$shop = new FakeShop();
		$shop->coupon = FakeShop::coupon($coupon);
		$shop->cartLines = [FakeShop::line(40, $subtotal)];

		return $shop;
	}

	// ---- Black-box: decision table (docs/04-test-design.md) ----

	public static function decisionTable(): array {
		// enabled, dates valid, minimum met => accepted
		return [
			'TC-DT-01 rule 1: all conditions true' => [true, true, true, true],
			'TC-DT-02 rule 2: minimum not met'     => [true, true, false, false],
			'TC-DT-03 rule 3: outside dates'       => [true, false, true, false],
			'TC-DT-04 rule 4: dates and minimum'   => [true, false, false, false],
			'TC-DT-05 rule 5: disabled'            => [false, true, true, false],
			'TC-DT-06 rule 6: disabled, minimum'   => [false, true, false, false],
			'TC-DT-07 rule 7: disabled, dates'     => [false, false, true, false],
			'TC-DT-08 rule 8: all false'           => [false, false, false, false]
		];
	}

	#[Group('blackbox')]
	#[DataProvider('decisionTable')]
	public function testDecisionTable(bool $enabled, bool $datesValid, bool $minimumMet, bool $accepted): void {
		$shop = $this->shopWithSubtotal($minimumMet ? 150 : 50, $datesValid ? [] : ['date_end' => date('Y-m-d', strtotime('-1 day'))]);

		if (!$enabled) {
			$shop->coupon = []; // getCouponByCode() filters on status = 1, so a disabled coupon is not found
		}

		$this->assertSame($accepted, $this->isAccepted($shop));
	}

	// ---- Black-box: boundary values on the minimum subtotal (100.00) ----

	public static function minimumBoundary(): array {
		return [
			'TC-BV-11 just below' => [99.99, false],
			'TC-BV-12 exactly on' => [100.00, true],
			'TC-BV-13 just above' => [100.01, true]
		];
	}

	#[Group('blackbox')]
	#[DataProvider('minimumBoundary')]
	public function testMinimumSubtotalBoundary(float $subtotal, bool $accepted): void {
		$this->assertSame($accepted, $this->isAccepted($this->shopWithSubtotal($subtotal)));
	}

	// ---- Black-box: boundary values on the validity dates ----

	public static function dateBoundary(): array {
		return [
			'TC-BV-14 starts tomorrow'  => ['+1 day', '+30 days', false],
			'TC-BV-15 starts today'     => ['today', '+30 days', true],
			'TC-BV-17 ended yesterday'  => ['-30 days', '-1 day', false]
		];
	}

	#[Group('blackbox')]
	#[DataProvider('dateBoundary')]
	public function testValidityDateBoundary(string $start, string $end, bool $accepted): void {
		$shop = $this->shopWithSubtotal(150, ['date_start' => date('Y-m-d', strtotime($start)), 'date_end' => date('Y-m-d', strtotime($end))]);

		$this->assertSame($accepted, $this->isAccepted($shop));
	}

	#[Group('blackbox')]
	#[TestDox('TC-BV-16 coupon is accepted on its last valid day')]
	public function testLastValidDay(): void {
		$shop = $this->shopWithSubtotal(150, ['date_end' => date('Y-m-d')]);

		$this->knownDefect('DEF-04', fn () => $this->assertTrue($this->isAccepted($shop), 'A coupon must work on its end date'));
	}

	// ---- White-box: added after the first coverage measurement ----

	#[Group('whitebox')]
	public function testCouponWithoutDatesNeverExpires(): void {
		$this->assertTrue($this->isAccepted($this->shopWithSubtotal(150, ['date_start' => '0000-00-00', 'date_end' => '0000-00-00'])));
	}

	public static function totalUses(): array {
		return ['one use left' => [2, 1, true], 'limit reached' => [2, 2, false]];
	}

	#[Group('whitebox')]
	#[DataProvider('totalUses')]
	public function testTotalUsageLimit(int $limit, int $used, bool $accepted): void {
		$shop = $this->shopWithSubtotal(150, ['uses_total' => $limit]);
		$shop->usesTotal = $used;

		$this->assertSame($accepted, $this->isAccepted($shop));
	}

	public static function customerUses(): array {
		return ['one use left' => [2, 1, true], 'limit reached' => [2, 2, false], 'no limit' => [0, 9, true]];
	}

	#[Group('whitebox')]
	#[DataProvider('customerUses')]
	public function testUsageLimitPerCustomer(int $limit, int $used, bool $accepted): void {
		$shop = $this->shopWithSubtotal(150, ['uses_customer' => $limit]);
		$shop->customerId = 1;
		$shop->usesByCustomer = $used;

		$this->assertSame($accepted, $this->isAccepted($shop));
	}

	public static function loginRequired(): array {
		return ['guest is refused' => [0, false], 'customer is accepted' => [1, true]];
	}

	#[Group('whitebox')]
	#[DataProvider('loginRequired')]
	public function testCouponForCustomersOnly(int $customerId, bool $accepted): void {
		$shop = $this->shopWithSubtotal(150, ['logged' => 1]);
		$shop->customerId = $customerId;

		$this->assertSame($accepted, $this->isAccepted($shop));
	}

	#[Group('whitebox')]
	public function testCouponLimitedToProductListsOnlyMatchingLines(): void {
		$shop = $this->shopWithSubtotal(150);
		$shop->cartLines[] = FakeShop::line(43, 500);
		$shop->couponProducts = [43];

		$this->assertSame([43], (new Coupon($shop->registry()))->getCoupon('SAVE10')['product']);
	}

	#[Group('whitebox')]
	public function testCouponLimitedToProductIsRefusedWhenProductIsNotInCart(): void {
		$shop = $this->shopWithSubtotal(150);
		$shop->couponProducts = [99];

		$this->assertFalse($this->isAccepted($shop));
	}

	#[Group('whitebox')]
	public function testCouponLimitedToCategoryMatchesProductsInThatCategory(): void {
		$shop = $this->shopWithSubtotal(150);
		$shop->cartLines[] = FakeShop::line(43, 500);
		$shop->couponCategories = [20];
		$shop->productCategories = [43 => [20]];

		$this->assertSame([43], (new Coupon($shop->registry()))->getCoupon('SAVE10')['product']);
	}
}
