<?php
namespace Fcommerce\Admin\Controller\Extension\EltaCourier\Other;
use Fcommerce\System\Library\Extension\EltaCourier\EltaClient;
use Fcommerce\System\Library\Extension\EltaCourier\EltaException;
/**
 * Class Elta Courier
 *
 * Settings and vouchers of ELTA Courier.
 *
 * Requests come in HTML-escaped (see Request::clean) and orders are stored that way. This class works with plain text:
 * it decodes what it reads, the templates escape what they show, and the scripts insert answers as text.
 *
 * @package Fcommerce\Admin\Controller\Extension\EltaCourier\Other
 */
class EltaCourier extends \Fcommerce\System\Engine\Controller {
	private const ROUTE = 'extension/elta_courier/other/elta_courier';

	private const CREDENTIALS = ['user_code', 'user_pass', 'apost_code', 'apost_sub_code'];
	// Never sent back to the browser
	private const SECRETS = ['user_pass'];
	private const OPTIONAL = ['apost_sub_code'];

	private const TRACKING = 'https://www.elta-courier.gr/search?br=';

	/**
	 * Index
	 *
	 * @return void
	 */
	public function index(): void {
		$this->load->language(self::ROUTE);

		$this->document->setTitle($this->language->get('heading_title'));

		$token = 'user_token=' . $this->session->data['user_token'];

		$data['breadcrumbs'] = [
			['text' => $this->language->get('text_home'), 'href' => $this->url->link('common/dashboard', $token)],
			['text' => $this->language->get('text_extension'), 'href' => $this->url->link('plugin/extension', $token . '&type=other')],
			['text' => $this->language->get('heading_title'), 'href' => $this->url->link(self::ROUTE, $token)]
		];

		$data['save'] = $this->url->link(self::ROUTE . '.save', $token);
		$data['back'] = $this->url->link('plugin/extension', $token . '&type=other');

		// Credentials: secrets only say whether they are saved
		$data['fields'] = [];

		foreach (self::CREDENTIALS as $key) {
			$name = 'other_elta_courier_' . $key;
			$secret = in_array($key, self::SECRETS);

			$data['fields'][] = [
				'name'     => $name,
				'id'       => str_replace('_', '-', $key),
				'label'    => $this->language->get('entry_' . $key),
				'help'     => $key == 'apost_sub_code' ? $this->language->get('help_apost_sub_code') : '',
				'required' => !in_array($key, self::OPTIONAL),
				'secret'   => $secret,
				'saved'    => (string)$this->config->get($name) !== '',
				'value'    => $secret ? '' : (string)$this->config->get($name)
			];
		}

		$data['weight'] = $this->defaultWeight();
		$data['order_status_id'] = (int)$this->config->get('other_elta_courier_order_status_id');
		$data['notify'] = (bool)$this->config->get('other_elta_courier_notify');
		$data['status'] = (bool)$this->config->get('other_elta_courier_status');

		// Order Status
		$this->load->model('localisation/order_status');

		$data['order_statuses'] = $this->model_localisation_order_status->getOrderStatuses();

		// Payment methods that are paid at the door
		$this->load->model('setting/extension');

		$data['payments'] = [];

		foreach ($this->model_setting_extension->getExtensionsByType('payment') as $extension) {
			$this->load->language('extension/' . $extension['extension'] . '/payment/' . $extension['code'], 'payment');

			$data['payments'][] = [
				'code'    => $extension['code'],
				'name'    => strip_tags($this->language->get('payment_heading_title')),
				'checked' => in_array($extension['code'], $this->codPayments())
			];
		}

		// Vouchers
		$data['voucher_form'] = $this->form([
			'order_id' => 0,
			'quantity' => 1,
			'weight'   => $data['weight']
		]);
		$data['voucher_list'] = $this->vouchers(0);

		$data['header'] = $this->load->controller('common/header');
		$data['column_left'] = $this->load->controller('common/column_left');
		$data['footer'] = $this->load->controller('common/footer');

		$this->response->setOutput($this->load->view(self::ROUTE, $data));
	}

