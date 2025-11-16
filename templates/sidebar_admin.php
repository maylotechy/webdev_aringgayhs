<?php
// templates/sidebar_admin.php
$current_page = basename($_SERVER['PHP_SELF']);
$page_param = $_GET['page'] ?? 'dashboard';
?>
<!--
  Modern Admin Sidebar
  - Uses a light theme
  - Includes school logo
  - Highlights active link
-->
<style>
    .admin-sidebar {
        width: 280px;
        height: 100vh;
        position: sticky;
        top: 0;
        background-color: #ffffff; /* Light background */
        border-right: 1px solid #e9ecef; /* Subtle border */
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.02);
        display: flex;
        flex-direction: column;
    }
    .admin-sidebar .sidebar-header {
        padding: 1.5rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
        border-bottom: 1px solid #e9ecef;
    }
    .admin-sidebar .sidebar-header img {
        max-height: 40px;
        background-color: #f8f9fa;
        border-radius: 50%;
    }
    .admin-sidebar .sidebar-header span {
        font-weight: 600;
        font-size: 1.2rem;
        color: #343a40;
    }
    .admin-sidebar .nav-pills {
        padding: 1rem;
    }
    .admin-sidebar .nav-link {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 0.75rem 1rem;
        font-size: 1rem;
        font-weight: 500;
        color: #495057; /* Darker gray text */
        border-radius: 0.5rem; /* rounded-3 */
        margin-bottom: 0.25rem;
        transition: background-color 0.2s ease-in-out, color 0.2s ease-in-out;
    }
    .admin-sidebar .nav-link i {
        font-size: 1.25rem;
        width: 20px;
        text-align: center;
        color: #6c757d; /* Icon color */
    }
    .admin-sidebar .nav-link:hover {
        background-color: #f1f3f5; /* Light hover */
        color: #0d6efd;
    }
    .admin-sidebar .nav-link:hover i {
        color: #0d6efd;
    }
    .admin-sidebar .nav-link.active {
        background-color: #e7f3ff; /* Pastel blue */
        color: #0d6efd; /* Primary blue */
        font-weight: 600;
    }
    .admin-sidebar .nav-link.active i {
        color: #0d6efd;
    }
    .admin-sidebar .sidebar-footer {
        margin-top: auto;
        padding: 1rem;
        border-top: 1px solid #e9ecef;
    }
    .admin-sidebar .sidebar-footer .nav-link {
        padding: 0.5rem 1rem;
    }
</style>

<div class="admin-sidebar">
    <!-- Header -->
    <div class="sidebar-header">
        <img src="/enrollment_system/img/logo.png" alt="Logo" onerror="this.style.display='none'">
        <span>Admin Panel</span>
    </div>

    <!-- Navigation Links -->
    <ul class="nav nav-pills flex-column mb-auto">
        <li class="nav-item">
            <a href="index.php?page=dashboard" class="nav-link <?php echo ($page_param == 'dashboard') ? 'active' : ''; ?>">
                <i class="bi bi-grid-fill"></i>
                Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="index.php?page=manage_teachers" class="nav-link <?php echo ($page_param == 'manage_teachers') ? 'active' : ''; ?>">
                <i class="bi bi-people-fill"></i>
                Manage Teachers
            </a>
        </li>
        <li class="nav-item">
            <a href="index.php?page=manage_students" class="nav-link <?php echo ($page_param == 'manage_students') ? 'active' : ''; ?>">
                <i class="bi bi-person-fill"></i>
                Manage Students
            </a>
        </li>
        <li class="nav-item">
            <a href="index.php?page=all_applications" class="nav-link <?php echo ($page_param == 'all_applications') ? 'active' : ''; ?>">
                <i class="bi bi-files"></i>
                All Applications
            </a>
        </li>
    </ul>

    <!-- Footer -->
    <div class="sidebar-footer">
        <a href="/enrollment_system/logout.php" class="nav-link">
            <i class="bi bi-box-arrow-left"></i>
            Logout
        </a>
    </div>
</div>