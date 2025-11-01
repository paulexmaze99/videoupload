<?php
session_start();
require_once 'conn.php';
require_once 'dark_mode.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Fetch current user info safely
$stmt = $conn->prepare("SELECT name, email, photo FROM users WHERE id = ?");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc() ?: ['name' => '', 'email' => '', 'photo' => ''];
$stmt->close();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $photo = $user['photo'] ?? '';

    if (empty($name) || empty($email)) {
        $error = "Name and Email are required.";
    } else {
        // Handle uploaded photo
        if (!empty($_FILES['photo']['name'])) {
            $uploadDir = "uploads/";
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'gif'];

            if (in_array($ext, $allowed)) {
                $newPhoto = uniqid('user_') . "." . $ext;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $newPhoto)) {
                    // Delete old photo if exists
                    if ($photo && file_exists($uploadDir . $photo)) unlink($uploadDir . $photo);
                    $photo = $newPhoto;
                } else {
                    $error = "Failed to upload photo.";
                }
            } else {
                $error = "Invalid file type. Only JPG, PNG, GIF allowed.";
            }
        }

        // Update user info
        if (!$error) {
            $update = $conn->prepare("UPDATE users SET name=?, email=?, photo=? WHERE id=?");
            $update->bind_param('sssi', $name, $email, $photo, $user_id);
            $update->execute();
            $update->close();

            // Update session data
            $_SESSION['user_name'] = $name;
            $_SESSION['user_photo'] = $photo ? "uploads/$photo" : "https://via.placeholder.com/40";
            $success = "Profile updated successfully.";

            // Redirect to index.php after save
            header("Refresh: 1; url=index.php");
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Profile — Video Gallery</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
  <div class="container py-5" style="max-width:600px;">
    <div class="card shadow p-4">
      <h4 class="text-center mb-4 text-primary">
        <i class="bi bi-person-circle"></i> My Profile
      </h4>

      <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?><br>Redirecting to dashboard...</div>
      <?php elseif ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data">
        <div class="text-center mb-3">
          <img src="<?= $user['photo'] ? 'uploads/' . htmlspecialchars($user['photo']) : 'https://via.placeholder.com/100' ?>" 
               class="rounded-circle mb-2 shadow-sm" width="100" height="100" alt="Profile Photo" id="preview">
          <div class="mt-2">
            <label class="form-label">Change Profile Photo</label>
            <input type="file" name="photo" accept="image/*" class="form-control" onchange="previewImage(event)">
          </div>
        </div>

        <div class="mb-3">
          <label class="form-label">Full Name</label>
          <input type="text" name="name" class="form-control"
                 value="<?= htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <div class="mb-3">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
        </div>

        <button type="submit" class="btn btn-primary w-100">
          <i class="bi bi-save"></i> Save Changes
        </button>

        <div class="text-center mt-3">
          <a href="index.php" class="text-decoration-none">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
          </a>
        </div>
      </form>
    </div>
  </div>

  <script>
    // Live image preview before saving
    function previewImage(event) {
      const reader = new FileReader();
      reader.onload = function() {
        document.getElementById('preview').src = reader.result;
      };
      reader.readAsDataURL(event.target.files[0]);
    }
  </script>
</body>
</html>
