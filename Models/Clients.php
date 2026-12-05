<?php

namespace Models;

class Clients extends _Base_ {
	
	public static string $table_name  = 'clients';
	public static string $table_alias = 'cl';
    
    protected static $default_sort_col = 'id';
    protected static $default_sort_dir = 'ASC';
    
	public const SEARCH_KEYS = [
		'id',
		'name',
		'email',
		'phone',
		'comment',
	];
	
	
	
	
	
}