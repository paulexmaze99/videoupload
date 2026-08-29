<?php
require_once 'conn.php';
require_once 'csrf.php';

csrf_verify();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $category = trim($_POST['category'] ?? '');
  if ($category !== '') {
    $stmt = $conn->prepare("INSERT INTO categories (category) VALUES (?)");
    $stmt->bind_param("s", $category);
    $stmt->execute();
  }
}

header("Location: index.php");
exit;
