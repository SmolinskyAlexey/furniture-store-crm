<?php

return [
    'up_sql' => [
        'ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `request_token` CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL, ADD COLUMN IF NOT EXISTS `request_payload_hash` CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL, ADD UNIQUE KEY IF NOT EXISTS `uq_orders_request_token` (`request_token`)',
    ],
];
