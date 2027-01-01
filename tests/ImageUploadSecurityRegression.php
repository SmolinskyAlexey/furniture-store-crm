<?php
declare(strict_types=1);

require dirname(__DIR__) . '/Helpers/ImageUpload.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function rejected(string $path, string $message): void
{
    try {
        \Helpers\ImageUpload::inspect($path);
    } catch (RuntimeException $exception) {
        return;
    }

    throw new RuntimeException($message);
}

$directory = sys_get_temp_dir() . '/furniture-crm-image-upload-' . bin2hex(random_bytes(8));
check(mkdir($directory, 0700, true), 'Could not create temporary directory');

try {
    $valid = $directory . '/valid.png';
    file_put_contents($valid, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVQIHWP4z8DwHwAFgAI/4en7lAAAAABJRU5ErkJggg==', true));
    $image = \Helpers\ImageUpload::inspect($valid);
    check($image['mime'] === 'image/png' && $image['extension'] === 'png', 'Valid PNG must be accepted by its bytes');

    $phpPayload = $directory . '/image.php';
    file_put_contents($phpPayload, "<?php system(\$_GET['cmd']); ?>\n" . file_get_contents($valid));
    rejected($phpPayload, 'PHP-prefixed image polyglot must be rejected');

    $plainText = $directory . '/plain.jpg';
    file_put_contents($plainText, '<?php echo "not an image";');
    rejected($plainText, 'Text renamed as an image must be rejected');

    $root = dirname(__DIR__);
    foreach (['Controllers/Categories.php', 'Controllers/Catalog.php'] as $controller) {
        $source = file_get_contents($root . '/' . $controller);
        check(preg_match('/ImageUpload::(receive|replace)\(/', (string)$source) === 1, $controller . ' must use byte-level image validation');
        check(strpos((string)$source, 'move_uploaded_file') === false, $controller . ' must not preserve client-controlled extensions');
    }

    $helper = file_get_contents($root . '/Helpers/ImageUpload.php');
    check(strpos((string)$helper, 'self::store($_FILES') !== false && strpos((string)$helper, 'self::inspect($temporaryPath') !== false, 'Shared image upload must inspect the bytes before storing');

    $supplier = file_get_contents($root . '/Controllers/SupplierRequests.php');
    check(strpos((string)$supplier, 'AttachmentUpload::store') !== false, 'Supplier attachments must use allowlisted generated extensions');
    check(strpos((string)$supplier, 'move_uploaded_file') === false, 'Supplier controller must not preserve client-controlled extensions');

    $assetPolicy = file_get_contents($root . '/assets/.htaccess');
    check(strpos((string)$assetPolicy, 'Require all denied') !== false, 'Assets must deny script extensions');

    echo "PASS: image and attachment uploads reject executable payloads and use generated allowlisted names\n";
} finally {
    foreach (glob($directory . '/*') ?: [] as $file) {
        unlink($file);
    }
    rmdir($directory);
}
