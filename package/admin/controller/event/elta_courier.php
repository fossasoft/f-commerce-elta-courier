<?php
namespace Fcommerce\Admin\Controller\Extension\EltaCourier\Event;
/**
 * Class Elta Courier
 *
 * @package Fcommerce\Admin\Controller\Extension\EltaCourier\Event
 */
class EltaCourier extends \Fcommerce\System\Engine\Controller {
	/**
	 * Adds the ELTA Courier tab to the order page
	 *
	 * Trigger: admin/view/sale/order_info/before
	 *
	 * @param string               $route
	 * @param array<string, mixed> $data
	 *
	 * @return void
	 */
	public function order(string &$route, array &$data): void {
		if (empty($data['order_id']) || !$this->config->get('other_elta_courier_status') || !$this->user->hasPermission('access', 'extension/elta_courier/other/elta_courier')) {
			return;
		}

		$content = $this->load->controller('extension/elta_courier/other/elta_courier.order', (int)$data['order_id']);

		if (is_string($content) && $content !== '') {
			$data['tabs'][] = [
				'code'    => 'elta-courier',
				'title'   => 'ELTA Courier',
				'content' => $content
			];
		}
	}
}
