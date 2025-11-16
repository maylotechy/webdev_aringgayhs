<?php
global $pdo;
include '../config/db.php';
include '../config/security.php';
if (!is_role($pdo, $_SESSION['user_id'], 'student')) {
    // If they are NOT a student, redirect to login
    header('Location: /enrollment_system/login.php');
    exit;
}
include '../templates/header.php';

// FIX: Corrected 'u.user_id' to 'u_teacher.user_id'
$stmt = $pdo->prepare(
    "SELECT app.*, 
            u_teacher.first_name as teacher_first, 
            u_teacher.last_name as teacher_last
     FROM enrollment_applications app
     LEFT JOIN users u_teacher ON app.reviewed_by_teacher_id = u_teacher.user_id
     WHERE app.student_user_id = ?
     ORDER BY app.created_at DESC"
);
$stmt->execute([$_SESSION['user_id']]);
$applications = $stmt->fetchAll();

// Helper function to format dates
function format_app_date($date_string) {
    if (empty($date_string)) return 'N/A';
    $date = new DateTime($date_string);
    return $date->format('F j, Y \a\t g:i A');
}
?>

<!-- Custom styles for this page -->
<style>
    .main-content {
        background-color: #f8f9fa; /* Light gray background */
        min-height: 100vh;
    }
    .page-header h2 {
        font-weight: 700;
        margin-bottom: 0.25rem;
    }
    .page-header .lead {
        font-size: 1.15rem;
        color: #6c757d; /* text-muted */
    }

    .transaction-card {
        border: none;
        border-radius: 0.75rem; /* Bootstrap's 'rounded-4' */
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
        margin-bottom: 1.5rem;
        border-left: 5px solid; /* Status indicator */
    }

    .transaction-card .card-header {
        background-color: #fff;
        border-bottom: 1px solid #e9ecef;
        font-weight: 600;
        font-size: 1.1rem;
        padding: 1.25rem;
    }

    .transaction-card .card-body {
        padding: 1.25rem;
    }

    .status-badge {
        font-size: 0.9rem;
        font-weight: 600;
        padding: 0.5em 0.8em;
    }
    .form-header {
        background-color: #e7f3ff; /* Pastel blue background */
        padding: 1.5rem;
        border-radius: 0.75rem; /* Match card rounding */
    }
    .form-header h2 {
        font-weight: 700;
        margin-bottom: 0.25rem;
    }

    /* Status: Pending */
    .status-pending { border-left-color: #ffc107; }
    .status-pending .card-header { color: #856404; }

    /* Status: Approved */
    .status-approved { border-left-color: #198754; }
    .status-approved .card-header { color: #198754; }

    /* Status: Rejected */
    .status-rejected { border-left-color: #dc3545; }
    .status-rejected .card-header { color: #dc3545; }

    .no-apps-card {
        border: none;
        border-radius: 0.75rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
    }

</style>

<div class="d-flex">
    <?php include '../templates/sidebar_student.php'; ?>

    <div class="main-content">
        <div class="container-fluid p-4">

            <div class="form-header mb-4">
                <h2>My Transactions</h2>
                <p class="lead">A history of all your enrollment applications.</p>
            </div>

            <?php if (empty($applications)): ?>
                <div class="row d-flex justify-content-center mt-4">
                    <div class="col-lg-8">
                        <div class="card no-apps-card">
                            <div class="card-body p-4 p-md-5 text-center">
                                <i class="bi bi-file-earmark-text-fill text-primary" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                <h3 class="fw-600">No Applications Found</h3>
                                <p class="text-muted">
                                    You have not submitted any applications yet.
                                </p>
                                <a href="enroll.php" class="btn btn-primary mt-3">
                                    <i class="bi bi-pencil-square me-2"></i>
                                    Start Your First Application
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            <?php else: ?>

                <div class="row">
                    <div class="col-lg-10">
                        <?php foreach ($applications as $app): ?>
                            <?php
                            // Set card color based on status
                            $status_class = 'status-' . strtolower($app['status']);

                            $reviewer_name = 'N/A';
                            if (!empty($app['teacher_first']) || !empty($app['teacher_last'])) {
                                $reviewer_name = htmlspecialchars(trim($app['teacher_first'] . ' ' . $app['teacher_last']));
                            }

                            $submitted_date = format_app_date($app['created_at']);
                            $reviewed_date = format_app_date($app['updated_at']);
                            ?>

                            <div class="card transaction-card <?php echo $status_class; ?>">
                                <div class="card-header d-flex justify-content-between align-items-center">
                                    <span>Application for Grade <?php echo htmlspecialchars($app['grade_level_to_enroll']); ?></span>

                                    <?php if ($app['status'] == 'Approved'): ?>
                                        <span class="badge text-bg-success status-badge"><i class="bi bi-check-circle-fill me-2"></i>Approved</span>
                                    <?php elseif ($app['status'] == 'Rejected'): ?>
                                        <span class="badge text-bg-danger status-badge"><i class="bi bi-exclamation-triangle-fill me-2"></i>Rejected</span>
                                    <?php else: // Pending ?>
                                        <span class="badge text-bg-warning status-badge"><i class="bi bi-hourglass-split me-2"></i>Pending</span>
                                    <?php endif; ?>
                                </div>

                                <div class="card-body">
                                    <?php if ($app['status'] == 'Approved'): ?>
                                        <h5 class="card-title text-success">Congratulations! Your application is approved.</h5>
                                        <p class="card-text">Please come to the school registrar to submit your physical requirements (Report Card, Birth Certificate) as soon as possible.</p>

                                    <?php elseif ($app['status'] == 'Rejected'): ?>
                                        <h5 class="card-title text-danger">Application Status Update</h5>
                                        <p class="card-text">We regret to inform you that your application for enrollment has been rejected at this time. If you believe this is a mistake, please contact the registrar.</p>

                                    <?php else: // Pending ?>
                                        <h5 class="card-title text-warning">Application Pending Review</h5>
                                        <p class="card-text">Your application is currently being reviewed by a teacher. You will receive an update here once a decision is made.</p>
                                    <?php endif; ?>
                                </div>

                                <div class="card-footer bg-white text-muted small d-flex justify-content-between">
                                    <span>Submitted: <?php echo $submitted_date; ?></span>
                                    <span>
                                    Reviewed by: <strong><?php echo $reviewer_name; ?></strong>
                                    <?php if($app['status'] != 'Pending'): ?>
                                        (On: <?php echo $reviewed_date; ?>)
                                    <?php endif; ?>
                                </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </div>
</div>
<?php include '../templates/footer.php'; ?>

