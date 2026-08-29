<?php
session_start();
require_once 'conn.php';
require_once 'csrf.php';

// Only allow logged-in users
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}
csrf_verify();

// Validate ID
if (empty($_POST['id']) || !is_numeric($_POST['id'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

$id = (int)$_POST['id'];

// Verify the video exists
$stmt = $conn->prepare("SELECT filename, thumbnail FROM video WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['success' => false, 'message' => 'Video not found.']);
    exit;
}

$video = $result->fetch_assoc();
$stmt->close();

// Try to delete the database row
$del = $conn->prepare("DELETE FROM video WHERE id = ?");
$del->bind_param("i", $id);
$success = $del->execute();
$del->close();

// Delete the files (video + thumbnail)
if ($success) {
    $videoFile = __DIR__ . "/uploads/" . $video['filename'];
    $thumbFile = __DIR__ . "/thumbnails/" . $video['thumbnail'];

    if (file_exists($videoFile)) unlink($videoFile);
    if (file_exists($thumbFile)) unlink($thumbFile);

    echo json_encode(['success' => true, 'message' => 'Video deleted successfully.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Failed to delete video.']);
}
?>