	/**
	 * Save
	 *
	 * @return void
	 */
	public function save(): void {
		$this->load->language(self::ROUTE);

		$json = $this->guard();

		if (!$json) {
			$status = (bool)$this->input('other_elta_courier_status');
			$weight = $this->decimal($this->input('other_elta_courier_weight'));
			$settings = [];

			foreach (self::CREDENTIALS as $key) {
				$name = 'other_elta_courier_' . $key;
				$value = $this->input($name);

				// An empty secret means: keep the saved one
				if ($value === '' && in_array($key, self::SECRETS)) {
					$value = (string)$this->config->get($name);
				}

				$settings[$name] = $value;

				if ($status && $value === '' && !in_array($key, self::OPTIONAL)) {
					$json['error'][str_replace('_', '-', $key)] = $this->language->get('error_required');
				}
			}

			if ($weight === null || $weight < 0.5) {
				$json['error']['weight'] = $this->language->get('error_weight');
			}

			if ($json) {
				$json['error']['warning'] = $this->language->get('error_warning');
			}
		}

		if (!$json) {
			$cod = (array)($this->request->post['other_elta_courier_cod'] ?? []);

			$settings += [
				'other_elta_courier_weight'          => (string)$weight,
				'other_elta_courier_cod'             => array_values(array_filter($cod, fn ($code): bool => is_string($code) && preg_match('/^[a-z0-9_]+$/i', $code))),
				'other_elta_courier_order_status_id' => (string)(int)$this->input('other_elta_courier_order_status_id'),
				'other_elta_courier_notify'          => $this->input('other_elta_courier_notify') ? '1' : '0',
				'other_elta_courier_status'          => $status ? '1' : '0'
			];

			$this->load->model('setting/setting');

			$this->model_setting_setting->editSetting('other_elta_courier', $settings);

			$json['success'] = $this->language->get('text_success');
		}

		$this->json($json);
	}

	/**
	 * Install
	 *
	 * @return void
	 */
	public function install(): void {
		if (!$this->user->hasPermission('modify', 'extension/other')) {
			return;
		}

		$this->load->model(self::ROUTE);

		$this->model_extension_elta_courier_other_elta_courier->install();

		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode('elta_courier');

		$this->model_setting_event->addEvent([
			'code'        => 'elta_courier',
			'description' => 'Adds the ELTA Courier tab to the order page',
			'trigger'     => 'admin/view/sale/order_info/before',
			'action'      => 'extension/elta_courier/event/elta_courier.order',
			'status'      => 1,
			'sort_order'  => 0
		]);
	}

	/**
	 * Uninstall
	 *
	 * The voucher table stays: its numbers belong to parcels on the road.
	 *
	 * @return void
	 */
	public function uninstall(): void {
		if (!$this->user->hasPermission('modify', 'extension/other')) {
			return;
		}

		$this->load->model('setting/event');

		$this->model_setting_event->deleteEventByCode('elta_courier');
	}

