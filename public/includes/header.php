<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Lab Scheduler - Reserve and view laboratory schedules">
    <title>Lab Scheduler - <?= htmlspecialchars($title ?? 'Home') ?></title>
    
    <!-- Favicon -->
    <link rel="icon" href="../assets/images/favicon.ico" type="image/x-icon">
    
    <!-- CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- Preload critical resources -->
    <link rel="preload" href="../assets/css/style.css" as="style">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" as="style">
    
    <style>
        /* Enhanced Header Styles */
        header {
            background: linear-gradient(135deg, #0061ff, #60afffff);
            color: white;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            position: sticky;
            top: 0;
            z-index: 1000;
            padding: 0.5rem 0;
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 1rem;
            flex-wrap: wrap;
        }
        
        .header-content h1 {
            margin: 0;
            font-size: 1.8rem;
            font-weight: 700;
            display: flex;
            align-items: center;
        }
        
        .logo {
            display: flex;
            align-items: center;
            text-decoration: none;
            color: white;
        }
        
        .logo-icon {
            font-size: 2rem;
            margin-right: 0.75rem;
            transition: transform 0.3s ease;
        }
        
        .logo:hover .logo-icon {
            transform: rotate(-15deg);
        }
        
        nav ul {
            display: flex;
            list-style: none;
            margin: 0;
            padding: 0;
            gap: 1.25rem;
        }
        
        nav a {
            color: white;
            text-decoration: none;
            font-weight: 500;
            padding: 0.75rem 0.5rem;
            position: relative;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            border-radius: 0.25rem;
        }
        
        nav a:hover {
            background-color: rgba(255,255,255,0.15);
        }
        
        nav a.active {
            background-color: rgba(255,255,255,0.25);
        }
        
        nav a i {
            margin-right: 0.5rem;
            font-size: 1.1rem;
        }
        
        .nav-pill {
            background-color: rgba(255,255,255,0.2);
            border-radius: 2rem;
            padding: 0.5rem 1.25rem;
            transition: all 0.3s ease;
        }
        
        .nav-pill:hover {
            background-color: rgba(255,255,255,0.3);
            transform: translateY(-2px);
        }
        
        /* Responsive adjustments */
        @media (max-width: 992px) {
            .header-content {
                flex-direction: column;
                gap: 1rem;
                padding: 1rem 0;
            }
            
            nav ul {
                flex-wrap: wrap;
                justify-content: center;
                gap: 0.75rem;
            }
        }
        
        @media (max-width: 576px) {
            .header-content h1 {
                font-size: 1.5rem;
            }
            
            nav a {
                padding: 0.5rem;
                font-size: 0.9rem;
            }
            
            nav a i {
                margin-right: 0.3rem;
            }
        }
    </style>
</head>
<body>
    <header>
        <div class="container header-content">
            <a href="index.php" class="logo">
                <i class="fas fa-flask logo-icon"></i>
                <h1>Lab Scheduler</h1>
            </a>
            <nav aria-label="Main navigation">
                <ul>
                    <li><a href="index.php" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
                        <i class="fas fa-home"></i> Home
                    </a></li>
                    <li><a href="make_reservation.php" class="nav-pill <?= basename($_SERVER['PHP_SELF']) === 'make_reservation.php' ? 'active' : '' ?>">
                        <i class="fas fa-plus-circle"></i> Make Reservation
                    </a></li>
                    <li><a href="view_calendar.php" class="<?= basename($_SERVER['PHP_SELF']) === 'view_calendar.php' ? 'active' : '' ?>">
                        <i class="fas fa-calendar-alt"></i> View Calendar
                    </a></li>
                    <li><a href="view_reservations.php" class="<?= basename($_SERVER['PHP_SELF']) === 'view_reservations.php' ? 'active' : '' ?>">
                        <i class="fas fa-list-check"></i> My Reservations
                    </a></li>
                </ul>
            </nav>
        </div>
    </header>

    <main class="container">