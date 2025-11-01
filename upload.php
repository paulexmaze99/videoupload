<?php
session_start();
require_once 'conn.php';

// ------------------------------
// AUTH CHECK
// ------------------------------
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// ------------------------------
// CONFIGURATION
// ------------------------------
$uploadDir = __DIR__ . '/uploads/';
$thumbDir  = __DIR__ . '/thumbnails/';
$allowedTypes = ['video/mp4', 'video/quicktime', 'video/x-ms-wmv', 'video/x-flv', 'video/avi'];
$maxUploadMB = 500; // Maximum file size in MB

// FFmpeg & FFprobe paths (adjust to your environment)
$ffmpegPath  = 'C:\\ffmpeg\\bin\\ffmpeg.exe';
$ffprobePath = 'C:\\ffmpeg\\bin\\ffprobe.exe';

// ------------------------------
// VALIDATE REQUEST
// ------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!isset($_FILES['video'])) {
    die('❌ No video file uploaded.');
}

// ------------------------------
// PREPARE DIRECTORIES
// ------------------------------
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
if (!is_dir($thumbDir)) mkdir($thumbDir, 0755, true);

// ------------------------------
// FILE VALIDATION
// ------------------------------
$file = $_FILES['video'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    die('❌ Upload error (code: ' . $file['error'] . ')');
}

if (!in_array($file['type'], $allowedTypes)) {
    die('❌ Invalid file type. Allowed: ' . implode(', ', $allowedTypes));
}

if ($file['size'] > ($maxUploadMB * 1024 * 1024)) {
    die('❌ File too large. Maximum allowed size: ' . $maxUploadMB . 'MB');
}

// ------------------------------
// SAVE FILE
// ------------------------------
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$base = bin2hex(random_bytes(8));
$filename = $base . '.' . $ext;
$targetPath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    die('❌ Failed to move uploaded file.');
}

// ------------------------------
// VIDEO METADATA
// ------------------------------
$title       = trim($_POST['title'] ?? '');
$category    = trim($_POST['category'] ?? '');
$compressed  = isset($_POST['compress']) ? 1 : 0;
$thumbnail   = null;
$durationSec = null;

// ------------------------------
// FFmpeg METADATA & THUMBNAIL
// ------------------------------
if (file_exists($ffmpegPath) && file_exists($ffprobePath)) {
    // Get duration
    $cmdDur = "\"$ffprobePath\" -v error -show_entries format=duration " .
              "-of default=noprint_wrappers=1:nokey=1 " . escapeshellarg($targetPath) . " 2>&1";
    $output = shell_exec($cmdDur);
    if ($output !== null) {
        $durationSec = (int) round(floatval(trim($output)));
    }

    // Generate thumbnail at 2 seconds (or 0 if video shorter)
    $thumbFile = $base . '.jpg';
    $thumbFull = $thumbDir . $thumbFile;
    $seekTime = ($durationSec && $durationSec > 2) ? 2 : 0;

    $cmdThumb = "\"$ffmpegPath\" -y -ss $seekTime -i " . escapeshellarg($targetPath) .
                " -vframes 1 -q:v 2 " . escapeshellarg($thumbFull) . " 2>&1";
    shell_exec($cmdThumb);

    if (file_exists($thumbFull)) {
        $thumbnail = $thumbFile;
    }
}

// ------------------------------
// SAVE TO DATABASE
// ------------------------------
$stmt = $conn->prepare("
    INSERT INTO video (user_id, filename, title, category, duration, thumbnail, compressed, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
");
$stmt->bind_param('isssiis', $_SESSION['user_id'], $filename, $title, $category, $durationSec, $thumbnail, $compressed);

if (!$stmt->execute()) {
    error_log("❌ DB insert failed: " . $stmt->error);
    die('❌ Failed to save video info to database.');
}

$stmt->close();
$conn->close();

// ------------------------------
// REDIRECT
// ------------------------------
header('Location: index.php?upload=success');
exit;
?>
