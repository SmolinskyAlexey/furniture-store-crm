<?php

namespace Models;

class ProductReturnItems extends _Base_ {
	
    public static string $table_name  = 'product_return_items';
    public static string $table_alias = 'pri';
    public static string $owner_type  = 'product_return_item';


    public const INT_KEYS = [
        'return_id', 'product_id'
    ];

    public const FLOAT_KEYS = [
        'qty', 'price'
    ];

    public const TEXT_KEYS = [
        'product_name'
    ];


}
