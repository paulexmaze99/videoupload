<?php
session_start();
require_once 'conn.php';
require_once 'dark_mode.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$errors = [];

// Fetch user info including dark_mode
$stmt = $conn->prepare("SELECT name, email, password, dark_mode FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Handle password change (normal form submit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    if (!password_verify($current, $user['password'])) {
        $errors[] = "Current password is incorrect.";
    } elseif ($new !== $confirm) {
        $errors[] = "New passwords do not match.";
    } elseif (strlen($new) < 6) {
        $errors[] = "Password must be at least 6 characters.";
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $stmt->bind_param("si", $hashed, $user_id);
        $stmt->execute();
        header("Location: index.php"); // Redirect after password change
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en" data-bs-theme="<?= $user['dark_mode'] ? 'dark' : 'light' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Video Gallery</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body id="body" class="<?= $user['dark_mode'] ? 'bg-dark text-light' : 'bg-light text-dark' ?>">

<div class="container py-5">
    <h2 class="mb-4">Settings</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <?php foreach ($errors as $e) echo "<p>$e</p>"; ?>
        </div>
    <?php endif; ?>

    <!-- Change Password -->
    <div class="card mb-4">
        <div class="card-header">Change Password</div>
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label>Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" name="change_password" class="btn btn-primary">Update Password</button>
            </form>
        </div>
    </div>

    <!-- Preferences -->
    <div class="card mb-4">
        <div class="card-header">Preferences</div>
        <div class="card-body">
            <div class="form-check mb-3">
                <input type="checkbox" id="dark_mode" class="form-check-input" <?= $user['dark_mode'] ? 'checked' : '' ?>>
                <label class="form-check-label" for="dark_mode">Enable Dark Mode</label>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// AJAX Dark Mode Toggle
document.getElementById('dark_mode').addEventListener('change', function() {
    let enabled = this.checked ? 1 : 0;

    fetch('toggle_dark_mode.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'dark_mode=' + enabled
    }).then(response => response.text())
      .then(data => {
          if (enabled) {
              document.body.classList.add('bg-dark', 'text-light');
              document.body.classList.remove('bg-light', 'text-dark');
              document.documentElement.setAttribute('data-bs-theme', 'dark');
          } else {
              document.body.classList.remove('bg-dark', 'text-light');
              document.body.classList.add('bg-light', 'text-dark');
              document.documentElement.setAttribute('data-bs-theme', 'light');
          }
      });
});
</script>
</body>
</html>
