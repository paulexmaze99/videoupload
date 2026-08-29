<?php

session_start();
require_once 'conn.php';
require_once 'csrf.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$id      = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit();
}

// Only the owner can edit their own video
$stmt = $conn->prepare("SELECT * FROM video WHERE id = ? AND user_id = ? LIMIT 1");
$stmt->bind_param('ii', $id, $user_id);
$stmt->execute();
$video = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$video) {
    header("Location: index.php");
    exit();
}

$categories = [];
$result = $conn->query("SELECT id, category FROM categories ORDER BY category ASC");
if ($result) {
    $categories = $result->fetch_all(MYSQLI_ASSOC);
}

$thumbFile = $video['thumbnail'] && file_exists(__DIR__ . "/thumbnails/{$video['thumbnail']}")
    ? "thumbnails/{$video['thumbnail']}"
    : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Video</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { padding: 24px; background: #f5f6fa; }
.drop-zone {
    border: 2px dashed #adb5bd;
    border-radius: .5rem;
    padding: 2rem;
    text-align: center;
    color: #6c757d;
    cursor: pointer;
    transition: .2s;
}
.drop-zone.dragover { background: #eef4ff; border-color: #0d6efd; color: #0d6efd; }
#currentThumb { max-height: 160px; border-radius: .5rem; }
</style>
</head>
<body>
<div class="container" style="max-width: 640px;">

    <a href="index.php" class="btn btn-link mb-3 ps-0"><i class="bi bi-arrow-left"></i> Back to gallery</a>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <h4 class="mb-4"><i class="bi bi-pencil-square"></i> Edit Video</h4>

            <div id="feedback"></div>

            <?php if ($thumbFile): ?>
                <div class="mb-3">
                    <img id="currentThumb" src="<?= htmlspecialchars($thumbFile) ?>" alt="Current thumbnail">
                </div>
            <?php endif; ?>

            <form id="editForm">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $video['id'] ?>">

                <div class="mb-3">
                    <label class="form-label">Video Name</label>
                    <input type="text" class="form-control" name="video_name" value="<?= htmlspecialchars($video['video_name'] ?? $video['title']) ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Category</label>
                    <select class="form-select" name="category_id" required>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $video['category'] === $c['category'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($c['category']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Replace Video File <span class="text-muted small">(optional)</span></label>
                    <div class="drop-zone" id="dropZone">
                        <i class="bi bi-cloud-arrow-up fs-2"></i>
                        <p class="mb-0" id="dropZoneText">Drag & drop a new video here, or click to browse</p>
                    </div>
                    <input type="file" class="d-none" id="videoFile" name="video_file" accept="video/*">
                </div>

                <div class="mb-3 d-none" id="progressWrap">
                    <div class="progress" style="height: 22px;">
                        <div id="progressBar" class="progress-bar progress-bar-striped progress-bar-animated" style="width:0%">0%</div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary w-100" id="saveBtn">
                    <i class="bi bi-check-circle"></i> Save Changes
                </button>
            </form>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script>
$(function () {

    const $dropZone   = $('#dropZone');
    const $fileInput  = $('#videoFile');
    const $dropText   = $('#dropZoneText');
    const $feedback   = $('#feedback');
    const $progWrap   = $('#progressWrap');
    const $progBar    = $('#progressBar');
    const $saveBtn    = $('#saveBtn');

    const allowedExtensions = ['mp4', 'mov', 'wmv', 'flv', 'avi'];
    const maxSizeBytes = 500 * 1024 * 1024;

    function showFeedback(type, message) {
        $feedback.html(`<div class="alert alert-${type} alert-dismissible fade show" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>`);
    }

    function validateFile(file) {
        const ext = file.name.split('.').pop().toLowerCase();
        if (!allowedExtensions.includes(ext)) {
            return `Invalid file type ".${ext}". Allowed: ${allowedExtensions.join(', ').toUpperCase()}.`;
        }
        if (file.size > maxSizeBytes) {
            return 'File is too large. Maximum size is 500MB.';
        }
        return null;
    }

    function setSelectedFile(file) {
        const error = validateFile(file);
        if (error) {
            showFeedback('danger', error);
            $fileInput.val('');
            $dropText.text('Drag & drop a new video here, or click to browse');
            return;
        }
        const dt = new DataTransfer();
        dt.items.add(file);
        $fileInput[0].files = dt.files;
        $dropText.text(`Selected: ${file.name} (${(file.size / 1024 / 1024).toFixed(1)} MB)`);
    }

    $dropZone.on('click', () => $fileInput.trigger('click'));

    $dropZone.on('dragover', function (e) {
        e.preventDefault();
        $(this).addClass('dragover');
    });

    $dropZone.on('dragleave', function () {
        $(this).removeClass('dragover');
    });

    $dropZone.on('drop', function (e) {
        e.preventDefault();
        $(this).removeClass('dragover');
        const file = e.originalEvent.dataTransfer.files[0];
        if (file) setSelectedFile(file);
    });

    $fileInput.on('change', function () {
        if (this.files[0]) setSelectedFile(this.files[0]);
    });

    $('#editForm').on('submit', function (e) {
        e.preventDefault();

        const formData = new FormData(this);
        $feedback.empty();
        $progWrap.removeClass('d-none');
        $progBar.css('width', '0%').text('0%');
        $saveBtn.prop('disabled', true).text('Saving...');

        $.ajax({
            url: 'update_video.php',
            type: 'POST',
            data: formData,
            contentType: false,
            processData: false,
            dataType: 'json',
            xhr: function () {
                const xhr = new window.XMLHttpRequest();
                xhr.upload.addEventListener('progress', function (e) {
                    if (e.lengthComputable) {
                        const percent = Math.round((e.loaded / e.total) * 100);
                        $progBar.css('width', percent + '%').text(percent + '%');
                    }
                }, false);
                return xhr;
            },
            success: function (data) {
                if (data.success) {
                    showFeedback('success', data.message);
                    setTimeout(() => window.location.href = 'index.php', 1200);
                } else {
                    showFeedback('danger', data.message);
                }
            },
            error: function (xhr) {
                showFeedback('danger', 'Server error while saving changes.');
                console.error(xhr.responseText);
            },
            complete: function () {
                $saveBtn.prop('disabled', false).html('<i class="bi bi-check-circle"></i> Save Changes');
            }
        });
    });

});
</script>
</body>
</html>
