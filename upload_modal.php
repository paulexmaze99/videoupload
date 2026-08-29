
<?php
session_start();
require_once 'conn.php';
require_once 'dark_mode.php';

if (!isset($_SESSION['user_id'])) {
    exit('Access denied');
}

// ---------------------------------------------------------
// FETCH CATEGORIES FROM categories TABLE
// ---------------------------------------------------------

$catStmt = $conn->prepare("
    SELECT id, category
    FROM categories
    ORDER BY category ASC
");

$catStmt->execute();

$categories = $catStmt
    ->get_result()
    ->fetch_all(MYSQLI_ASSOC);

$catStmt->close();
?>

<!-- Upload & Category Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered modal-lg">

        <div class="modal-content <?= $dark_mode ? 'bg-dark text-light' : '' ?>">

            <!-- HEADER -->
            <div class="modal-header">

                <h5 class="modal-title">
                    Upload Video
                </h5>

                <button
                    type="button"
                    class="btn-close <?= $dark_mode ? 'btn-close-white' : '' ?>"
                    data-bs-dismiss="modal">
                </button>

            </div>

            <!-- BODY -->
            <div class="modal-body">

                <form
                    id="videoUploadForm"
                    enctype="multipart/form-data"
                >

                    <!-- VIDEO -->
                    <div class="mb-3">

                        <label
                            for="videoFile"
                            class="form-label"
                        >
                            Select a video file
                        </label>

                        <input
                            type="file"
                            class="form-control"
                            id="videoFile"
                            name="video"
                            accept="video/mp4,video/quicktime,video/x-ms-wmv,video/x-flv,video/avi"
                            required
                        >

                        <div class="form-text">
                            Allowed: MP4, MOV, WMV, FLV, AVI.
                            Maximum size: 500MB.
                        </div>

                    </div>

                    <!-- TITLE -->
                    <div class="mb-3">

                        <label
                            for="videoTitle"
                            class="form-label"
                        >
                            Video Title
                        </label>

                        <input
                            type="text"
                            class="form-control"
                            id="videoTitle"
                            name="title"
                            placeholder="Enter video title"
                        >

                    </div>

                    <!-- CATEGORY -->
                    <div class="mb-3">

                        <label
                            for="videoCategory"
                            class="form-label"
                        >
                            Category
                        </label>

                        <select
                            class="form-select"
                            id="videoCategory"
                            name="category"
                        >

                            <option value="">
                                Uncategorized
                            </option>

                            <?php foreach ($categories as $c): ?>

                                <option
                                    value="<?= htmlspecialchars($c['category']) ?>"
                                >
                                    <?= htmlspecialchars($c['category']) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <!-- ADD CATEGORY -->
                    <div
                        class="mb-3"
                        id="newCategoryContainer"
                        style="display:none;"
                    >

                        <label
                            for="newCategoryInput"
                            class="form-label"
                        >
                            New Category
                        </label>

                        <div class="input-group">

                            <input
                                type="text"
                                id="newCategoryInput"
                                class="form-control"
                                placeholder="Enter category name"
                            >

                            <button
                                type="button"
                                class="btn btn-primary"
                                id="saveCategoryBtn"
                            >
                                Save
                            </button>

                            <button
                                type="button"
                                class="btn btn-secondary"
                                id="cancelCategoryBtn"
                            >
                                Cancel
                            </button>

                        </div>

                    </div>

                    <button
                        type="button"
                        class="btn btn-outline-success"
                        id="addCategoryBtn"
                    >
                        <i class="bi bi-plus"></i>
                        Add Category
                    </button>

                    <!-- COMPRESS -->
                    <div class="form-check mt-3 mb-3">

                        <input
                            class="form-check-input"
                            type="checkbox"
                            id="compressVideo"
                            name="compress"
                            value="1"
                        >

                        <label
                            class="form-check-label"
                            for="compressVideo"
                        >
                            Compress video
                        </label>

                    </div>

                    <!-- PREVIEW -->
                    <div
                        class="mb-3"
                        id="videoPreviewContainer"
                        style="display:none;"
                    >

                        <label class="form-label">
                            Preview
                        </label>

                        <video
                            id="videoPreview"
                            controls
                            style="width:100%; max-height:300px;"
                        ></video>

                    </div>

                </form>

            </div>

            <!-- FOOTER -->
            <div class="modal-footer">

                <button
                    type="submit"
                    form="videoUploadForm"
                    class="btn btn-primary"
                >
                    <i class="bi bi-upload"></i>
                    Upload
                </button>

                <button
                    type="button"
                    class="btn btn-secondary"
                    data-bs-dismiss="modal"
                >
                    Close
                </button>

            </div>

        </div>

    </div>

</div>

<script>

$(document).ready(function () {

    // -----------------------------------------------------
    // VIDEO PREVIEW
    // -----------------------------------------------------

    $('#videoFile').on('change', function () {

        const file = this.files[0];

        if (file) {

            $('#videoPreview')
                .attr('src', URL.createObjectURL(file));

            $('#videoPreviewContainer').show();

        } else {

            $('#videoPreview')
                .attr('src', '');

            $('#videoPreviewContainer').hide();
        }

    });


    // -----------------------------------------------------
    // SHOW ADD CATEGORY
    // -----------------------------------------------------

    $('#addCategoryBtn').on('click', function () {

        $('#newCategoryContainer').show();

        $('#newCategoryInput')
            .val('')
            .focus();

    });


    // -----------------------------------------------------
    // CANCEL CATEGORY
    // -----------------------------------------------------

    $('#cancelCategoryBtn').on('click', function () {

        $('#newCategoryContainer').hide();

        $('#newCategoryInput').val('');

    });


    // -----------------------------------------------------
    // SAVE CATEGORY
    // -----------------------------------------------------

    $('#saveCategoryBtn').on('click', function () {

        const name = $('#newCategoryInput')
            .val()
            .trim();

        if (!name) {

            alert('Category cannot be empty');

            return;
        }

        $.post(
            'category_crud.php',
            {
                action: 'add',
                category: name
            },
            function (res) {

                if (res.success) {

                    $('#videoCategory').append(
                        $('<option>', {
                            value: name,
                            text: name,
                            selected: true
                        })
                    );

                    $('#newCategoryContainer').hide();

                    $('#newCategoryInput').val('');

                } else {

                    alert(
                        res.message ||
                        'Failed to add category'
                    );
                }

            },
            'json'
        );

    });


    // -----------------------------------------------------
    // VIDEO UPLOAD
    // -----------------------------------------------------

    $('#videoUploadForm').on('submit', function (e) {

        e.preventDefault();

        const form = this;

        const formData = new FormData(form);

        const uploadButton =
            $(form).find('button[type="submit"]');

        uploadButton
            .prop('disabled', true)
            .html('Uploading...');

        $.ajax({
url: 'upload_video.php',

            type: 'POST',

            data: formData,

            contentType: false,

            processData: false,

            success: function (res) {

                alert(
                    'Video uploaded successfully!'
                );

                $('#uploadModal').modal('hide');

                form.reset();

                $('#videoPreview')
                    .attr('src', '');

                $('#videoPreviewContainer')
                    .hide();

                location.reload();

            },

            error: function (xhr) {

                console.error(xhr.responseText);

                alert(
                    xhr.responseText ||
                    'Upload failed. Try again.'
                );

            },

            complete: function () {

                uploadButton
                    .prop('disabled', false)
                    .html(
                        '<i class="bi bi-upload"></i> Upload'
                    );

            }

        });

    });

});

</script>