<?php
// header.php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/conn.php';
require_once __DIR__ . '/dark_mode.php'; // apply dark mode immediately

$user_id = $_SESSION['user_id'] ?? 0;
$user_name  = $_SESSION['user_name'] ?? 'Guest';
$user_photo = $_SESSION['user_photo'] ?? '';

// Determine proper image URL
if (empty($user_photo)) {
    $photoUrl = 'https://via.placeholder.com/40';
} elseif (filter_var($user_photo, FILTER_VALIDATE_URL)) {
    $photoUrl = $user_photo;
} else {
    $photoPath = __DIR__ . "/uploads/" . basename($user_photo);
    $photoUrl = file_exists($photoPath) ? "uploads/" . basename($user_photo) : "https://via.placeholder.com/40";
}
?>

<!-- Topbar -->
<div class="topbar mb-4 d-flex justify-content-between align-items-center">
    <h3 class="text-primary mb-0"><i class="bi bi-camera-reels-fill"></i> Video Gallery</h3>

    <div class="d-flex align-items-center gap-3">
        <!-- Dark Mode Toggle -->
        <div class="form-check m-0">
            <input type="checkbox" id="dark_mode" class="form-check-input" <?= $dark_mode ? 'checked' : '' ?>>
            <label class="form-check-label" for="dark_mode">Dark Mode</label>
        </div>

        <!-- User Dropdown -->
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
</div>

<script>
document.getElementById('dark_mode')?.addEventListener('change', function() {
    let enabled = this.checked ? 1 : 0;

    fetch('toggle_dark_mode.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'dark_mode=' + enabled
    }).then(() => {
        if (enabled) {
            document.documentElement.setAttribute('data-bs-theme', 'dark');
            document.body.classList.add('bg-dark','text-light');
            document.body.classList.remove('bg-light','text-dark');
        } else {
            document.documentElement.setAttribute('data-bs-theme', 'light');
            document.body.classList.add('bg-light','text-dark');
            document.body.classList.remove('bg-dark','text-light');
        }
    });
});
</script>
