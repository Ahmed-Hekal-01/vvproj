<?php
namespace Opencart\Catalog\Model\Extension\Ejust;

/** Takes the place of checkout/order.addHistory when a change is refused. */
class OrderGuard extends \Opencart\System\Engine\Model {
	/** Saves nothing. 0 means "no history entry", as in OpenCart. */
	public function refuse(int $orderId, int $statusId): int {
		$this->log->write("Order guard: order $orderId was not changed to status $statusId");

		return 0;
	}
}
