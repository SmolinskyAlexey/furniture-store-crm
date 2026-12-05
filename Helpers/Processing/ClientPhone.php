<?php
declare(strict_types=1);

namespace Helpers\Processing;

/**
 * Client phone from what staff type into the order's "Телефон / контакт" field.
 * Ukrainian numbers become one form, 0XXXXXXXXX, so a repeat customer is found by phone.
 */
final class ClientPhone
{
	/** First phone-like number in the text, normalized; '' when there is none. */
	public static function extract(mixed $text): string
	{
		if (!is_string($text) && !is_int($text)) {
			return '';
		}
		if (preg_match('/\+?\d[\d\s\-().]{7,}\d/u', (string)$text, $match) !== 1) {
			return '';
		}
		$run = $match[0];
		if (strlen(preg_replace('/\D+/', '', $run) ?? '') <= 12) {
			return self::normalize($run);
		}
		// Several numbers in a row ("0501234567 0671234567"): the first Ukrainian number made of whole groups
		$taken = '';
		foreach (preg_split('/\s+/u', trim($run)) ?: [] as $group) {
			$taken .= ($taken === '' ? '' : ' ') . $group;
			$digits = preg_replace('/\D+/', '', $taken) ?? '';
			if (($digits[0] ?? '') === '0' && strlen($digits) === 10
				|| str_starts_with($digits, '380') && strlen($digits) === 12
				|| str_starts_with($digits, '80') && strlen($digits) === 11) {
				return self::normalize($taken);
			}
			if (strlen($digits) > 12) {
				break;
			}
		}
		return '';
	}

	public static function normalize(string $phone): string
	{
		$digits = preg_replace('/\D+/', '', $phone) ?? '';
		$length = strlen($digits);
		if ($length === 12 && str_starts_with($digits, '380')) {
			return '0' . substr($digits, 3);
		}
		if ($length === 11 && str_starts_with($digits, '80')) {
			return substr($digits, 1);
		}
		if ($length === 10 && $digits[0] === '0') {
			return $digits;
		}
		if ($length === 9 && $digits[0] !== '0') {
			return '0' . $digits;
		}
		if ($length >= 10 && $length <= 15) {
			return (str_starts_with(ltrim($phone), '+') ? '+' : '') . $digits;
		}
		return '';
	}
}
