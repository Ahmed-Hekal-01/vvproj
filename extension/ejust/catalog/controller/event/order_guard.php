<?php
namespace Opencart\Catalog\Controller\Extension\Ejust\Event;

use Opencart\System\Library\Extension\Ejust\OrderTransition;

/**
 * Connects the order rule to OpenCart's event system. OpenCart's files stay unchanged.
 * An OpenCart event cannot stop a call, but it can send the call to another method.
 */
class OrderGuard extends \Opencart\System\Engine\Controller {
	/**
	 * Runs before checkout/order.addHistory, the only place that saves a status.
	 * It must run before the other listeners of that event (sort order -1), because
	 * they would still send the e-mail and count the statistics of a refused change.
	 * Order 0 does not exist, so they ignore the call.
	 */
	public function model(string &$route, array &$args): void {
		$reason = $this->refusal((int)$args[0], (int)$args[1]);

		if ($reason) {
			$this->log->write('Order guard, order ' . (int)$args[0] . ': ' . $reason);

			$route = 'extension/ejust/order_guard.refuse';
			$args = [0, 0];
		}
	}

	/** Runs before the api/order controller, so that the manager sees the reason. */
	public function api(string &$route, array &$args): void {
		if (($this->request->get['call'] ?? '') != 'history_add') {
			return;
		}

		$post = $this->request->post;
		$reason = $this->refusal((int)($post['order_id'] ?? 0), (int)($post['order_status_id'] ?? 0));

		if ($reason) {
			$route = 'extension/ejust/event/order_guard.refuse';
			$args = [$reason];
		}
	}

	public function refuse(string $reason = ''): void {
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput((string)json_encode(['error' => $reason]));
	}

	/** Empty when the change is permitted. OpenCart itself reports an order that does not exist. */
	private function refusal(int $orderId, int $statusId): string {
		$this->load->model('checkout/order');
		$order = $this->model_checkout_order->getOrder($orderId);

		return $order ? (new OrderTransition())->refusal((int)$order['order_status_id'], $statusId) : '';
	}
}
