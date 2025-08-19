<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAuth();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_schedule'])) {
        // Add new schedule
        $day_of_week = $_POST['day_of_week'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $section = trim($_POST['section']);
        $teacher_id = (int)$_POST['teacher_id'];
        $lab_id = (int)$_POST['lab_id'];
        $valid_from = $_POST['valid_from'];
        $valid_until = $_POST['valid_until'];
        
        $stmt = $pdo->prepare("
            INSERT INTO class_schedules 
            (day_of_week, start_time, end_time, section, teacher_id, lab_id, valid_from, valid_until)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $day_of_week, $start_time, $end_time, $section, 
            $teacher_id, $lab_id, $valid_from, $valid_until
        ]);
        
        header("Location: schedules.php?success=Schedule+added+successfully");
        exit();
    } elseif (isset($_POST['update_schedule'])) {
        // Update existing schedule
        $id = (int)$_POST['id'];
        $day_of_week = $_POST['day_of_week'];
        $start_time = $_POST['start_time'];
        $end_time = $_POST['end_time'];
        $section = trim($_POST['section']);
        $teacher_id = (int)$_POST['teacher_id'];
        $lab_id = (int)$_POST['lab_id'];
        $valid_from = $_POST['valid_from'];
        $valid_until = $_POST['valid_until'];
        
        $stmt = $pdo->prepare("
            UPDATE class_schedules SET 
            day_of_week = ?, start_time = ?, end_time = ?, section = ?, 
            teacher_id = ?, lab_id = ?, valid_from = ?, valid_until = ?
            WHERE id = ?
        ");
        $stmt->execute([
            $day_of_week, $start_time, $end_time, $section, 
            $teacher_id, $lab_id, $valid_from, $valid_until, $id
        ]);
        
        header("Location: schedules.php?success=Schedule+updated+successfully");
        exit();
    } elseif (isset($_POST['delete_schedule'])) {
        // Delete schedule
        $id = (int)$_POST['id'];
        
        $stmt = $pdo->prepare("DELETE FROM class_schedules WHERE id = ?");
        $stmt->execute([$id]);
        
        header("Location: schedules.php?success=Schedule+deleted+successfully");
        exit();
    }
}

