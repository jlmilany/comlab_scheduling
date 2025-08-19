<?php
require_once 'config/db.php';
require_once 'includes/auth.php';

$error = '';
$success = '';

// Get available labs
$labs = $pdo->query("SELECT * FROM labs ORDER BY lab_name")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lab_id = $_POST['lab_id'];
    $date = $_POST['date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $purpose = trim($_POST['purpose']);
    
    // Validate inputs
    if (empty($lab_id) || empty($date) || empty($start_time) || empty($end_time) || empty($purpose)) {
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
            // Insert reservation
            $reserved_by = isset($_SESSION['username']) ? $_SESSION['username'] : 'Guest';
            
            $insert = $pdo->prepare("
                INSERT INTO lab_reservations 
                (lab_id, reservation_date, start_time, end_time, reserved_by, purpose)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $insert->execute([$lab_id, $date, $start_time, $end_time, $reserved_by, $purpose]);
            
            $success = "Your reservation has been submitted successfully!";
            
            // Clear form
            $_POST = [];
        }
    }
}
?>

<?php include 'includes/header.php'; ?>

<div class="container">
    <h1>Make a Lab Reservation</h1>
    
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label for="lab_id">Computer Lab:</label>
            <select name="lab_id" id="lab_id" required>
                <option value="">-- Select Lab --</option>
                <?php foreach ($labs as $lab): ?>
                    <option value="<?= $lab['lab_id'] ?>" <?= isset($_POST['lab_id']) && $_POST['lab_id'] == $lab['lab_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lab['lab_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="form-group">
            <label for="date">Date:</label>
            <input type="date" name="date" id="date" 
                   value="<?= isset($_POST['date']) ? htmlspecialchars($_POST['date']) : '' ?>" 
                   min="<?= date('Y-m-d') ?>" required>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label for="start_time">Start Time:</label>
                <input type="time" name="start_time" id="start_time" 
                       value="<?= isset($_POST['start_time']) ? htmlspecialchars($_POST['start_time']) : '08:00' ?>" 
                       min="08:00" max="17:00" required>
            </div>
            
            <div class="form-group">
                <label for="end_time">End Time:</label>
                <input type="time" name="end_time" id="end_time" 
                       value="<?= isset($_POST['end_time']) ? htmlspecialchars($_POST['end_time']) : '09:00' ?>" 
                       min="08:00" max="17:00" required>
            </div>
        </div>
        
        <div class="form-group">
            <label for="purpose">Purpose:</label>
            <textarea name="purpose" id="purpose" required><?= isset($_POST['purpose']) ? htmlspecialchars($_POST['purpose']) : '' ?></textarea>
        </div>
        
        <button type="submit" class="btn">Submit Reservation</button>
    </form>
</div>

<script>
// Set minimum end time based on start time
document.getElementById('start_time').addEventListener('change', function() {
    const startTime = this.value;
    const endTimeInput = document.getElementById('end_time');
    
    if (startTime && endTimeInput.value < startTime) {
        // Add 1 hour to start time as default end time
        const [hours, minutes] = startTime.split(':');
        const endTime = new Date();
        endTime.setHours(parseInt(hours) + 1, minutes);
        
        const endTimeString = endTime.getHours().toString().padStart(2, '0') + ':' + 
                             endTime.getMinutes().toString().padStart(2, '0');
        endTimeInput.value = endTimeString;
    }
    
    endTimeInput.min = startTime;
});
</script>

<?php include 'includes/footer.php'; ?>