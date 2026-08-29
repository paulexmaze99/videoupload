<?php

session_start();
require_once 'conn.php';
require_once 'video_processing.php';
require_once 'csrf.php';

header('Content-Type: application/json');


// =====================================================
// AUTH CHECK
// =====================================================

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

$user_id = (int) $_SESSION['user_id'];


// =====================================================
// REQUEST CHECK
// =====================================================

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

csrf_verify();


// =====================================================
// CHECK VIDEO FILE
// =====================================================

if (!isset($_FILES['video_file'])) {
    echo json_encode(['success' => false, 'message' => 'No video file received.']);
    exit;
}

$file = $_FILES['video_file'];


// =====================================================
// FORM DATA
// =====================================================

$video_name  = trim($_POST['video_name'] ?? '');
$category_id = (int) ($_POST['category_id'] ?? 0);

if ($video_name === '') {
    echo json_encode(['success' => false, 'message' => 'Video name is required.']);
    exit;
}

if ($category_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Please select a category.']);
    exit;
}


// =====================================================
// CATEGORY LOOKUP
// =====================================================

$catStmt = $conn->prepare("SELECT category FROM categories WHERE id = ? LIMIT 1");

if (!$catStmt) {
    echo json_encode(['success' => false, 'message' => 'Category query failed: ' . $conn->error]);
    exit;
}

$catStmt->bind_param('i', $category_id);
$catStmt->execute();
$catRow = $catStmt->get_result()->fetch_assoc();
$catStmt->close();

if (!$catRow) {
    echo json_encode(['success' => false, 'message' => 'Selected category does not exist.']);
    exit;
}

$category = $catRow['category'];


// =====================================================
// FILE VALIDATION
// =====================================================

$maxSize           = 500 * 1024 * 1024; // 500MB
$allowedExtensions = ['mp4', 'mov', 'wmv', 'flv', 'avi'];
$allowedMimeTypes  = [
    'video/mp4', 'video/quicktime', 'video/x-ms-wmv',
    'video/x-flv', 'video/x-msvideo', 'video/avi',
];

$validationError = validate_video_upload($file, $maxSize, $allowedExtensions, $allowedMimeTypes);

if ($validationError !== null) {
    echo json_encode(['success' => false, 'message' => $validationError]);
    exit;
}

$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));


// =====================================================
// DIRECTORIES
// =====================================================

$uploadDir    = __DIR__ . '/uploads/';
$thumbDir     = __DIR__ . '/thumbnails/';
$renditionDir = __DIR__ . '/renditions/';

foreach ([$uploadDir, $thumbDir, $renditionDir] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}


// =====================================================
// SAVE ORIGINAL FILE
// =====================================================

$base       = bin2hex(random_bytes(12));
$filename   = $base . '.' . $extension;
$targetPath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to save uploaded video.']);
    exit;
}

$location = 'uploads/' . $filename;


// =====================================================
// FFMPEG: DURATION, HEIGHT, THUMBNAIL, RENDITIONS
// =====================================================

$ffmpegPath  = '/usr/bin/ffmpeg';
$ffprobePath = '/usr/bin/ffprobe';

$duration       = 0;
$originalHeight = 0;
$thumbnail      = null;
$renditions     = [];

if (file_exists($ffprobePath)) {
    $duration       = get_video_duration($ffprobePath, $targetPath);
    $originalHeight = get_video_height($ffprobePath, $targetPath);
}

if (file_exists($ffmpegPath)) {

    $thumbFile = $base . '.jpg';
    $thumbPath = $thumbDir . $thumbFile;

    if (generate_thumbnail($ffmpegPath, $targetPath, $thumbPath, $duration)) {
        $thumbnail = $thumbFile;
    }

    // This blocks the request until encoding finishes — see the
    // note in video_processing.php about moving this to a queue
    // for production use.
    $renditions = generate_renditions($ffmpegPath, $targetPath, $renditionDir, $base, $originalHeight);
}

$compressed = !empty($renditions) ? 1 : 0;


// =====================================================
// SAVE VIDEO ROW
// =====================================================

$stmt = $conn->prepare("
    INSERT INTO video
    (user_id, title, video_name, filename, location, category, thumbnail, duration, original_height, compressed, created_at)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
");

if (!$stmt) {
    if (file_exists($targetPath)) unlink($targetPath);
    echo json_encode(['success' => false, 'message' => 'Database prepare failed: ' . $conn->error]);
    exit;
}

// Type string "isssssiii" — 10 chars for 10 bound values:
// i(user_id) s(title) s(video_name) s(filename) s(location)
// s(category) s(thumbnail) i(duration) i(original_height) i(compressed)
$stmt->bind_param(
    'isssssiii',
    $user_id,
    $video_name,
    $video_name,
    $filename,
    $location,
    $category,
    $thumbnail,
    $duration,
    $originalHeight,
    $compressed
);

if (!$stmt->execute()) {
    if (file_exists($targetPath)) unlink($targetPath);
    echo json_encode(['success' => false, 'message' => 'Database insert failed: ' . $stmt->error]);
    exit;
}

$video_id = $stmt->insert_id;
$stmt->close();


// =====================================================
// SAVE RENDITION ROWS
// =====================================================

if (!empty($renditions)) {

    $rStmt = $conn->prepare("
        INSERT INTO video_renditions (video_id, resolution, filename, location, file_size)
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($renditions as $label => $renditionFile) {
        $renditionLocation = 'renditions/' . $renditionFile;
        $fileSize = filesize($renditionDir . $renditionFile);

        $rStmt->bind_param('isssi', $video_id, $label, $renditionFile, $renditionLocation, $fileSize);
        $rStmt->execute();
    }

    $rStmt->close();
}

$conn->close();

echo json_encode([
    'success'    => true,
    'message'    => 'Video uploaded successfully.',
    'video_id'   => $video_id,
    'category'   => $category,
    'filename'   => $filename,
    'renditions' => array_keys($renditions),
]);
exit;
