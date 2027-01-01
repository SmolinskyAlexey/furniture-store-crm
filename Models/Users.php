<?php

namespace Models;

class Users extends _Base_
{
    public static string $table_name = 'cp_users';
    public static string $owner_type = 'user';

    public const SEARCH_KEYS = ['id', 'user_login', 'display_name', 'admin_comment'];


}