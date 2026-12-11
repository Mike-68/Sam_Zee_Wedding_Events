<?php
function admin_video_max_bytes(): int {
    return 100 * 1024 * 1024;
}

function admin_optimize_image(string $sourcePath, string $targetPath, string $mimeType): void {
    if (!function_exists('imagecreatefromstring')) {
        throw new RuntimeException('Image optimization is unavailable. Enable PHP GD in the web server configuration, then try again.');
    }

    $dimensions = @getimagesize($sourcePath);
    if (!$dimensions || $dimensions[0] * $dimensions[1] > 24000000) {
        throw new RuntimeException('The image is invalid or exceeds the 24-megapixel processing limit.');
    }

    $imageData = file_get_contents($sourcePath);
    $image = $imageData === false ? false : @imagecreatefromstring($imageData);
    unset($imageData);
    if (!$image) {
        throw new RuntimeException('The uploaded image could not be decoded.');
    }

    if ($mimeType !== 'image/jpeg') {
        imagealphablending($image, false);
        imagesavealpha($image, true);
    }

    if ($mimeType === 'image/jpeg' && function_exists('exif_read_data')) {
        $metadata = @exif_read_data($sourcePath, 'IFD0');
        $orientation = (int)($metadata['Orientation'] ?? 1);
        $rotation = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($rotation !== 0) {
            $rotated = imagerotate($image, $rotation, 0);
            if ($rotated === false) {
                imagedestroy($image);
                throw new RuntimeException('The uploaded image could not be optimized.');
            }
            imagedestroy($image);
            $image = $rotated;
        }
    }

    $width = imagesx($image);
    $height = imagesy($image);
    $scale = min(1, 2560 / max($width, $height));
    if ($scale < 1) {
        $resized = imagecreatetruecolor(
            max(1, (int)round($width * $scale)),
            max(1, (int)round($height * $scale))
        );
        if (!$resized) {
            imagedestroy($image);
            throw new RuntimeException('The uploaded image could not be optimized.');
        }
        if ($mimeType !== 'image/jpeg') {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
        }
        if (!imagecopyresampled($resized, $image, 0, 0, 0, 0, imagesx($resized), imagesy($resized), $width, $height)) {
            imagedestroy($resized);
            imagedestroy($image);
            throw new RuntimeException('The uploaded image could not be optimized.');
        }
        imagedestroy($image);
        $image = $resized;
    }

    if ($mimeType === 'image/jpeg') {
        $saved = imagejpeg($image, $targetPath, 82);
    } elseif ($mimeType === 'image/png') {
        $saved = imagepng($image, $targetPath, 8);
    } elseif ($mimeType === 'image/webp' && function_exists('imagewebp')) {
        $saved = imagewebp($image, $targetPath, 82);
    } else {
        imagedestroy($image);
        throw new RuntimeException('This PHP installation cannot optimize that image format.');
    }
    imagedestroy($image);

    if (!$saved) {
        throw new RuntimeException('The uploaded image could not be optimized.');
    }
}

