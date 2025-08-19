<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reservation_id']) && isset($_POST['email'])) {
    $reservation_id = (int)$_POST['reservation_id'];
    $email = trim($_POST['email']);
    
    // Verify this reservation belongs to the email
    $stmt = $pdo->prepare("SELECT id FROM lab_reservations WHERE id = ? AND email = ?");
    $stmt->execute([$reservation_id, $email]);
    
    if ($stmt->rowCount() > 0) {
        // Update status to Cancelled
        $update = $pdo->prepare("UPDATE lab_reservations SET status = 'Cancelled' WHERE id = ?");
        $update->execute([$reservation_id]);
    }
}

header('Location: view_reservations.php?email=' . urlencode($_POST['email'] ?? ''));
exit();
?>