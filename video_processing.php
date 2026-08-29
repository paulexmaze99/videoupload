<?php

// =====================================================
// video_processing.php
// Shared helpers used by upload_video.php and update_video.php
// so the ffmpeg/validation logic lives in exactly one place.
// =====================================================

/**
 * Validate an uploaded video file.
 * Returns null if valid, or an error message string if not.
 */
function validate_video_upload(array $file, int $maxSize, array $allowedExtensions, array $allowedMimeTypes): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Upload error code: ' . $file['error'];
    }

    if ($file['size'] > $maxSize) {
        return 'Video is too large. Maximum size is ' . round($maxSize / 1024 / 1024) . 'MB.';
    }

    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        return 'Invalid video format. Allowed: ' . strtoupper(implode(', ', $allowedExtensions)) . '.';
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mime, $allowedMimeTypes, true)) {
        return 'Invalid video MIME type: ' . $mime;
    }

    return null;
}

function get_video_duration(string $ffprobePath, string $path): int
{
    $command = sprintf(
        '%s -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 %s 2>&1',
        escapeshellcmd($ffprobePath),
        escapeshellarg($path)
    );

    $output = shell_exec($command);

    if ($output !== null && is_numeric(trim($output))) {
        return (int) round((float) trim($output));
    }

    return 0;
}

function get_video_height(string $ffprobePath, string $path): int
{
    $command = sprintf(
        '%s -v error -select_streams v:0 -show_entries stream=height -of default=noprint_wrappers=1:nokey=1 %s 2>&1',
        escapeshellcmd($ffprobePath),
        escapeshellarg($path)
    );

    $output = trim((string) shell_exec($command));

    return is_numeric($output) ? (int) $output : 0;
}

function generate_thumbnail(string $ffmpegPath, string $videoPath, string $thumbPath, int $duration): bool
{
    $seekTime = $duration > 2 ? 2 : 0;

    $command = sprintf(
        '%s -y -ss %d -i %s -vframes 1 -q:v 2 %s 2>&1',
        escapeshellcmd($ffmpegPath),
        $seekTime,
        escapeshellarg($videoPath),
        escapeshellarg($thumbPath)
    );

    shell_exec($command);

    return file_exists($thumbPath);
}

/**
 * Generate compressed renditions at 1080p/720p/480p, skipping any
 * target that would upscale past the source's original height.
 * Returns an array like ['720p' => 'abc123_720p.mp4', ...].
 *
 * NOTE: this runs ffmpeg synchronously and will block the HTTP
 * request for as long as encoding takes (can be a minute or more
 * for large files on modest hardware). Fine for local/dev use;
 * for production, move this into a background job/queue so the
 * upload request returns immediately and renditions finish async.
 */
function generate_renditions(string $ffmpegPath, string $videoPath, string $renditionDir, string $base, int $originalHeight): array
{
    $targets = [
        '1080p' => 1080,
        '720p'  => 720,
        '480p'  => 480,
    ];

    $renditions = [];

    foreach ($targets as $label => $height) {

        // Skip upscaling — only generate renditions at or below source quality.
        if ($originalHeight > 0 && $height >= $originalHeight) {
            continue;
        }

        $renditionFile = $base . '_' . $label . '.mp4';
        $renditionPath = $renditionDir . $renditionFile;

        $command = sprintf(
            '%s -y -i %s -vf %s -c:v libx264 -preset veryfast -crf 23 -c:a aac -b:a 128k %s 2>&1',
            escapeshellcmd($ffmpegPath),
            escapeshellarg($videoPath),
            escapeshellarg("scale=-2:{$height}"),
            escapeshellarg($renditionPath)
        );

        shell_exec($command);

        if (file_exists($renditionPath) && filesize($renditionPath) > 0) {
            $renditions[$label] = $renditionFile;
        }
    }

    return $renditions;
}

/**
 * Delete a video's on-disk files (original, thumbnail, renditions)
 * given the DB row. Used when replacing a file during edit, or
 * could be reused by delete_video.php.
 */
function delete_video_files(mysqli $conn, array $video, string $uploadDir, string $thumbDir, string $renditionDir): void
{
    if (!empty($video['filename']) && file_exists($uploadDir . $video['filename'])) {
        unlink($uploadDir . $video['filename']);
    }

    if (!empty($video['thumbnail']) && file_exists($thumbDir . $video['thumbnail'])) {
        unlink($thumbDir . $video['thumbnail']);
    }

    $stmt = $conn->prepare("SELECT filename FROM video_renditions WHERE video_id = ?");
    $stmt->bind_param('i', $video['id']);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    foreach ($rows as $row) {
        $path = $renditionDir . $row['filename'];
        if (file_exists($path)) {
            unlink($path);
        }
    }

    $del = $conn->prepare("DELETE FROM video_renditions WHERE video_id = ?");
    $del->bind_param('i', $video['id']);
    $del->execute();
    $del->close();
}
