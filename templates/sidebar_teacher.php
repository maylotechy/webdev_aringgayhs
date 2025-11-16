<?php
// This logic checks which page is currently active to highlight the link
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!--
    Modern Teacher Sidebar
    - Uses the same light theme as the student sidebar
    - Links to teacher-specific pages
-->
<style>
    .sidebar {
        width: 280px;
        min-height: 100vh;
        background-color: #ffffff;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        border-right: 1px solid #e9ecef;
    }
    .sidebar .nav-link {
        color: #495057; /* Dark gray text */
        font-weight: 500;
        padding: 0.75rem 1.5rem;
        display: flex;
        align-items: center;
        border-radius: 0.5rem; /* Rounded links */
        margin-bottom: 0.25rem;
    }
    .sidebar .nav-link i {
        margin-right: 0.75rem;
        font-size: 1.2rem;
        width: 24px; /* Fixed icon width for alignment */
    }
    .sidebar .nav-link:hover {
        background-color: #f8f9fa; /* Light hover */
    }
    .sidebar .nav-link.active {
        background-color: #e7f3ff; /* Pastel blue */
        color: #0d6efd; /* Primary blue */
        font-weight: 600;
    }
    .sidebar-header {
        padding: 1.5rem;
        border-bottom: 1px solid #e9ecef;
        margin-bottom: 1rem;
    }
    .sidebar-header img {
        max-height: 40px;
    }
    .sidebar-footer {
        border-top: 1px solid #e9ecef;
        padding-top: 1rem;
        margin-top: 1rem;
    }
    .user-info {
        padding: 0 1.5rem 1rem 1.5rem;
        font-weight: 600;
        color: #343a40;
        display: flex;
        align-items: center;
    }
    .user-info i {
        font-size: 1.5rem;
        margin-right: 0.75rem;
        color: #0d6efd;
    }
</style>

<div class="d-flex flex-column flex-shrink-0 p-3 sidebar">
    <div class="sidebar-header d-flex align-items-center">
        <a href="/enrollment_system/teacher/index.php" class="d-flex align-items-center text-dark text-decoration-none">
            <img src="/enrollment_system/img/logo.png" alt="Logo" class="me-2"
                 onerror="this.src='https://placehold.co/100x40/0d6efd/white?text=Logo&font=inter'">
            <span class="fs-5 fw-bold">Teacher Portal</span>
        </a>
    </div>


    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item">
            <a href="/enrollment_system/teacher/index.php" class="nav-link <?php echo ($current_page == 'index.php') ? 'active' : ''; ?>">
                <i class="bi bi-person-video3"></i>
                Applications
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <a href="/enrollment_system/logout.php" class="nav-link">
            <i class="bi bi-box-arrow-left"></i>
            Logout
        </a>
    </div>
</div>
