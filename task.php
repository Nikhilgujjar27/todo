<?php
// File: api/tasks.php
// Location: C:\xampp\htdocs\ToDo\api\tasks.php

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
    // Add Task
    if ($action == 'add' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $title = trim($_POST['title']);
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        $priority = isset($_POST['priority']) ? $_POST['priority'] : 'Medium';
        $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
        
        // Validate required fields
        if (empty($title)) {
            echo json_encode(['success' => false, 'message' => 'Title is required']);
            exit();
        }
        
        // Insert task
        if ($category_id === null) {
            $stmt = $conn->prepare("INSERT INTO tasks (user_id, title, description, priority, due_date, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("issss", $user_id, $title, $description, $priority, $due_date);
        } else {
            $stmt = $conn->prepare("INSERT INTO tasks (user_id, title, description, priority, category_id, due_date, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
            $stmt->bind_param("isssiss", $user_id, $title, $description, $priority, $category_id, $due_date);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Task added successfully', 'task_id' => $stmt->insert_id]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
        }
        $stmt->close();
    }

    // Toggle Task Status
    elseif ($action == 'toggle_status' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $task_id = intval($_POST['task_id']);
        $new_status = $_POST['status'] == 'pending' ? 'completed' : 'pending';
        
        $stmt = $conn->prepare("UPDATE tasks SET status = ? WHERE task_id = ? AND user_id = ?");
        $stmt->bind_param("sii", $new_status, $task_id, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Status updated successfully', 'new_status' => $new_status]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update status: ' . $stmt->error]);
        }
        $stmt->close();
    }

    // Delete Task
    elseif ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $task_id = intval($_POST['task_id']);
        
        $stmt = $conn->prepare("DELETE FROM tasks WHERE task_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $task_id, $user_id);
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Task deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to delete task: ' . $stmt->error]);
        }
        $stmt->close();
    }

    // Get Task Details
    elseif ($action == 'get' && $_SERVER['REQUEST_METHOD'] == 'GET') {
        $task_id = intval($_GET['task_id']);
        
        $stmt = $conn->prepare("SELECT * FROM tasks WHERE task_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $task_id, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $task = $result->fetch_assoc();
            echo json_encode(['success' => true, 'task' => $task]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Task not found']);
        }
        $stmt->close();
    }

    // Update Task
    elseif ($action == 'update' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $task_id = intval($_POST['task_id']);
        $title = trim($_POST['title']);
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        $priority = isset($_POST['priority']) ? $_POST['priority'] : 'Medium';
        $category_id = !empty($_POST['category_id']) ? intval($_POST['category_id']) : null;
        $due_date = !empty($_POST['due_date']) ? $_POST['due_date'] : null;
        
        if (empty($title)) {
            echo json_encode(['success' => false, 'message' => 'Title is required']);
            exit();
        }
        
        if ($category_id === null) {
            $stmt = $conn->prepare("UPDATE tasks SET title = ?, description = ?, priority = ?, category_id = NULL, due_date = ? WHERE task_id = ? AND user_id = ?");
            $stmt->bind_param("sssii", $title, $description, $priority, $due_date, $task_id, $user_id);
        } else {
            $stmt = $conn->prepare("UPDATE tasks SET title = ?, description = ?, priority = ?, category_id = ?, due_date = ? WHERE task_id = ? AND user_id = ?");
            $stmt->bind_param("sssissii", $title, $description, $priority, $category_id, $due_date, $task_id, $user_id);
        }
        
        if ($stmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Task updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update task: ' . $stmt->error]);
        }
        $stmt->close();
    }

    else {
        echo json_encode(['success' => false, 'message' => 'Invalid action: ' . $action]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}

$conn->close();
?>