<?php
namespace Helpers;

/** Payment dates are explicit user input; never infer a missing payment date. */
final class OrderPayments
{
    public const FIELDS = [
        'prepay' => ['label' => 'prepayment', 'method' => 'payment_method_id'],
        'prepay_2' => ['label' => 'prepayment_2', 'method' => 'payment_method_2_id'],
        'postpay' => ['label' => 'postpayment', 'method' => 'payment_method_postpay_id'],
        'postpay2' => ['label' => 'postpayment_2', 'method' => 'payment_method_postpay2_id'],
        'services_pay' => ['label' => 'delivery_payment', 'method' => 'payment_method_services_id'],
    ];

    public static function validDate($value): bool
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return false;
        }
        [$year, $month, $day] = array_map('intval', explode('-', $value));
        return $year >= 1000 && checkdate($month, $day, $year);
    }

    public static function errors(array $input): array
    {
        $errors = [];
        foreach (self::FIELDS as $amount => $field) {
            $key = $amount . '_date';
            $date = $input[$key] ?? '';
            $label = \System\Lang::getText($field['label']);
            if ((float)($input[$amount] ?? 0) != 0 && !self::validDate($date)) {
                $errors[$key] = $label . ': ' . \System\Lang::getText('payment_date_required');
            } elseif ($date !== '' && $date !== null && !self::validDate($date)) {
                $errors[$key] = $label . ': ' . \System\Lang::getText('payment_date_invalid');
            }
            if ((float)($input[$amount] ?? 0) != 0 && (int)($input[$field['method']] ?? 0) <= 0) {
                $errors[$field['method']] = $label . ': ' . \System\Lang::getText('payment_method_required');
            }
        }
        return $errors;
    }

    public static function validate(array $input): void
    {
        $errors = self::errors($input);
        if ($errors) {
            \System\Response::showJSONError(implode(' ', $errors), 200, ['field_errors' => $errors]);
        }
    }

    /** Omit absent created_at entirely, including when clearing a zero payment. */
    public static function cashValues(array $values): array
    {
        if (empty($values['created_at'])) {
            unset($values['created_at']);
        } elseif (self::validDate($values['created_at'])) {
            $values['created_at'] .= $values['created_at'] === date('Y-m-d')
                ? ' ' . date('H:i:s') : ' 00:00:00';
        }
        return $values;
    }
}
