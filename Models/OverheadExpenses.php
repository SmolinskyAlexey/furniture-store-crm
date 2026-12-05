<?php

namespace Models;

class OverheadExpenses extends _Base_ {
	
    public static string $table_name  = 'overhead_expenses';
    public static string $table_alias = 'oe';
    public static string $owner_type  = 'overhead_expense';

    public const INT_KEYS      = ['warehouse_id', 'service_id'];
    public const FLOAT_KEYS    = ['amount'];
    public const DATETIME_KEYS = ['created_at'];
    public const DATE_KEYS     = ['date', 'actual_expense_date'];
	
    public const TEXT_KEYS = ['comment'];
	
}
