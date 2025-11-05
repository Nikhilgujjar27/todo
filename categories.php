<?php
// File: api/categories.php
// Location: C:\xampp\htdocs\ToDo\api\categories.php

error_reporting(E_ALL);
ini_set('display_errors', 0);

// Include database connection (go up one directory)
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized - Please login again']);
    exit();
}

$user_id = $_SESSION['user_id'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

try {
    // Add Category
    if ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $category_name = trim($_POST['category_name']);
        $color = isset($_POST['color']) ? $_POST['color'] : '#3498db';
        
        if (empty($category_name)) {
            echo json_encode(['success' => false, 'message' => 'Category name is required']);
            exit();
        }
        
        $stmt = $conn->prepare("INSERT INTO categories (user_id, category_name, color) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $category_name, $color);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Category added successfully', 'category_id' => $stmt->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to add category: ' . $stmt->error]);
        }
        $stmt->close();
    }

    // Delete Category
    elseif ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $category_id = intval($_POST['category_id']);
        
        $stmt = $conn->prepare("DELETE FROM categories WHERE category_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $category_id, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Category deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete category: ' . $stmt->error]);
        }
        $stmt->close();
    }

    else {
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

$conn->close();
?>