	/**
	 * The tab on the order page, called by the event
	 *
	 * @param int $order_id
	 *
	 * @return string
	 */
	public function order(int $order_id = 0): string {
		$this->load->model('sale/order');

		$order_info = $this->model_sale_order->getOrder($order_id);

		if (!$order_info) {
			return '';
		}

		$this->load->language(self::ROUTE, 'elta');
		$this->load->model(self::ROUTE);

		// An order without a delivery address has only the payment one
		$type = (string)$order_info['shipping_address_1'] !== '' ? 'shipping' : 'payment';

		// Cash on delivery, in euro
		$payment = explode('.', (string)($order_info['payment_method']['code'] ?? ''))[0];
		$total = (float)$order_info['total'];

		if ($order_info['currency_code'] == 'EUR') {
			$total *= (float)$order_info['currency_value'];
		} elseif ($this->config->get('config_currency') != 'EUR') {
			$total = $this->currency->has('EUR') ? $this->currency->convert($total, $this->config->get('config_currency'), 'EUR') : 0;
		}

		$weight = $this->model_extension_elta_courier_other_elta_courier->getOrderWeight($order_id);

		$values = [
			'order_id'   => $order_id,
			'name'       => $order_info[$type . '_firstname'] . ' ' . $order_info[$type . '_lastname'],
			'company'    => $order_info[$type . '_company'],
			'address'    => $order_info[$type . '_address_1'] . ' ' . $order_info[$type . '_address_2'],
			'zipcode'    => $order_info[$type . '_postcode'],
			'region'     => $order_info[$type . '_city'],
			'phone'      => $order_info['telephone'],
			'cod'        => in_array($payment, $this->codPayments()),
			'cod_amount' => $total > 0 ? number_format($total, 2, '.', '') : '',
			'quantity'   => 1,
			'weight'     => $weight > 0 ? max(0.5, $weight) : $this->defaultWeight(),
			'status_id'  => (int)$order_info['order_status_id']
		];

		return $this->form(array_map(fn ($value) => is_string($value) ? $this->plain($value) : $value, $values)) . $this->vouchers($order_id);
	}

	/**
	 * The list of vouchers, for a refresh
	 *
	 * @return void
	 */
	public function list(): void {
		$this->response->setOutput($this->vouchers((int)($this->request->get['order_id'] ?? 0)));
	}

	/**
	 * Create a voucher at ELTA
	 *
	 * @return void
	 */
	public function create(): void {
		$this->load->language(self::ROUTE);

		$json = $this->guard();

		if (!$json) {
			$shipment = $this->shipment($json);
		}

		$order_id = (int)$this->input('order_id');
		$order_info = [];

		if (!$json && $order_id) {
			$this->load->model('sale/order');

			$order_info = $this->model_sale_order->getOrder($order_id);

			if (!$order_info) {
				$json['error']['warning'] = $this->language->get('error_order');
			}
		}

		$request_key = $this->input('request_key');

		if (!$json && !preg_match('/^[0-9a-f]{32}$/', $request_key)) {
			$json['error']['warning'] = $this->language->get('error_reload');
		}

		$client = $json ? null : $this->client();

		if (!$json && !$client) {
			$json['error']['warning'] = $this->language->get('error_credentials');
		}

		if ($json) {
			$this->json($json);

			return;
		}

		$this->load->model(self::ROUTE);

		$model = $this->model_extension_elta_courier_other_elta_courier;

		$row = [
			'order_id'    => $order_id,
			'request_key' => $request_key
		] + $shipment;

		// A real voucher costs money, so a double click or a second user must not make another one unasked
		if (!$model->lock()) {
			$this->json(['error' => ['warning' => $this->language->get('error_busy')]]);

			return;
		}

		try {
			if ($model->getTotalVouchersByRequestKey($request_key)) {
				$json['error']['warning'] = $this->language->get('error_repeat');
			} elseif ($order_id && !$this->input('again')) {
				if ($model->getVouchersByOrderId($order_id)) {
					$json['confirm'] = $this->language->get('text_again');
				}
			}

			if (!$json) {
				$elta_voucher_id = $model->addVoucher($row);
			}
		} finally {
			$model->unlock();
		}

		if ($json) {
			$this->json($json);

			return;
		}

		// Finish and save the number even when the browser goes away
		ignore_user_abort(true);
		set_time_limit(180);

		try {
			$voucher = $client->createVoucher($shipment);

			$model->editVoucherNo($elta_voucher_id, $voucher['number']);

			// More parcels, and the vouchers of the way back, have their own numbers
			foreach (['parcel' => $voucher['parcels'], 'return' => [$voucher['return']], 'money' => [$voucher['money']]] as $kind => $numbers) {
				foreach (array_filter($numbers, 'strlen') as $number) {
					$model->addVoucher(['voucher_no' => $number, 'kind' => $kind, 'cod_amount' => 0] + $row);
				}
			}

			$json['success'] = sprintf($this->language->get('text_created'), implode(', ', array_merge([$voucher['number']], $voucher['parcels'])));
			$json['print'] = $this->url->link(self::ROUTE . '.print', 'user_token=' . $this->session->data['user_token'] . '&elta_voucher_id=' . $elta_voucher_id, true);

			// What the customer reads, in the language of the order
			if ($order_info) {
				$this->load->language(self::ROUTE, 'customer', $order_info['language_code']);

				$json['comment'] = sprintf($this->language->get('customer_text_comment'), $voucher['number'], self::TRACKING . rawurlencode($voucher['number']));
			}
		} catch (EltaException $e) {
			$this->log->write('ELTA Courier: voucher for order ' . $order_id . ': ' . $e->getMessage());

			if ($e->uncertain) {
				$json['error']['warning'] = sprintf($this->language->get('error_uncertain'), $e->getMessage());
			} else {
				$model->deleteVoucher($elta_voucher_id);

				$json['error']['warning'] = sprintf($this->language->get('error_elta'), $e->getMessage());
			}
		}

		// The next voucher from the same form is a new request
		$json['request_key'] = bin2hex(random_bytes(16));

		$this->json($json);
	}

