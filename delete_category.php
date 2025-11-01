<?php
require_once 'conn.php';

if (isset($_GET['id'])) {
  $id = (int) $_GET['id'];
  $conn->query("DELETE FROM categories WHERE id = $id");
}

header("Location: index.php");
exit;
