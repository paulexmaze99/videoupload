<?php
require_once 'conn.php';
header('Content-Type: application/json');

$action = $_REQUEST['action'] ?? '';

switch($action) {
  case 'add':
    $name = trim($_POST['category'] ?? '');
    if($name === '') { echo json_encode(['success'=>false,'message'=>'No category name given']); exit; }
    $stmt = $conn->prepare("INSERT INTO categories (category) VALUES (?)");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    echo json_encode(['success'=>true, 'message'=>'Category added successfully']);
    break;

  case 'edit':
    $id = $_POST['id'] ?? 0;
    $name = trim($_POST['category'] ?? '');
    $stmt = $conn->prepare("UPDATE categories SET category=? WHERE id=?");
    $stmt->bind_param("si", $name, $id);
    $stmt->execute();
    echo json_encode(['success'=>true, 'message'=>'Category updated successfully']);
    break;

  case 'delete':
    $id = $_POST['id'] ?? 0;
    $stmt = $conn->prepare("DELETE FROM categories WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    echo json_encode(['success'=>true, 'message'=>'Category deleted successfully']);
    break;

  case 'list':
    $result = $conn->query("SELECT * FROM categories ORDER BY id DESC");
    $categories = $result->fetch_all(MYSQLI_ASSOC);
    echo json_encode(['success'=>true, 'categories'=>$categories]);
    break;

  default:
    echo json_encode(['success'=>false, 'message'=>'Invalid action']);
}
?>