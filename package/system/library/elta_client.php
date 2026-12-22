<?php
namespace Fcommerce\System\Library\Extension\EltaCourier;
/**
 * Class EltaClient
 *
 * Talks to the web service of ELTA Courier. It knows nothing about the shop.
 *
 * @package Fcommerce\System\Library\Extension\EltaCourier
 */
class EltaClient {
	// Every service has this one address: the name in the request decides which one answers
	public const URL = 'https://customers.elta-courier.gr';

	/**
	 * Constructor
	 *
	 * @param array<string, string> $credentials user_code, user_pass, apost_code, apost_sub_code
	 * @param string                $url
	 * @param string                $lock_file   file that spaces the requests of all users, empty for no waiting
	 * @param int                   $interval    seconds between two requests
	 */
	public function __construct(#[\SensitiveParameter] private array $credentials, private string $url = self::URL, private string $lock_file = '', private int $interval = 4) {
	}

	/**
	 * Create a voucher
	 *
	 * @param array<string, mixed> $shipment
	 *
	 * @throws EltaException
	 *
	 * @return array{number: string, parcels: array<int, string>, return: string, money: string}
	 */
	public function createVoucher(array $shipment): array {
		$money = static fn (mixed $value): string => (float)$value > 0 ? number_format((float)$value, 2, '.', '') : '';

		// All the fields, in the order of the service, also the empty ones
		$answer = $this->call('CREATEAWB02', [
			'pel_user_code'      => $this->credentials['user_code'],
			'pel_user_pass'      => $this->credentials['user_pass'],
			'pel_apost_code'     => $this->credentials['apost_code'],
			'pel_apost_sub_code' => $this->credentials['apost_sub_code'] ?? '',
			'pel_paral_name'     => $shipment['name'],
			'pel_paral_address'  => $shipment['address'],
			'pel_paral_area'     => $shipment['region'],
			'pel_user_lang'      => '',
			'pel_paral_tk'       => $shipment['zipcode'],
			'pel_paral_thl_1'    => $shipment['phone'],
			'pel_paral_thl_2'    => $shipment['phone_2'] ?? '',
			'pel_service'        => '1',
			'pel_baros'          => number_format(max(0.5, (float)$shipment['weight']), 3, '.', ''),
			'pel_temaxia'        => (string)max(1, (int)$shipment['quantity']),
			'pel_paral_sxolia'   => $shipment['notes'] ?? '',
			'pel_sur_1'          => '',
			'pel_sur_2'          => '',
			'pel_sur_3'          => '',
			'pel_ant_poso'       => $money($shipment['cod_amount'] ?? 0),
			'pel_ant_poso1'      => '',
			'pel_ant_poso2'      => '',
			'pel_ant_poso3'      => '',
			'pel_ant_poso4'      => '',
			'pel_ant_date1'      => '',
			'pel_ant_date2'      => '',
			'pel_ant_date3'      => '',
			'pel_ant_date4'      => '',
			'pel_asf_poso'       => $money($shipment['insurance'] ?? 0),
			'pel_ref_no'         => $shipment['reference'] ?? '',
			'sideta_eidos'       => '2',
			'pudo_station'       => ''
		]);

		$number = $this->text($answer, 'vg_code');

		if ($number === '') {
			// Neither a number nor an error: ELTA may have made it
			throw new EltaException('ELTA returned no voucher number.', true);
		}

		$parcels = [];

		foreach ($answer->query("//*[local-name()='vg_child']") as $node) {
			$parcel = trim($node->textContent);

			if ($parcel !== '' && $parcel !== $number) {
				$parcels[] = $parcel;
			}
		}

		return [
			'number'  => $number,
			'parcels' => array_values(array_unique($parcels)),
			'return'  => $this->text($answer, 'return_vg'),
			'money'   => $this->text($answer, 'epitagh_vg')
		];
	}

