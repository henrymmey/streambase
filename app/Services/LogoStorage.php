<?php

declare(strict_types=1);

namespace Streambase\Services;

use InvalidArgumentException;
use RuntimeException;

final class LogoStorage
{
    private const MAX_FILE_BYTES = 2097152;
    private const MAX_DIMENSION = 3000;
    private const MAX_PIXELS = 6000000;

    public function __construct(private readonly string $directory)
    {
    }

    /** @param array<string, mixed> $upload */
    public function store(array $upload): string
    {
        $uploadError = $upload['error'] ?? null;
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            throw new InvalidArgumentException('The logo must be no larger than 2 MB.');
        }
        if ($uploadError !== UPLOAD_ERR_OK
            || !is_string($upload['tmp_name'] ?? null)
            || !is_file($upload['tmp_name'])) {
            throw new InvalidArgumentException('Choose a valid PNG or JPEG image to upload.');
        }

        $size = filesize($upload['tmp_name']);
        if ($size === false || $size < 1 || $size > self::MAX_FILE_BYTES) {
            throw new InvalidArgumentException('The logo must be no larger than 2 MB.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($upload['tmp_name']);
        $imageInfo = @getimagesize($upload['tmp_name']);
        $supportedTypes = [
            IMAGETYPE_PNG => 'image/png',
            IMAGETYPE_JPEG => 'image/jpeg',
        ];
        if (!is_array($imageInfo)
            || !isset($supportedTypes[$imageInfo[2] ?? 0])
            || $mime !== $supportedTypes[$imageInfo[2]]) {
            throw new InvalidArgumentException('Only valid PNG and JPEG images are supported.');
        }

        $width = $imageInfo[0] ?? 0;
        $height = $imageInfo[1] ?? 0;
        if ($width < 1
            || $height < 1
            || $width > self::MAX_DIMENSION
            || $height > self::MAX_DIMENSION
            || $width * $height > self::MAX_PIXELS) {
            throw new InvalidArgumentException('The logo dimensions are too large.');
        }

        $contents = file_get_contents($upload['tmp_name']);
        if ($contents === false) {
            throw new RuntimeException('Unable to read the uploaded logo.');
        }
        $image = @imagecreatefromstring($contents);
        if (!$image instanceof \GdImage) {
            throw new InvalidArgumentException('The uploaded image is malformed.');
        }

        if (imagesx($image) !== $width || imagesy($image) !== $height) {
            throw new InvalidArgumentException('The uploaded image is malformed.');
        }

        if (!is_dir($this->directory)
            && !mkdir($this->directory, 0750, true)
            && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to prepare private logo storage.');
        }
        if (!chmod($this->directory, 0755)) {
            throw new RuntimeException('Unable to prepare logo access.');
        }

        $storedName = '';
        $stream = false;
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $storedName = bin2hex(random_bytes(16)) . '.png';
            $stream = @fopen($this->directory . DIRECTORY_SEPARATOR . $storedName, 'x+b');
            if ($stream !== false) {
                break;
            }
        }
        if ($stream === false) {
            throw new RuntimeException('Unable to create private logo storage.');
        }

        $path = $this->directory . DIRECTORY_SEPARATOR . $storedName;
        $written = imagepng($image, $stream, 6);
        fclose($stream);
        unset($image);
        if (!$written) {
            @unlink($path);
            throw new RuntimeException('Unable to save the uploaded logo.');
        }
        if (!chmod($path, 0644)) {
            @unlink($path);
            throw new RuntimeException('Unable to set logo file permissions.');
        }

        return $storedName;
    }

    public function delete(string $storedName): void
    {
        if (!preg_match('/\A[a-f0-9]{32}\.png\z/', $storedName)) {
            return;
        }

        $path = $this->directory . DIRECTORY_SEPARATOR . $storedName;
        if (is_file($path) && !unlink($path)) {
            throw new RuntimeException('Unable to remove the previous logo.');
        }
    }
}
