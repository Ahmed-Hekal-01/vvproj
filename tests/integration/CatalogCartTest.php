<?php
namespace Tests\Integration;

use PHPUnit\Framework\Attributes\TestDox;
use Tests\Support\RealShop;
use Tests\Support\ShopTestCase;

/** Catalog and Cart: the cart must reflect what the catalog says (FR-01, FR-02, FR-04, FR-08). */
final class CatalogCartTest extends ShopTestCase {
	#[TestDox('TC-IN-01 product found by search can be added at its catalog price')]
	public function testProductFoundBySearchCanBeAddedAtItsCatalogPrice(): void {
		$found = $this->model('catalog/product')->getProducts(['filter_search' => 'iPhone', 'start' => 0, 'limit' => 10]);
		$this->assertSame(['iPhone'], array_values(array_column($found, 'name')));

		$this->shop->get('cart')->add((int)array_values($found)[0]['product_id'], 3);

		$this->assertEqualsWithDelta(300, $this->shop->get('cart')->getSubTotal(), 0.0001);
	}

	#[TestDox('TC-IN-02 price change in catalog reaches an open cart')]
	public function testPriceChangeInCatalogReachesAnOpenCart(): void {
		$this->shop->get('cart')->add(self::IPHONE, 1);
		RealShop::db()->query('UPDATE oc_product SET price = 80 WHERE product_id = ' . self::IPHONE);

		// The next page view creates the cart again for the same session.
		$nextPage = new \Opencart\System\Library\Cart\Cart($this->shop);

		$this->assertEqualsWithDelta(80, $nextPage->getSubTotal(), 0.0001);
	}

	#[TestDox('TC-IN-03 cart reports stock problem only above available quantity')]
	public function testCartReportsStockProblemOnlyAboveAvailableQuantity(): void {
		$this->shop->get('cart')->add(self::IPHONE, 10);
		$this->assertTrue($this->shop->get('cart')->hasStock(), '10 of 10 is available');

		$this->shop->get('cart')->add(self::IPHONE, 1);
		$this->assertFalse($this->shop->get('cart')->hasStock(), '11 of 10 is not available');
	}

	#[TestDox('TC-IN-04 guest cart moves to the account at login')]
	public function testGuestCartMovesToTheAccountAtLogin(): void {
		$this->shop->get('cart')->add(self::IPHONE, 2);
		$this->assertTrue($this->shop->get('customer')->login('customer@example.com', 'Passw0rd!'));

		$cart = new \Opencart\System\Library\Cart\Cart($this->shop);

		$this->assertSame(2, $cart->countProducts());
	}
}
