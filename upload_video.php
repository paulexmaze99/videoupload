<?php
session_start();
require_once 'conn.php';



if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'User not logged in.']);
    exit;
}

$user_id = $_SESSION['user_id'];

// ✅ Make sure all form fields exist
if (
    empty($_FILES['video_file']['name']) ||
    empty($_POST['video_name']) ||
    empty($_POST['category_id'])
) {
    echo json_encode(['success' => false, 'message' => 'Missing required fields.']);
    exit;
}

$video_name  = trim($_POST['video_name']);
$category_id = intval($_POST['category_id']);
$uploadDir   = __DIR__ . '/uploads/';
$thumbDir    = __DIR__ . '/thumbnails/';

if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
if (!is_dir($thumbDir)) mkdir($thumbDir, 0777, true);

// ✅ Handle upload
$file = $_FILES['video_file'];
$ext = pathinfo($file['name'], PATHINFO_EXTENSION);
$filename = 'video_' . uniqid() . '.' . $ext;
$targetPath = $uploadDir . $filename;

if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
    echo json_encode(['success' => false, 'message' => 'Failed to save uploaded file.']);
    exit;
}

// ✅ Generate thumbnail using FFmpeg
$ffmpeg = 'C:\\ffmpeg\\bin\\ffmpeg.exe';
$thumbFile = 'thumb_' . uniqid() . '.jpg';
$thumbPath = $thumbDir . $thumbFile;

// Capture a frame at 3 seconds in
$cmd = "\"$ffmpeg\" -y -i \"$targetPath\" -ss 00:00:03 -vframes 1 \"$thumbPath\"";
exec($cmd, $out, $ret);
if ($ret !== 0) {
    $thumbFile = null;
}

// ✅ Get duration
$duration = 0;
$cmd = "\"$ffmpeg\" -i \"$targetPath\" 2>&1";
$output = shell_exec($cmd);
if (preg_match('/Duration: (\d+):(\d+):(\d+\.\d+)/', $output, $matches)) {
    $duration = ($matches[1] * 3600) + ($matches[2] * 60) + floor($matches[3]);
}

// ✅ Get category name
$catStmt = $conn->prepare("SELECT category FROM categories WHERE id = ?");
$catStmt->bind_param('i', $category_id);
$catStmt->execute();
$catRow = $catStmt->get_result()->fetch_assoc();
$category_name = $catRow ? $catRow['category'] : 'Uncategorized';
$catStmt->close();

// ✅ Save to database
$stmt = $conn->prepare("
    INSERT INTO video (title, filename, category, thumbnail, duration, user_id, created_at)
    VALUES (?, ?, ?, ?, ?, ?, NOW())
");
$stmt->bind_param("ssssii", $video_name, $filename, $category_name, $thumbFile, $duration, $user_id);

if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Video uploaded successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Database insert failed: ' . $stmt->error]);
}

$stmt->close();
$conn->close();
