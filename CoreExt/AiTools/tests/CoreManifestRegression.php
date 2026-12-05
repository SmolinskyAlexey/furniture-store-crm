<?php

declare(strict_types=1);

if (!defined('PATH')) {
    define('PATH', dirname(__DIR__, 3));
}

function core_manifest_assert(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$coreDir = dirname(__DIR__) . '/Core';
$manifestRaw = file_get_contents($coreDir . '/.shared-core-manifest.json');
core_manifest_assert(is_string($manifestRaw), 'Shared Core manifest must be readable');
$manifest = json_decode($manifestRaw, true);
core_manifest_assert(is_array($manifest) && ($manifest['schema'] ?? null) === 2, 'Shared Core manifest schema must be current');
core_manifest_assert(($manifest['normalization'] ?? '') === 'UTF-8 source text with LF line endings', 'Shared Core manifest must state its content normalization');

foreach ((array)($manifest['files'] ?? []) as $entry) {
    $path = is_array($entry) ? (string)($entry['path'] ?? '') : '';
    $expected = is_array($entry) ? (string)($entry['content_sha256'] ?? '') : '';
    $file = $coreDir . '/' . $path;
    core_manifest_assert($path !== '' && is_file($file), 'Manifest file must exist: ' . $path);
    $source = file_get_contents($file);
    core_manifest_assert(is_string($source), 'Manifest file must be readable: ' . $path);
    core_manifest_assert(hash('sha256', str_replace("\r\n", "\n", $source)) === $expected, 'Shared Core drift detected: ' . $path);
}

echo "CoreManifestRegression: PASS\n";
