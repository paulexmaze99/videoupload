<?php
require 'conn.php';
session_start();
if(!isset($_SESSION['user_id'])) exit('Unauthorized');

$name = trim($_POST['name'] ?? '');
if($name === '') exit('No category name given');

$stmt = $conn->prepare("INSERT INTO categories (name) VALUES (?) ON DUPLICATE KEY UPDATE name=name");
$stmt->bind_param("s", $name);
if($stmt->execute()){
    echo "Category added successfully!";
}else{
    echo "Error adding category.";
}
