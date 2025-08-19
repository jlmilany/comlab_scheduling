<?php
require_once '../config/db.php';
require_once 'includes/header.php';

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$reserved_by = $_GET['reserved_by'] ?? '';

// Auto-populate if user is logged in
if (isset($_SESSION['user_id'])) {
    $reserved_by = $_SESSION['username']; // or user_id
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' || !empty($reserved_by)) {
    $reserved_by = trim($_POST['reserved_by'] ?? $reserved_by);
    
    if (!empty($reserved_by)) {
        $stmt = $pdo->prepare("
            SELECT lr.*, l.lab_name 
            FROM lab_reservations lr
            JOIN labs l ON lr.lab_id = l.lab_id
            WHERE LOWER(lr.reserved_by) = LOWER(?)
            ORDER BY lr.reservation_date DESC, lr.start_time DESC
        ");
        $stmt->execute([$reserved_by]);
        $reservations = $stmt->fetchAll();
    }
}
?>

<div class="container reservation-container">
    <div class="reservation-header">
        <h1><i class="fas fa-calendar-alt"></i> My Reservations</h1>
        
        <form method="POST" class="reservation-lookup" id="reservationLookupForm">
            <div class="input-group">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <input type="hidden" name="reserved_by" value="<?= htmlspecialchars($reserved_by) ?>">
                <?php else: ?>
                    <input type="text" name="reserved_by" 
                           value="<?= htmlspecialchars($reserved_by) ?>" 
                           placeholder="Enter your name" required
                           class="form-input">
                <?php endif; ?>
                
                <button type="submit" class="btn btn-primary" id="searchButton">
                    <i class="fas fa-search"></i> Search
                    <span class="spinner-border spinner-border-sm d-none" id="searchSpinner"></span>
                </button>
            </div>
        </form>
    </div>
    
    <?php if (!empty($reserved_by)): ?>
        <?php if (empty($reservations)): ?>
            <div class="empty-state">
                <i class="fas fa-calendar-times"></i>
                <p>No reservations found for <strong><?= htmlspecialchars($reserved_by) ?></strong></p>
                <a href="make_reservation.php" class="btn btn-outline-primary mt-3">
                    <i class="fas fa-plus"></i> Make a New Reservation
                </a>
            </div>
        <?php else: ?>
            <div class="reservation-summary">
                <p>Showing <strong><?= count($reservations) ?></strong> reservation(s) for <strong><?= htmlspecialchars($reserved_by) ?></strong></p>
                <div class="legend">
                    <span class="legend-item upcoming-dot"></span> Upcoming
                    <span class="legend-item past-dot"></span> Past
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="reservation-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time Slot</th>
                            <th>Lab</th>
                            <th>Purpose</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reservations as $res): ?>
                        <?php
                            $is_upcoming = strtotime($res['reservation_date'] . ' ' . $res['start_time']) > time();
                            $status_class = strtolower($res['status']);
                            $dateObj = new DateTime($res['reservation_date']);
                            $can_cancel = ($res['status'] === 'Pending' && $is_upcoming);
                        ?>
                        <tr class="<?= $is_upcoming ? 'upcoming' : 'past' ?> 
                            <?= $can_cancel ? 'clickable-row' : '' ?>" 
                            <?php if ($can_cancel): ?>
                                data-reservation-id="<?= $res['id'] ?>"
                                data-reserved-by="<?= htmlspecialchars($reserved_by) ?>"
                            <?php endif; ?>>
                            <td data-label="Date">
                                <div class="date-cell">
                                    <?= $dateObj->format('D, M j, Y') ?>
                                </div>
                            </td>
                            <td data-label="Time Slot">
                                <div class="time-slot">
                                    <?= date('h:i A', strtotime($res['start_time'])) ?> 
                                    <span class="time-separator">-</span>
                                    <?= date('h:i A', strtotime($res['end_time'])) ?>
                                </div>
                            </td>
                            <td data-label="Lab"><?= htmlspecialchars($res['lab_name']) ?></td>
                            <td data-label="Purpose" class="purpose-cell"><?= htmlspecialchars($res['purpose']) ?></td>
                            <td data-label="Status">
                                <span class="status-badge status-<?= $status_class ?>">
                                    <i class="status-icon <?= 
                                        $status_class === 'approved' ? 'fas fa-check-circle' : 
                                        ($status_class === 'pending' ? 'fas fa-clock' : 'fas fa-times-circle') 
                                    ?>"></i>
                                    <?= htmlspecialchars($res['status']) ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Cancel Confirmation Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cancelModalLabel">Confirm Cancellation</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to cancel this reservation?</p>
                <p class="text-muted">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <form method="POST" action="cancel_reservation.php" id="cancelForm">
                    <input type="hidden" name="reservation_id" id="modalReservationId">
                    <input type="hidden" name="reserved_by" id="modalReservedBy">
                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-times"></i> Confirm Cancel
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Toast Notification -->
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
    <div id="toastNotification" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="toast-header">
            <strong class="me-auto">Notification</strong>
            <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
        <div class="toast-body"></div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle clickable rows for cancellations
    document.querySelectorAll('.clickable-row').forEach(row => {
        row.addEventListener('click', function() {
            const reservationId = this.getAttribute('data-reservation-id');
            const reservedBy = this.getAttribute('data-reserved-by');
            
            document.getElementById('modalReservationId').value = reservationId;
            document.getElementById('modalReservedBy').value = reservedBy;
            
            const modal = new bootstrap.Modal(document.getElementById('cancelModal'));
            modal.show();
        });
    });

    // Show loading spinner during form submission
    const reservationForm = document.getElementById('reservationLookupForm');
    if (reservationForm) {
        reservationForm.addEventListener('submit', function() {
            document.getElementById('searchSpinner').classList.remove('d-none');
            document.getElementById('searchButton').setAttribute('disabled', 'disabled');
        });
    }

    // Show toast notification if there's a message in URL
    const urlParams = new URLSearchParams(window.location.search);
    const notification = urlParams.get('notification');
    if (notification) {
        const toast = new bootstrap.Toast(document.getElementById('toastNotification'));
        document.querySelector('.toast-body').textContent = notification;
        toast.show();
    }
});
</script>

