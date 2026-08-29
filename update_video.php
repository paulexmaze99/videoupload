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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

csrf_verify();


// =====================================================
// LOAD EXISTING VIDEO (must belong to this user)
// =====================================================

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid video id.']);
    exit;
}

$stmt = $conn->prepare("SELECT * FROM video WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$video = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$video) {
    echo json_encode(['success' => false, 'message' => 'Video not found or access denied.']);
    exit;
}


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

$catStmt = $conn->prepare("SELECT category FROM categories WHERE id = ? LIMIT 1");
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
// OPTIONAL: REPLACE VIDEO FILE
// =====================================================

$filename       = $video['filename'];
$location       = $video['location'];
$thumbnail      = $video['thumbnail'];
$duration       = $video['duration'];
$originalHeight = $video['original_height'];
$compressed     = $video['compressed'];

$fileReplaced = isset($_FILES['video_file']) && $_FILES['video_file']['error'] !== UPLOAD_ERR_NO_FILE;

if ($fileReplaced) {

    $file = $_FILES['video_file'];

    $maxSize           = 500 * 1024 * 1024;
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

    $extension   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $base        = bin2hex(random_bytes(12));
    $newFilename = $base . '.' . $extension;
    $targetPath  = $uploadDir . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        echo json_encode(['success' => false, 'message' => 'Failed to save replacement video.']);
        exit;
    }

    // Remove the old files (original, thumbnail, renditions) now
    // that the new file has been safely saved.
    delete_video_files($conn, $video, $uploadDir, $thumbDir, $renditionDir);

    $filename = $newFilename;
    $location = 'uploads/' . $newFilename;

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

        $renditions = generate_renditions($ffmpegPath, $targetPath, $renditionDir, $base, $originalHeight);
    }

    $compressed = !empty($renditions) ? 1 : 0;
}


// =====================================================
// UPDATE VIDEO ROW
// =====================================================

$stmt = $conn->prepare("
    UPDATE video
    SET title = ?, video_name = ?, filename = ?, location = ?, category = ?,
        thumbnail = ?, duration = ?, original_height = ?, compressed = ?
    WHERE id = ? AND user_id = ?
");

$stmt->bind_param(
    'ssssssiiiii',
    $video_name,
    $video_name,
    $filename,
    $location,
    $category,
    $thumbnail,
    $duration,
    $originalHeight,
    $compressed,
    $id,
    $user_id
);

if (!$stmt->execute()) {
    echo json_encode(['success' => false, 'message' => 'Database update failed: ' . $stmt->error]);
    exit;
}

$stmt->close();


// =====================================================
// SAVE NEW RENDITION ROWS (if file was replaced)
// =====================================================

if ($fileReplaced && !empty($renditions)) {

    $rStmt = $conn->prepare("
        INSERT INTO video_renditions (video_id, resolution, filename, location, file_size)
        VALUES (?, ?, ?, ?, ?)
    ");

    foreach ($renditions as $label => $renditionFile) {
        $renditionLocation = 'renditions/' . $renditionFile;
        $fileSize = filesize($renditionDir . $renditionFile);

        $rStmt->bind_param('isssi', $id, $label, $renditionFile, $renditionLocation, $fileSize);
        $rStmt->execute();
    }

    $rStmt->close();
}

$conn->close();

echo json_encode([
    'success' => true,
    'message' => $fileReplaced ? 'Video updated and file replaced successfully.' : 'Video details updated.',
]);
exit;
