<?php
// student/index.php
global $pdo;
include '../config/db.php'; // Starts session and connects to DB
include '../config/security.php'; // Handles session unauthorized access

// --- Check Student Role ---
// Redirect if not a student
if (!is_role($pdo, $_SESSION['user_id'], 'student')) {
    // FIX: Added the project root folder '/enrollment_system/' to the redirect
    header('Location: /enrollment_system/login.php'); // Redirect to login
    exit;
}

$user_id = $_SESSION['user_id'];
$pageTitle = "Student Dashboard";

// --- Check Enrollment Status ---
// We need to know if the student has ALREADY applied
// to show them the correct welcome message.
//
$stmt = $pdo->prepare("SELECT student_user_id, status FROM enrollment_applications WHERE student_user_id = ? ORDER BY created_at DESC LIMIT 1");
$stmt->execute([$user_id]);
$application = $stmt->fetch();

?>

<?php include '../templates/header.php'; ?>

<!-- Custom Styles for this Page -->
<style>
    .main-content {
        background-color: #f8f9fa; /* A light gray background */
        min-height: 100vh;
    }

    .welcome-banner {
        /* Modern gradient background */
        background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%);
        color: white;
        padding: 2.5rem 2rem;
        border-radius: 0.75rem; /* Bootstrap's 'rounded-4' */
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.1);
    }

    /* UPDATED: Made logo circular with white background */
    .welcome-banner img {
        max-height: 80px; /* Control logo size */
        background-color: white; /* White background for logo */
        border-radius: 50%; /* Make it circular */
        padding: 5px; /* Small padding */
    }

    .welcome-banner h1 {
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    .welcome-banner p {
        font-size: 1.15rem;
        opacity: 0.9;
        margin-bottom: 0;
    }

    .status-card {
        border: none;
        border-radius: 0.75rem; /* Bootstrap's 'rounded-4' */
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.07);
        transition: transform 0.2s ease-in-out;
    }

    .status-card:hover {
        transform: translateY(-5px); /* Add a subtle lift on hover */
    }

    .status-card .card-body {
        padding: 2rem; /* More spacing inside the card */
    }

    .status-card .card-title {
        font-weight: 600;
        margin-bottom: 1rem;
    }

    /* Styles for the colored icon circles */
    .icon-container {
        font-size: 2.5rem;
        margin-right: 1.5rem;
        padding: 1.25rem;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0; /* Prevents icon from shrinking */
    }

    /* Icon Colors */
    .icon-primary { background-color: #e6f0ff; color: #0d6efd; }
    .icon-warning { background-color: #fff8e6; color: #ffc107; }
    .icon-success { background-color: #e6f9f0; color: #198754; }
    .icon-danger  { background-color: #fdf0f1; color: #dc3545; }

    .btn-lg {
        padding: 0.75rem 1.5rem;
        font-weight: 600;
    }

    /* Responsive adjustments for the banner */
    @media (max-width: 768px) {
        .welcome-banner {
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
        }
        .welcome-banner img {
            display: none; /* Hide logo on small screens to save space */
        }
        .status-card .card-body {
            flex-direction: column;
            align-items: flex-start;
        }
        .icon-container {
            margin-right: 0;
            margin-bottom: 1.5rem;
            font-size: 2rem;
            padding: 1rem;
        }
    }

</style>

<div class="d-flex">
    <!-- Sidebar -->
    <?php include '../templates/sidebar_student.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid p-4">

            <!-- Welcome Banner with Logo -->
            <div class="welcome-banner">
                <div>
                    <h1 class="page-title">Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
                    <p>This is your student dashboard. Check your enrollment status below.</p>
                </div>
                <!--
                  UPDATED: Path to logo is now root-relative
                -->
                <img src="/enrollment_system/img/logo.png" alt="School Logo"
                     onerror="this.style.display='none'"> <!-- Hide if logo is not found -->
            </div>

            <!-- Main Content Row -->
            <div class="row">
                <div class="col-lg-10 col-xl-8">

                    <!-- Status Card -->
                    <div class="card status-card">
                        <div class="card-body d-flex align-items-center">

                            <?php if (!$application): ?>
                                <!-- State 1: No Application Found -->
                                <div class="icon-container icon-primary">
                                    <i class="bi bi-file-earmark-text-fill"></i>
                                </div>
                                <div>
                                    <h4 class="card-title">You have not enrolled yet.</h4>
                                    <p class="card-text text-muted mb-3">
                                        Welcome to the new school year! To begin, please complete your enrollment application.
                                    </p>
                                    <a href="/enrollment_system/student/enroll.php" class="btn btn-primary btn-lg">
                                        Start Enrollment Application
                                    </a>
                                </div>

                            <?php elseif ($application['status'] == 'Pending'): ?>
                                <!-- State 2: Application is Pending -->
                                <div class="icon-container icon-warning">
                                    <i class_="bi bi-hourglass-split"></i>
                                </div>
                                <div>
                                    <h4 class="card-title text-warning">Your Application is Under Review</h4>
                                    <p class="card-text text-muted mb-3">
                                        Your application has been submitted and is being reviewed by a faculty member.
                                        You will be notified once your status is updated.
                                    </p>
                                    <a href="/enrollment_system/student/transaction.php" class="btn btn-outline-primary">
                                        <i class="bi bi-eye-fill me-2"></i>
                                        View Application Status
                                    </a>
                                </div>

                            <?php elseif ($application['status'] == 'Approved'): ?>
                                <!-- State 3: Application is Approved -->
                                <div class="icon-container icon-success">
                                    <i class="bi bi-check-circle-fill"></i>
                                </div>
                                <div>
                                    <h4 class="card-title text-success">Congratulations! You are Enrolled!</h4>
                                    <p class="card-text text-muted mb-3">
                                        Your application has been approved. Welcome!
                                        Please remember to pass your physical requirements at the school registrar's office.
                                    </p>
                                    <a href="/enrollment_system/student/transaction.php" class="btn btn-success">
                                        <i class="bi bi-receipt-cutoff me-2"></i>
                                        View Approved Application
                                    </a>
                                </div>

                            <?php elseif ($application['status'] == 'Rejected'): ?>
                                <!-- State 4: Application is Rejected -->
                                <div class="icon-container icon-danger">
                                    <i class="bi bi-exclamation-triangle-fill"></i>
                                </div>
                                <div>
                                    <h4 class="card-title text-danger">Application Update</h4>
                                    <p class="card-text text-muted mb-3">
                                        Unfortunately, your application was not approved.
                                        Please check your transactions for more details and comments from the faculty.
                                    </p>
                                    <a href="/enrollment_system/student/transaction.php" class="btn btn-danger">
                                        <i class="bi bi-eye-fill me-2"></i>
                                        View Details
                                    </a>
                                    <a href="/enrollment_system/student/enroll.php" class="btn btn-primary ms-2">
                                        <i class="bi bi-file-earmark-text-fill me-2"></i>
                                        Submit a New Application
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div> <!-- End Status Card -->

                </div>
            </div> <!-- End Main Content Row -->

        </div>
    </div>
</div>

<?php include '../templates/footer.php'; ?>

