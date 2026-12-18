<?php
namespace Tests\Support;

use Opencart\System\Engine\Registry;
use PHPUnit\Framework\TestCase;

/**
 * Base for integration tests. Everything a test writes is inside a database
 * transaction that is rolled back, so tests cannot influence each other.
 */
abstract class ShopTestCase extends TestCase {
	use KnownDefect;

	protected const IPHONE = 40;   // stock 10, price 100
	protected const MACBOOK = 43;  // stock 100, price 500
	protected const HTC = 28;      // stock 1, price 100

	protected const PENDING = 1;
	protected const PROCESSING = 2;
	protected const SHIPPED = 3;
	protected const COMPLETE = 5;
	protected const CANCELED = 7;

	protected Registry $shop;

	protected function setUp(): void {
		RealShop::db()->query('START TRANSACTION');
		$this->shop = RealShop::visitor();
	}

	protected function tearDown(): void {
		RealShop::db()->query('ROLLBACK');
	}

	protected function model(string $route, ?Registry $shop = null): object {
		$shop ??= $this->shop;
		$shop->get('load')->model($route);

		return $shop->get('model_' . str_replace('/', '_', $route));
	}

	protected function stock(int $productId): int {
		return (int)RealShop::db()->query('SELECT quantity FROM oc_product WHERE product_id = ' . $productId)->row['quantity'];
	}

	protected function orderStatus(int $orderId): int {
		return (int)RealShop::db()->query('SELECT order_status_id FROM `oc_order` WHERE order_id = ' . $orderId)->row['order_status_id'];
	}

	/** @return array<string, float> order total lines by code; several taxes are summed */
	protected function totals(?Registry $shop = null): array {
		$shop ??= $this->shop;
		$totals = [];
		$taxes = $shop->get('cart')->getTaxes();
		$total = 0.0;
		($this->model('checkout/cart', $shop)->getTotals)($totals, $taxes, $total);
		$byCode = [];

		foreach ($totals as $line) {
			$byCode[$line['code']] = ($byCode[$line['code']] ?? 0) + $line['value'];
		}

		return $byCode;
	}

	/** Saves the visitor's cart as an unconfirmed order (status 0), as the confirm step does. */
	protected function createOrder(?Registry $shop = null): int {
		$shop ??= $this->shop;
		$totals = [];
		$taxes = $shop->get('cart')->getTaxes();
		$total = 0.0;
		($this->model('checkout/cart', $shop)->getTotals)($totals, $taxes, $total);

		$products = array_map(fn (array $p): array => ['tax' => 0, 'subscription' => []] + $p, $shop->get('cart')->getProducts());
		$address = [];

		foreach (['payment', 'shipping'] as $type) {
			foreach (['address_id', 'zone_id', 'country_id'] as $key) {
				$address[$type . '_' . $key] = 0;
			}
			foreach (['firstname', 'lastname', 'company', 'address_1', 'address_2', 'city', 'postcode', 'zone', 'country', 'address_format'] as $key) {
				$address[$type . '_' . $key] = 'x';
			}
			$address[$type . '_custom_field'] = [];
			$address[$type . '_method'] = ['name' => 'x', 'code' => 'x'];
		}

		return $this->model('checkout/order', $shop)->addOrder($address + [
			'invoice_prefix' => 'T', 'subscription_id' => 0, 'store_id' => 0, 'store_name' => 'Shop', 'store_url' => '',
			'customer_id' => 0, 'customer_group_id' => 1, 'firstname' => 'Mona', 'lastname' => 'Ali', 'email' => 'mona@example.com',
			'telephone' => '1', 'custom_field' => [], 'comment' => '', 'total' => $total, 'affiliate_id' => 0, 'commission' => 0,
			'marketing_id' => 0, 'tracking' => '', 'language_id' => 1, 'language_code' => 'en-gb', 'currency_id' => 1,
			'currency_code' => 'USD', 'currency_value' => 1, 'ip' => '', 'forwarded_ip' => '', 'user_agent' => '', 'accept_language' => '',
			'products' => $products, 'totals' => $totals
		]);
	}

	protected function setStatus(int $orderId, int $statusId): int {
		return $this->model('checkout/order')->addHistory($orderId, $statusId);
	}
}
