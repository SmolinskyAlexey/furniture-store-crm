<?php
declare(strict_types=1);
require dirname(__DIR__) . '/System/AssetBundle.php';

$base = $argv[1] ?? (sys_get_temp_dir() . '/furniture-assets-' . bin2hex(random_bytes(5)));
if (file_exists($base)) throw new RuntimeException('Use a new isolated output directory');
mkdir($base . '/assets/js', 0775, true);
mkdir($base . '/assets/css', 0775, true);
function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
}
$first = '/assets/js/first.js';
$second = '/assets/js/second.js';
file_put_contents($base . $first, 'window.text = "} { ;}";');
file_put_contents($base . $second, 'window.number = 2;');
touch($base . $first, 1000000000);
touch($base . $second, 1100000000);
$url = System\AssetBundle::generate($base, 'js', [$first, $second], 'libs');
check(strpos(file_get_contents($base . $url), '"} { ;}"') !== false, 'String literals must be preserved');
check($url === System\AssetBundle::generate($base, 'js', [$first, $second], 'libs'), 'Unchanged sources keep the cache URL');
$reversed = System\AssetBundle::generate($base, 'js', [$second, $first], 'libs');
check($url !== $reversed, 'File order participates in cache identity');
file_put_contents($base . $first, 'window.text = "changed";');
touch($base . $first, 1000000000);
$changed = System\AssetBundle::generate($base, 'js', [$first, $second], 'libs');
check($url !== $changed, 'Changed bytes invalidate cache even when the maximum mtime stays unchanged');
file_put_contents($base . $first, 'window.text = "} { ;}";');
$restored = System\AssetBundle::generate($base, 'js', [$first, $second], 'libs');
check($url === $restored, 'Rollback returns the matching content URL');
check(glob($base . '/assets/js/minified/.bundle-*') === [], 'No incomplete temporary bundles remain');
file_put_contents($base . '/assets/css/test.css', '.item { display: flex; }');
$css = System\AssetBundle::generate($base, 'css', ['/assets/css/test.css'], 'libs');
check(strpos(file_get_contents($base . $css), 'display: flex;') !== false, 'CSS contents survive bundling');
try {
    System\AssetBundle::generate($base, 'js', ['/../outside.js'], 'libs');
    throw new RuntimeException('Traversal should fail');
} catch (RuntimeException $error) {
    check($error->getMessage() === 'Asset source is missing or outside its directory', 'Reject invalid sources');
}
echo "PASS: ordered JS/CSS bundles, literal preservation, content invalidation, rollback and complete cache files\n";
