<?php

declare(strict_types=1);

namespace App\Services;

use DomainException;
use RuntimeException;

class FileUploadService
{
    private string $uploadDir;
    private int $maxSize = 5242880; // 5MB

    /**
     * Strict allowlist mapping extension -> permitted MIME types inspected via finfo.
     */
    private array $allowedTypes = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'gif'  => ['image/gif'],
        'webp' => ['image/webp'],
        'pdf'  => ['application/pdf'],
    ];

    public function __construct()
    {
        $this->uploadDir = dirname(__DIR__, 2) . '/storage/uploads/';
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0755, true);
        }
    }

    public function upload(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new DomainException('อัปโหลดไฟล์ไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
        }

        if (($file['size'] ?? 0) <= 0 || $file['size'] > $this->maxSize) {
            throw new DomainException('ขนาดไฟล์ต้องอยู่ระหว่าง 1 ไบต์ ถึง 5MB');
        }

        $tmpName = (string) ($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            throw new DomainException('ไฟล์อัปโหลดไม่ถูกต้อง');
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!isset($this->allowedTypes[$extension])) {
            throw new DomainException('ประเภทไฟล์ไม่ได้รับอนุญาต (รองรับเฉพาะ JPG, PNG, GIF, WEBP และ PDF)');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($tmpName) ?: '';
        if (!in_array($detectedMime, $this->allowedTypes[$extension], true)) {
            throw new DomainException('เนื้อหาไฟล์ไม่ตรงกับนามสกุลที่ระบุ');
        }

        $filename = 'att_' . bin2hex(random_bytes(16)) . '.' . $extension;
        $destination = $this->uploadDir . $filename;

        if (!move_uploaded_file($tmpName, $destination)) {
            throw new RuntimeException('ไม่สามารถบันทึกไฟล์ได้ กรุณาตรวจสอบสิทธิ์โฟลเดอร์ storage/uploads');
        }

        return 'uploads/' . $filename;
    }
}
