<?php

namespace Models\RootAdminBlock;

class Translations extends \Models\_Base_
{
    public static string $table_name = 'translations';

    protected static $default_sort_col = 'key';

    public const SEARCH_KEYS = [
        'key',
        'value_ru',
        'value_uk',
        'value_en',
    ];
    public const CUSTOM_FILTERS_KEYS = [
        'id',
        'key',
    ];
	
	






	
}