	/**
	 * Get the label of a voucher from ELTA
	 *
	 * @return void
	 */
	public function print(): void {
		$this->load->language(self::ROUTE);
		$this->load->model(self::ROUTE);

		$voucher_info = $this->model_extension_elta_courier_other_elta_courier->getVoucher((int)($this->request->get['elta_voucher_id'] ?? 0));

		if (!$voucher_info || !$voucher_info['status']) {
			$this->message($this->language->get('error_voucher'), 404);

			return;
		}

		$client = $this->client();

		if (!$client) {
			$this->message($this->language->get('error_credentials'));

			return;
		}

		// Many labels open together and wait for each other
		set_time_limit(180);

		try {
			$this->pdf($client->printVoucher($voucher_info['voucher_no']), 'elta-' . $voucher_info['voucher_no']);
		} catch (EltaException $e) {
			$this->message(sprintf($this->language->get('error_elta'), $e->getMessage()));
		}
	}

	/**
	 * Take a voucher off the shop's list. ELTA keeps it.
	 *
	 * @return void
	 */
	public function remove(): void {
		$this->load->language(self::ROUTE);

		$json = $this->guard();

		if (!$json) {
			$this->load->model(self::ROUTE);

			$this->model_extension_elta_courier_other_elta_courier->deleteVoucher((int)$this->input('elta_voucher_id'));

			$json['success'] = $this->language->get('text_removed');
		}

		$this->json($json);
	}

