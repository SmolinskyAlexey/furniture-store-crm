<?php

declare(strict_types=1);

namespace CoreExt\AiTools\Core;

/**
 * Transport-neutral guard for system-owned write input.
 *
 * It intentionally contains only fields that are never a normal business
 * mutation. Entity-specific business restrictions stay with each project's
 * native controller/model policy.
 */
final class WritePolicy
{
    private const SYSTEM_DENY_FIELDS = [
        'id',
        'isMarkedForDeletion', 'marked_for_del',
        'from_1c', 'from_one_c', 'updt_1c',
        'externalID', 'AmoID', 'bitrix_id',
        'created_at', 'updated_at',
        'creator_id', 'creatorID', 'user_finished', 'finishedByID',
    ];

    /** @return list<string> */
    public static function systemDenyFields(): array
    {
        return self::SYSTEM_DENY_FIELDS;
    }

    /** @param array<string,mixed> $data @param list<string> $denyFields @return list<string> */
    public static function deniedInputFields(array $data, array $denyFields): array
    {
        $deny = array_fill_keys($denyFields, true);
        $blocked = [];
        foreach ($data as $field => $_value) {
            if (is_string($field) && isset($deny[$field])) {
                $blocked[] = $field;
            }
        }
        return array_values(array_unique($blocked));
    }
}
