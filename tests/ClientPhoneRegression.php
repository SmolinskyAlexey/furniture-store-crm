<?php
declare(strict_types=1);

// The order form sends the phone in "Телефон / контакт" (client_info); the client gets one normalized number from it.
require dirname(__DIR__) . '/Helpers/Processing/ClientPhone.php';

use Helpers\Processing\ClientPhone;

function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException('FAIL: ' . $message); }

$cases = [
	'0979189152' => '0979189152',
	'+380979189152' => '0979189152',
	'380979189152' => '0979189152',
	'80979189152' => '0979189152',
	'979189152' => '0979189152',
	'097 918 91 52' => '0979189152',
	'(097) 918-91-52' => '0979189152',
	'Лариса 097 9189152' => '0979189152',
	'Татьяна Юрьевна, +380979189152, второй 0671112233' => '0979189152',
	'+48 512 345 678' => '+48512345678',
	'0501234567 0671234567' => '0501234567',
	'050 123 45 67 067 123 45 67' => '0501234567',
	'+380 50 123 45 67 0671234567' => '0501234567',
	'050 123 45 67 097' => '0501234567',
	'test' => '',
	'9999' => '',
	'' => '',
];
foreach ($cases as $input => $expected) {
	check(ClientPhone::extract($input) === $expected, "extract('{$input}') = '{$expected}', got '" . ClientPhone::extract($input) . "'");
}
check(ClientPhone::extract(null) === '', 'null has no phone');

echo "PASS: client phone is taken from the order contact field and normalized\n";
