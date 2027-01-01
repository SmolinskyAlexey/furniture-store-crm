-- Furniture CRM: database structure (no data).
-- Load into an empty database, then run `php db/migrations.php`.
-- Generated from the production schema on 2026-12-05.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `api_keys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `provider_id` int(11) NOT NULL DEFAULT 0,
  `name` varchar(250) NOT NULL,
  `tech_name` varchar(255) NOT NULL,
  `key` varchar(190) NOT NULL,
  `can_add` tinyint(1) NOT NULL DEFAULT 0,
  `can_edit` tinyint(1) NOT NULL DEFAULT 0,
  `can_get_list` tinyint(1) NOT NULL DEFAULT 0,
  `can_download_files` tinyint(1) NOT NULL DEFAULT 0,
  `can_delete` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `attributes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `group_id` int(3) NOT NULL DEFAULT 0,
  `tech_name` varchar(100) DEFAULT NULL,
  `title` varchar(100) NOT NULL,
  `title_ua` varchar(100) NOT NULL DEFAULT '',
  `title_en` varchar(100) NOT NULL DEFAULT '',
  `input_type` enum('input_text','input_number','textarea','select') NOT NULL DEFAULT 'input_text',
  `show_in_products_list` tinyint(1) NOT NULL DEFAULT 0,
  `in_search` tinyint(3) DEFAULT 0,
  `in_catalog` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tech_name` (`tech_name`),
  KEY `show_in_products_list` (`show_in_products_list`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `attributes_groups` (
  `id` int(3) NOT NULL AUTO_INCREMENT,
  `name_ru` varchar(100) NOT NULL,
  `name_ua` varchar(100) NOT NULL DEFAULT '',
  `name_en` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `cash_movements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `shift_id` int(10) unsigned NOT NULL,
  `order_id` int(10) unsigned DEFAULT NULL,
  `direction` enum('cash_in','cash_out') NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `mov_type` enum('prepay','postpay','other','prepay_2','services_pay','postpay2') NOT NULL DEFAULT 'other',
  `payment_method` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_by` int(10) unsigned NOT NULL DEFAULT 0,
  `warehouse_id` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `shift_id` (`shift_id`),
  KEY `order_id` (`order_id`),
  KEY `warehouse_id` (`warehouse_id`),
  KEY `created_by` (`created_by`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `parent_id` int(11) NOT NULL DEFAULT 0,
  `prefix` varchar(2) DEFAULT NULL,
  `attributes_ids` varchar(500) NOT NULL,
  `in_export` tinyint(1) NOT NULL DEFAULT 1,
  `img` varchar(128) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `clients` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(128) DEFAULT NULL,
  `phone` varchar(32) DEFAULT NULL,
  `email` varchar(128) DEFAULT NULL,
  `addressFull` varchar(150) NOT NULL DEFAULT '',
  `comment` varchar(255) NOT NULL DEFAULT '',
  `last_order` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `source_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `contact_info` (`phone`,`email`),
  KEY `idx_clients_source_id` (`source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `client_sources` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `sorting_order` int(11) NOT NULL DEFAULT 100,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_client_sources_sorting` (`is_active`,`sorting_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `contractors` (
  `id` int(5) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `group_id` tinyint(2) NOT NULL DEFAULT 0,
  `phone` varchar(50) NOT NULL DEFAULT '',
  `email` varchar(100) NOT NULL DEFAULT '',
  `comment` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `contractors_groups` (
  `id` int(5) NOT NULL AUTO_INCREMENT,
  `isMarkedForDeletion` tinyint(1) NOT NULL DEFAULT 0,
  `name` varchar(150) NOT NULL,
  `is_parent` tinyint(1) NOT NULL DEFAULT 0,
  `parent_id` tinyint(2) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `cp_users` (
  `id` tinyint(2) unsigned NOT NULL AUTO_INCREMENT,
  `user_login` varchar(60) NOT NULL DEFAULT '',
  `user_pass` varchar(255) NOT NULL DEFAULT '',
  `display_name` varchar(250) NOT NULL DEFAULT '',
  `isDeveloper` tinyint(3) NOT NULL DEFAULT 0,
  `isRootAdmin` tinyint(1) NOT NULL DEFAULT 0,
  `isWarehouseAdmin` tinyint(3) NOT NULL DEFAULT 0,
  `admin_comment` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `auth_token` varchar(250) DEFAULT NULL,
  `warehouse_id` int(5) NOT NULL DEFAULT 0,
  `settings_lang` enum('RU','UA','EN','') NOT NULL DEFAULT 'RU',
  `mcp_oauth_state` longtext DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_login` (`user_login`),
  KEY `auth_token` (`auth_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `cp_users_login_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `event` enum('login','failed','logout') NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `IP` varchar(45) NOT NULL DEFAULT '',
  `device_info` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `daily_cash_balance` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `warehouse_id` int(10) unsigned NOT NULL,
  `payment_method` int(11) NOT NULL,
  `cash_in` decimal(10,2) NOT NULL DEFAULT 0.00,
  `cash_out` decimal(10,2) NOT NULL DEFAULT 0.00,
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `delivery_methods` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `tech_name` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `manufacturers` (
  `id` int(4) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `warehouse_id` int(5) NOT NULL DEFAULT 0,
  `product_id` int(11) NOT NULL,
  `quantity` int(5) NOT NULL,
  `source_price` decimal(10,2) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `sum` decimal(10,2) NOT NULL,
  `note` varchar(255) NOT NULL DEFAULT '',
  `through_warehouse` tinyint(3) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `order_statuses` (
  `id` tinyint(1) NOT NULL AUTO_INCREMENT,
  `tech_name` varchar(15) DEFAULT NULL,
  `isEditable` tinyint(1) NOT NULL DEFAULT 0,
  `name` varchar(30) NOT NULL,
  `name_ru` varchar(32) NOT NULL DEFAULT '',
  `name_en` varchar(32) NOT NULL DEFAULT '',
  `name_ua` varchar(32) NOT NULL DEFAULT '',
  `sorting_order` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tech_name` (`tech_name`),
  KEY `sorting_order` (`sorting_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `isMarkedForDeletion` tinyint(1) NOT NULL DEFAULT 0,
  `order_number` varchar(10) NOT NULL DEFAULT '',
  `manager_id` int(3) NOT NULL DEFAULT 0,
  `status_id` int(2) NOT NULL DEFAULT 1,
  `client_id` int(11) DEFAULT 0,
  `client_info` varchar(256) DEFAULT NULL,
  `quanity` int(3) NOT NULL DEFAULT 0,
  `weight` float NOT NULL DEFAULT 0,
  `date_of_delivery` datetime DEFAULT NULL,
  `date_of_delivery_by` datetime NOT NULL DEFAULT current_timestamp(),
  `prepay` decimal(10,2) NOT NULL DEFAULT 0.00,
  `postpay` decimal(10,2) NOT NULL DEFAULT 0.00,
  `prepay_date` date DEFAULT NULL,
  `postpay_date` date DEFAULT NULL,
  `postpay2` decimal(11,2) DEFAULT NULL,
  `postpay2_date` date DEFAULT NULL,
  `discount` float NOT NULL DEFAULT 0,
  `total_amount_to_client` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount_serv` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount_income` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_amount_outgo` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_amount_profit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_amount_debt` decimal(14,2) NOT NULL DEFAULT 0.00,
  `date_finished` date DEFAULT NULL,
  `rating` tinyint(1) NOT NULL DEFAULT 0,
  `ratingComment` varchar(255) DEFAULT NULL,
  `comment` mediumtext NOT NULL,
  `comment_for_client` varchar(255) NOT NULL DEFAULT '',
  `delivery_adress` text NOT NULL DEFAULT '',
  `delivery_comment` text NOT NULL DEFAULT '',
  `payment_comment` text NOT NULL DEFAULT '',
  `creator_id` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `payment_method_id` int(2) NOT NULL DEFAULT 0,
  `payment_method_postpay2_id` tinyint(3) NOT NULL DEFAULT 0,
  `payment_method_postpay_id` tinyint(3) NOT NULL DEFAULT 0,
  `prepay_2` decimal(10,2) NOT NULL DEFAULT 0.00,
  `prepay_2_date` date DEFAULT NULL,
  `payment_method_2_id` int(11) DEFAULT NULL,
  `services_pay` decimal(10,2) NOT NULL DEFAULT 0.00,
  `services_pay_date` date DEFAULT NULL,
  `payment_method_services_id` int(11) DEFAULT NULL,
  `change_from` int(10) NOT NULL DEFAULT 0,
  `delivery_method_id` int(2) NOT NULL DEFAULT 0,
  `delivery_time` varchar(100) NOT NULL DEFAULT '',
  `sourceGroup` tinyint(2) NOT NULL DEFAULT 0,
  `utmSource` tinyint(2) NOT NULL DEFAULT 0,
  `utmMedium` varchar(255) NOT NULL DEFAULT '',
  `utmCampaign` tinyint(2) NOT NULL DEFAULT 0,
  `utmTerm` varchar(255) NOT NULL DEFAULT '',
  `utmContent` varchar(255) NOT NULL DEFAULT '',
  `GA_CID` varchar(30) NOT NULL DEFAULT '',
  `HTTP_REFERER` varchar(255) NOT NULL DEFAULT '',
  `form_type_id` int(11) NOT NULL DEFAULT 0,
  `shift_id` int(10) unsigned NOT NULL,
  `warehouse_id` int(5) NOT NULL,
  `serv_assembly` int(10) unsigned NOT NULL DEFAULT 0,
  `serv_packaging` int(10) unsigned NOT NULL DEFAULT 0,
  `serv_lifting` int(10) unsigned NOT NULL DEFAULT 0,
  `serv_delivery` int(10) unsigned NOT NULL DEFAULT 0,
  `supplier_req_id` int(11) DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `request_token` char(32) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `request_payload_hash` char(64) CHARACTER SET ascii COLLATE ascii_bin DEFAULT NULL,
  `client_source_id` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_request_token` (`request_token`),
  KEY `idx_orders_client_source_id` (`client_source_id`),
  KEY `idx_orders_client_id` (`client_id`),
  KEY `isMarkedForDeletion` (`isMarkedForDeletion`),
  KEY `updated_at` (`updated_at`),
  KEY `created_at` (`created_at`),
  KEY `manager_id` (`manager_id`),
  KEY `creator_id` (`creator_id`),
  KEY `status_id` (`status_id`),
  KEY `FormTypeID` (`form_type_id`),
  KEY `idx_shift_id` (`shift_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `overhead_expense_cash_movements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `expense_id` int(10) unsigned NOT NULL,
  `movement_id` int(10) unsigned NOT NULL,
  `operation` varchar(16) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_overhead_cash_movement` (`movement_id`),
  KEY `idx_overhead_cash_expense` (`expense_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `overhead_expenses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `warehouse_id` int(10) unsigned NOT NULL,
  `date` date NOT NULL,
  `service_id` int(10) unsigned NOT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `shift_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `comment` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `actual_expense_date` date DEFAULT NULL,
  `cash_payment_method_id` int(11) DEFAULT NULL,
  `cash_movement_id` int(10) unsigned DEFAULT NULL,
  `cash_version` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_wh_date` (`warehouse_id`,`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Документ: накладные расходы';
CREATE TABLE IF NOT EXISTS `payment_methods` (
  `id` tinyint(3) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `order_by` tinyint(2) unsigned NOT NULL DEFAULT 0,
  `tech_name` varchar(30) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `product_receipt_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `receipt_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  KEY `idx_receipt` (`receipt_id`),
  KEY `idx_product` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `product_receipts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `supplier_id` int(5) unsigned NOT NULL,
  `warehouse_id` int(5) unsigned NOT NULL,
  `date_received` date NOT NULL,
  `total_sum` decimal(10,2) NOT NULL DEFAULT 0.00,
  `is_paid` tinyint(1) NOT NULL DEFAULT 0,
  `comment` text DEFAULT NULL,
  `manager_id` int(5) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_supplier` (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `product_return_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `return_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned DEFAULT NULL,
  `quantity` int(5) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_return_id` (`return_id`),
  KEY `idx_product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Товары, возвращаемые клиентом';
CREATE TABLE IF NOT EXISTS `product_return_reasons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Причины возврата товара';
CREATE TABLE IF NOT EXISTS `product_returns` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `client_id` int(10) unsigned DEFAULT NULL,
  `manager_id` int(10) unsigned NOT NULL,
  `warehouse_id` int(10) unsigned DEFAULT NULL,
  `return_type` enum('money','exchange','to_stock') NOT NULL DEFAULT 'money',
  `reason_id` int(10) unsigned DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_order_id` (`order_id`),
  KEY `idx_manager_id` (`manager_id`),
  KEY `idx_reason_id` (`reason_id`),
  KEY `idx_warehouse_id` (`warehouse_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Возвраты товаров';
CREATE TABLE IF NOT EXISTS `product_write_offs` (
  `id` int(5) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `warehouse_id` int(5) unsigned NOT NULL,
  `reason` varchar(255) NOT NULL DEFAULT '',
  `comment` text DEFAULT NULL,
  `manager_id` int(5) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_product` (`product_id`),
  KEY `idx_warehouse` (`warehouse_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `variations_group_id` int(11) NOT NULL DEFAULT 0,
  `source_pr_id` varchar(15) DEFAULT NULL,
  `source_sku` varchar(20) NOT NULL,
  `source_barcode` varchar(50) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `source_qnt_DEL` int(7) NOT NULL DEFAULT 0,
  `source_price` decimal(11,2) NOT NULL DEFAULT 0.00,
  `source_price_last` decimal(11,2) NOT NULL DEFAULT 0.00,
  `price_last` decimal(11,2) NOT NULL DEFAULT 0.00,
  `category_id` int(11) NOT NULL DEFAULT 0,
  `sku` varchar(20) NOT NULL,
  `description` text DEFAULT ' ',
  `img1` varchar(150) NOT NULL DEFAULT '',
  `source_img1` varchar(250) DEFAULT NULL,
  `img2` varchar(150) NOT NULL DEFAULT '',
  `source_img2` varchar(250) DEFAULT NULL,
  `img3` varchar(150) NOT NULL DEFAULT '',
  `source_img3` varchar(250) DEFAULT NULL,
  `img4` varchar(150) NOT NULL DEFAULT '',
  `source_img4` varchar(250) DEFAULT NULL,
  `img5` varchar(150) NOT NULL DEFAULT '',
  `source_img5` varchar(250) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `manufacturer_id` int(11) NOT NULL DEFAULT 1,
  `is_used` tinyint(1) NOT NULL DEFAULT 0,
  `in_export` tinyint(1) NOT NULL DEFAULT 1,
  `model` varchar(30) NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `source_pr_id` (`source_pr_id`),
  UNIQUE KEY `variations_group_id` (`variations_group_id`,`source_pr_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `products_attribute_values` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) NOT NULL,
  `attr_id` int(11) NOT NULL,
  `val` varchar(100) NOT NULL,
  `val_ua` varchar(100) NOT NULL DEFAULT '',
  `val_en` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `check` (`product_id`,`attr_id`,`val`) USING BTREE,
  UNIQUE KEY `prod_attr` (`product_id`,`attr_id`) USING BTREE,
  UNIQUE KEY `unique_product_attr` (`product_id`,`attr_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `products_variation_groupes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `attr_id_1` smallint(4) NOT NULL DEFAULT 0,
  `attr_id_2` smallint(4) NOT NULL DEFAULT 0,
  `attr_id_3` smallint(4) NOT NULL DEFAULT 0,
  `attributes_ids` longtext NOT NULL DEFAULT 'null',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `return_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `reason` text NOT NULL,
  `product_ids` varchar(512) DEFAULT '',
  `type` enum('money','exchange','warehouse','') NOT NULL DEFAULT 'money',
  `comment` text NOT NULL DEFAULT '',
  `warehouse_id` int(5) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `total_refund_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method_id` int(11) NOT NULL DEFAULT 0,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `services` (
  `id` int(5) NOT NULL AUTO_INCREMENT,
  `isMarkedForDeletion` tinyint(1) NOT NULL DEFAULT 0,
  `tech_name` varchar(50) DEFAULT NULL,
  `service_type` tinyint(2) NOT NULL DEFAULT 0,
  `name` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Статьи счета';
CREATE TABLE IF NOT EXISTS `shifts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `warehouse_id` int(5) NOT NULL,
  `start_cash` decimal(10,2) NOT NULL DEFAULT 0.00,
  `end_cash` decimal(10,2) NOT NULL DEFAULT 0.00,
  `start_comment` varchar(255) NOT NULL DEFAULT '',
  `end_comment` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `closed_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_store_date` (`warehouse_id`,`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='ECommerce-Смены';
CREATE TABLE IF NOT EXISTS `stock_balances` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int(10) unsigned NOT NULL,
  `warehouse_id` int(5) unsigned NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_unique` (`product_id`,`warehouse_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Регистр остатков товаров';
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `source_type` enum('order','receipt','transfer','writeoff','refund','suppl_receipt') NOT NULL,
  `source_id` int(10) unsigned NOT NULL,
  `warehouse_id` int(5) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `delta` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`,`warehouse_id`),
  KEY `source_type` (`source_type`,`source_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Регистр оборота товаров';
CREATE TABLE IF NOT EXISTS `stock_transfer_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `transfer_id` int(10) unsigned NOT NULL,
  `product_id` int(10) unsigned NOT NULL,
  `quantity` int(10) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_transfer_id` (`transfer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `stock_transfers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `from_warehouse_id` int(10) unsigned NOT NULL,
  `to_warehouse_id` int(10) unsigned NOT NULL,
  `manager_id` int(10) unsigned NOT NULL,
  `carrier_id` int(5) NOT NULL DEFAULT 0,
  `status` tinyint(3) NOT NULL DEFAULT 0,
  `serv_packaging` int(11) NOT NULL DEFAULT 0,
  `serv_dismantling` int(11) NOT NULL DEFAULT 0,
  `serv_assembly` int(11) NOT NULL DEFAULT 0,
  `serv_lifting` int(11) NOT NULL DEFAULT 0,
  `serv_delivery` int(11) NOT NULL DEFAULT 0,
  `payment_method_id` int(11) NOT NULL DEFAULT 0,
  `comment` text DEFAULT NULL,
  `total_amount_income` decimal(10,0) DEFAULT NULL,
  `prepay` decimal(10,0) DEFAULT NULL,
  `postpay` decimal(10,0) DEFAULT NULL,
  `total_amount_debt` decimal(10,0) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `supplier_request_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_request_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(5) NOT NULL,
  `price` float NOT NULL DEFAULT 0,
  `note` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `supplier_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL DEFAULT 0,
  `manager_id` int(5) unsigned NOT NULL,
  `carrier_id` int(5) NOT NULL DEFAULT 0,
  `warehouse_dest_id` int(3) unsigned NOT NULL,
  `supplier_id` int(5) unsigned DEFAULT NULL,
  `received_date` date NOT NULL,
  `delivered_date` date DEFAULT NULL,
  `status` enum('pending','delivered','received') NOT NULL DEFAULT 'pending',
  `serv_assembly` int(11) NOT NULL DEFAULT 0,
  `serv_packaging` int(11) NOT NULL DEFAULT 0,
  `serv_lifting` int(11) NOT NULL DEFAULT 0,
  `serv_delivery` int(11) NOT NULL DEFAULT 0,
  `total_amount` float NOT NULL DEFAULT 0,
  `total_amount_debt` float NOT NULL DEFAULT 0,
  `prepay` float NOT NULL DEFAULT 0,
  `postpay` float NOT NULL DEFAULT 0,
  `payment_method_id` tinyint(4) NOT NULL DEFAULT 1,
  `received` tinyint(3) DEFAULT 0,
  `delivered` tinyint(3) DEFAULT 0,
  `comment` text DEFAULT NULL,
  `total_amount_income` float DEFAULT NULL,
  `file1` varchar(128) DEFAULT NULL,
  `file2` varchar(128) DEFAULT NULL,
  `file3` varchar(128) DEFAULT NULL,
  `file4` varchar(128) DEFAULT NULL,
  `file5` varchar(128) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `team_users` (
  `id` tinyint(2) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `name_ru` varchar(64) NOT NULL DEFAULT '',
  `name_en` varchar(64) NOT NULL DEFAULT '',
  `name_ua` varchar(64) NOT NULL DEFAULT '',
  `phone` varchar(20) NOT NULL DEFAULT '',
  `telegram_id` varchar(20) DEFAULT NULL,
  `admin_comment` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `translations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key` varchar(70) NOT NULL,
  `value_ru` varchar(255) NOT NULL DEFAULT '',
  `value_uk` varchar(255) NOT NULL DEFAULT '',
  `value_en` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `key` (`key`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Переводы под портал';
CREATE TABLE IF NOT EXISTS `warehouses` (
  `id` int(5) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `name_ru` varchar(64) NOT NULL DEFAULT '',
  `name_en` varchar(64) NOT NULL DEFAULT '',
  `name_ua` varchar(64) NOT NULL DEFAULT '',
  `phone` varchar(20) NOT NULL DEFAULT '',
  `addressFull` varchar(150) NOT NULL DEFAULT '',
  `team_users_ids` varchar(256) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Order statuses referenced by the code (tech_name).
INSERT IGNORE INTO `order_statuses` (`id`, `tech_name`, `isEditable`, `name`, `name_ru`, `name_en`, `name_ua`, `sorting_order`) VALUES
(1, 'pending', 1, 'Бронь', 'Бронь', 'Reservation', 'Бронь', 1),
(2, 'canceled', 1, 'Отменен', 'Отменен', 'Cancelled', 'Скасовано', 5),
(3, 'finished', 1, 'Завершен / Оплачен', 'Завершен / Оплачен', 'Completed / Paid', 'Завершено / Сплачено', 6),
(5, 'in_work', 1, 'В работе', 'В работе', 'In progress', 'У роботі', 3),
(6, 'on_warehouse', 1, 'На складе', 'На складе', 'In stock', 'На складі', 4);

INSERT IGNORE INTO `delivery_methods` (`id`, `name`) VALUES (1, 'самовывоз'), (2, 'доставка на адрес');
INSERT IGNORE INTO `client_sources` (`id`, `name`, `sorting_order`) VALUES (1, 'Instagram', 10), (2, 'Facebook', 20), (3, 'TikTok', 30), (4, 'Сайт', 40), (5, 'Google (поиск, реклама)', 50), (6, 'OLX / Prom / Rozetka', 60), (7, 'Viber / Telegram', 70), (8, 'Рекомендация знакомых', 80), (9, 'Пришёл в салон сам', 90), (10, 'Наружная реклама, листовки', 100), (11, 'Другое', 110);