function admin_run_ffmpeg(array $arguments, string $targetPath): array {
    $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
    $process = @proc_open(
        $arguments,
        [0 => ['file', $nullDevice, 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        null,
        null,
        ['bypass_shell' => true]
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Video optimization is unavailable. Install FFmpeg and configure SAM_ZEE_FFMPEG if needed.');
    }

    stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    return [
        'exit_code' => proc_close($process),
        'stderr' => (string)$stderr,
        'output_valid' => is_file($targetPath) && filesize($targetPath) > 0,
    ];
}

function admin_log_ffmpeg_failure(array $result, string $context): void {
    $diagnostic = trim($result['stderr']);
    error_log(sprintf(
        'Admin video optimization %s (exit code %d, output valid: %s): %s',
        $context,
        $result['exit_code'],
        $result['output_valid'] ? 'yes' : 'no',
        $diagnostic !== '' ? $diagnostic : 'No FFmpeg diagnostic output.'
    ), 4);
}

function admin_optimize_video(string $sourcePath, string $targetPath, string $mimeType): bool {
    if (!function_exists('proc_open')) {
        throw new RuntimeException('Video optimization is unavailable. Enable PHP proc_open and install FFmpeg to upload videos.');
    }
    if (function_exists('set_time_limit')) {
        set_time_limit(300);
    }

    $ffmpeg = getenv('SAM_ZEE_FFMPEG') ?: 'ffmpeg';
    $makeArguments = static function (bool $includeAudio) use ($ffmpeg, $sourcePath, $targetPath, $mimeType): array {
        $arguments = [
            $ffmpeg, '-nostdin', '-v', 'error', '-y', '-i', $sourcePath,
            '-map', '0:v:0',
        ];
        if ($includeAudio) {
            array_push($arguments, '-map', '0:a?');
        } else {
            $arguments[] = '-an';
        }
        array_push($arguments, '-vf', "scale=w='min(1920,iw)':h='min(1920,ih)':force_original_aspect_ratio=decrease");

        if (in_array($mimeType, ['video/mp4', 'video/quicktime'], true)) {
            array_push($arguments, '-c:v', 'libx264', '-preset', 'medium', '-crf', '28');
            if ($includeAudio) {
                array_push($arguments, '-c:a', 'aac', '-b:a', '128k');
            }
            array_push($arguments, '-movflags', '+faststart');
        } else {
            array_push($arguments, '-c:v', 'libvpx-vp9', '-deadline', 'good', '-cpu-used', '2', '-crf', '34', '-b:v', '0');
            if ($includeAudio) {
                array_push($arguments, '-c:a', 'libopus', '-b:a', '96k');
            }
        }
        $arguments[] = $targetPath;
        return $arguments;
    };

    $result = admin_run_ffmpeg($makeArguments(true), $targetPath);
    if ($result['exit_code'] === 0 && $result['output_valid']) {
        return false;
    }

    admin_log_ffmpeg_failure($result, 'attempt failed');
    if (stripos($result['stderr'], 'apple_apac') !== false) {
        $retry = admin_run_ffmpeg($makeArguments(false), $targetPath);
        if ($retry['exit_code'] === 0 && $retry['output_valid']) {
            return true;
        }

        admin_log_ffmpeg_failure($retry, 'retry failed after removing Apple Positional Audio');
        throw new RuntimeException('The video could not be optimized after removing its unsupported Apple Positional Audio. Export it with H.264 video and try again.');
    }

    throw new RuntimeException('The video could not be optimized. Export it as an MP4 with H.264 video and AAC audio, then upload it again.');
}

function admin_store_media(array $file, string $folder, array $allowedMimes, int $maxBytes, ?bool &$audioRemoved = null): string {
    $audioRemoved = false;
    if (!class_exists('finfo')) {
        throw new RuntimeException('File type verification is unavailable. Enable PHP fileinfo before uploading media.');
    }
    $uploadError = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('The file exceeds PHP upload limits. Increase upload_max_filesize and post_max_size in php.ini.');
    }
    if ($uploadError !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The upload did not complete. Please choose the file again.');
    }
    if (($file['size'] ?? 0) > $maxBytes) {
        throw new RuntimeException("The selected file exceeds this upload type's size limit.");
    }
    if (!is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('The uploaded file could not be verified.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowedMimes[$mime])) {
        throw new RuntimeException('That file type is not supported.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
    $useBlob = blob_storage_enabled();
    if ($useBlob) {
        $targetPath = tempnam(sys_get_temp_dir(), 'sam_zee_media_');
        if ($targetPath === false) {
            throw new RuntimeException('A temporary media file could not be created.');
        }
        $targetPath .= '.' . $allowedMimes[$mime];
    } else {
        $targetDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $folder;
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('The upload folder could not be created.');
        }
        $targetPath = $targetDir . DIRECTORY_SEPARATOR . $filename;
    }

    try {
        if (strpos($mime, 'image/') === 0) {
            admin_optimize_image($file['tmp_name'], $targetPath, $mime);
        } else {
            $audioRemoved = admin_optimize_video($file['tmp_name'], $targetPath, $mime);
        }
    } catch (RuntimeException $error) {
        if (is_file($targetPath)) {
            unlink($targetPath);
        }
        throw $error;
    }

    if (!is_file($targetPath) || filesize($targetPath) === 0) {
        if (is_file($targetPath)) {
            unlink($targetPath);
        }
        throw new RuntimeException('The optimized media file could not be saved.');
    }

    if ($useBlob) {
        try {
            return blob_store_file($folder . '/' . $filename, $targetPath, $mime);
        } finally {
            if (is_file($targetPath)) {
                unlink($targetPath);
            }
        }
    }

    return 'uploads/' . $folder . '/' . $filename;
}

function admin_store_remote_media(string $url, string $folder, array $allowedMimes, int $maxBytes, ?bool &$audioRemoved = null): string {
    $audioRemoved = false;
    $parts = parse_url($url);
    if (!is_array($parts)
        || ($parts['scheme'] ?? '') !== 'https'
        || !preg_match('/(?:^|\.)blob\.vercel-storage\.com$/i', (string)($parts['host'] ?? ''))) {
        throw new RuntimeException('The uploaded media URL is invalid.');
    }

    $sourcePath = tempnam(sys_get_temp_dir(), 'sam_zee_remote_');
    if ($sourcePath === false) {
        throw new RuntimeException('A temporary media file could not be created.');
    }
    $source = @fopen($url, 'rb');
    $target = @fopen($sourcePath, 'wb');
    if (!$source || !$target || !stream_copy_to_stream($source, $target)) {
        if (is_resource($source)) {
            fclose($source);
        }
        if (is_resource($target)) {
            fclose($target);
        }
        unlink($sourcePath);
        throw new RuntimeException('The uploaded media could not be downloaded for processing.');
    }
    fclose($source);
    fclose($target);

    try {
        if (filesize($sourcePath) === false || filesize($sourcePath) > $maxBytes) {
            throw new RuntimeException("The selected file exceeds this upload type's size limit.");
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($sourcePath);
        if (!isset($allowedMimes[$mime])) {
            throw new RuntimeException('That file type is not supported.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $allowedMimes[$mime];
        $targetPath = $sourcePath . '-optimized.' . $allowedMimes[$mime];
        if (strpos($mime, 'image/') === 0) {
            admin_optimize_image($sourcePath, $targetPath, $mime);
        } else {
            $audioRemoved = admin_optimize_video($sourcePath, $targetPath, $mime);
        }
        if (!is_file($targetPath) || filesize($targetPath) === 0) {
            throw new RuntimeException('The optimized media file could not be saved.');
        }

        $finalUrl = blob_store_file($folder . '/' . $filename, $targetPath, $mime);
        blob_delete_file($url);
        return $finalUrl;
    } finally {
        foreach ([$sourcePath, $sourcePath . '-optimized.' . ($allowedMimes[$mime ?? ''] ?? 'tmp')] as $temporaryFile) {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }
        }
    }
}

function admin_set_audio_removed_notice(bool $audioRemoved): void {
    if ($audioRemoved) {
        $_SESSION['audio_removed_notice'] = true;
    }
}

function admin_take_audio_removed_notice(): bool {
    $audioRemoved = !empty($_SESSION['audio_removed_notice']);
    unset($_SESSION['audio_removed_notice']);
    return $audioRemoved;
}

function admin_remove_media(?string $relativePath, string $folder): void {
    if (preg_match('#^https?://[^/]+\.blob\.vercel-storage\.com/#i', (string)$relativePath)) {
        blob_delete_file((string)$relativePath);
        return;
    }

    $prefix = 'uploads/' . $folder . '/';
    if (!$relativePath || strpos(str_replace('\\', '/', $relativePath), $prefix) !== 0) {
        return;
    }

    $base = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $folder);
    $file = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));
    if ($base && $file && strpos($file, $base . DIRECTORY_SEPARATOR) === 0 && is_file($file) && !unlink($file)) {
        throw new RuntimeException('The media file could not be deleted.');
    }
}
