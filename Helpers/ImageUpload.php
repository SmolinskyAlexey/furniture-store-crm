<?php

namespace Helpers;

final class ImageUpload
{
    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_PIXELS = 40_000_000;
    private const PREVIEW_SIZE = 200;

    private const TYPES = [
        IMAGETYPE_JPEG => ['mime' => 'image/jpeg', 'extension' => 'jpg'],
        IMAGETYPE_PNG  => ['mime' => 'image/png', 'extension' => 'png'],
        IMAGETYPE_GIF  => ['mime' => 'image/gif', 'extension' => 'gif'],
    ];

    /**
     * Validates an HTTP image upload, stores it under a generated filename and returns that filename.
     * The browser-provided file name and MIME type are never used for security decisions.
     *
     * @param array<string, mixed> $file
     */
    public static function store(array $file, string $directory, string $prefix = 'img_'): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Не удалось загрузить изображение.');
        }

        $temporaryPath = (string)($file['tmp_name'] ?? '');
        if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
            throw new \RuntimeException('Источник загрузки изображения не подтверждён.');
        }

        $image = self::inspect($temporaryPath, isset($file['size']) ? (int)$file['size'] : null);
        self::ensureDirectory($directory);

        try {
            $name = $prefix . bin2hex(random_bytes(16)) . '.' . $image['extension'];
        } catch (\Throwable $exception) {
            throw new \RuntimeException('Не удалось создать имя файла изображения.', 0, $exception);
        }

        $destination = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new \RuntimeException('Не удалось сохранить изображение.');
        }

        chmod($destination, 0644);

        return $name;
    }

    /**
     * Принимает картинку из формы: сохраняет файл и превью в папку записи.
     * Возвращает адрес файла или null, если файл не передан либо не подошёл.
     */
    public static function receive(string $fileKey, string $folder, int $id): ?string
    {
        if (($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $directory = self::directory($folder, $id);

        try {
            self::ensureDirectory($directory . '/preview');
            $name = self::store($_FILES[$fileKey], $directory, $fileKey . '_');
        } catch (\RuntimeException $exception) {
            error_log($folder . ' image upload rejected: ' . $exception->getMessage());
            return null;
        }

        if (!self::createPreview("$directory/$name", "$directory/preview/$name")) {
            @unlink("$directory/$name");
            return null;
        }

        return "/assets/$folder/$id/$name";
    }

    /**
     * Замена картинки при сохранении карточки: новый адрес, '' если картинку попросили удалить,
     * null если поле не меняется (в том числе когда новый файл не подошёл).
     */
    public static function replace(string $fileKey, string $folder, int $id, ?string $current): ?string
    {
        if (($_FILES[$fileKey]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $url = self::receive($fileKey, $folder, $id);
            if ($url !== null) {
                self::delete($current, $folder, $id);
            }
            return $url;
        }

        return !empty($_POST[$fileKey . '_delete']) && self::delete($current, $folder, $id) ? '' : null;
    }

    /** Удаляет файл записи вместе с превью; false, если удалять нечего. */
    public static function delete(?string $url, string $folder, int $id): bool
    {
        if (empty($url)) {
            return false;
        }

        $directory = self::directory($folder, $id);
        foreach (['', '/preview'] as $sub) {
            $file = $directory . $sub . '/' . basename($url);
            if (is_file($file)) {
                unlink($file);
            }
        }

        return true;
    }

    private static function directory(string $folder, int $id): string
    {
        return $_SERVER['DOCUMENT_ROOT'] . "/assets/$folder/$id";
    }

    /** Уменьшенная копия: большая сторона 200 пикселей, формат исходный. */
    private static function createPreview(string $sourcePath, string $previewPath): bool
    {
        $type = getimagesize($sourcePath)[2] ?? null;
        $image = match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($sourcePath),
            IMAGETYPE_PNG  => imagecreatefrompng($sourcePath),
            IMAGETYPE_GIF  => imagecreatefromgif($sourcePath),
            default        => false,
        };
        if ($image === false) {
            return false;
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $ratio = self::PREVIEW_SIZE / max($width, $height);
        $newWidth = max(1, (int)round($width * $ratio));
        $newHeight = max(1, (int)round($height * $ratio));

        $preview = imagecreatetruecolor($newWidth, $newHeight);
        if ($type === IMAGETYPE_PNG) {
            imagealphablending($preview, false);
            imagesavealpha($preview, true);
        }
        imagecopyresampled($preview, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return match ($type) {
            IMAGETYPE_JPEG => imagejpeg($preview, $previewPath, 80),
            IMAGETYPE_PNG  => imagepng($preview, $previewPath, 8),
            IMAGETYPE_GIF  => imagegif($preview, $previewPath),
        };
    }

    /**
     * Checks image bytes without moving the file. Kept public for isolated regression tests.
     *
     * @return array{mime: string, extension: string, width: int, height: int}
     */
    public static function inspect(string $path, ?int $declaredSize = null): array
    {
        if ($path === '' || !is_file($path) || !is_readable($path)) {
            throw new \RuntimeException('Файл изображения недоступен.');
        }

        $size = $declaredSize ?? filesize($path);
        if (!is_int($size) || $size < 1 || $size > self::MAX_BYTES) {
            throw new \RuntimeException('Размер изображения должен быть не больше 10 МБ.');
        }

        $imageInfo = @getimagesize($path);
        if ($imageInfo === false || !isset($imageInfo[2], $imageInfo['mime'])) {
            throw new \RuntimeException('Допускаются только настоящие изображения JPEG, PNG или GIF.');
        }

        $type = self::TYPES[$imageInfo[2]] ?? null;
        if ($type === null || $imageInfo['mime'] !== $type['mime']) {
            throw new \RuntimeException('Допускаются только изображения JPEG, PNG или GIF.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if ($mime !== $type['mime']) {
            throw new \RuntimeException('Тип содержимого изображения не соответствует формату файла.');
        }

        $width = (int)($imageInfo[0] ?? 0);
        $height = (int)($imageInfo[1] ?? 0);
        if ($width < 1 || $height < 1 || $width > intdiv(self::MAX_PIXELS, $height)) {
            throw new \RuntimeException('Разрешение изображения слишком велико.');
        }

        return [
            'mime' => $type['mime'],
            'extension' => $type['extension'],
            'width' => $width,
            'height' => $height,
        ];
    }

    /** Папка для загруженных файлов; общая и для вложений (AttachmentUpload) */
    public static function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Не удалось создать папку для файлов.');
        }

        if (!is_writable($directory)) {
            throw new \RuntimeException('Папка для файлов недоступна для записи.');
        }
    }
}
