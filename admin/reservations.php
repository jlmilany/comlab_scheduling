<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
requireAuth();

// Handle status updates
if (isset($_POST['update_status'])) {
    $id = $_POST['reservation_id'];
    $status = $_POST['status'];
    $notes = $_POST['admin_notes'];
    
    $stmt = $pdo->prepare("UPDATE lab_reservations SET status = ?, admin_notes = ? WHERE id = ?");
    $stmt->execute([$status, $notes, $id]);
    
    header("Location: reservations.php?updated=1");
    exit();
}

// Get all reservations
$reservations = $pdo->query("
    SELECT lr.*, l.lab_name 
    FROM lab_reservations lr
    JOIN labs l ON lr.lab_id = l.lab_id
    ORDER BY lr.reservation_date DESC, lr.start_time DESC
")->fetchAll();

function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'year',
        'm' => 'month',
        'w' => 'week',
        'd' => 'day',
        'h' => 'hour',
        'i' => 'minute',
        's' => 'second',
    );
    
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? 's' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' ago' : 'just now';
}
?>

<?php include '../includes/header.php'; ?>

<style>
   :root {
    --primary-color: #ffc107;       /* Yellow as Primary */
    --primary-light: #fff8e1;       /* Soft Light Yellow */
    
    --secondary-color: #ffb300;     /* Darker Amber/Gold */
    --accent-color: #ffe082;        /* Pale Yellow Accent */
    
    --success-color: #28a745;       /* Green for Approved */
    --warning-color: #ff9800;       /* Deep Orange for Pending */
    --danger-color: #dc3545;        /* Red for Cancelled */
    --rejected-color: #b22222;      /* Dark Red for Rejected */
    
    --light-color: #fffde7;         /* Very Light Yellow */
    --dark-color: #212529;          /* Dark Gray */
    --gray-color: #6c757d;          /* Neutral Gray */
    --light-gray: #f1f3f4;          /* Softer Light Gray */
}


    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
        background-color: #f5f7fa;
        color: var(--dark-color);
        line-height: 1.6;
        overflow-x: hidden;
    }

    .container {
        max-width: 1800px;
        margin: 2rem auto;
        padding: 0 1.5rem;
    }

    h1 {
        color: var(--dark-color);
        margin-bottom: 1.5rem;
        font-size: 2.25rem;
        font-weight: 700;
        position: relative;
        padding-bottom: 0.75rem;
        display: flex;
        align-items: center;
    }

    h1::after {
        content: '';
        position: absolute;
        bottom: 0;
        left: 0;
        width: 120px;
        height: 4px;
        background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
        border-radius: 2px;
    }

    .alert {
        padding: 1rem 1.5rem;
        margin-bottom: 2rem;
        border-radius: 8px;
        font-weight: 500;
        display: flex;
        align-items: center;
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    }

    .alert-success {
        background-color: rgba(40, 167, 69, 0.1);
        color: var(--success-color);
        border-left: 4px solid var(--success-color);
    }

    .alert i {
        margin-right: 0.75rem;
        font-size: 1.25rem;
    }

    /* Table Container with Fixed Header */
    .table-container {
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 30px rgba(0, 0, 0, 0.08);
        margin-bottom: 3rem;
        position: relative;
        height: calc(100vh - 300px);
        display: flex;
        flex-direction: column;
    }

    .table-header {
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .table-body {
        overflow-y: auto;
        flex-grow: 1;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    thead {
        position: sticky;
        top: 0;
        z-index: 20;
    }

    th, td {
        padding: 1.25rem 1.5rem;
        text-align: left;
        border-bottom: 1px solid var(--light-gray);
    }

    th {
        background-color: var(--primary-color);
        color: white;
        font-weight: 600;
        text-transform: uppercase;
        font-size: 0.85rem;
        letter-spacing: 0.5px;
        position: sticky;
        top: 0;
    }

    tr:not(:last-child) {
        border-bottom: 1px solid var(--light-gray);
    }

    tr:hover {
        background-color: var(--primary-light);
    }

    /* Status Indicators */
    .status {
        display: inline-flex;
        align-items: center;
        padding: 0.5rem 1rem;
        border-radius: 50px;
        font-size: 0.875rem;
        font-weight: 600;
        text-transform: capitalize;
        white-space: nowrap;
    }

    .status::before {
        content: '';
        display: inline-block;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        margin-right: 8px;
    }

    .status-pending {
        background-color: rgba(255, 193, 7, 0.15);
        color: #b58a0a;
    }
    .status-pending::before {
        background-color: var(--warning-color);
    }

    .status-approved, .status-confirmed {
        background-color: rgba(40, 167, 69, 0.15);
        color: var(--success-color);
    }
    .status-approved::before, .status-confirmed::before {
        background-color: var(--success-color);
    }

    .status-rejected {
        background-color: rgba(178, 34, 34, 0.15);
        color: var(--rejected-color);
    }
    .status-rejected::before {
        background-color: var(--rejected-color);
    }

    .status-cancelled {
        background-color: rgba(220, 53, 69, 0.15);
        color: var(--danger-color);
    }
    .status-cancelled::before {
        background-color: var(--danger-color);
    }

    /* Buttons */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
        gap: 0.5rem;
    }

    .btn-sm {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
    }

    .btn-primary {
        background-color: var(--primary-color);
        color: white;
        box-shadow: 0 2px 5px rgba(67, 97, 238, 0.3);
    }

    .btn-primary:hover {
        background-color: var(--secondary-color);
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(67, 97, 238, 0.3);
    }

    /* Modal */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(4px);
    }

    .modal-content {
        background-color: white;
        margin: 5% auto;
        padding: 2.5rem;
        border-radius: 12px;
        width: 90%;
        max-width: 600px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        position: relative;
        animation: modalFadeIn 0.3s ease;
    }

    @keyframes modalFadeIn {
        from { opacity: 0; transform: translateY(-20px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .close {
        position: absolute;
        top: 1.5rem;
        right: 1.5rem;
        font-size: 1.75rem;
        font-weight: bold;
        cursor: pointer;
        color: var(--gray-color);
        transition: all 0.2s ease;
    }

    .close:hover {
        color: var(--dark-color);
        transform: rotate(90deg);
    }

    /* Form */
    .form-group {
        margin-bottom: 1.5rem;
    }

    label {
        display: block;
        margin-bottom: 0.75rem;
        font-weight: 600;
        color: var(--dark-color);
    }

    select, textarea {
        width: 100%;
        padding: 0.875rem 1rem;
        border: 1px solid #ced4da;
        border-radius: 8px;
        font-family: inherit;
        transition: all 0.2s ease;
        background-color: white;
    }

    select:focus, textarea:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
    }

    textarea {
        min-height: 120px;
        resize: vertical;
    }

    /* Timestamp */
    .timestamp {
        font-size: 0.75rem;
        color: var(--gray-color);
        margin-top: 0.5rem;
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    .timestamp i {
        font-size: 0.875rem;
    }

    /* Time slot */
    .time-slot {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background-color: var(--light-gray);
        padding: 0.5rem 1rem;
        border-radius: 8px;
        font-family: 'Roboto Mono', monospace;
        font-size: 0.875rem;
        white-space: nowrap;
    }

    /* Responsive */
    @media (max-width: 1200px) {
        .table-container {
            height: calc(100vh - 250px);
        }
    }

    @media (max-width: 768px) {
        .container {
            padding: 0 1rem;
        }
        
        .modal-content {
            margin: 10% auto;
            width: 95%;
            padding: 1.5rem;
        }
        
        th, td {
            padding: 1rem;
        }
        
        .table-container {
            height: calc(100vh - 200px);
        }
    }
</style>

<div class="container">
    <h1>
        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 0.75rem;">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
            <line x1="16" y1="2" x2="16" y2="6"></line>
            <line x1="8" y1="2" x2="8" y2="6"></line>
            <line x1="3" y1="10" x2="21" y2="10"></line>
        </svg>
        Reservation Management
    </h1>
    
    <?php if (isset($_GET['updated'])): ?>
        <div class="alert alert-success">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            Reservation status updated successfully!
        </div>
    <?php endif; ?>
    
    <div class="table-container">
        <div class="table-header">
            <table>
                <thead>
                    <tr>
                        <th>Lab</th>
                        <th>Reservation Date</th>
                        <th>Time Slot</th>
                        <th>Reserved By</th>
                        <th>Purpose</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
        <div class="table-body">
            <table>
                <tbody>
                    <?php foreach ($reservations as $res): 
                        $statusClass = 'status-' . strtolower($res['status']);
                    ?>
                    <tr>
                        <td>
                            <strong><?= htmlspecialchars($res['lab_name']) ?></strong>
                        </td>
                        <td>
                            <?= htmlspecialchars(date('F j, Y', strtotime($res['reservation_date']))) ?>
                        </td>
                        <td>
                            <span class="time-slot">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <?= date('h:i A', strtotime($res['start_time'])) ?> - <?= date('h:i A', strtotime($res['end_time'])) ?>
                            </span>
                        </td>
                        <td><?= htmlspecialchars($res['reserved_by']) ?></td>
                        <td><?= htmlspecialchars($res['purpose']) ?></td>
                        <td>
                            <span class="status <?= $statusClass ?>">
                                <?= htmlspecialchars($res['status']) ?>
                            </span>
                        </td>
                        <td>
                            <div><?= date('M j, Y h:i A', strtotime($res['created_at'])) ?></div>
                            <div class="timestamp">
                                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                                <?= time_elapsed_string($res['created_at']) ?>
                            </div>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-primary" onclick="openModal('<?= $res['id'] ?>', '<?= $res['status'] ?>', `<?= htmlspecialchars($res['admin_notes']) ?>`)">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                                Update
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Status Update Modal -->
<div id="statusModal" class="modal">
    <div class="modal-content">
        <span class="close">&times;</span>
        <h2 style="margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
            </svg>
            Update Reservation Status
        </h2>
        <form method="POST">
            <input type="hidden" name="reservation_id" id="modalReservationId">
            
            <div class="form-group">
                <label for="status">Status:</label>
                <select name="status" id="status" required>
                    <option value="Pending">Pending</option>
                    <option value="Approved">Approved</option>
                    <option value="Rejected">Rejected</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
            </div>
            
            <div class="form-group">
                <label for="admin_notes">Admin Notes:</label>
                <textarea name="admin_notes" id="admin_notes" rows="4" placeholder="Add any notes about this reservation..."></textarea>
            </div>
            
            <button type="submit" name="update_status" class="btn btn-primary" style="width: 100%; padding: 1rem;">
                Update Status
            </button>
        </form>
    </div>
</div>

<script>
function openModal(id, status, notes) {
    const modal = document.getElementById('statusModal');
    document.getElementById('modalReservationId').value = id;
    document.getElementById('status').value = status;
    document.getElementById('admin_notes').value = notes;
    modal.style.display = 'block';
}

document.querySelector('.close').addEventListener('click', function() {
    document.getElementById('statusModal').style.display = 'none';
});

window.addEventListener('click', function(event) {
    const modal = document.getElementById('statusModal');
    if (event.target === modal) {
        modal.style.display = 'none';
    }
});

// Initialize status dropdown with current value
document.querySelectorAll('[onclick^="openModal"]').forEach(btn => {
    btn.addEventListener('click', function() {
        const status = this.getAttribute('onclick').match(/'([^']+)'/)[2];
        document.getElementById('status').value = status;
    });
});
</script>

<?php include '../includes/footer.php'; ?>