<?php

namespace Helpers;

final class AttachmentUpload
{
    private const MAX_BYTES = 15 * 1024 * 1024;

    private const EXTENSIONS = [
        'jpg'  => 'jpg',
        'jpeg' => 'jpg',
        'png'  => 'png',
        'pdf'  => 'pdf',
        'doc'  => 'doc',
        'docx' => 'docx',
        'xls'  => 'xls',
        'xlsx' => 'xlsx',
        'txt'  => 'txt',
    ];

    /**
     * Stores a supplier-request attachment under a generated, allowlisted extension.
     *
     * @param array<string, mixed> $file
     */
    public static function store(array $file, string $directory, string $prefix = 'file_'): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Не удалось загрузить вложение.');
        }

        $temporaryPath = (string)($file['tmp_name'] ?? '');
        if ($temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
            throw new \RuntimeException('Источник загрузки вложения не подтверждён.');
        }

        $originalName = (string)($file['name'] ?? '');
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        $safeExtension = self::EXTENSIONS[$extension] ?? null;
        if ($safeExtension === null) {
            throw new \RuntimeException('Допустимы JPG, PNG, PDF, DOC, DOCX, XLS, XLSX и TXT.');
        }

        $size = isset($file['size']) ? (int)$file['size'] : filesize($temporaryPath);
        if (!is_int($size) || $size < 1 || $size > self::MAX_BYTES) {
            throw new \RuntimeException('Размер вложения должен быть не больше 15 МБ.');
        }

        self::validateContent($temporaryPath, $safeExtension);
        self::ensureDirectory($directory);

        try {
            $name = $prefix . bin2hex(random_bytes(16)) . '.' . $safeExtension;
        } catch (\Throwable $exception) {
            throw new \RuntimeException('Не удалось создать имя вложения.', 0, $exception);
        }

        $destination = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $name;
        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new \RuntimeException('Не удалось сохранить вложение.');
        }

        chmod($destination, 0644);

        return $name;
    }

    private static function validateContent(string $path, string $extension): void
    {
        if (in_array($extension, ['jpg', 'png'], true)) {
            ImageUpload::inspect($path);
            return;
        }

        $header = (string)file_get_contents($path, false, null, 0, 8);
        if ($extension === 'pdf' && !str_starts_with($header, '%PDF-')) {
            throw new \RuntimeException('Содержимое вложения не является PDF-документом.');
        }

        if (in_array($extension, ['doc', 'xls'], true) && $header !== hex2bin('D0CF11E0A1B11AE1')) {
            throw new \RuntimeException('Содержимое вложения не является документом Microsoft Office.');
        }

        if (in_array($extension, ['docx', 'xlsx'], true) && !str_starts_with($header, "PK\x03\x04")) {
            throw new \RuntimeException('Содержимое вложения не является документом Microsoft Office.');
        }
    }

    private static function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('Не удалось создать папку для вложений.');
        }

        if (!is_writable($directory)) {
            throw new \RuntimeException('Папка для вложений недоступна для записи.');
        }
    }
}
