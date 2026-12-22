<?php
// Stands in for the web service of ELTA Courier. Run it with: php -S 127.0.0.1:9400 stub.php
// and put define('ELTA_COURIER_URL', 'http://127.0.0.1:9400'); in admin/config.php of a development shop.
// User code 1234, password p&ss"word. Recipient names FAIL 500 and FAIL ROW make it fail. Requests go to ELTA_STUB_LOG.
$body = (string)file_get_contents('php://input');
$field = static fn (string $name): string => preg_match('~<' . $name . '>(.*?)</' . $name . '>~s', $body, $match) ? html_entity_decode($match[1], ENT_XML1 | ENT_QUOTES) : '';

if ($log = getenv('ELTA_STUB_LOG')) {
	file_put_contents($log, microtime(true) . ' ' . $body . "\n", FILE_APPEND);
}

preg_match('~<READ xmlns="/(\w+)">~', $body, $match);

$service = $match[1] ?? '';

$answer = static function (string $xml) use ($service): never {
	header('Content-Type: text/xml');
	exit('<?xml version="1.0" encoding="UTF-8"?><SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><cbl:READResponse xmlns:cbl="/' . $service . '">' . $xml . '</cbl:READResponse></SOAP-ENV:Body></SOAP-ENV:Envelope>');
};

if ($field('pel_user_code') !== '1234' || $field('pel_user_pass') !== 'p&ss"word') {
	$answer('<cbl:st_flag>1</cbl:st_flag><cbl:st_title>ΛΑΘΟΣ ΚΩΔΙΚΟΣ</cbl:st_title>');
}

if ($service == 'PELB64VG') {
	$answer('<cbl:st_flag>0</cbl:st_flag><cbl:st_title/><cbl:b64_string>' . base64_encode("%PDF-1.4\n% stub\n%%EOF\n") . '</cbl:b64_string>');
}

if ($field('pel_paral_name') == 'FAIL 500') {
	http_response_code(500);
	exit;
}

if ($field('pel_paral_name') == 'FAIL ROW') {
	$answer('<cbl:st_flag>5</cbl:st_flag><cbl:st_title>Wrong &lt;b&gt;postcode</cbl:st_title><cbl:vg_code/>');
}

$number = random_int(100000000, 999999999);

$answer('<cbl:st_flag>0</cbl:st_flag><cbl:st_title>OK</cbl:st_title><cbl:vg_code> SE' . $number . 'GR </cbl:vg_code><cbl:return_vg/><cbl:epitagh_vg>' . ($field('pel_ant_poso') ? 'EP' . $number . 'GR' : '') . '</cbl:epitagh_vg>' . (str_repeat('<cbl:vg_child>SE' . ($number + 1) . 'GR</cbl:vg_child>', (int)$field('pel_temaxia') > 1 ? 1 : 0)));
