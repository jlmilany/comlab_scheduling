<?php
require_once '../config/db.php';
require_once 'includes/header.php';

$error = '';
$success = '';

// Get all labs
$labs = $pdo->query("SELECT * FROM labs ORDER BY lab_name")->fetchAll();

// Pre-fill date and time if coming from calendar
$defaultDate = date('Y-m-d');
$defaultStartTime = '08:00';
$defaultEndTime = '09:00';

if (isset($_GET['date'])) {
    $dt = $_GET['date'];
    // Accept both date and datetime
    if (preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/', $dt)) {
        $parts = explode('T', $dt);
        $defaultDate = $parts[0];
        $defaultStartTime = substr($parts[1], 0, 5);
        // Set default end time to +1 hour, but max 17:00
        $h = (int)substr($defaultStartTime, 0, 2);
        $m = (int)substr($defaultStartTime, 3, 2);
        $h_end = min($h + 1, 17);
        $defaultEndTime = sprintf('%02d:%02d', $h_end, $m);
        if ($defaultEndTime <= $defaultStartTime) $defaultEndTime = '17:00';
    } elseif (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dt)) {
        $defaultDate = $dt;
    }
} else {
    $defaultDate = date('Y-m-d');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teacher_name = trim($_POST['teacher_name']);
    $email = trim($_POST['email']);
    $department = trim($_POST['department']);
    $lab_id = $_POST['lab_id'];
    $date = $_POST['date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $purpose = trim($_POST['purpose']);
    
    // Validate inputs
    if (empty($teacher_name) || empty($email) || empty($lab_id) || empty($date) || 
        empty($start_time) || empty($end_time) || empty($purpose)) {
        $error = "All fields are required";
    } elseif (strtotime($end_time) <= strtotime($start_time)) {
        $error = "End time must be after start time";
    } else {
        // Check for conflicts
        $stmt = $pdo->prepare("
            SELECT * FROM lab_reservations 
            WHERE lab_id = ? AND reservation_date = ?
            AND (
                (start_time < ? AND end_time > ?) OR
                (start_time < ? AND end_time > ?) OR
                (start_time >= ? AND end_time <= ?)
            )
        ");
        $stmt->execute([$lab_id, $date, $end_time, $start_time, $start_time, $end_time, $start_time, $end_time]);
        
        if ($stmt->rowCount() > 0) {
            $error = "The selected time conflicts with an existing reservation";
        } else {
            // Check against class schedules
            $day_of_week = date('l', strtotime($date));
            $stmt = $pdo->prepare("
                SELECT * FROM class_schedules
                WHERE lab_id = ? AND day_of_week = ?
                AND (
                    (start_time < ? AND end_time > ?) OR
                    (start_time < ? AND end_time > ?) OR
                    (start_time >= ? AND end_time <= ?)
                )
            ");
            $stmt->execute([$lab_id, $day_of_week, $end_time, $start_time, $start_time, $end_time, $start_time, $end_time]);
            
            if ($stmt->rowCount() > 0) {
                $error = "The selected time conflicts with a scheduled class";
            } else {
                // Insert reservation
                $insert = $pdo->prepare("
                    INSERT INTO lab_reservations 
                    (lab_id, reservation_date, day_of_week, start_time, end_time, 
                    reserved_by, email, department, purpose)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $insert->execute([
                    $lab_id, 
                    $date, 
                    $day_of_week,
                    $start_time, 
                    $end_time, 
                    $teacher_name,
                    $email,
                    $department,
                    $purpose
                ]);
                
                $success = "Your reservation has been submitted successfully!";
                
                // Clear form if not redirected
                $_POST = [];
            }
        }
    }
}
?>

<div class="main-bg">
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7 col-md-10">
            <div class="card shadow-lg border-0 mb-4">
                <div class="card-body p-4">
                    <h1 class="mb-4 text-center fw-bold text-primary">
                        <i class="bi bi-calendar-plus"></i> Make a Lab Reservation
                    </h1>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <?= htmlspecialchars($success) ?>
                            <p>You can <a href="view_reservations.php?email=<?= urlencode($_POST['email'] ?? '') ?>">view your reservations</a> using your email address.</p>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="teacher_name" class="form-label">Your Name:</label>
                            <input type="text" id="teacher_name" name="teacher_name" class="form-control" 
                                   value="<?= htmlspecialchars($_POST['teacher_name'] ?? '') ?>" required autofocus>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address:</label>
                            <input type="email" id="email" name="email" class="form-control"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="department" class="form-label">Department:</label>
                            <input type="text" id="department" name="department" class="form-control"
                                   value="<?= htmlspecialchars($_POST['department'] ?? '') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="lab_id" class="form-label">Computer Lab:</label>
                            <select name="lab_id" id="lab_id" class="form-select" required>
                                <option value="">-- Select Lab --</option>
                                <?php foreach ($labs as $lab): ?>
                                    <option value="<?= $lab['lab_id'] ?>" 
                                        <?= isset($_POST['lab_id']) && $_POST['lab_id'] == $lab['lab_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($lab['lab_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-4">
                                <label for="date" class="form-label">Date:</label>
                                <input type="date" name="date" id="date" class="form-control"
                                       value="<?= htmlspecialchars($_POST['date'] ?? $defaultDate) ?>" 
                                       min="<?= date('Y-m-d') ?>" required>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="start_time" class="form-label">Start Time:</label>
                                <input type="time" name="start_time" id="start_time" class="form-control"
                                       value="<?= htmlspecialchars($_POST['start_time'] ?? $defaultStartTime) ?>" 
                                       min="08:00" max="17:00" required>
                            </div>
                            
                            <div class="col-md-4">
                                <label for="end_time" class="form-label">End Time:</label>
                                <input type="time" name="end_time" id="end_time" class="form-control"
                                       value="<?= htmlspecialchars($_POST['end_time'] ?? $defaultEndTime) ?>" 
                                       min="08:00" max="17:00" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="purpose" class="form-label">Purpose:</label>
                            <textarea name="purpose" id="purpose" class="form-control" rows="3" required><?= htmlspecialchars($_POST['purpose'] ?? '') ?></textarea>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary flex-grow-1">
                                <i class="bi bi-send"></i> Submit Reservation
                            </button>
                            <a href="view_calendar.php" class="btn btn-outline-secondary">
                                <i class="bi bi-calendar3"></i> Check Availability
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<script>
// Set minimum end time based on start time
document.getElementById('start_time').addEventListener('change', function() {
    const startTime = this.value;
    const endTimeInput = document.getElementById('end_time');
    
    if (startTime && endTimeInput.value < startTime) {
        // Add 1 hour to start time as default end time
        const [hours, minutes] = startTime.split(':');
        let h = parseInt(hours) + 1;
        if (h > 17) h = 17;
        const endTimeString = h.toString().padStart(2, '0') + ':' + minutes;
        endTimeInput.value = endTimeString;
    }
    endTimeInput.min = startTime;
});

// Bootstrap validation
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms)
        .forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!form.checkValidity()) {
                    event.preventDefault()
                    event.stopPropagation()
                }
                form.classList.add('was-validated')
            }, false)
        })
})();
</script>

<style>
body, .main-bg {
    background: linear-gradient(135deg, #f8fafc 0%, #e3e9f7 100%) !important;
    min-height: 100vh;
}
.card {
    border-radius: 18px;
}
.card-body {
    background: #fff;
    border-radius: 18px;
}
h1 i {
    vertical-align: middle;
    margin-right: 8px;
}
.btn-primary, .btn-outline-secondary {
    font-size: 1.1rem;
    padding: 0.6rem 1.2rem;
    border-radius: 0.7rem;
}
.form-label {
    font-weight: 500;
}
.form-control, .form-select, textarea.form-control {
    border-radius: 0.6rem;
    font-size: 1.08rem;
}
textarea.form-control {
    resize: vertical;
}
@media (max-width: 768px) {
    .card-body {
        padding: 1rem !important;
    }
    h1 {
        font-size: 1.3rem;
    }
}
</style>

<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />

<?php include '../includes/footer.php'; ?>