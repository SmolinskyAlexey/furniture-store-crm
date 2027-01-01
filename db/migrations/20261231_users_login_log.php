<?php

// Login log: who signed in or out, when, from which address and browser. Passwords and unknown logins are never stored.
return [
    'up_sql' => [
        "CREATE TABLE IF NOT EXISTS `cp_users_login_log` (
            `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `user_id` int(10) unsigned NOT NULL DEFAULT 0,
            `event` enum('login','failed','logout') NOT NULL,
            `created_at` datetime NOT NULL DEFAULT current_timestamp(),
            `IP` varchar(45) NOT NULL DEFAULT '',
            `device_info` varchar(255) NOT NULL DEFAULT '',
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ],
];
