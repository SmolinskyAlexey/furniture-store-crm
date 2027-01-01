<?php

namespace Models;

class Services extends _Base_ {
	
    public static string $table_name  = 'services';
    public static string $table_alias = 'serv';
    public static string $owner_type  = 'services';
	
	
	//------------------------------
    protected static $default_sort_col = 'name';
    protected static $default_sort_dir = 'ASC';
    public static string $default_sorting = 'name ASC';
	
	
	//------------------------------
    public const INT_KEYS      = ['service_type'];
    public const FLOAT_KEYS    = [];
    public const DATETIME_KEYS = ['created_at','updated_at'];
    public const DATE_KEYS     = [];
	
    public const TEXT_KEYS   = ['name'];
    public const SEARCH_KEYS = ['id'];
    public const STRING_KEYS = ['name', 'tech_name'];


}
