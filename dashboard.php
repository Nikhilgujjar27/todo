<?php
require_once 'config/db.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Fetch user's tasks
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

$query = "SELECT t.*, c.category_name, c.color 
          FROM tasks t 
          LEFT JOIN categories c ON t.category_id = c.category_id 
          WHERE t.user_id = ?";

$params = [$user_id];
$types = "i";

if ($filter == 'completed') {
    $query .= " AND t.status = 'completed'";
} elseif ($filter == 'pending') {
    $query .= " AND t.status = 'pending'";
}

if (!empty($search)) {
    $query .= " AND (t.title LIKE ? OR t.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "ss";
}

$query .= " ORDER BY t.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$tasks = $stmt->get_result();

// Fetch categories
$cat_stmt = $conn->prepare("SELECT * FROM categories WHERE user_id = ?");
$cat_stmt->bind_param("i", $user_id);
$cat_stmt->execute();
$categories = $cat_stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Task Manager</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <h1>Task Manager</h1>
            <div class="nav-right">
                <span>Welcome, <?php echo htmlspecialchars($username); ?>!</span>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="container">
        <div class="dashboard-header">
            <button class="btn btn-primary" onclick="openModal('addTaskModal')">+ Add New Task</button>
            <button class="btn btn-secondary" onclick="openModal('addCategoryModal')">+ Add Category</button>
        </div>
        
        <div class="filters">
            <div class="search-box">
                <input type="text" id="searchInput" placeholder="Search tasks..." value="<?php echo htmlspecialchars($search); ?>">
                <button onclick="searchTasks()">Search</button>
            </div>
            
            <div class="filter-buttons">
                <a href="?filter=all" class="filter-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">All</a>
                <a href="?filter=pending" class="filter-btn <?php echo $filter == 'pending' ? 'active' : ''; ?>">Pending</a>
                <a href="?filter=completed" class="filter-btn <?php echo $filter == 'completed' ? 'active' : ''; ?>">Completed</a>
            </div>
        </div>
        
        <div class="tasks-grid" id="tasksContainer">
            <?php if ($tasks->num_rows > 0): ?>
                <?php while ($task = $tasks->fetch_assoc()): ?>
                    <div class="task-card <?php echo $task['status']; ?>" data-task-id="<?php echo $task['task_id']; ?>">
                        <div class="task-header">
                            <h3><?php echo htmlspecialchars($task['title']); ?></h3>
                            <span class="priority priority-<?php echo strtolower($task['priority']); ?>">
                                <?php echo $task['priority']; ?>
                            </span>
                        </div>
                        
                        <?php if ($task['category_name']): ?>
                            <span class="category-badge" style="background-color: <?php echo $task['color']; ?>">
                                <?php echo htmlspecialchars($task['category_name']); ?>
                            </span>
                        <?php endif; ?>
                        
                        <p class="task-description"><?php echo htmlspecialchars($task['description']); ?></p>
                        
                        <?php if ($task['due_date']): ?>
                            <p class="due-date">Due: <?php echo date('M d, Y', strtotime($task['due_date'])); ?></p>
                        <?php endif; ?>
                        
                        <div class="task-actions">
                            <button onclick="toggleStatus(<?php echo $task['task_id']; ?>, '<?php echo $task['status']; ?>')" 
                                    class="btn-action">
                                <?php echo $task['status'] == 'pending' ? '✓ Complete' : '↺ Reopen'; ?>
                            </button>
                            <button onclick="editTask(<?php echo $task['task_id']; ?>)" class="btn-action">Edit</button>
                            <button onclick="deleteTask(<?php echo $task['task_id']; ?>)" class="btn-action btn-danger">Delete</button>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p class="no-tasks">No tasks found. Create your first task!</p>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Add Task Modal -->
    <div id="addTaskModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addTaskModal')">&times;</span>
            <h2>Add New Task</h2>
            <form id="addTaskForm">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" name="title" required>
                </div>
                
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" rows="4"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label>Priority</label>
                        <select name="priority">
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category_id">
                            <option value="">No Category</option>
                            <?php 
                            $categories->data_seek(0);
                            while ($cat = $categories->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $cat['category_id']; ?>">
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Due Date</label>
                    <input type="date" name="due_date">
                </div>
                
                <button type="submit" class="btn btn-primary">Add Task</button>
            </form>
        </div>
    </div>
    
    <!-- Add Category Modal -->
    <div id="addCategoryModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('addCategoryModal')">&times;</span>
            <h2>Add New Category</h2>
            <form id="addCategoryForm">
                <div class="form-group">
                    <label>Category Name</label>
                    <input type="text" name="category_name" required>
                </div>
                
                <div class="form-group">
                    <label>Color</label>
                    <input type="color" name="color" value="#3498db">
                </div>
                
                <button type="submit" class="btn btn-primary">Add Category</button>
            </form>
        </div>
    </div>
    
    <script src="js/script.js"></script>
</body>
</html>