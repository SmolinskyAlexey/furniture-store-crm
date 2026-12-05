<?php

return [
    'up_sql' => [
        'ALTER TABLE `cp_users` ADD COLUMN IF NOT EXISTS `mcp_oauth_state` LONGTEXT NULL DEFAULT NULL',
    ],
];
