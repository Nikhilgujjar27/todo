// Modal Functions
function openModal(modalId) {
    document.getElementById(modalId).style.display = 'block';
}

function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
    // Reset form if it exists
    const form = document.querySelector(`#${modalId} form`);
    if (form) {
        form.reset();
    }
}

// Close modal when clicking outside
window.onclick = function(event) {
    if (event.target.classList.contains('modal')) {
        event.target.style.display = 'none';
    }
}

// Add Task Form Submission
const addTaskForm = document.getElementById('addTaskForm');
if (addTaskForm) {
    addTaskForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        // Debug: Log form data
        console.log('Submitting task...');
        for (let pair of formData.entries()) {
            console.log(pair[0] + ': ' + pair[1]);
        }
        
        fetch('api/tasks.php?action=add', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            console.log('Response status:', response.status);
            return response.text();
        })
        .then(text => {
            console.log('Raw response:', text);
            try {
                const data = JSON.parse(text);
                if (data.success) {
                    alert(data.message);
                    closeModal('addTaskModal');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (e) {
                console.error('JSON parse error:', e);
                alert('Server error. Check console for details. Response: ' + text);
            }
        })
        .catch(error => {
            console.error('Fetch error:', error);
            alert('Network error: ' + error.message);
        });
    });
}

// Add Category Form Submission
const addCategoryForm = document.getElementById('addCategoryForm');
if (addCategoryForm) {
    addCategoryForm.addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        fetch('api/categories.php?action=add', {
            method: 'POST',
            body: formData
        })
        .then(response => response.text())
        .then(text => {
            console.log('Category response:', text);
            try {
                const data = JSON.parse(text);
                if (data.success) {
                    alert(data.message);
                    closeModal('addCategoryModal');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            } catch (e) {
                console.error('JSON parse error:', e);
                alert('Server error. Response: ' + text);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred: ' + error.message);
        });
    });
}

// Toggle Task Status
function toggleStatus(taskId, currentStatus) {
    if (!confirm('Are you sure you want to change the status?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('task_id', taskId);
    formData.append('status', currentStatus);
    
    fetch('api/tasks.php?action=toggle_status', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating the status');
    });
}

// Delete Task
function deleteTask(taskId) {
    if (!confirm('Are you sure you want to delete this task?')) {
        return;
    }
    
    const formData = new FormData();
    formData.append('task_id', taskId);
    
    fetch('api/tasks.php?action=delete', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Remove the task card from DOM
            const taskCard = document.querySelector(`[data-task-id="${taskId}"]`);
            if (taskCard) {
                taskCard.remove();
            }
            alert(data.message);
            
            // Reload if no tasks left
            const tasksContainer = document.getElementById('tasksContainer');
            if (tasksContainer && tasksContainer.children.length === 0) {
                location.reload();
            }
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while deleting the task');
    });
}

// Edit Task
function editTask(taskId) {
    fetch(`api/tasks.php?action=get&task_id=${taskId}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const task = data.task;
            
            // Create edit modal
            const modal = document.createElement('div');
            modal.id = 'editTaskModal';
            modal.className = 'modal';
            modal.style.display = 'block';
            
            modal.innerHTML = `
                <div class="modal-content">
                    <span class="close" onclick="document.getElementById('editTaskModal').remove()">&times;</span>
                    <h2>Edit Task</h2>
                    <form id="editTaskForm">
                        <input type="hidden" name="task_id" value="${task.task_id}">
                        
                        <div class="form-group">
                            <label>Title</label>
                            <input type="text" name="title" value="${escapeHtml(task.title)}" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" rows="4">${escapeHtml(task.description || '')}</textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label>Priority</label>
                                <select name="priority">
                                    <option value="Low" ${task.priority === 'Low' ? 'selected' : ''}>Low</option>
                                    <option value="Medium" ${task.priority === 'Medium' ? 'selected' : ''}>Medium</option>
                                    <option value="High" ${task.priority === 'High' ? 'selected' : ''}>High</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>Category</label>
                                <select name="category_id">
                                    <option value="">No Category</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label>Due Date</label>
                            <input type="date" name="due_date" value="${task.due_date || ''}">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Update Task</button>
                    </form>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Handle form submission
            document.getElementById('editTaskForm').addEventListener('submit', function(e) {
                e.preventDefault();
                
                const formData = new FormData(this);
                
                fetch('api/tasks.php?action=update', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert(data.message);
                        modal.remove();
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('An error occurred while updating the task');
                });
            });
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while loading the task');
    });
}

// Helper function to escape HTML
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// Search Tasks
function searchTasks() {
    const searchValue = document.getElementById('searchInput').value;
    window.location.href = `dashboard.php?search=${encodeURIComponent(searchValue)}`;
}

// Search on Enter key
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            searchTasks();
        }
    });
}

// Form validation for registration
const registerForm = document.getElementById('registerForm');
if (registerForm) {
    registerForm.addEventListener('submit', function(e) {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (password !== confirmPassword) {
            e.preventDefault();
            alert('Passwords do not match!');
            return false;
        }
        
        if (password.length < 6) {
            e.preventDefault();
            alert('Password must be at least 6 characters long!');
            return false;
        }
    });
}

// Log when script loads
console.log('Task Manager JavaScript loaded successfully');