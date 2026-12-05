<?php

namespace System;

/**
 * Small compatibility ACL surface for the portable AI catalog.
 *
 * Existing web controllers keep their current access checks. New external AI
 * capabilities must ask here explicitly, so an unknown capability is denied
 * instead of becoming public because a valid API key was supplied.
 */
class Roles
{
    public static function userCan(string $permission, ?array $context = null): bool
    {
        $context = $context ?? Auth::getAuthContext();
        if (empty($context['is_api'])) {
            return false;
        }

        $grants = (array) ($context['grants'] ?? []);
        switch ($permission) {
            case 'catalog.read':
                return !empty($grants['can_get_list']);
            case 'catalog.add':
                return !empty($grants['can_add']);
            case 'catalog.edit':
                return !empty($grants['can_edit']);
            case 'catalog.delete':
                return !empty($grants['can_delete']);
            case 'catalog.files.download':
                return !empty($grants['can_download_files']);
            default:
                return false;
        }
    }
}
