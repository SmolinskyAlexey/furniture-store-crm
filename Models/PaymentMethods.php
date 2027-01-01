<?php

namespace Models;

class PaymentMethods extends _Base_ {

    public static string $table_name = 'payment_methods';
	
	
	//------------------------------
    protected static $default_sort_col = 'order_by';
    protected static $default_sort_dir = 'ASC';
    public static string $default_sorting = 'order_by ASC';
	
}