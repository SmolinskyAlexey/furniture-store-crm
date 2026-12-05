<?php

namespace Models;

class ContractorsGroups extends _BASE_
{ 
    public static string $table_name  = 'contractors_groups';
    public static string $table_alias = 'сg';
    public static string $owner_type  = 'contractors_groups';
	
	
	public const INT_KEYS = [
        'id',
    ];

    public const CHECKBOX_KEYS = [
    ];
 
    public const SEARCH_KEYS = [
        'name',
    ];

}