<?php
require_once 'conn.php';
require_once 'dark_mode.php';

$id = intval($_GET['id'] ?? 0);
if (!$id) { header('Location:index.php'); exit; }

// Fetch existing video
$stmt = $conn->prepare("SELECT * FROM video WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$v = $res->fetch_assoc();
$stmt->close();
if (!$v) { header('Location:index.php'); exit; }

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? '');

    // Validate fields
    if ($title === '') $errors[] = "Title is required.";
    if ($category === '') $errors[] = "Category is required.";

    $filenameToSave = $v['filename'];
    $thumbnailToSave = $v['thumbnail'];
    $durationToSave = $v['duration'];

    // ✅ Handle file upload
    if (!empty($_FILES['video_file']['name'])) {
        $uploadDir = __DIR__ . '/uploads/';
        $thumbDir = __DIR__ . '/thumbnails/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        if (!is_dir($thumbDir)) mkdir($thumbDir, 0755, true);

        $fileTmp = $_FILES['video_file']['tmp_name'];
        $fileName = $_FILES['video_file']['name'];
        $fileSize = $_FILES['video_file']['size'];
        $fileType = mime_content_type($fileTmp);
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $newFileName = 'video_' . $id . '.' . $ext;
        $destination = $uploadDir . $newFileName;

        // ✅ Validation
        $allowedTypes = ['video/mp4', 'video/webm', 'video/ogg', 'video/mov', 'video/avi'];
        $maxSize = 100 * 1024 * 1024; // 100 MB

        if (!in_array($fileType, $allowedTypes)) {
            $errors[] = "Invalid video format. Allowed: MP4, WEBM, OGG, MOV, AVI.";
        } elseif ($fileSize > $maxSize) {
            $errors[] = "File is too large. Max size is 100MB.";
        } elseif (!move_uploaded_file($fileTmp, $destination)) {
            $errors[] = "Failed to upload video file.";
        } else {
            // ✅ Delete old video and thumbnail if replaced
            if ($v['filename'] && $v['filename'] !== $newFileName) {
                $oldFile = $uploadDir . $v['filename'];
                if (file_exists($oldFile)) unlink($oldFile);
            }
            if ($v['thumbnail']) {
                $oldThumb = $thumbDir . $v['thumbnail'];
                if (file_exists($oldThumb)) unlink($oldThumb);
            }

            $filenameToSave = $newFileName;

            // ✅ Generate thumbnail and duration using FFmpeg
            $ffmpegPath = 'C:\\ffmpeg\\bin\\ffmpeg.exe';
            $ffprobePath = 'C:\\ffmpeg\\bin\\ffprobe.exe';

            // Generate thumbnail at 3 seconds
            $thumbFile = 'thumb_' . $id . '.jpg';
            $thumbFullPath = $thumbDir . $thumbFile;

            $cmdThumb = "\"$ffmpegPath\" -i \"$destination\" -ss 00:00:03 -vframes 1 \"$thumbFullPath\" -y 2>&1";
            exec($cmdThumb);

            // Extract duration
            $cmdDuration = "\"$ffprobePath\" -v error -show_entries format=duration -of csv=p=0 \"$destination\"";
            $durationOutput = shell_exec($cmdDuration);
            $durationSeconds = intval(floatval($durationOutput));

            $thumbnailToSave = $thumbFile;
            $durationToSave = $durationSeconds;
        }
    }

    // ✅ Update database
    if (!$errors) {
        $stmt = $conn->prepare("UPDATE video SET title=?, category=?, filename=?, thumbnail=?, duration=? WHERE id=?");
        $stmt->bind_param('ssssii', $title, $category, $filenameToSave, $thumbnailToSave, $durationToSave, $id);
        if ($stmt->execute()) {
            $success = "Video updated successfully.";
        } else {
            $errors[] = "Database update failed: " . $stmt->error;
        }
        $stmt->close();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Edit Video</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4 <?= $dark_mode ? 'bg-dark text-light' : 'bg-light text-dark' ?>">
<div class="container">
  <h3 class="mb-4">Edit Video</h3>

  <?php foreach($errors as $e): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($e) ?></div>
  <?php endforeach; ?>

  <?php if($success): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <div class="mb-3">
      <label class="form-label">Title</label>
      <input name="title" class="form-control" value="<?= htmlspecialchars($v['title']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Category</label>
      <input name="category" class="form-control" value="<?= htmlspecialchars($v['category']) ?>" required>
    </div>
    <div class="mb-3">
      <label class="form-label">Replace Video File (optional)</label>
      <input type="file" name="video_file" class="form-control" accept="video/*">
      <?php if($v['filename'] && file_exists(__DIR__.'/uploads/'.$v['filename'])): ?>
        <small class="text-muted">Current file: <?= htmlspecialchars($v['filename']) ?></small>
      <?php endif; ?>
    </div>

    <?php if($v['thumbnail'] && file_exists(__DIR__.'/thumbnails/'.$v['thumbnail'])): ?>
      <div class="mb-3">
        <label class="form-label d-block">Current Thumbnail</label>
        <img src="thumbnails/<?= htmlspecialchars($v['thumbnail']) ?>" alt="Thumbnail" class="img-fluid rounded shadow-sm" style="max-width:200px;">
      </div>
    <?php endif; ?>

    <button class="btn btn-primary">Save</button>
    <a href="index.php" class="btn btn-secondary">Back</a>
  </form>
</div>
</body>
</html>
