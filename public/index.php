<?php
require_once '../config/db.php';

?>

<div class="container">
    <div class="header-section">
        <h1 class="page-title">Computer Lab Reservation System</h1>
        <p class="page-description">Manage your lab reservations efficiently</p>
    </div>
    
    <div class="features-grid">
        <div class="feature-card">
            <div class="card-header bg-primary">
                <i class="fas fa-calendar-plus"></i>
                <h2>Make a Reservation</h2>
            </div>
            <div class="card-body">
                <p>Reserve a computer lab for your class or activity</p>
                <a href="make_reservation.php" class="btn btn-outline-primary">
                    Reserve Now <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        
        <div class="feature-card">
            <div class="card-header bg-secondary">
                <i class="fas fa-calendar-alt"></i>
                <h2>View Calendar</h2>
            </div>
            <div class="card-body">
                <p>Check lab availability and schedules</p>
                <a href="view_calendar.php" class="btn btn-outline-secondary">
                    View Calendar <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
        
        <div class="feature-card">
            <div class="card-header bg-accent">
                <i class="fas fa-list-ul"></i>
                <h2>My Reservations</h2>
            </div>
            <div class="card-body">
                <p>View or cancel your existing reservations</p>
                <a href="view_reservations.php" class="btn btn-outline-accent">
                    View Reservations <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

<style>
    :root {
        --primary-color: #2563eb;
        --primary-light: #dbeafe;
        --secondary-color: #059669;
        --secondary-light: #d1fae5;
        --accent-color: #dc2626;
        --accent-light: #fee2e2;
        --text-color: #1f2937;
        --text-light: #6b7280;
        --bg-color: #f9fafb;
        --card-bg: #ffffff;
        --border-radius: 0.5rem;
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        --transition: all 0.2s ease-in-out;
    }

    body {
        background-color: var(--bg-color);
        color: var(--text-color);
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        line-height: 1.6;
    }

    .container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 2rem 1rem;
    }

    .header-section {
        text-align: center;
        margin-bottom: 3rem;
        padding: 2rem 0;
    }

    .page-title {
        font-size: 2.5rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        color: var(--text-color);
    }

    .page-description {
        font-size: 1.25rem;
        color: var(--text-light);
        max-width: 600px;
        margin: 0 auto;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
    }

    .feature-card {
        background-color: var(--card-bg);
        border-radius: var(--border-radius);
        box-shadow: var(--shadow-md);
        overflow: hidden;
        transition: var(--transition);
    }

    .feature-card:hover {
        transform: translateY(-0.25rem);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
    }

    .card-header {
        padding: 1.5rem;
        color: white;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .card-header i {
        font-size: 1.5rem;
    }

    .card-header h2 {
        margin: 0;
        font-size: 1.5rem;
        font-weight: 600;
    }

    .card-body {
        padding: 1.5rem;
    }

    .card-body p {
        color: var(--text-light);
        margin-bottom: 1.5rem;
    }

    .bg-primary {
        background-color: var(--primary-color);
    }

    .bg-secondary {
        background-color: var(--secondary-color);
    }

    .bg-accent {
        background-color: var(--accent-color);
    }

    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0.75rem 1.5rem;
        border-radius: var(--border-radius);
        font-weight: 500;
        text-decoration: none;
        transition: var(--transition);
        border: 2px solid transparent;
    }

    .btn-outline-primary {
        color: var(--primary-color);
        border-color: var(--primary-color);
        background-color: var(--primary-light);
    }

    .btn-outline-primary:hover {
        background-color: var(--primary-color);
        color: white;
    }

    .btn-outline-secondary {
        color: var(--secondary-color);
        border-color: var(--secondary-color);
        background-color: var(--secondary-light);
    }

    .btn-outline-secondary:hover {
        background-color: var(--secondary-color);
        color: white;
    }

    .btn-outline-accent {
        color: var(--accent-color);
        border-color: var(--accent-color);
        background-color: var(--accent-light);
    }

    .btn-outline-accent:hover {
        background-color: var(--accent-color);
        color: white;
    }

    .btn i {
        margin-left: 0.5rem;
        font-size: 0.9rem;
    }

    @media (max-width: 768px) {
        .page-title {
            font-size: 2rem;
        }
        
        .page-description {
            font-size: 1.1rem;
        }
        
        .features-grid {
            grid-template-columns: 1fr;
        }
    }
</style>