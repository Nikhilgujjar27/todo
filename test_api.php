<?php
// Test API file - Place in ToDo folder
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Task Manager Diagnostic Test</h2>";

// Test 1: Check if config file exists
echo "<h3>1. Config File Test:</h3>";
if (file_exists('config/db.php')) {
    echo "✅ config/db.php EXISTS<br>";
    require_once 'config/db.php';
    
    if (isset($conn) && $conn->ping()) {
        echo "✅ Database connection SUCCESSFUL<br>";
        echo "Database: " . DB_NAME . "<br>";
    } else {
        echo "❌ Database connection FAILED<br>";
    }
} else {
    echo "❌ config/db.php NOT FOUND<br>";
}

// Test 2: Check if api folder exists
echo "<h3>2. API Folder Test:</h3>";
if (file_exists('api/tasks.php')) {
    echo "✅ api/tasks.php EXISTS<br>";
} else {
    echo "❌ api/tasks.php NOT FOUND<br>";
}

if (file_exists('api/categories.php')) {
    echo "✅ api/categories.php EXISTS<br>";
} else {
    echo "❌ api/categories.php NOT FOUND<br>";
}

// Test 3: Check session
echo "<h3>3. Session Test:</h3>";
if (isset($_SESSION['user_id'])) {
    echo "✅ User is LOGGED IN<br>";
    echo "User ID: " . $_SESSION['user_id'] . "<br>";
    echo "Username: " . $_SESSION['username'] . "<br>";
} else {
    echo "❌ User is NOT LOGGED IN<br>";
    echo "Please login first at: <a href='login.php'>login.php</a><br>";
}

// Test 4: Check database tables
echo "<h3>4. Database Tables Test:</h3>";
if (isset($conn)) {
    $tables = ['users', 'tasks', 'categories'];
    foreach ($tables as $table) {
        $result = $conn->query("SHOW TABLES LIKE '$table'");
        if ($result->num_rows > 0) {
            echo "✅ Table '$table' EXISTS<br>";
            
            // Count records
            $count = $conn->query("SELECT COUNT(*) as cnt FROM $table")->fetch_assoc();
            echo "&nbsp;&nbsp;&nbsp;Records: " . $count['cnt'] . "<br>";
        } else {
            echo "❌ Table '$table' NOT FOUND<br>";
        }
    }
}

// Test 5: Test direct insert
echo "<h3>5. Direct Insert Test:</h3>";
if (isset($_SESSION['user_id']) && isset($conn)) {
    $user_id = $_SESSION['user_id'];
    $test_title = "Test Task - " . date('Y-m-d H:i:s');
    
    $stmt = $conn->prepare("INSERT INTO tasks (user_id, title, description, priority, status) VALUES (?, ?, 'Test description', 'Medium', 'pending')");
    $stmt->bind_param("is", $user_id, $test_title);
    
    if ($stmt->execute()) {
        echo "✅ Direct insert SUCCESSFUL<br>";
        echo "Test task created with ID: " . $stmt->insert_id . "<br>";
        
        // Delete test task
        $test_id = $stmt->insert_id;
        $conn->query("DELETE FROM tasks WHERE task_id = $test_id");
        echo "Test task deleted (cleanup)<br>";
    } else {
        echo "❌ Direct insert FAILED: " . $stmt->error . "<br>";
    }
    $stmt->close();
} else {
    echo "⚠️ Cannot test - Not logged in or no database connection<br>";
}

// Test 6: Check file permissions
echo "<h3>6. File Structure:</h3>";
echo "<pre>";
echo "Current directory: " . getcwd() . "\n";
echo "\nFiles in current directory:\n";
$files = scandir('.');
foreach ($files as $file) {
    if ($file != '.' && $file != '..') {
        echo is_dir($file) ? "[DIR]  " : "[FILE] ";
        echo "$file\n";
    }
}
echo "</pre>";

echo "<hr>";
echo "<h3>Next Steps:</h3>";
echo "<ol>";
echo "<li>If config/db.php is missing, create the config folder and db.php file</li>";
echo "<li>If api folder is missing, create it and add tasks.php and categories.php</li>";
echo "<li>If not logged in, go to <a href='login.php'>login.php</a></li>";
echo "<li>If tables are missing, import database.sql in phpMyAdmin</li>";
echo "<li>After fixing issues, test at <a href='dashboard.php'>dashboard.php</a></li>";
echo "</ol>";
?>