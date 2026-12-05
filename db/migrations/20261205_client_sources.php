<?php

// Client source ("where did the client come from"): a small dictionary edited in the admin block,
// chosen in the order and copied to the client when the client has none yet.
return [
    'up_sql' => [
        'CREATE TABLE IF NOT EXISTS `client_sources` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `name` varchar(100) NOT NULL,
            `sorting_order` int(11) NOT NULL DEFAULT 100,
            `is_active` tinyint(1) NOT NULL DEFAULT 1,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_client_sources_sorting` (`is_active`, `sorting_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci',
        "INSERT IGNORE INTO `client_sources` (`id`, `name`, `sorting_order`) VALUES
            (1, 'Instagram', 10),
            (2, 'Facebook', 20),
            (3, 'TikTok', 30),
            (4, 'Сайт', 40),
            (5, 'Google (поиск, реклама)', 50),
            (6, 'OLX / Prom / Rozetka', 60),
            (7, 'Viber / Telegram', 70),
            (8, 'Рекомендация знакомых', 80),
            (9, 'Пришёл в салон сам', 90),
            (10, 'Наружная реклама, листовки', 100),
            (11, 'Другое', 110)",
        'ALTER TABLE `clients` ADD COLUMN IF NOT EXISTS `source_id` int(10) unsigned NULL DEFAULT NULL, ADD KEY IF NOT EXISTS `idx_clients_source_id` (`source_id`)',
        'ALTER TABLE `orders` ADD COLUMN IF NOT EXISTS `client_source_id` int(10) unsigned NULL DEFAULT NULL, ADD KEY IF NOT EXISTS `idx_orders_client_source_id` (`client_source_id`), ADD KEY IF NOT EXISTS `idx_orders_client_id` (`client_id`)',
    ],
];