	/**
	 * Read and check the voucher form
	 *
	 * @param array<string, mixed> $json gets the errors
	 *
	 * @return array<string, mixed>
	 */
	private function shipment(array &$json): array {
		$shipment = [];

		foreach (['name', 'company', 'address', 'zipcode', 'region', 'phone', 'phone_2', 'notes', 'reference'] as $key) {
			$shipment[$key] = $this->input($key);
		}

		$shipment['zipcode'] = str_replace(' ', '', $shipment['zipcode']);
		$shipment['phone'] = (string)preg_replace('/[^0-9+]/', '', $shipment['phone']);
		$shipment['phone_2'] = (string)preg_replace('/[^0-9+]/', '', $shipment['phone_2']);
		$shipment['quantity'] = (int)$this->input('quantity');

		if ($shipment['reference'] === '') {
			$shipment['reference'] = (int)$this->input('order_id') ? (string)(int)$this->input('order_id') : 'CUSTOM-' . date('YmdHis');
		}

		foreach (['name', 'address', 'zipcode', 'region', 'phone'] as $key) {
			if ($shipment[$key] === '') {
				$json['error'][$key] = $this->language->get('error_required');
			}
		}

		// ELTA delivers these vouchers in Greece
		if ($shipment['zipcode'] !== '' && !preg_match('/^\d{5}$/D', $shipment['zipcode'])) {
			$json['error']['zipcode'] = $this->language->get('error_zipcode');
		}

		if ($shipment['quantity'] < 1 || $shipment['quantity'] > 35) {
			$json['error']['quantity'] = $this->language->get('error_quantity');
		}

		$shipment['weight'] = $this->decimal($this->input('weight'));

		if ($shipment['weight'] === null || $shipment['weight'] < 0.5) {
			$json['error']['weight'] = $this->language->get('error_weight');
		}

		foreach (['insurance', 'cod_amount'] as $key) {
			$value = $this->input($key);

			$shipment[$key] = $value === '' ? 0.0 : $this->decimal($value);

			if ($shipment[$key] === null) {
				$json['error'][$key] = $this->language->get('error_number');
			}
		}

		if (!$this->input('cod')) {
			unset($json['error']['cod_amount']);

			$shipment['cod_amount'] = 0.0;
		} elseif (!$shipment['cod_amount']) {
			$json['error']['cod_amount'] = $this->language->get('error_cod');
		}

		// ELTA has one field for the name
		if ($shipment['company'] !== '') {
			$shipment['name'] = trim($shipment['name'] . ' - ' . $shipment['company'], ' -');
		}

		if (empty($json['error'])) {
			$json = [];
		} else {
			$json['error']['warning'] = $this->language->get('error_warning');
		}

		return $shipment;
	}

	/**
	 * The voucher form
	 *
	 * @param array<string, mixed> $values
	 *
	 * @return string
	 */
	private function form(array $values): string {
		$token = 'user_token=' . $this->session->data['user_token'];

		// The order page has its own texts under the same names, so these come with a prefix and go to the view as t
		$this->load->language(self::ROUTE, 'elta');

		$this->load->model('localisation/order_status');

		return $this->load->view('extension/elta_courier/other/elta_voucher_form', [
			't'               => $this->language->all('elta'),
			'v'               => $values,
			'ready'           => $this->client() !== null,
			'request_key'     => bin2hex(random_bytes(16)),
			'order_statuses'  => $this->model_localisation_order_status->getOrderStatuses(),
			'order_status_id' => (int)$this->config->get('other_elta_courier_order_status_id') ?: ($values['status_id'] ?? 0),
			'notify'          => (bool)$this->config->get('other_elta_courier_notify'),
			'create'          => $this->url->link(self::ROUTE . '.create', $token, true),
			'list'            => $this->url->link(self::ROUTE . '.list', $token . '&order_id=' . (int)$values['order_id'], true),
			'remove'          => $this->url->link(self::ROUTE . '.remove', $token, true),
			'settings'        => $this->url->link(self::ROUTE, $token),
			'user_token'      => $this->session->data['user_token']
		]);
	}

	/**
	 * The vouchers of an order, or the newest of all
	 *
	 * @param int $order_id
	 *
	 * @return string
	 */
	private function vouchers(int $order_id): string {
		$token = 'user_token=' . $this->session->data['user_token'];

		$this->load->language(self::ROUTE, 'elta');
		$this->load->model(self::ROUTE);

		$results = $order_id ? $this->model_extension_elta_courier_other_elta_courier->getVouchersByOrderId($order_id) : $this->model_extension_elta_courier_other_elta_courier->getVouchers();

		$vouchers = [];

		foreach ($results as $result) {
			$print = $this->url->link(self::ROUTE . '.print', $token . '&elta_voucher_id=' . $result['elta_voucher_id']);

			$vouchers[] = [
				'track'   => self::TRACKING . rawurlencode($result['voucher_no']),
				'print'   => $print,
				'kind_text' => $result['kind'] !== '' ? $this->language->get('elta_text_kind_' . $result['kind']) : '',
				'order'   => $result['order_id'] ? $this->url->link('sale/order.info', $token . '&order_id=' . $result['order_id']) : '',
				'date'    => date($this->language->get('datetime_format'), strtotime($result['date_added'])),
				'cod'     => (float)$result['cod_amount'] > 0 ? number_format((float)$result['cod_amount'], 2, '.', '') . ' €' : ''
			] + $result;
		}

		return $this->load->view('extension/elta_courier/other/elta_voucher_list', [
			't'        => $this->language->all('elta'),
			'order_id' => $order_id,
			'vouchers' => $vouchers
		]);
	}

