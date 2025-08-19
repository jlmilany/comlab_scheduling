<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAuth();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_teacher'])) {
        $teacher_name = trim($_POST['teacher_name']);
        $email = trim($_POST['email']);
        $department = trim($_POST['department']);
        
        $stmt = $pdo->prepare("INSERT INTO teachers (teacher_name, email, department) VALUES (?, ?, ?)");
        $stmt->execute([$teacher_name, $email, $department]);
        
        header("Location: teachers.php?success=Teacher+added+successfully");
        exit();
    } elseif (isset($_POST['update_teacher'])) {
        $teacher_id = (int)$_POST['teacher_id'];
        $teacher_name = trim($_POST['teacher_name']);
        $email = trim($_POST['email']);
        $department = trim($_POST['department']);
        
        $stmt = $pdo->prepare("UPDATE teachers SET teacher_name = ?, email = ?, department = ? WHERE teacher_id = ?");
        $stmt->execute([$teacher_name, $email, $department, $teacher_id]);
        
        header("Location: teachers.php?success=Teacher+updated+successfully");
        exit();
    } elseif (isset($_POST['delete_teacher'])) {
        $teacher_id = (int)$_POST['teacher_id'];
        $stmt = $pdo->prepare("DELETE FROM teachers WHERE teacher_id = ?");
        $stmt->execute([$teacher_id]);
        header("Location: teachers.php?success=Teacher+deleted+successfully");
        exit();
    }
}

$teachers = $pdo->query("SELECT * FROM teachers ORDER BY teacher_name")->fetchAll();
$title = "Manage Teachers";
include '../includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --primary-dark: #3a56d4;
            --danger: #f72525ff;
            --success: #4cc9f0;
            --light-gray: #f8f9fa;
            --border-radius: 8px;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        h1 {
            color: var(--primary);
            margin: 0;
        }

        .btn {
            display: inline-block;
            padding: 10px 20px;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: var(--border-radius);
            cursor: pointer;
            font-size: 16px;
            transition: var(--transition);
            text-decoration: none;
        }

        .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-secondary {
            background-color: #6c757d;
        }

        .btn-secondary:hover {
            background-color: #5a6268;
        }

        .btn-danger {
            background-color: var(--danger);
        }

        .btn-danger:hover {
            background-color: #e3176a;
        }

        .btn-sm {
            padding: 5px 10px;
            font-size: 14px;
        }

        .table-container {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: var(--primary);
            color: white;
            text-align: left;
            padding: 15px;
        }

        td {
            padding: 12px 15px;
            border-bottom: 1px solid #ddd;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover {
            background-color: var(--light-gray);
        }

        .actions {
            display: flex;
            gap: 5px;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: var(--border-radius);
            color: white;
        }

        .alert-success {
            background-color: #38b000;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
            transition: var(--transition);
        }

        .modal-content {
            background-color: white;
            margin: 5% auto;
            max-width: 500px;
            border-radius: var(--border-radius);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
            animation: modalFadeIn 0.3s;
            overflow: hidden;
        }

        @keyframes modalFadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .modal-header {
            padding: 20px;
            background-color: var(--primary);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-title {
            margin: 0;
            font-size: 20px;
        }

        .close {
            color: white;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
        }

        .close:hover {
            color: #ddd;
        }

        .modal-body {
            padding: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
        }

        .form-group input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.2);
        }

        .modal-footer {
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background-color: var(--light-gray);
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }

        @media (max-width: 768px) {
            .modal-content {
                width: 90%;
                margin: 20% auto;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-chalkboard-teacher"></i> Manage Teachers</h1>
            <button id="add-teacher-btn" class="btn">
                <i class="fas fa-plus"></i> Add New Teacher
            </button>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i> <?= htmlspecialchars(str_replace('+', ' ', $_GET['success'])) ?>
            </div>
        <?php endif; ?>
        
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Teacher Name</th>
                        <th>Email</th>
                        <th>Department</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td><?= htmlspecialchars($teacher['teacher_name']) ?></td>
                        <td><?= htmlspecialchars($teacher['email']) ?></td>
                        <td><?= htmlspecialchars($teacher['department']) ?></td>
                        <td class="actions">
                            <button class="btn btn-sm edit-btn" 
                                    data-id="<?= $teacher['teacher_id'] ?>"
                                    data-name="<?= htmlspecialchars($teacher['teacher_name']) ?>"
                                    data-email="<?= htmlspecialchars($teacher['email']) ?>"
                                    data-department="<?= htmlspecialchars($teacher['department']) ?>">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Teacher Modal -->
    <div id="teacherModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modal-title">Add New Teacher</h2>
                <span class="close">&times;</span>
            </div>
            <form method="POST" id="teacher-form">
                <div class="modal-body">
                    <input type="hidden" name="teacher_id" id="teacher_id">
                    
                    <div class="form-group">
                        <label for="teacher_name">Name</label>
                        <input type="text" id="teacher_name" name="teacher_name" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>
                    
                    <div class="form-group">
                        <label for="department">Department</label>
                        <input type="text" id="department" name="department">
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="form-actions">
                        <button type="button" id="cancel-btn" class="btn btn-secondary">
                            Cancel
                        </button>
                        <button type="submit" name="delete_teacher" id="delete-btn" class="btn btn-danger" style="display: none;">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                        <button type="submit" name="add_teacher" id="submit-btn" class="btn">
                            <i class="fas fa-plus"></i> Add Teacher
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functionality
        const modal = document.getElementById("teacherModal");
        const closeModal = document.getElementsByClassName("close")[0];
        const cancelBtn = document.getElementById("cancel-btn");

        // Edit button handlers
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const teacherId = this.dataset.id;
                const teacherName = this.dataset.name;
                const email = this.dataset.email;
                const department = this.dataset.department;
                
                document.getElementById('modal-title').textContent = 'Edit Teacher';
                document.getElementById('teacher_id').value = teacherId;
                document.getElementById('teacher_name').value = teacherName;
                document.getElementById('email').value = email;
                document.getElementById('department').value = department;
                
                document.getElementById('submit-btn').name = 'update_teacher';
                document.getElementById('submit-btn').innerHTML = '<i class="fas fa-save"></i> Save Changes';
                document.getElementById('delete-btn').style.display = 'inline-block';
                
                modal.style.display = "block";
            });
        });

        // Add teacher button
        document.getElementById('add-teacher-btn').addEventListener('click', function() {
            resetModal();
            modal.style.display = "block";
        });

        // Close modal handlers
        closeModal.onclick = function() {
            modal.style.display = "none";
        }

        cancelBtn.onclick = function() {
            modal.style.display = "none";
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                modal.style.display = "none";
            }
        }

        // Reset modal to add state
        function resetModal() {
            document.getElementById('modal-title').textContent = 'Add New Teacher';
            document.getElementById('teacher-form').reset();
            document.getElementById('teacher_id').value = '';
            
            document.getElementById('submit-btn').name = 'add_teacher';
            document.getElementById('submit-btn').innerHTML = '<i class="fas fa-plus"></i> Add Teacher';
            document.getElementById('delete-btn').style.display = 'none';
        }
    </script>
</body>
</html>
