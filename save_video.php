```php
<?php

require_once 'conn.php';
require_once 'dark_mode.php';

session_start();

function redirectWithAlert($message)
{
    echo "<script>
        alert(" . json_encode($message) . ");
        window.location = 'index.php';
    </script>";
    exit;
}

// ---------------------------------------------------------
// CHECK LOGIN
// ---------------------------------------------------------

if (!isset($_SESSION['user_id'])) {
    redirectWithAlert('Please log in before uploading a video.');
}

// ---------------------------------------------------------
// CHECK SUBMISSION
// ---------------------------------------------------------

if (!isset($_POST['save'], $_FILES['video'])) {
    redirectWithAlert('No file submitted.');
}

$file = $_FILES['video'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    redirectWithAlert('There was an error uploading the file.');
}

$fileName = $file['name'];
$fileTemp = $file['tmp_name'];
$fileSize = $file['size'];

// ---------------------------------------------------------
// FILE SIZE
// ---------------------------------------------------------

$maxSize = 50 * 1024 * 1024; // 50MB

if ($fileSize > $maxSize) {
    redirectWithAlert('File too large to upload (max 50MB).');
}

// ---------------------------------------------------------
// FILE EXTENSION
// ---------------------------------------------------------

$extension = strtolower(
    pathinfo($fileName, PATHINFO_EXTENSION)
);

$allowedExtensions = [
    'avi',
    'flv',
    'wmv',
    'mov',
    'mp4'
];

if (!in_array($extension, $allowedExtensions, true)) {
    redirectWithAlert(
        'Wrong video format. Allowed: ' .
        implode(', ', $allowedExtensions)
    );
}

// ---------------------------------------------------------
// MIME CHECK
// ---------------------------------------------------------

$finfo = finfo_open(FILEINFO_MIME_TYPE);

if (!$finfo) {
    redirectWithAlert('Unable to validate uploaded file.');
}

$mime = finfo_file($finfo, $fileTemp);

finfo_close($finfo);

if (!$mime || strpos($mime, 'video/') !== 0) {
    redirectWithAlert(
        "Invalid file type ($mime). Upload video files only."
    );
}

// ---------------------------------------------------------
// UPLOAD DIRECTORY
// ---------------------------------------------------------

$uploadDir = __DIR__ . '/videos/';

if (!is_dir($uploadDir)) {
    if (!mkdir($uploadDir, 0755, true)) {
        redirectWithAlert(
            'Could not create the videos directory.'
        );
    }
}

// ---------------------------------------------------------
// GENERATE UNIQUE FILE NAME
// ---------------------------------------------------------

$uniqueName = date('Ymd_His') . '_' . uniqid('', true);

$filename = $uniqueName . '.' . $extension;

$targetPath = $uploadDir . $filename;

// ---------------------------------------------------------
// MOVE UPLOADED FILE
// ---------------------------------------------------------

if (!move_uploaded_file($fileTemp, $targetPath)) {

    file_put_contents(
        __DIR__ . '/upload_error_log.txt',
        "Upload failed: $filename\n",
        FILE_APPEND
    );

    redirectWithAlert(
        'Upload failed. Check write permissions on /videos folder.'
    );
}

// ---------------------------------------------------------
// GET FORM DATA
// ---------------------------------------------------------

$title = trim($_POST['title'] ?? '');

$category = trim($_POST['category'] ?? '');

$userId = (int) $_SESSION['user_id'];

// Public path stored in database
$videoPath = 'videos/' . $filename;

// ---------------------------------------------------------
// INSERT INTO DATABASE
// ---------------------------------------------------------

$stmt = $conn->prepare("
    INSERT INTO video
    (
        user_id,
        title,
        filename,
        category,
        location,
        video_name,
        duration,
        thumbnail,
        compressed,
        created_at
    )
    VALUES
    (
        ?,
        ?,
        ?,
        ?,
        ?,
        ?,
        0,
        NULL,
        0,
        NOW()
    )
");

if (!$stmt) {

    // Delete uploaded file if database preparation fails
    if (file_exists($targetPath)) {
        unlink($targetPath);
    }

    redirectWithAlert(
        'Database error: ' . $conn->error
    );
}

$stmt->bind_param(
    'isssss',
    $userId,
    $title,
    $filename,
    $category,
    $videoPath,
    $uniqueName
);

if ($stmt->execute()) {

    $stmt->close();
    $conn->close();

    redirectWithAlert(
        'Video uploaded successfully!'
    );
}

// ---------------------------------------------------------
// DATABASE FAILURE
// ---------------------------------------------------------

if (file_exists($targetPath)) {
    unlink($targetPath);
}

$error = $stmt->error;

$stmt->close();
$conn->close();

redirectWithAlert(
    'Database insert failed: ' . $error
);