	/**
	 * Client, or null when the credentials are not complete
	 *
	 * @return EltaClient|null
	 */
	private function client(): ?EltaClient {
		$credentials = [];

		foreach (self::CREDENTIALS as $key) {
			$credentials[$key] = (string)$this->config->get('other_elta_courier_' . $key);

			if ($credentials[$key] === '' && !in_array($key, self::OPTIONAL)) {
				return null;
			}
		}

		// define('ELTA_COURIER_URL', ...) in admin/config.php points a development shop to a stub
		$url = defined('ELTA_COURIER_URL') ? (string)constant('ELTA_COURIER_URL') : EltaClient::URL;

		// ELTA wants some seconds between two requests
		return new EltaClient($credentials, $url, DIR_CACHE . 'elta_courier.lock', $url == EltaClient::URL ? 4 : 1);
	}

	/**
	 * Errors that stop every change: no permission, or not a POST
	 *
	 * @return array<string, mixed>
	 */
	private function guard(): array {
		if (!$this->user->hasPermission('modify', self::ROUTE)) {
			return ['error' => ['warning' => $this->language->get('error_permission')]];
		}

		if (($this->request->server['REQUEST_METHOD'] ?? '') != 'POST') {
			return ['error' => ['warning' => $this->language->get('error_reload')]];
		}

		return [];
	}

	private function defaultWeight(): float {
		return max(0.5, (float)$this->config->get('other_elta_courier_weight'));
	}

	/**
	 * Codes of the payment extensions that are paid at the door
	 *
	 * @return array<int, string>
	 */
	private function codPayments(): array {
		$codes = $this->config->has('other_elta_courier_cod') ? (array)$this->config->get('other_elta_courier_cod') : ['cod'];

		return $codes ?: ['cod'];
	}

	/**
	 * A number with a point or a comma, or null
	 *
	 * @param string $value
	 *
	 * @return float|null
	 */
	private function decimal(string $value): ?float {
		return preg_match('/^\d{1,7}([.,]\d{1,4})?$/D', $value) ? (float)str_replace(',', '.', $value) : null;
	}

	private function plain(string $value): string {
		return trim(html_entity_decode($value, ENT_QUOTES, 'UTF-8'));
	}

	private function input(string $key): string {
		$value = $this->request->post[$key] ?? '';

		return is_string($value) ? $this->plain($value) : '';
	}

	/**
	 * Json
	 *
	 * @param array<string, mixed> $json
	 *
	 * @return void
	 */
	private function json(array $json): void {
		$this->response->addHeader('Content-Type: application/json');
		$this->response->setOutput(json_encode($json, JSON_INVALID_UTF8_SUBSTITUTE));
	}

	private function pdf(string $pdf, string $name): void {
		$this->response->addHeader('Content-Type: application/pdf');
		$this->response->addHeader('Content-Disposition: inline; filename="' . preg_replace('/[^0-9A-Za-z-]/', '', $name) . '.pdf"');
		$this->response->addHeader('Cache-Control: private, no-store');
		$this->response->addHeader('X-Content-Type-Options: nosniff');
		$this->response->setOutput($pdf);
	}

	/**
	 * A plain page for links that open in their own tab
	 *
	 * @param string $message
	 * @param int    $status
	 *
	 * @return void
	 */
	private function message(string $message, int $status = 502): void {
		http_response_code($status);

		$this->response->addHeader('Content-Type: text/plain; charset=utf-8');
		$this->response->addHeader('X-Content-Type-Options: nosniff');
		$this->response->setOutput($message);
	}
}
