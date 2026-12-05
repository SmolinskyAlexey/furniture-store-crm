<?php

return [
    'up_sql' => [
        'ALTER TABLE `overhead_expenses` ADD COLUMN IF NOT EXISTS `actual_expense_date` DATE NULL DEFAULT NULL',
        'ALTER TABLE `overhead_expenses` ADD COLUMN IF NOT EXISTS `cash_payment_method_id` INT NULL DEFAULT NULL',
        'ALTER TABLE `overhead_expenses` ADD COLUMN IF NOT EXISTS `cash_movement_id` INT UNSIGNED NULL DEFAULT NULL',
        'ALTER TABLE `overhead_expenses` ADD COLUMN IF NOT EXISTS `cash_version` INT UNSIGNED NOT NULL DEFAULT 0',
        'CREATE TABLE IF NOT EXISTS `overhead_expense_cash_movements` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `expense_id` INT UNSIGNED NOT NULL, `movement_id` INT UNSIGNED NOT NULL, `operation` VARCHAR(16) NOT NULL, PRIMARY KEY (`id`), UNIQUE KEY `uq_overhead_cash_movement` (`movement_id`), KEY `idx_overhead_cash_expense` (`expense_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    ],
];
