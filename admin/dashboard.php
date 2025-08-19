<?php
require_once '../config/db.php';
require_once '../includes/auth.php';

// Require authentication and check if user is logged in
requireAuth();

// Additional check to ensure session is valid
if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit();
}

// Get counts for dashboard
$reservationsCount = $pdo->query("SELECT COUNT(*) FROM lab_reservations")->fetchColumn();
$labsCount = $pdo->query("SELECT COUNT(*) FROM labs")->fetchColumn();
$teachersCount = $pdo->query("SELECT COUNT(*) FROM teachers")->fetchColumn();

// Get recent reservations
$recentReservations = $pdo->query("
    SELECT lr.*, l.lab_name 
    FROM lab_reservations lr
    JOIN labs l ON lr.lab_id = l.lab_id
    ORDER BY lr.created_at DESC
    LIMIT 5
")->fetchAll();
?>

<?php include '../includes/header.php'; ?>

<style>
    :root {
    --primary-color: #ffc107;       /* Yellow as Primary */
    --secondary-color: #ffb300;     /* Darker Yellow/Amber */
    --accent-color: #ffe082;        /* Soft Light Yellow */
    
    --success-color: #28a745;       /* Green for Approved */
    --warning-color: #ff9800;       /* Deep Orange for Pending */
    --danger-color: #dc3545;        /* Red for Cancelled */
    --rejected-color: #b22222;      /* Dark Red for Rejected */
    
    --light-color: #fffde7;         /* Very Light Yellow */
    --dark-color: #212529;          /* Dark Gray */
    --gray-color: #6c757d;          /* Neutral Gray */
}


    body {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        background-color: #f5f7fa;
        color: var(--dark-color);
    }

    .dashboard {
        padding: 2rem;
        max-width: 1200px;
        margin: 0 auto;
    }

    .dashboard h1 {
        color: var(--dark-color);
        margin-bottom: 2rem;
        font-size: 2.5rem;
        font-weight: 600;
        position: relative;
        display: inline-block;
    }

    .dashboard h1::after {
        content: '';
        position: absolute;
        bottom: -10px;
        left: 0;
        width: 100%;
        height: 4px;
        background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
        border-radius: 2px;
    }

    .stats-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 3rem;
    }

    .stat-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        transition: all 0.3s ease;
        text-align: center;
        position: relative;
        overflow: hidden;
        border-left: 4px solid var(--primary-color);
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.12);
    }

    .stat-card h3 {
        color: var(--gray-color);
        font-size: 1.1rem;
        margin-bottom: 0.5rem;
        font-weight: 500;
    }

    .stat-card p {
        color: var(--primary-color);
        font-size: 2.5rem;
        font-weight: 700;
        margin: 0;
        position: relative;
        z-index: 1;
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: -20px;
        right: -20px;
        width: 80px;
        height: 80px;
        background: rgba(67, 97, 238, 0.1);
        border-radius: 50%;
    }

    .recent-reservations {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        position: relative;
    }

    .recent-reservations h2 {
        color: var(--dark-color);
        margin-bottom: 1.5rem;
        font-size: 1.8rem;
        font-weight: 600;
        display: flex;
        align-items: center;
    }

    .recent-reservations h2::before {
        content: '';
        display: inline-block;
        width: 8px;
        height: 24px;
        background: var(--primary-color);
        margin-right: 12px;
        border-radius: 4px;
    }

    table {
        width: 100%;
        border-collapse: collapse;
    }

    th, td {
        padding: 1rem;
        text-align: left;
        border-bottom: 1px solid #e9ecef;
    }

    th {
        background-color: var(--primary-color);
        color: white;
        font-weight: 500;
        position: sticky;
        top: 0;
    }

    tr:nth-child(even) {
        background-color: #f8f9fa;
    }

    tr:hover {
        background-color: #f1f3f5;
    }

    /* Enhanced Status Indicators */
    .status {
        display: inline-flex;
        align-items: center;
        padding: 0.5rem 0.75rem;
        border-radius: 50px;
        font-size: 0.875rem;
        font-weight: 500;
        text-transform: capitalize;
    }

    .status::before {
        content: '';
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 6px;
    }

    /* Approved - Green */
    .status-approved, .status-confirmed {
        background-color: rgba(40, 167, 69, 0.1);
        color: var(--success-color);
    }
    .status-approved::before, .status-confirmed::before {
        background-color: var(--success-color);
    }

    /* Pending - Amber */
    .status-pending {
        background-color: rgba(255, 193, 7, 0.1);
        color: var(--warning-color);
    }
    .status-pending::before {
        background-color: var(--warning-color);
    }

    /* Cancelled - Red */
    .status-cancelled {
        background-color: rgba(220, 53, 69, 0.1);
        color: var(--danger-color);
    }
    .status-cancelled::before {
        background-color: var(--danger-color);
    }

    /* Rejected - Dark Red */
    .status-rejected {
        background-color: rgba(178, 34, 34, 0.1);
        color: var(--rejected-color);
    }
    .status-rejected::before {
        background-color: var(--rejected-color);
    }

    .time-slot {
        font-family: 'Roboto Mono', monospace;
        background-color: #f1f3f5;
        padding: 0.35rem 0.75rem;
        border-radius: 6px;
        font-size: 0.9rem;
        display: inline-block;
    }

    .badge {
        display: inline-flex;
        align-items: center;
        padding: 0.35rem 0.75rem;
        border-radius: 50px;
        font-size: 0.75rem;
        font-weight: 600;
        background-color: var(--light-color);
        color: var(--dark-color);
        margin-top: 0.5rem;
    }

    .badge i {
        margin-right: 4px;
        font-size: 0.8em;
    }

    @media (max-width: 768px) {
        .stats-container {
            grid-template-columns: 1fr;
        }

        table {
            display: block;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .dashboard {
            padding: 1rem;
        }
    }
</style>

<div class="dashboard">
    <h1>Dashboard Overview</h1>
    
    <div class="stats-container">
        <div class="stat-card">
            <h3>Total Reservations</h3>
            <p><?= htmlspecialchars($reservationsCount) ?></p>
            <span class="badge">All Time</span>
        </div>
        
        <div class="stat-card">
            <h3>Computer Labs</h3>
            <p><?= htmlspecialchars($labsCount) ?></p>
            <span class="badge">Available</span>
        </div>
        
        <div class="stat-card">
            <h3>Registered Teachers</h3>
            <p><?= htmlspecialchars($teachersCount) ?></p>
            <span class="badge">Active</span>
        </div>
    </div>
    
    <div class="recent-reservations">
        <h2>Recent Reservations</h2>
        <table>
            <thead>
                <tr>
                    <th>Lab</th>
                    <th>Date</th>
                    <th>Time Slot</th>
                    <th>Reserved By</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentReservations as $res): 
                    // Determine status class and icon
                    $statusClass = 'status-pending';
                    $statusIcon = '⏳';
                    
                    switch (strtolower($res['status'])) {
                        case 'approved':
                            $statusClass = 'status-approved';
                            $statusIcon = '✅';
                            break;
                        case 'confirmed':
                            $statusClass = 'status-confirmed';
                            $statusIcon = '✅';
                            break;
                        case 'pending':
                            $statusClass = 'status-pending';
                            $statusIcon = '⏳';
                            break;
                        case 'cancelled':
                            $statusClass = 'status-cancelled';
                            $statusIcon = '❌';
                            break;
                        case 'rejected':
                            $statusClass = 'status-rejected';
                            $statusIcon = '🚫';
                            break;
                        default:
                            $statusClass = 'status-pending';
                            $statusIcon = '⏳';
                    }
                ?>
                <tr>
                    <td><strong><?= htmlspecialchars($res['lab_name']) ?></strong></td>
                    <td><?= htmlspecialchars(date('M j, Y', strtotime($res['reservation_date']))) ?></td>
                    <td><span class="time-slot"><?= date('h:i A', strtotime($res['start_time'])) ?> - <?= date('h:i A', strtotime($res['end_time'])) ?></span></td>
                    <td><?= htmlspecialchars($res['reserved_by']) ?></td>
                    <td>
                        <span class="status <?= $statusClass ?>">
                            <?= $statusIcon ?> <?= htmlspecialchars($res['status']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../includes/footer.php'; ?>