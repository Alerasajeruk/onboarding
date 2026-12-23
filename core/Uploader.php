<?php
/**
 * Secure Document Uploader for Property Legal & Verification Files
 */

class Uploader
{
    public static function handleUpload(array $file, int $registrationId, string $fieldKey): array
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Format parameter upload tidak valid.');
        }

        switch ($file['error']) {
            case UPLOAD_ERR_OK:
                break;
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE:
                throw new RuntimeException('Ukuran file melebihi batas maksimum (10 MB).');
            case UPLOAD_ERR_NO_FILE:
                throw new RuntimeException('Tidak ada file yang dipilih.');
            default:
                throw new RuntimeException('Terjadi kesalahan saat mengupload file.');
        }

        $cfg = Database::getConfig();
        $uploadCfg = $cfg['upload'] ?? [];
        $maxBytes = (int) ($uploadCfg['max_size_bytes'] ?? (10 * 1024 * 1024));
        $allowedExt = $uploadCfg['allowed_ext'] ?? ['pdf', 'jpg', 'jpeg', 'png', 'webp'];
        $allowedMime = $uploadCfg['allowed_mime'] ?? [
            'application/pdf',
            'image/jpeg',
            'image/png',
            'image/webp',
        ];

        $fileSize = (int) ($file['size'] ?? 0);
        if ($fileSize <= 0 || $fileSize > $maxBytes) {
            throw new RuntimeException('Ukuran file harus antara 1 byte dan 10 MB.');
        }

        $originalName = basename((string) ($file['name'] ?? 'document'));
        $originalName = preg_replace('/[^\w.\-\s()]/u', '_', $originalName);
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        if (!in_array($ext, $allowedExt, true)) {
            throw new RuntimeException('Format file tidak diizinkan. Gunakan PDF, JPG, PNG, atau WEBP.');
        }

        if (!class_exists('finfo')) {
            throw new RuntimeException('Ekstensi PHP fileinfo tidak aktif di server.');
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);
        if ($mimeType === false || !in_array($mimeType, $allowedMime, true)) {
            throw new RuntimeException('Tipe konten file tidak valid atau tidak sesuai ekstensi.');
        }

        $safeField = preg_replace('/[^a-zA-Z0-9_-]/', '_', $fieldKey);
        $storedName = sprintf('doc_%s_%s.%s', $safeField, bin2hex(random_bytes(8)), $ext);

        $subDir = 'uploads/documents/' . $registrationId;
        $targetDir = __DIR__ . '/../' . $subDir;
        if (!is_dir($targetDir)) {
            if (!mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
                throw new RuntimeException('Gagal membuat direktori penyimpanan upload.');
            }
        }

        $relativePath = $subDir . '/' . $storedName;
        $destination = __DIR__ . '/../' . $relativePath;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new RuntimeException('Gagal memindahkan file ke penyimpanan server.');
        }

        return [
            'original_name' => $originalName,
            'stored_name'   => $storedName,
            'relative_path' => $relativePath,
            'mime_type'     => $mimeType,
            'file_size'     => $fileSize,
        ];
    }

    public static function deletePhysicalFile(string $relativePath): void
    {
        $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
        if (!str_starts_with($cleanPath, 'uploads/documents/')) {
            return;
        }
        $fullPath = __DIR__ . '/../' . $cleanPath;
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
