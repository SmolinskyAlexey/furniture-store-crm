<?php
declare(strict_types=1);
namespace Models {
    class Warehouses { public static function getList() { return [['id' => 1, 'name' => 'Салон']]; } }
    class Services { public static function getList() { return [['id' => 1, 'name' => 'Интернет']]; } }
    class PaymentMethods { public static function getList() { return [['id' => 1, 'name' => 'Касса & карта']]; } }
}
namespace Helpers { class Common { public static function getCardHeader(...$args) { return 'Накладные расходы'; } } }
namespace Helpers\Html { class Forms { public static function getEditField(array $field) { return '<input name="' . $field['key'] . '">'; } } }
namespace {
    define('PATH', dirname(__DIR__));
    function renderCard(array $data): string { ob_start(); include PATH . '/Tpl/cards/overhead_expenses_card.php'; return ob_get_clean(); }
    function check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
    $new = renderCard([]);
    check(strpos($new, 'Выбор салона') < strpos($new, 'Тип расхода') && strpos($new, 'Тип расхода') < strpos($new, 'Дата фактического расхода'), 'field order');
    check(substr_count($new, 'type="date"') === 1 && !str_contains($new, 'Дата (справочно)') && !str_contains($new, 'Дата создания записи'), 'one visible date, no duplicate creation date');
    check(str_contains($new, 'Списать с вида оплаты') && str_contains($new, 'Без списания из кассы'), 'explicit payment source');
    check(str_contains($new, 'Касса &amp; карта'), 'payment method escaped');
    $legacy = renderCard(['id' => 1, 'date' => '2026-01-02', 'actual_expense_date' => '2026-02-03']);
    check(str_contains($legacy, 'type="hidden" name="date" value="2026-01-02"') && str_contains($legacy, 'name="actual_expense_date" value="2026-02-03"'), 'legacy date preserved and actual date editable');
    check(!preg_match('/<option value="1"\s+selected/', $legacy), 'legacy deduction is not enabled');
    check(str_contains($legacy, 'не внесён ли расход вручную'), 'legacy warning');
    $linked = renderCard(['id' => 2, 'cash_payment_method_id' => 1, 'cash_version' => 7]);
    check((bool)preg_match('/<option value="1"\s+selected/', $linked), 'linked expense remains enabled');
    check(str_contains($linked, 'name="cash_version" value="7"'), 'version sent on update');
    echo "PASS: overhead card states and field order\n";
}
