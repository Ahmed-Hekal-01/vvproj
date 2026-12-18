<?php
namespace Opencart\Catalog\Controller\Extension\Ejust\Event;

use Opencart\System\Library\Extension\Ejust\OrderTransition;

/**
 * Connects the order rule to OpenCart's event system. OpenCart's files stay unchanged.
 * An OpenCart event cannot stop a call, but it can send the call to another method.
 */
class OrderGuard extends \Opencart\System\Engine\Controller {
	/** Runs before checkout/order.addHistory, the only place that saves a status. */
	public function model(string &$route, array &$args): void {
		$this->load->model('checkout/order');
		$order = $this->model_checkout_order->getOrder((int)$args[0]);

		if ($order && (new OrderTransition())->refusal((int)$order['order_status_id'], (int)$args[1])) {
			$route = 'extension/ejust/order_guard.refuse';
		}
	}

	/** Runs before the api/order controller, so that the manager sees the reason. */
	public function api(string &$route, array &$args): void {
		if (($this->request->get['call'] ?? '') != 'history_add') {
			return;
		}

		$this->load->model('checkout/order');
		$order = $this->model_checkout_order->getOrder((int)($this->request->post['order_id'] ?? 0));

		if ($order) {
			$reason = (new OrderTransition())->refusal((int)$order['order_status_id'], (int)($this->request->post['order_status_id'] ?? 0));

			if ($reason) {
				$route = 'extension/ejust/event/order_guard.refuse';
				$args = [$reason];
			}
		}
	}

	public function refuse(string $reason = ''): void {
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput((string)json_encode(['error' => $reason]));
	}
}
