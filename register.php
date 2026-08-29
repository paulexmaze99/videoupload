<?php
session_start();
require_once 'csrf.php';
require_once 'conn.php';
require_once 'dark_mode.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

csrf_verify();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm  = trim($_POST['confirm']);
    $photo    = null;

    if ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            $error = "Email already registered.";
        } else {
            // Handle uploaded photo
            if (!empty($_FILES['photo']['name'])) {
                $uploadDir = "uploads/";
                if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

                $ext = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $photo = uniqid('user_') . "." . strtolower($ext);
                move_uploaded_file($_FILES['photo']['tmp_name'], $uploadDir . $photo);
            }

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $insert = $conn->prepare("INSERT INTO users (name, email, password, photo) VALUES (?, ?, ?, ?)");
            $insert->bind_param('ssss', $name, $email, $hash, $photo);
            $insert->execute();

            // ✅ Redirect to login after registration
            header("Location: login.php?registered=1");
            exit();
        }
    }
}
?>
<!doctype html>
<html lang="en" data-bs-theme="<?= $dark_mode ? 'dark' : 'light' ?>">
<head>
  <meta charset="utf-8">
  <title>Register — Video Gallery</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>

<body class="<?= $dark_mode ? 'bg-dark text-light' : 'bg-light text-dark' ?> d-flex align-items-center justify-content-center" style="min-height:100vh;">
  <div class="position-absolute top-0 end-0 p-3">
    <div class="form-check form-switch">
      <input type="checkbox" id="dark_mode" class="form-check-input" <?= $dark_mode ? 'checked' : '' ?>>
      <label class="form-check-label" for="dark_mode">Dark Mode</label>
    </div>
  </div>

  <div class="card shadow-lg p-4 <?= $dark_mode ? 'bg-dark text-light' : '' ?>" style="width:400px;">
    <h4 class="text-center mb-3 text-primary">
      <i class="bi bi-person-plus-fill"></i> Create Account
    </h4>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
      <div class="mb-3">
        <label class="form-label">Full Name</label>
        <input type="text" name="name" class="form-control" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="confirm" class="form-control" required>
      </div>

      <div class="mb-3">
        <label class="form-label">Profile Photo</label>
        <input type="file" name="photo" accept="image/*" class="form-control">
      </div>

      <button type="submit" class="btn btn-primary w-100">
        <i class="bi bi-check-circle"></i> Register
      </button>

      <div class="text-center mt-3 text-muted">
        <small>Already have an account? <a href="login.php">Login</a></small>
      </div>
    </form>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <script>
  document.getElementById('dark_mode')?.addEventListener('change', function() {
      let enabled = this.checked ? 1 : 0;
      fetch('toggle_dark_mode.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
          body: 'dark_mode=' + enabled
      }).then(() => location.reload());
  });
  </script>
</body>
</html>
