<?php
namespace Tests\Support;

use Opencart\System\Engine\Registry;

/**
 * Builds the collaborators a coupon or tax class needs, without a database.
 * Each property is a value the test controls.
 */
final class FakeShop {
	public array $coupon = [];          // row returned for the coupon code; [] = not found or disabled
	public array $cartLines = [];       // what the cart contains
	public array $couponProducts = [];  // product ids the coupon is limited to
	public array $couponCategories = [];
	public array $productCategories = []; // [product_id => [category_id, ...]]
	public int $usesTotal = 0;
	public int $usesByCustomer = 0;
	public int $customerId = 0;
	public array $session = [];
	public array $taxRates = [];        // [['tax_rate_id' => 1, 'type' => 'P', 'rate' => 20], ...]

	public static function coupon(array $changes = []): array {
		return $changes + [
			'coupon_id'     => 1,
			'code'          => 'SAVE10',
			'type'          => 'P',
			'discount'      => 10.0,
			'logged'        => 0,
			'shipping'      => 0,
			'total'         => 100.0,
			'date_start'    => date('Y-m-d', strtotime('-30 days')),
			'date_end'      => date('Y-m-d', strtotime('+30 days')),
			'uses_total'    => 0,
			'uses_customer' => 0,
			'status'        => 1
		];
	}

	public static function line(int $productId, float $total, int $taxClassId = 0): array {
		return ['product_id' => $productId, 'total' => $total, 'tax_class_id' => $taxClassId];
	}

	public function registry(): Registry {
		$registry = new Registry();
		$shop = $this;

		$registry->set('load', new class() {
			public function model(string $route): void {}
			public function language(string $route, string $prefix = ''): void {}
		});
		$registry->set('cart', new class($shop) {
			public function __construct(private FakeShop $shop) {}
			public function getProducts(): array { return $this->shop->cartLines; }
			public function getSubTotal(): float { return (float)array_sum(array_column($this->shop->cartLines, 'total')); }
		});
		$registry->set('customer', new class($shop) {
			public function __construct(private FakeShop $shop) {}
			public function getId(): int { return $this->shop->customerId; }
		});
		$registry->set('config', new class() {
			public function get(string $key): mixed { return ['total_coupon_sort_order' => 4][$key] ?? null; }
		});
		$registry->set('language', new class() {
			public function get(string $key): string { return 'Coupon (%s)'; }
		});
		$registry->set('session', new class($shop) {
			public array $data;
			public function __construct(FakeShop $shop) { $this->data = $shop->session; }
		});
		$registry->set('tax', new class($shop) {
			public function __construct(private FakeShop $shop) {}
			public function getRates(float $value, int $taxClassId): array {
				return array_map(fn (array $r): array => $r + ['amount' => $r['type'] == 'P' ? $value * $r['rate'] / 100 : $r['rate']], $this->shop->taxRates);
			}
		});
		$registry->set('db', new class($shop) {
			public function __construct(private FakeShop $shop) {}
			public function escape(string $value): string { return $value; }
			public function query(string $sql): object {
				$rows = match (true) {
					str_contains($sql, 'coupon_product')  => array_map(fn (int $id): array => ['product_id' => $id], $this->shop->couponProducts),
					str_contains($sql, 'coupon_category') => array_map(fn (int $id): array => ['category_id' => $id], $this->shop->couponCategories),
					default => throw new \LogicException('Unexpected query: ' . $sql)
				};
				return (object)['rows' => $rows, 'row' => $rows[0] ?? [], 'num_rows' => count($rows)];
			}
		});
		$registry->set('model_catalog_product', new class($shop) {
			public function __construct(private FakeShop $shop) {}
			public function getTotalCategoriesByCategoryId(int $productId, int $categoryId): int {
				return (int)in_array($categoryId, $this->shop->productCategories[$productId] ?? []);
			}
		});
		$registry->set('model_marketing_coupon', new class($shop) {
			public function __construct(private FakeShop $shop) {}
			public function getCouponByCode(string $code): array { return $this->shop->coupon; }
			public function getTotalHistories(int $couponId): int { return $this->shop->usesTotal; }
			public function getTotalHistoriesByCustomerId(int $couponId, int $customerId): int { return $this->shop->usesByCustomer; }
			// Used by the discount calculation: the coupon was already judged eligible.
			public function getCoupon(string $code): array {
				return $this->shop->coupon ? ['product' => $this->shop->couponProducts] + $this->shop->coupon : [];
			}
		});

		return $registry;
	}
}
