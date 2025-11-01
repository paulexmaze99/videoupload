<?php
session_start();
require_once 'conn.php';
require_once 'dark_mode.php';

// FETCH CATEGORY LIST (for upload modal)
// ------------------------------
$categories = [];
$result = $conn->query("SELECT id, category FROM categories ORDER BY category ASC");
if ($result && $result->num_rows > 0) {
    $categories = $result->fetch_all(MYSQLI_ASSOC);
}


// ------------------------------
// AUTH CHECK
// ------------------------------
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ------------------------------
// FETCH USER DATA
// ------------------------------
$user_name = $_SESSION['user_name'] ?? 'Guest';
$user_photo = $_SESSION['user_photo'] ?? '';
$dark_mode = 0;

$stmt = $conn->prepare("SELECT dark_mode, name FROM users WHERE id = ? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
if ($user) {
    $dark_mode = $user['dark_mode'];
    $user_name = $user['name'] ?: $user_name;
}

// Proper image URL
if (empty($user_photo)) {
    $photoUrl = 'https://via.placeholder.com/40';
} elseif (filter_var($user_photo, FILTER_VALIDATE_URL)) {
    $photoUrl = $user_photo;
} else {
    $photoPath = __DIR__ . "/uploads/" . basename($user_photo);
    $photoUrl = file_exists($photoPath) ? "uploads/" . basename($user_photo) : 'https://via.placeholder.com/40';
}

// ------------------------------
// FETCH VIDEO CATEGORIES (for filter dropdown)
// ------------------------------
$catStmt = $conn->prepare("SELECT DISTINCT category FROM video WHERE category IS NOT NULL AND category <> '' ORDER BY category ASC");
$catStmt->execute();
$videoCategories = $catStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$catStmt->close();

// ------------------------------
// FILTERS
// ------------------------------
$search   = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');
$sort     = $_GET['sort'] ?? 'newest';

$where = [];
$params = [];
$types  = '';

if ($search !== '') {
    $where[] = "(title LIKE CONCAT('%', ?, '%') OR filename LIKE CONCAT('%', ?, '%'))";
    $params[] = $search;
    $params[] = $search;
    $types .= 'ss';
}

if ($category !== '' && $category !== 'all') {
    $where[] = "category = ?";
    $params[] = $category;
    $types .= 's';
}

$where_sql = count($where) ? 'WHERE ' . implode(' AND ', $where) : '';
$order_sql = $sort === 'oldest' ? 'ORDER BY created_at ASC' : 'ORDER BY created_at DESC';

$sql = "SELECT * FROM video $where_sql $order_sql";
$stmt = $conn->prepare($sql);
if ($types) $stmt->bind_param($types, ...$params);
$stmt->execute();
$videos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= $dark_mode ? 'dark' : 'light' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>🎬 Video Gallery</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
body { padding: 24px; }
.card-video { display: flex; flex-direction: column; height: 380px; transition: 0.3s; }
.card-video:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
.video-thumb { height: 210px; width: 100%; object-fit: cover; background: #000; }
.video-grid { row-gap: 1.25rem; }
.topbar img { width: 42px; height: 42px; object-fit: cover; border-radius: 50%; }
</style>
</head>
<body class="<?= $dark_mode ? 'bg-dark text-light' : 'bg-light text-dark' ?>">

<div class="form-check mb-3">
    <input type="checkbox" id="dark_mode" class="form-check-input" <?= $dark_mode ? 'checked' : '' ?>>
    <label class="form-check-label" for="dark_mode">Dark Mode</label>
</div>

<div class="container">

    <!-- Top Bar -->
    <div class="topbar mb-4 d-flex justify-content-between align-items-center">
        <h3 class="text-primary mb-0"><i class="bi bi-camera-reels-fill"></i> Video Gallery</h3>
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
                <img src="<?= htmlspecialchars($photoUrl) ?>" class="me-2" alt="User Photo">
                <strong><?= htmlspecialchars($user_name) ?></strong>
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                <li><a class="dropdown-item" href="profile.php"><i class="bi bi-person"></i> Profile</a></li>
                <li><a class="dropdown-item" href="settings.php"><i class="bi bi-gear"></i> Settings</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right"></i> Logout</a></li>
            </ul>
        </div>
    </div>

    <!-- Filter Bar -->
    <form method="get" class="row g-2 mb-4">
        <div class="col-md-4">
            <input type="text" class="form-control" name="search" placeholder="Search..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-3">
            <select name="category" class="form-select">
                <option value="all">All Categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= htmlspecialchars($c['category']) ?>" <?= $category === $c['category'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['category']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="sort" class="form-select">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest</option>
                <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest</option>
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button type="submit" class="btn btn-primary w-50"><i class="bi bi-filter"></i> Apply</button>
            <button type="button" class="btn btn-outline-success w-50" data-bs-toggle="modal" data-bs-target="#uploadModal">
                <i class="bi bi-upload"></i> Upload
            </button>
        </div>
    </form>

   <!-- Video Grid -->
<div class="row g-4 video-grid">
    <?php if ($videos): ?>
        <?php foreach ($videos as $v):
            $thumbFile = $v['thumbnail'] && file_exists(__DIR__ . "/thumbnails/{$v['thumbnail']}")
                ? "thumbnails/{$v['thumbnail']}"
                : "https://via.placeholder.com/640x360?text=No+Thumbnail";
            $duration = $v['duration'] ? sprintf('%02d:%02d', floor($v['duration']/60), $v['duration']%60) : 'N/A';
        ?>
        <div class="col-md-4 col-sm-6 video-card" data-id="<?= $v['id'] ?>">
            <div class="card shadow-sm border-0 h-100 card-video">
                <div class="position-relative">
                    <img src="<?= htmlspecialchars($thumbFile) ?>" loading="lazy" alt="Thumbnail" class="video-thumb rounded-top w-100">
                    <span class="position-absolute bottom-0 end-0 bg-dark bg-opacity-75 text-white px-2 small m-2 rounded"><?= $duration ?></span>
                </div>
                <div class="card-body">
                    <h5 class="card-title text-truncate"><?= htmlspecialchars($v['title'] ?: pathinfo($v['filename'], PATHINFO_FILENAME)) ?></h5>
                    <p class="mb-1"><strong>Category:</strong> <?= htmlspecialchars($v['category'] ?: 'Uncategorized') ?></p>
                    <p class="mb-1"><strong>Status:</strong>
                        <span class="badge <?= $v['compressed'] ? 'bg-success' : 'bg-warning text-dark' ?>">
                            <?= $v['compressed'] ? 'Compressed' : 'Uncompressed' ?>
                        </span>
                    </p>
                    <div class="d-flex gap-2">
                        <!-- Play Button -->
                        <button class="btn btn-success btn-sm btn-play" data-file="uploads/<?= htmlspecialchars($v['filename']) ?>" data-title="<?= htmlspecialchars($v['title']) ?>">
                            <i class="bi bi-play-circle"></i> Play
                        </button>
                        <!-- Edit Button -->
                        <a href="edit.php?id=<?= $v['id'] ?>" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil"></i> Edit
                        </a>
                        <!-- Delete Button -->
                        <button class="btn btn-danger btn-sm btn-delete" data-id="<?= $v['id'] ?>">
                            <i class="bi bi-trash"></i> Delete
                        </button>
                    </div>
                </div>
                <div class="card-footer small text-muted">Uploaded: <?= date('Y-m-d', strtotime($v['created_at'])) ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="col-12 text-center py-5 text-muted">
            <i class="bi bi-emoji-frown fs-1"></i>
            <p class="mt-2 mb-0">No videos found.</p>
        </div>
    <?php endif; ?>
</div>
<!-- jQuery should load FIRST -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// --------------------------------------------
// PLAY VIDEO IN MODAL
// --------------------------------------------
$(document).on('click', '.btn-play', function(){
    const file = $(this).data('file');
    const title = $(this).data('title') || 'Video';
    const modalHtml = `
        <div class="modal fade" id="playModal" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">${title}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <video src="${file}" controls autoplay style="width:100%;"></video>
                    </div>
                </div>
            </div>
        </div>`;
    $('body').append(modalHtml);
    const playModal = new bootstrap.Modal(document.getElementById('playModal'));
    playModal.show();
    $('#playModal').on('hidden.bs.modal', function () { $(this).remove(); });
});

// --------------------------------------------
// DELETE VIDEO
// --------------------------------------------
$(document).on('click', '.btn-delete', function(){
    if(!confirm('Are you sure you want to delete this video?')) return;
    const id = $(this).data('id');

    $.ajax({
        url: 'delete_video.php',
        type: 'POST',
        data: { id },
        dataType: 'json',
        success: function(res){
            if (res.success) {
                alert('✅ ' + res.message);
                $(`.video-card[data-id="${id}"]`).fadeOut(300, function(){ $(this).remove(); });
            } else {
                alert('❌ ' + res.message);
            }
        },
        error: function(xhr){
            console.error(xhr.responseText);
            alert('Server error while deleting the video.');
        }
    });
});

// --------------------------------------------
// DARK MODE TOGGLE
// --------------------------------------------
$('#dark_mode').on('change', function(){
    let enabled = this.checked ? 1 : 0;
    fetch('toggle_dark_mode.php', {
        method: 'POST',
        headers: { 'Content-Type':'application/x-www-form-urlencoded' },
        body: 'dark_mode=' + enabled
    }).then(()=>{
        document.documentElement.setAttribute('data-bs-theme', enabled ? 'dark' : 'light');
        document.body.classList.toggle('bg-dark', enabled);
        document.body.classList.toggle('text-light', enabled);
        document.body.classList.toggle('bg-light', !enabled);
        document.body.classList.toggle('text-dark', !enabled);
    });
});

// --------------------------------------------
// VIDEO PREVIEW
// --------------------------------------------
$('#videoFile').on('change', function(){
    const file = this.files[0];
    if(file){
        $('#videoPreview').attr('src', URL.createObjectURL(file));
        $('#videoPreviewContainer').show();
    } else {
        $('#videoPreview').attr('src','');
        $('#videoPreviewContainer').hide();
    }
});

// --------------------------------------------
// AJAX VIDEO UPLOAD
// --------------------------------------------
$('#videoUploadForm').on('submit', function(e){
    e.preventDefault();
    const formData = new FormData(this);

    $.ajax({
        url: 'upload_video.php',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        beforeSend: function(){
            $('#videoUploadForm button[type=submit]').prop('disabled',true).text('Uploading...');
        },
        success: function(res){
            try {
                const data = JSON.parse(res);
                alert(data.success ? '✅ ' + data.message : '❌ ' + data.message);
            } catch {
                alert(res);
            }
            $('#uploadModal').modal('hide');
            $('#videoUploadForm')[0].reset();
            $('#videoPreviewContainer').hide();
            location.reload();
        },
        error: function(){
            alert('Upload failed. Try again.');
        },
        complete: function(){
            $('#videoUploadForm button[type=submit]').prop('disabled',false).text('Upload Video');
        }
    });
});
</script>

</div>

<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg">
    <div class="modal-content <?= $dark_mode ? 'bg-dark text-light' : '' ?>">
      <form id="videoUploadForm" method="POST" enctype="multipart/form-data" action="upload_video.php">
        <div class="modal-header">
          <h5 class="modal-title">Upload Video</h5>
          <button type="button" class="btn-close <?= $dark_mode ? 'btn-close-white' : '' ?>" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Video Name</label>
            <input type="text" class="form-control" name="video_name" required>
          </div>

          <div class="mb-3 d-flex justify-content-between align-items-center">
            <label class="form-label mb-0">Category</label>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#categoryModal">
              <i class="bi bi-gear"></i> Manage
            </button>
          </div>

          <div class="mb-3">
            <select class="form-select" id="videoCategory" name="category_id" required>
              <option value="">Select Category</option>
              <?php if (!empty($categories)): ?>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= htmlspecialchars($c['id']) ?>">
                    <?= htmlspecialchars($c['category']) ?>
                  </option>
                <?php endforeach; ?>
              <?php else: ?>
                <option disabled>No categories available</option>
              <?php endif; ?>
            </select>
          </div>

          <div class="mb-3">
            <label class="form-label">Select Video</label>
            <input type="file" class="form-control" id="videoFile" name="video_file" accept="video/*" required>
          </div>

          <div class="mb-3" id="videoPreviewContainer" style="display:none;">
            <label class="form-label">Preview:</label>
            <video id="videoPreview" controls style="width:100%; max-height:300px;"></video>
          </div>
        </div>

        <div class="modal-footer">
          <button type="submit" class="btn btn-primary">Upload Video</button>
        </div>
      </form>
    </div>
  </div>
</div>
<!-- Manage Categories Modal -->
<div class="modal fade" id="categoryModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content <?= $dark_mode ? 'bg-dark text-light' : '' ?>">
      <div class="modal-header">
        <h5 class="modal-title">Manage Categories</h5>
        <button type="button" class="btn-close <?= $dark_mode ? 'btn-close-white' : '' ?>" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <!-- Create Category Form -->
        <form method="POST" action="save_category.php">
          <div class="mb-3">
            <label class="form-label">New Category Name</label>
            <input type="text" name="category" class="form-control" placeholder="Enter category name" required>
          </div>
          <button type="submit" class="btn btn-primary w-100">Add Category</button>
        </form>

        <hr>
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>


</body>
</html>
