<?php

namespace Models;

class ProductReturns extends _Base_ {
	
    public static string $table_name  = 'product_returns';
    public static string $table_alias = 'pr';
    public static string $owner_type  = 'product_return';
	
	
    public const INT_KEYS = [
        'order_id', 'client_id', 'manager_id', 'warehouse_id', 'reason_id'
    ];
    
    public const DATETIME_KEYS = [
        'created_at'
    ];

    public const TEXT_KEYS = [
        'comment'
    ];

    public const ENUM_KEYS = [
        'return_type'
    ];


}
