
<?php

require 'conn.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    exit('Unauthorized');
}

$name = trim($_POST['name'] ?? '');

if ($name === '') {
    exit('No category name given');
}

$stmt = $conn->prepare("
    INSERT INTO categories (category)
    VALUES (?)
    ON DUPLICATE KEY UPDATE category = category
");

if (!$stmt) {
    exit('Database error: ' . $conn->error);
}

$stmt->bind_param("s", $name);

if ($stmt->execute()) {
    echo "Category added successfully!";
} else {
    echo "Error adding category: " . $stmt->error;
}

$stmt->close();
$conn->close();
