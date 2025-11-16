<?php
// This logic checks which page is currently active to highlight the link
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Custom Sidebar Styles -->
<style>
    .sidebar {
        width: 280px;
        min-height: 100vh;
        background-color: #ffffff; /* Clean white background */
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05); /* Softer shadow */
        transition: all 0.3s;
        border-right: 1px solid #e9ecef;
    }

    .sidebar-header {
        padding: 1.5rem 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.75rem; /* Space between logo and text */
        border-bottom: 1px solid #e9ecef;
    }

    .sidebar-header img {
        height: 40px; /* Logo height */
        border-radius: 6px;
    }

    .sidebar-header .fs-4 {
        font-weight: 600;
        color: #212529; /* Dark text */
    }

    .sidebar .nav-link {
        font-size: 1rem;
        font-weight: 500;
        color: #495057; /* Standard nav text color */
        padding: 0.85rem 1.25rem;
        margin: 0.25rem 0.75rem; /* Margin for spacing */
        border-radius: 0.5rem; /* Rounded corners for links */
        display: flex;
        align-items: center;
        gap: 0.75rem; /* Space between icon and text */
        transition: all 0.2s ease-in-out;
    }

    .sidebar .nav-link i {
        font-size: 1.1rem;
        line-height: 1;
        color: #6c757d; /* Icon color */
        transition: all 0.2s ease-in-out;
    }

    .sidebar .nav-link:hover {
        background-color: #f8f9fa; /* Light hover effect */
        color: #0d6efd; /* Blue text on hover */
    }

    .sidebar .nav-link:hover i {
        color: #0d6efd; /* Blue icon on hover */
    }

    .sidebar .nav-link.active {
        background-color: #e6f0ff; /* Light blue for active link */
        color: #0d6efd; /* Dark blue for active text */
        font-weight: 600;
    }

    .sidebar .nav-link.active i {
        color: #0d6efd; /* Dark blue for active icon */
    }

    .sidebar .sidebar-footer {
        padding: 1.25rem;
        border-top: 1px solid #e9ecef;
    }

    .sidebar .user-info {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0 0.75rem 1.25rem 0.75rem; /* Padding for user info */
        color: #343a40;
        font-weight: 500;
    }

    .sidebar .user-info i {
        font-size: 1.5rem;
        color: #6c757d;
    }

    .sidebar .logout-link {
        color: #dc3545; /* Red logout color */
        font-weight: 500;
    }
    .sidebar .logout-link:hover {
        background-color: #fdf0f1; /* Light red hover */
    }

</style>


<div class="d-flex flex-column flex-shrink-0 sidebar">

    <!-- Sidebar Header with Logo -->
    <a href="/enrollment_system/student/index.php" class="d-flex align-items-center text-decoration-none sidebar-header">
        <img src="../img/logo.png" alt="Logo" onerror="this.style.display='none'">
        <span class="fs-4">Student Portal</span>
    </a>



    <!-- Navigation Links -->
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item">
            <a href="/enrollment_system/student/index.php" class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <i class="bi bi-house-door-fill"></i>
                Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="/enrollment_system/student/enroll.php" class="nav-link <?php echo ($current_page == 'enroll.php') ? 'active' : ''; ?>">
                <i class="bi bi-pencil-square"></i>
                Enrollment
            </a>
        </li>
        <li class="nav-item">
            <a href="/enrollment_system/student/transaction.php" class="nav-link <?php echo ($current_page == 'transaction.php') ? 'active' : ''; ?>">
                <i class="bi bi-card-list"></i>
                My Transactions
            </a>
        </li>
    </ul>

    <!-- Footer / Logout -->
    <div class="sidebar-footer">
        <a href="/enrollment_system/logout.php" class="nav-link logout-link">
            <i class="bi bi-box-arrow-left"></i>
            Logout
        </a>
    </div>
</div>
