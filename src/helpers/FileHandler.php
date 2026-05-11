<?php
declare(strict_types=1);

/**
 * File Handler - Secure File Upload Validation
 * 
 * Validates file uploads by checking MIME types, sizes,
 * and generating secure filenames.
 * 
 * @package CyberShield\Helpers
 */
class FileHandler
{
    /** @var array<string, array<string>> Allowed MIME types per category */
    private static array $allowedTypes = [
        'log' => ['text/plain', 'application/octet-stream'],
        'image' => ['image/jpeg', 'image/tiff', 'image/png'],
    ];

    /** @var array<string, array<string>> Allowed extensions per category */
    private static array $allowedExtensions = [
        'log' => ['txt', 'log'],
        'image' => ['jpg', 'jpeg', 'tiff', 'tif', 'png'],
    ];

    /**
     * Validate an uploaded file.
     * 
     * @param array  $file     The $_FILES entry
     * @param string $category File category ('log' or 'image')
     * @param int    $maxSize  Maximum file size in bytes
     * @return array{valid: bool, error?: string, tmp_name?: string, ext?: string}
     */
    public static function validate(array $file, string $category, int $maxSize): array
    {
        // Check for upload errors
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => self::getUploadError($file['error'])];
        }

        // Check file size
        if ($file['size'] > $maxSize) {
            $maxMb = round($maxSize / 1024 / 1024, 1);
            return ['valid' => false, 'error' => "File size exceeds maximum allowed size ({$maxMb}MB)."];
        }

        // Check if file is actually uploaded
        if (!is_uploaded_file($file['tmp_name'])) {
            return ['valid' => false, 'error' => 'Invalid file upload.'];
        }

        // Validate extension
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, self::$allowedExtensions[$category] ?? [], true)) {
            $allowed = implode(', ', self::$allowedExtensions[$category] ?? []);
            return ['valid' => false, 'error' => "Invalid file type. Allowed: {$allowed}"];
        }

        // Validate MIME type using finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mimeType, self::$allowedTypes[$category] ?? [], true)) {
            return ['valid' => false, 'error' => 'File type does not match its content.'];
        }

        return [
            'valid' => true,
            'tmp_name' => $file['tmp_name'],
            'ext' => $ext,
            'mime' => $mimeType,
            'size' => $file['size'],
        ];
    }

    /**
     * Generate a secure random filename.
     * 
     * @param string $extension File extension
     * @return string Secure filename
     */
    public static function generateSecureName(string $extension): string
    {
        return bin2hex(random_bytes(16)) . '.' . $extension;
    }

    /**
     * Save an uploaded file to the uploads directory.
     * 
     * @param string $tmpName   Temporary file path
     * @param string $extension File extension
     * @return string|false The saved filename or false on failure
     */
    public static function save(string $tmpName, string $extension): string|false
    {
        if (!is_dir(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }

        $filename = self::generateSecureName($extension);
        $destination = UPLOAD_PATH . $filename;

        if (move_uploaded_file($tmpName, $destination)) {
            return $filename;
        }

        return false;
    }

    /**
     * Read file contents safely with size limit.
     * 
     * @param string $tmpName Temporary file path
     * @param int    $maxSize Maximum size to read
     * @return string|false File contents or false on failure
     */
    public static function readContents(string $tmpName, int $maxSize): string|false
    {
        if (!file_exists($tmpName)) {
            return false;
        }

        $size = filesize($tmpName);
        if ($size === false || $size > $maxSize) {
            return false;
        }

        return file_get_contents($tmpName);
    }

    /**
     * Get human-readable upload error message.
     * 
     * @param int $errorCode PHP upload error code
     * @return string Error message
     */
    private static function getUploadError(int $errorCode): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit.',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form upload limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Server missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'Upload blocked by server extension.',
            default               => 'Unknown upload error.',
        };
    }
}
