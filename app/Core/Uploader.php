<?php
namespace App\Core;

class Uploader
{
    public static function upload(array $file, string $targetDir, array $allowedMimes, int $maxBytes = 5242880): array
    {
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'error' => 'File upload failed or no file selected.'];
        }
        if ($file['size'] > $maxBytes || $file['size'] <= 0) {
            return ['ok' => false, 'error' => 'File size exceeds allowed limit (' . round($maxBytes / 1048576, 1) . ' MB).'];
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset($allowedMimes[$mime])) {
            return ['ok' => false, 'error' => 'Invalid file type: ' . $mime];
        }

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $ext = $allowedMimes[$mime];
        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return ['ok' => false, 'error' => 'Could not save uploaded file.'];
        }

        return [
            'ok' => true,
            'filename' => $filename,
            'path' => $dest,
            'mime' => $mime,
            'original_name' => basename((string) ($file['name'] ?? $filename)),
        ];
    }

    public static function imageMimes(): array
    {
        return [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
    }

    public static function documentMimes(): array
    {
        return [
            'application/pdf' => 'pdf',
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];
    }

    public static function pdfOnlyMimes(): array
    {
        return [
            'application/pdf' => 'pdf',
        ];
    }
}
