<?php

namespace Helpers;

final class ImageUpload
{
    private const MAX_BYTES = 10 * 1024 * 1024;
    private const MAX_PIXELS = 40_000_000;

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

    private static function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Не удалось создать папку для изображений.');
        }

        if (!is_writable($directory)) {
            throw new \RuntimeException('Папка для изображений недоступна для записи.');
        }
    }
}