// Get all schedules with teacher and lab info
$schedules = $pdo->query("
    SELECT cs.*, t.teacher_name, l.lab_name 
    FROM class_schedules cs
    JOIN teachers t ON cs.teacher_id = t.teacher_id
    JOIN labs l ON cs.lab_id = l.lab_id
    ORDER BY day_of_week, start_time
")->fetchAll();

// Get teachers and labs for dropdowns
$teachers = $pdo->query("SELECT * FROM teachers ORDER BY teacher_name")->fetchAll();
$labs = $pdo->query("SELECT * FROM labs ORDER BY lab_name")->fetchAll();

$title = "Manage Class Schedules";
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
            --danger: #f7252cff;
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
            max-width: 1400px; /* Increased max-width for wider table */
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
            overflow-x: auto; /* Make table data scrollable horizontally */
            margin-bottom: 30px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px; /* Ensure table doesn't shrink too much on smaller screens */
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
            white-space: nowrap; /* Prevent text wrapping in cells */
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
            max-width: 600px; /* Slightly wider for schedules */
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

        .form-group input[type="text"],
        .form-group input[type="time"],
        .form-group input[type="date"],
        .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
            box-sizing: border-box; /* Include padding in width */
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.2);
        }

        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-row .form-group {
            flex: 1;
            margin-bottom: 0; /* Remove bottom margin from individual groups in a row */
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
            width: 100%; /* Ensure buttons align right */
        }

        @media (max-width: 768px) {
            .modal-content {
                width: 90%;
                margin: 20% auto;
            }
            .form-row {
                flex-direction: column;
                gap: 0;
            }
            .form-row .form-group {
                margin-bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-calendar-alt"></i> Manage Class Schedules</h1>
            <button id="add-schedule-btn" class="btn">
                <i class="fas fa-plus"></i> Add New Schedule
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
                        <th>Day</th>
                        <th>Time</th>
                        <th>Section</th>
                        <th>Teacher</th>
                        <th>Lab</th>
                        <th>Valid From</th>
                        <th>Valid Until</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($schedules as $schedule): ?>
                    <tr>
                        <td><?= htmlspecialchars($schedule['day_of_week']) ?></td>
                        <td>
                            <?= date('h:i A', strtotime($schedule['start_time'])) ?> - 
                            <?= date('h:i A', strtotime($schedule['end_time'])) ?>
                        </td>
                        <td><?= htmlspecialchars($schedule['section']) ?></td>
                        <td><?= htmlspecialchars($schedule['teacher_name']) ?></td>
                        <td><?= htmlspecialchars($schedule['lab_name']) ?></td>
                        <td><?= $schedule['valid_from'] ? htmlspecialchars($schedule['valid_from']) : 'N/A' ?></td>
                        <td><?= $schedule['valid_until'] ? htmlspecialchars($schedule['valid_until']) : 'N/A' ?></td>
                        <td class="actions">
                            <button class="btn btn-sm edit-btn" 
                                    data-id="<?= $schedule['id'] ?>"
                                    data-day="<?= htmlspecialchars($schedule['day_of_week']) ?>"
                                    data-start="<?= htmlspecialchars($schedule['start_time']) ?>"
                                    data-end="<?= htmlspecialchars($schedule['end_time']) ?>"
                                    data-section="<?= htmlspecialchars($schedule['section']) ?>"
                                    data-teacher="<?= $schedule['teacher_id'] ?>"
                                    data-lab="<?= $schedule['lab_id'] ?>"
                                    data-from="<?= htmlspecialchars($schedule['valid_from']) ?>"
                                    data-until="<?= htmlspecialchars($schedule['valid_until']) ?>">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Schedule Modal -->
    <div id="scheduleModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modal-title">Add New Schedule</h2>
                <span class="close">&times;</span>
            </div>
            <form method="POST" id="schedule-form">
                <div class="modal-body">
                    <input type="hidden" name="id" id="id">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="day_of_week">Day of Week</label>
                            <select id="day_of_week" name="day_of_week" required>
                                <option value="Monday">Monday</option>
                                <option value="Tuesday">Tuesday</option>
                                <option value="Wednesday">Wednesday</option>
                                <option value="Thursday">Thursday</option>
                                <option value="Friday">Friday</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="start_time">Start Time</label>
                            <input type="time" id="start_time" name="start_time" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="end_time">End Time</label>
                            <input type="time" id="end_time" name="end_time" required>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="section">Section</label>
                        <input type="text" id="section" name="section" required>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="teacher_id">Teacher</label>
                            <select id="teacher_id" name="teacher_id" required>
                                <?php foreach ($teachers as $teacher): ?>
                                    <option value="<?= $teacher['teacher_id'] ?>">
                                        <?= htmlspecialchars($teacher['teacher_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="lab_id">Computer Lab</label>
                            <select id="lab_id" name="lab_id" required>
                                <?php foreach ($labs as $lab): ?>
                                    <option value="<?= $lab['lab_id'] ?>">
                                        <?= htmlspecialchars($lab['lab_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="valid_from">Valid From (optional)</label>
                            <input type="date" id="valid_from" name="valid_from">
                        </div>
                        
                        <div class="form-group">
                            <label for="valid_until">Valid Until (optional)</label>
                            <input type="date" id="valid_until" name="valid_until">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <div class="form-actions">
                        <button type="button" id="cancel-btn" class="btn btn-secondary">
                            Cancel
                        </button>
                        <button type="submit" name="delete_schedule" id="delete-btn" class="btn btn-danger" style="display: none;">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                        <button type="submit" name="add_schedule" id="submit-btn" class="btn">
                            <i class="fas fa-plus"></i> Add Schedule
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Modal functionality
        const modal = document.getElementById("scheduleModal");
        const closeModal = document.getElementsByClassName("close")[0];
        const cancelBtn = document.getElementById("cancel-btn");

        // Edit button handlers
        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.dataset.id;
                const day = this.dataset.day;
                const start = this.dataset.start;
                const end = this.dataset.end;
                const section = this.dataset.section;
                const teacher = this.dataset.teacher;
                const lab = this.dataset.lab;
                const from = this.dataset.from;
                const until = this.dataset.until;
                
                document.getElementById('modal-title').textContent = 'Edit Schedule';
                document.getElementById('id').value = id;
                document.getElementById('day_of_week').value = day;
                document.getElementById('start_time').value = start;
                document.getElementById('end_time').value = end;
                document.getElementById('section').value = section;
                document.getElementById('teacher_id').value = teacher;
                document.getElementById('lab_id').value = lab;
                document.getElementById('valid_from').value = from;
                document.getElementById('valid_until').value = until;
                
                document.getElementById('submit-btn').name = 'update_schedule';
                document.getElementById('submit-btn').innerHTML = '<i class="fas fa-save"></i> Save Changes';
                document.getElementById('delete-btn').style.display = 'inline-block';
                
                modal.style.display = "block";
            });
        });

        // Add schedule button
        document.getElementById('add-schedule-btn').addEventListener('click', function() {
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
            document.getElementById('modal-title').textContent = 'Add New Schedule';
            document.getElementById('schedule-form').reset();
            document.getElementById('id').value = '';
            
            document.getElementById('submit-btn').name = 'add_schedule';
            document.getElementById('submit-btn').innerHTML = '<i class="fas fa-plus"></i> Add Schedule';
            document.getElementById('delete-btn').style.display = 'none';
        }
    </script>
</body>
</html>
