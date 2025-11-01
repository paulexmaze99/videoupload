<?php
session_start();
require_once 'conn.php';
require_once 'dark_mode.php';

if (!isset($_SESSION['user_id'])) exit('Access denied');

// Fetch categories
$catStmt = $conn->prepare("SELECT DISTINCT category FROM video WHERE category IS NOT NULL AND category <> '' ORDER BY category ASC");
$catStmt->execute();
$categories = $catStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$catStmt->close();
?>

<!-- Upload & Category Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content <?= $dark_mode ? 'bg-dark text-light' : '' ?>">

      <div class="modal-header">
        <h5 class="modal-title">Upload Video</h5>
        <button type="button" class="btn-close <?= $dark_mode ? 'btn-close-white' : '' ?>" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <!-- Video Upload Form -->
        <form id="videoUploadForm" enctype="multipart/form-data">
          <div class="mb-3">
            <label for="videoFile" class="form-label">Select a video file</label>
            <input type="file" class="form-control" id="videoFile" name="video" accept="video/*" required>
            <div class="form-text">Allowed: mp4, mov, wmv, flv, avi. Max size: 50MB</div>
          </div>

          <div class="mb-3">
            <label for="videoTitle" class="form-label">Video Title (optional)</label>
            <input type="text" class="form-control" id="videoTitle" name="title" placeholder="Enter a title">
          </div>

          <div class="mb-3 d-flex gap-2 align-items-start">
            <div class="flex-grow-1">
              <label for="videoCategory" class="form-label">Category</label>
              <select class="form-select" id="videoCategory" name="category" required>
                <option value="">Uncategorized</option>
                <?php foreach ($categories as $c): ?>
                  <option value="<?= htmlspecialchars($c['category']) ?>"><?= htmlspecialchars($c['category']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <button type="button" class="btn btn-outline-success mt-4" id="addCategoryBtn"><i class="bi bi-plus"></i> Add</button>
          </div>

          <!-- New Category Input (hidden by default) -->
          <div class="mb-3" id="newCategoryContainer" style="display:none;">
            <label for="newCategoryInput" class="form-label">New Category</label>
            <div class="input-group">
              <input type="text" id="newCategoryInput" class="form-control" placeholder="Enter category name">
              <button type="button" class="btn btn-primary" id="saveCategoryBtn">Save</button>
              <button type="button" class="btn btn-secondary" id="cancelCategoryBtn">Cancel</button>
            </div>
          </div>

          <!-- Video Preview -->
          <div class="mb-3" id="videoPreviewContainer" style="display:none;">
            <label class="form-label">Preview:</label>
            <video id="videoPreview" controls style="width:100%; max-height:300px;"></video>
          </div>
        </form>
      </div>

      <div class="modal-footer">
        <button type="submit" form="videoUploadForm" class="btn btn-primary">
          <i class="bi bi-upload"></i> Upload
        </button>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script>
// ----------------------------
// Dark Mode Toggle
// ----------------------------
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

// ----------------------------
// Video Preview
// ----------------------------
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

// ----------------------------
// Show New Category Input
// ----------------------------
$('#addCategoryBtn').on('click', function(){
    $('#newCategoryContainer').show();
    $('#newCategoryInput').val('').focus();
});

// ----------------------------
// Cancel New Category
// ----------------------------
$('#cancelCategoryBtn').on('click', function(){
    $('#newCategoryContainer').hide();
    $('#newCategoryInput').val('');
});

// ----------------------------
// Save New Category (AJAX)
// ----------------------------
$('#saveCategoryBtn').on('click', function(){
    const name = $('#newCategoryInput').val().trim();
    if(!name) return alert('Category cannot be empty');

    $.post('category_crud.php', { action: 'add', name }, function(res){
        if(res.success){
            // Add new category to dropdown
            $('#videoCategory').append('<option value="'+name+'" selected>'+name+'</option>');
            $('#newCategoryContainer').hide();
            $('#newCategoryInput').val('');
        } else {
            alert(res.message || 'Failed to add category');
        }
    }, 'json');
});

// ----------------------------
// AJAX Video Upload
// ----------------------------
$('#videoUploadForm').on('submit', function(e){
    e.preventDefault();
    const formData = new FormData(this);
    $.ajax({
        url: 'upload.php',
        type: 'POST',
        data: formData,
        contentType: false,
        processData: false,
        beforeSend: function(){
            $('#videoUploadForm button[type=submit]').prop('disabled',true).html('Uploading...');
        },
        success: function(res){
            alert(res);
            $('#uploadModal').modal('hide');
            $('#videoUploadForm')[0].reset();
            $('#videoPreviewContainer').hide();
            location.reload();
        },
        error: function(){
            alert('Upload failed. Try again.');
        },
        complete: function(){
            $('#videoUploadForm button[type=submit]').prop('disabled',false).html('<i class="bi bi-upload"></i> Upload');
        }
    });
});
</script>
