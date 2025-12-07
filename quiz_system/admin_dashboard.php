<?php
session_start();
require_once 'classes/Auth.php';
require_once 'classes/Admin.php';
require_once 'classes/Database.php';

Auth::requireUserType(['admin']);
$user = Auth::getCurrentUser();
$db = Database::getInstance()->getConnection();

// Handle delete action
if (isset($_GET['delete_user'])) {
    $userId = $_GET['delete_user'];
    $success = $user->deleteUser($userId) ? "User deleted!" : "Failed to delete user!";
}

// Get statistics
$stats = [
    'users' => $db->query("SELECT COUNT(*) FROM users")->fetch_row()[0],
    'teachers' => $db->query("SELECT COUNT(*) FROM users WHERE user_type='teacher'")->fetch_row()[0],
    'students' => $db->query("SELECT COUNT(*) FROM users WHERE user_type='student'")->fetch_row()[0],
    'quizzes' => $db->query("SELECT COUNT(*) FROM quizzes")->fetch_row()[0],
    'attempts' => $db->query("SELECT COUNT(*) FROM quiz_attempts")->fetch_row()[0],
    'avg_score' => $db->query("SELECT AVG(score) FROM quiz_attempts")->fetch_row()[0]
];

$users = $user->getAllUsers();
$recentAttempts = $db->query("SELECT qa.*, q.title, u.full_name FROM quiz_attempts qa JOIN quizzes q ON qa.quiz_id=q.id JOIN users u ON qa.student_id=u.id ORDER BY qa.completed_at DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .quick-actions {display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0;}
        .stat-grid {display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 15px; margin: 20px 0;}
        .stat-card {background: white; border-radius: 8px; padding: 15px; text-align: center; box-shadow: 0 2px 5px rgba(0,0,0,0.1);}
        .stat-number {font-size: 24px; font-weight: bold; color: #0056b3;}
        .tab-container {margin-top: 20px;}
        .tabs {display: flex; gap: 10px; margin-bottom: 20px; border-bottom: 2px solid #ddd;}
        .tab {padding: 10px 20px; cursor: pointer; border-radius: 5px 5px 0 0;}
        .tab.active {background: #0056b3; color: white;}
        .tab-content {display: none; padding: 20px; background: white; border-radius: 0 8px 8px 8px;}
        .tab-content.active {display: block;}
        .user-type {display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 12px; margin-left: 5px;}
        .admin {background: #dc3545; color: white;}
        .teacher {background: #007bff; color: white;}
        .student {background: #28a745; color: white;}
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Admin Dashboard</h1>
            <div>
                <span>Welcome, <?php echo htmlspecialchars($user->getFullName()); ?></span>
                <a href="index.php" class="btn">Home</a>
                <a href="logout.php" class="btn">Logout</a>
            </div>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert" style="background: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin: 10px 0;">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <div class="stat-grid">
            <?php foreach(['users' => 'Total Users', 'teachers' => 'Teachers', 'students' => 'Students', 'quizzes' => 'Quizzes', 'attempts' => 'Attempts', 'avg_score' => 'Avg Score'] as $key => $label): ?>
                <div class="stat-card">
                    <div class="stat-number">
                        <?php echo $key === 'avg_score' ? number_format($stats[$key], 1) . '%' : $stats[$key]; ?>
                    </div>
                    <div><?php echo $label; ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="quick-actions">
            <div class="stat-card" onclick="openModal('add-user')" style="cursor: pointer;">
                <h4>👤 Add User</h4>
                <p>Create new account</p>
            </div>
            <div class="stat-card" onclick="openModal('add-quiz')" style="cursor: pointer;">
                <h4>📝 Create Quiz</h4>
                <p>Add new quiz</p>
            </div>
            <div class="stat-card" onclick="location.href='system_logs.php'">
                <h4>📊 System Logs</h4>
                <p>View activity</p>
            </div>
        </div>

        <div class="tab-container">
            <div class="tabs">
                <div class="tab active" onclick="switchTab('users')">Users</div>
                <div class="tab" onclick="switchTab('quizzes')">Quizzes</div>
                <div class="tab" onclick="switchTab('activity')">Activity</div>
            </div>

            <!-- Users Tab -->
            <div id="users" class="tab-content active">
                <input type="text" placeholder="Search users..." onkeyup="searchTable(this, 'usersTable')" style="width:100%; padding:10px; margin-bottom:15px;">
                <table class="table" id="usersTable">
                    <thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php while ($row = $users->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $row['id']; ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($row['full_name']); ?></strong><br>
                                <small><?php echo htmlspecialchars($row['email']); ?></small>
                            </td>
                            <td>
                                <span class="user-type <?php echo $row['user_type']; ?>">
                                    <?php echo ucfirst($row['user_type']); ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn btn-sm" onclick="editUser(<?php echo $row['id']; ?>)">Edit</button>
                                <?php if($row['id'] != $user->getId()): ?>
                                    <a href="?delete_user=<?php echo $row['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete user?');">Delete</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Quizzes Tab -->
            <div id="quizzes" class="tab-content">
                <?php $quizzes = $db->query("SELECT q.*, u.full_name FROM quizzes q JOIN users u ON q.teacher_id=u.id ORDER BY q.created_at DESC"); ?>
                <table class="table">
                    <thead><tr><th>ID</th><th>Title</th><th>Teacher</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                        <?php while($quiz = $quizzes->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $quiz['id']; ?></td>
                            <td><?php echo htmlspecialchars($quiz['title']); ?></td>
                            <td><?php echo htmlspecialchars($quiz['full_name']); ?></td>
                            <td><?php echo $quiz['is_published'] ? 'Published' : 'Draft'; ?></td>
                            <td>
                                <a href="view_results.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm">Results</a>
                                <a href="edit_quiz.php?quiz_id=<?php echo $quiz['id']; ?>" class="btn btn-sm">Edit</a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Activity Tab -->
            <div id="activity" class="tab-content">
                <?php while($act = $recentAttempts->fetch_assoc()): ?>
                <div style="border-bottom:1px solid #ddd; padding:10px 0;">
                    <strong><?php echo htmlspecialchars($act['full_name']); ?></strong> completed 
                    <strong><?php echo htmlspecialchars($act['title']); ?></strong>
                    <span style="float:right"><?php echo number_format($act['score'],1); ?>%</span><br>
                    <small><?php echo date('M d, Y h:i A', strtotime($act['completed_at'])); ?></small>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </div>

    <!-- Add User Modal -->
    <div id="add-user" class="modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); justify-content:center; align-items:center;">
        <div style="background:white; padding:20px; border-radius:8px; width:400px;">
            <div style="display:flex; justify-content:space-between; margin-bottom:15px;">
                <h3>Add User</h3>
                <button onclick="closeModal('add-user')">×</button>
            </div>
            <form method="POST" action="add_user.php">
                <input type="text" name="full_name" placeholder="Full Name" required style="width:100%; margin:5px 0; padding:8px;">
                <input type="email" name="email" placeholder="Email" required style="width:100%; margin:5px 0; padding:8px;">
                <input type="text" name="username" placeholder="Username" required style="width:100%; margin:5px 0; padding:8px;">
                <input type="password" name="password" placeholder="Password" required style="width:100%; margin:5px 0; padding:8px;">
                <select name="user_type" style="width:100%; margin:5px 0; padding:8px;">
                    <option value="student">Student</option>
                    <option value="teacher">Teacher</option>
                    <option value="admin">Admin</option>
                </select>
                <button type="submit" style="width:100%; padding:10px; background:#007bff; color:white; border:none; border-radius:5px; margin-top:10px;">Create</button>
            </form>
        </div>
    </div>

    <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            event.target.classList.add('active');
            document.getElementById(tab).classList.add('active');
        }
        
        function openModal(id) {
            document.getElementById(id).style.display = 'flex';
        }
        
        function closeModal(id) {
            document.getElementById(id).style.display = 'none';
        }
        
        function searchTable(input, tableId) {
            const filter = input.value.toLowerCase();
            const rows = document.querySelectorAll(`#${tableId} tbody tr`);
            rows.forEach(row => {
                row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
            });
        }
        
        function editUser(id) {
            alert('Edit user ' + id + ' - Implement AJAX');
        }
    </script>
</body>
</html>