<style>
.reservation-container {
    max-width: 1200px;
    margin: 2rem auto;
    padding: 20px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 0 20px rgba(0,0,0,0.1);
}

.reservation-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.reservation-header h1 {
    margin: 0;
    color: #2c3e50;
    font-weight: 600;
}

.reservation-lookup {
    display: flex;
    gap: 10px;
}

.input-group {
    display: flex;
    align-items: center;
    gap: 10px;
}

.form-input {
    padding: 8px 15px;
    border: 1px solid #ddd;
    border-radius: 5px;
    font-size: 16px;
    min-width: 250px;
}

.empty-state {
    text-align: center;
    padding: 3rem;
    color: #7f8c8d;
}

.empty-state i {
    font-size: 3rem;
    margin-bottom: 1rem;
    color: #bdc3c7;
}

.reservation-summary {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding: 10px 0;
    border-bottom: 1px solid #eee;
}

.legend {
    display: flex;
    gap: 15px;
}

.legend-item {
    display: flex;
    align-items: center;
    font-size: 14px;
    color: #7f8c8d;
}

.legend-item::before {
    content: '';
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    margin-right: 5px;
}

.upcoming-dot::before {
    background-color: #3498db;
}

.past-dot::before {
    background-color: #e74c3c;
}

.reservation-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 1rem;
}

.reservation-table th {
    background: #f8f9fa;
    padding: 12px 15px;
    text-align: left;
    font-weight: 600;
    color: #2c3e50;
    border-bottom: 2px solid #dee2e6;
}

.reservation-table td {
    padding: 12px 15px;
    border-bottom: 1px solid #eee;
    vertical-align: middle;
}

.reservation-table tr:last-child td {
    border-bottom: none;
}

.reservation-table tr.upcoming {
    background-color: rgba(52, 152, 219, 0.05);
}

.reservation-table tr.past {
    background-color: rgba(231, 76, 60, 0.03);
    color: #95a5a6;
}

.reservation-table tr.past .status-badge {
    opacity: 0.8;
}

.reservation-table tr.clickable-row {
    cursor: pointer;
    transition: background-color 0.2s;
}

.reservation-table tr.clickable-row:hover {
    background-color: rgba(52, 152, 219, 0.1) !important;
}

.date-cell {
    white-space: nowrap;
}

.time-slot {
    white-space: nowrap;
}

.time-separator {
    color: #95a5a6;
    margin: 0 5px;
}

.purpose-cell {
    max-width: 200px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.status-badge {
    display: inline-flex;
    align-items: center;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 14px;
    font-weight: 500;
}

.status-icon {
    margin-right: 5px;
    font-size: 14px;
}

.status-pending {
    background-color: #fff3cd;
    color: #856404;
}

.status-approved {
    background-color: #d4edda;
    color: #155724;
}

.status-rejected, .status-cancelled {
    background-color: #f8d7da;
    color: #721c24;
}

@media (max-width: 768px) {
    .reservation-header {
        flex-direction: column;
        align-items: flex-start;
    }
    
    .reservation-table thead {
        display: none;
    }
    
    .reservation-table tr {
        display: block;
        margin-bottom: 15px;
        border: 1px solid #eee;
        border-radius: 5px;
    }
    
    .reservation-table td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 15px;
        text-align: right;
    }
    
    .reservation-table td::before {
        content: attr(data-label);
        font-weight: bold;
        margin-right: auto;
        padding-right: 10px;
        color: #2c3e50;
    }
    
    .date-cell, .time-slot {
        white-space: normal;
    }
}
</style>

<?php include '../includes/footer.php'; ?>