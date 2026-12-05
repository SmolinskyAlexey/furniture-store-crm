<?php
namespace System;

/** Ordered asset bundles with content-based cache keys and atomic publication. */
class AssetBundle
{
    public static function generate(string $root, string $extension, array $files, string $name = 'all'): string
    {
        if (!in_array($extension, ['js', 'css'], true) || !preg_match('/^[a-zA-Z0-9_-]+$/D', $name)) {
            throw new \InvalidArgumentException('Invalid asset bundle');
        }
        $root = rtrim($root, '/\\');
        $fingerprint = hash_init('sha256');
        hash_update($fingerprint, hash_file('sha256', __FILE__) . ':' . $extension);
        $parts = [];
        foreach ($files as $file) {
            $absolute = realpath($root . '/' . ltrim($file, '/'));
            $allowed = realpath($root . '/assets/' . $extension);
            if ($absolute === false || $allowed === false ||
                strpos(str_replace('\\', '/', $absolute), str_replace('\\', '/', $allowed) . '/') !== 0 ||
                pathinfo($absolute, PATHINFO_EXTENSION) !== $extension) {
                throw new \RuntimeException('Asset source is missing or outside its directory');
            }
            $content = file_get_contents($absolute);
            if ($content === false) throw new \RuntimeException('Cannot read asset source');
            hash_update($fingerprint, $file . ':' . strlen($content) . ':' . $content);
            $parts[] = "\n/* " . $file . " */\n" . $content . "\n";
        }
        $filename = $name . '-' . hash_final($fingerprint) . '.' . $extension;
        $directory = $root . '/assets/' . $extension . '/minified';
        $relative = '/assets/' . $extension . '/minified/' . $filename;
        if (is_file($directory . '/' . $filename)) return $relative;
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Cannot create asset cache directory');
        }
        $temporary = tempnam($directory, '.bundle-');
        if ($temporary === false) throw new \RuntimeException('Cannot create asset cache file');
        try {
            // Never rewrite JavaScript/CSS string literals with whitespace replacements.
            $content = implode('', $parts);
            if (file_put_contents($temporary, $content, LOCK_EX) !== strlen($content)) {
                throw new \RuntimeException('Cannot write complete asset bundle');
            }
            chmod($temporary, 0644);
            if (!rename($temporary, $directory . '/' . $filename) && !is_file($directory . '/' . $filename)) {
                throw new \RuntimeException('Cannot publish asset bundle');
            }
        } finally {
            if (is_file($temporary)) unlink($temporary);
        }
        return $relative;
    }
}