	/**
	 * Get the label of a voucher
	 *
	 * @param string $number
	 *
	 * @throws EltaException
	 *
	 * @return string PDF
	 */
	public function printVoucher(string $number): string {
		$answer = $this->call('PELB64VG', [
			'pel_user_code'  => $this->credentials['user_code'],
			'pel_user_pass'  => $this->credentials['user_pass'],
			'pel_apost_code' => $this->credentials['apost_code'],
			'vg_code'        => $number,
			'paper_size'     => '1'
		]);

		$pdf = base64_decode((string)preg_replace('/\s+/', '', $this->text($answer, 'b64_string')), true);

		if ($pdf === false || !str_starts_with($pdf, '%PDF')) {
			throw new EltaException('ELTA returned no PDF.');
		}

		return $pdf;
	}

	/**
	 * Call
	 *
	 * @param string               $service
	 * @param array<string, mixed> $fields
	 *
	 * @throws EltaException
	 *
	 * @return \DOMXPath
	 */
	private function call(string $service, #[\SensitiveParameter] array $fields): \DOMXPath {
		$body = '<?xml version="1.0" encoding="UTF-8"?><soap:Envelope xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/"><soap:Body><READ xmlns="/' . $service . '">';

		foreach ($fields as $name => $value) {
			// Characters that XML does not allow
			$value = (string)preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', mb_scrub((string)$value, 'UTF-8'));

			$body .= '<' . $name . '>' . htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</' . $name . '>';
		}

		$body .= '</READ></soap:Body></soap:Envelope>';

		$lock = $this->wait();

		$curl = curl_init($this->url);

		curl_setopt_array($curl, [
			CURLOPT_POST           => true,
			CURLOPT_POSTFIELDS     => $body,
			CURLOPT_HTTPHEADER     => ['Content-Type: text/xml; charset=utf-8', 'SOAPAction: ""', 'Expect:'],
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_CONNECTTIMEOUT => 15,
			CURLOPT_TIMEOUT        => 60,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_SSL_VERIFYHOST => 2,
			CURLOPT_FOLLOWLOCATION => false
		]);

		$response = curl_exec($curl);
		$status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
		$errno = curl_errno($curl);
		$error = curl_error($curl);

		if ($lock) {
			ftruncate($lock, 0);
			rewind($lock);
			fwrite($lock, (string)microtime(true));
			fclose($lock);
		}

		if ($errno) {
			// These fail before anything is sent
			$before = [CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT, CURLE_SSL_CONNECT_ERROR, CURLE_SSL_CACERT];

			throw new EltaException('Could not reach ELTA: ' . $error, !in_array($errno, $before));
		}

		$document = new \DOMDocument();

		$previous = libxml_use_internal_errors(true);
		$loaded = $response !== '' && $document->loadXML((string)$response, LIBXML_NONET | LIBXML_PARSEHUGE);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		if (!$loaded || $document->doctype) {
			throw new EltaException('ELTA answered with HTTP ' . $status . ' and no XML.', $status == 200 || $status >= 500);
		}

		$answer = new \DOMXPath($document);

		$fault = $this->text($answer, 'faultstring');

		if ($fault !== '' || $status != 200) {
			throw new EltaException($fault ?: 'ELTA answered with HTTP ' . $status . '.', $fault === '' && $status >= 500);
		}

		$flag = $this->text($answer, 'st_flag');

		if ($flag === '') {
			throw new EltaException('ELTA gave an answer that the shop does not know.', true);
		}

		if ((int)$flag !== 0) {
			throw new EltaException($this->text($answer, 'st_title') ?: 'ELTA reported error ' . $flag . '.');
		}

		return $answer;
	}

	/**
	 * Wait until the interval since the last request has passed, holding the lock so requests go one by one
	 *
	 * @return resource|null
	 */
	private function wait() {
		if ($this->lock_file === '') {
			return null;
		}

		$lock = @fopen($this->lock_file, 'c+');

		if (!$lock || !flock($lock, LOCK_EX)) {
			// Without a lock, still keep the distance
			sleep($this->interval);

			return null;
		}

		$left = (float)stream_get_contents($lock) + $this->interval - microtime(true);

		if ($left > 0) {
			usleep((int)(min($left, $this->interval) * 1000000));
		}

		return $lock;
	}

	/**
	 * @param \DOMXPath $answer
	 * @param string    $name
	 *
	 * @return string
	 */
	private function text(\DOMXPath $answer, string $name): string {
		return trim((string)$answer->evaluate("string(//*[local-name()='" . $name . "'])"));
	}
}
