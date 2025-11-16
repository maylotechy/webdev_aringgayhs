<?php
global $pdo;
// FIX 1: Include db.php FIRST to create $pdo and start session
include '../config/db.php';
// FIX 2: Include security.php SECOND to use $pdo
include '../config/security.php';

// FIX 3: Correct security check
if (!is_role($pdo, $_SESSION['user_id'], 'teacher')) {
    header('Location: /enrollment_system/login.php');
    exit;
}

include '../templates/header.php';

// Helper function to format dates
function format_app_date($date_string) {
    if (empty($date_string)) return 'N/A';
    $date = new DateTime($date_string);
    return $date->format('F j, Y \a\t g:i A');
}

// 1. Find out what grade this teacher is assigned to
$stmt_grade = $pdo->prepare("SELECT assigned_grade_level FROM teachers WHERE user_id = ?");
$stmt_grade->execute([$_SESSION['user_id']]);
$teacher = $stmt_grade->fetch();

if (!$teacher) {
    // A teacher user exists but isn't in the 'teachers' table
    // This is a data error, so we stop.
    echo "
        <div class='alert alert-danger m-4'>
            <strong>Account Error:</strong> Your teacher account is not assigned to a grade level. 
            Please contact an administrator to have your account configured.
        </div>
    ";
    exit;
}
$assigned_grade = $teacher['assigned_grade_level'];


// --- NEW: Pagination & Search Logic ---
$search = $_GET['search'] ?? '';
$page = (int)($_GET['page'] ?? 1);
$perPage = 10; // 10 applications per page
$offset = ($page - 1) * $perPage;

// Base query and parameters
$sqlWhere = "WHERE app.grade_level_to_enroll = ? AND app.status = 'Pending'";
$params = [$assigned_grade];

// Add search condition if a search term is provided
if (!empty($search)) {
    $sqlWhere .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
}

// 2. Get TOTAL count for pagination
$sqlCount = "SELECT COUNT(app.id) 
             FROM enrollment_applications app
             JOIN users u ON app.student_user_id = u.user_id
             $sqlWhere";
$stmtCount = $pdo->prepare($sqlCount);
$stmtCount->execute($params);
$totalApps = $stmtCount->fetchColumn();
$totalPages = ceil($totalApps / $perPage);


// 3. Fetch applications for the CURRENT page
// FIX 4: Corrected JOIN from 'u.id' to 'u.user_id'
$sqlApps = "SELECT app.*, u.first_name, u.last_name, u.email 
            FROM enrollment_applications app
            JOIN users u ON app.student_user_id = u.user_id
            $sqlWhere
            ORDER BY app.created_at ASC
            LIMIT $perPage OFFSET $offset"; // LIMIT and OFFSET are safe as we cast page/perPage to int
$stmt_apps = $pdo->prepare($sqlApps);
$stmt_apps->execute($params);
$applications = $stmt_apps->fetchAll();

?>

<!-- Custom styles for this page -->
<style>
    .main-content {
        background-color: #f8f9fa;
        min-height: 100vh;
    }
    .form-header {
        background-color: #0d6efd; /* Bootstrap Primary Blue */
        color: white;
        padding: 1.5rem 2rem;
        border-radius: 0.75rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .form-header .header-text h2 {
        font-weight: 700;
        margin-bottom: 0.25rem;
        color: white;
    }
    .form-header .header-text .lead {
        color: rgba(255, 255, 255, 0.85);
    }
    .school-logo {
        max-height: 70px;
        background-color: white;
        border-radius: 50%;
        padding: 5px;
    }
    .table-card {
        border: none;
        border-radius: 0.75rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
    }
    .table-card .card-header {
        background-color: #fff;
        border-bottom: 1px solid #e9ecef;
        font-weight: 600;
        font-size: 1.1rem;
        padding: 1.25rem;
    }
    .table th {
        font-weight: 600;
        color: #495057;
        font-size: 0.9rem;
        text-transform: uppercase;
        vertical-align: middle;
    }
    .table td {
        vertical-align: middle;
    }
    .action-buttons .btn {
        margin-right: 0.25rem;
        font-weight: 600;
    }
    .no-apps-card {
        border: none;
        border-radius: 0.75rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
    }
    .search-bar {
        margin-bottom: 1.5rem;
    }

    .modal-details-grid {
        display: grid;
        grid-template-columns: 1fr 2fr; /* Label and Value */
        gap: 1rem;
    }
    .modal-details-grid dt {
        font-weight: 600;
        color: #6c757d;
    }
    .modal-details-grid dd {
        font-weight: 500;
        margin-bottom: 0;
    }
    .id-picture-modal {
        max-width: 100%;
        height: auto;
        border-radius: 0.5rem;
        border: 1px solid #dee2e6;
    }
    .modal-section-header {
        background-color: #e7f3ff; /* Pastel blue */
        padding: 0.75rem 1.25rem;
        border-radius: 0.5rem;
        font-weight: 600;
        color: #0d6efd; /* Primary blue text */
        margin-top: 1rem;
        margin-bottom: 1rem;
    }
    .modal-section-header:first-child {
        margin-top: 0;
    }

    .modal-header .modal-title {
        font-weight: 600;
    }
</style>

<div class="d-flex">
    <?php include '../templates/sidebar_teacher.php'; ?>

    <div class="main-content">
        <div class="container-fluid p-4">

            <div class="form-header mb-4">
                <div class="header-text">
                    <h2 class="mb-1">Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
                    <p class="lead mb-0">
                        Reviewing pending applications for
                        <strong>Grade <?php echo htmlspecialchars($assigned_grade); ?></strong>
                    </p>
                </div>
                <img src="/enrollment_system/img/logo.png" alt="School Logo" class="school-logo d-none d-md-block"
                     onerror="this.style.display='none'">
            </div>

            <div id="teacher-alert-msg" class="mb-3"></div>

            <div class="search-bar">
                <form method="GET" action="index.php">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
                        <button class="btn btn-primary" type="submit"><i class="bi bi-search me-2"></i>Search</button>
                        <a href="index.php" class="btn btn-outline-secondary">Clear</a>
                    </div>
                </form>
            </div>


            <?php if (empty($applications)): ?>

                <?php if (!empty($search)): ?>
                    <div class="card no-apps-card mt-4">
                        <div class="card-body p-4 p-md-5 text-center">
                            <i class="bi bi-search text-warning" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                            <h3 class="fw-600">No Results Found</h3>
                            <p class="text-muted">
                                No pending applications match your search for "<?php echo htmlspecialchars($search); ?>".
                            </p>
                            <a href="index.php" class="btn btn-primary mt-3">
                                Clear Search
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row d-flex justify-content-center mt-4">
                        <div class="col-lg-8">
                            <div class="card no-apps-card">
                                <div class="card-body p-4 p-md-5 text-center">
                                    <i class="bi bi-check2-circle text-success" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                    <h3 class="fw-600">All Caught Up!</h3>
                                    <p class="text-muted">
                                        There are no new pending applications for your grade level.
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="card table-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>
                            <i class="bi bi-hourglass-split me-2"></i>
                            Pending Applications (Showing <?php echo count($applications); ?> of <?php echo $totalApps; ?> total)
                        </span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-borderless mb-0">
                                <thead class="table-light">
                                <tr>
                                    <th scope="col">Student Name</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Submitted On</th>
                                    <th scope="col" class="text-center">Actions</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($applications as $app): ?>
                                    <tr id="app-row-<?php echo $app['id']; ?>">
                                        <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                                        <td><?php echo htmlspecialchars($app['email']); ?></td>
                                        <td><?php echo format_app_date($app['created_at']); ?></td>
                                        <td class="text-center action-buttons">

                                            <button class="btn btn-primary-subtle text-primary btn-sm btn-view"
                                                    data-id="<?php echo $app['id']; ?>"
                                                    title="View Details"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#detailsModal">
                                                <i class="bi bi-search"></i> View
                                            </button>

                                            <button class="btn btn-success-subtle text-success btn-sm btn-approve"
                                                    data-id="<?php echo $app['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>"
                                                    title="Approve"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#approveModal">
                                                <i class="bi bi-check-lg"></i> Approve
                                            </button>

                                            <button class="btn btn-danger-subtle text-danger btn-sm btn-reject"
                                                    data-id="<?php echo $app['id']; ?>"
                                                    data-name="<?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>"
                                                    title="Reject"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#rejectModal">
                                                <i class="bi bi-x-lg"></i> Reject
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Page navigation" class="mt-4">
                        <ul class="pagination justify-content-center">
                            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>">Previous</a>
                            </li>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                                <a class="page-link" href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>">Next</a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>

            <?php endif; ?>

        </div>
    </div>
</div>


<!--
==========================================================================
 VIEW DETAILS MODAL (LAYOUT UPDATED)
==========================================================================
-->
<div class="modal fade" id="detailsModal" tabindex="-1" aria-labelledby="detailsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detailsModalLabel">Application Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="modal-alert-msg" class="alert alert-danger" style="display: none;"></div>

                <div id="modal-loading-spinner" class="text-center my-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>

                <div id="modal-details-content" style="display: none;">
                    <div class="row">

                        <!-- Left Column: Student, School, and Parent Info -->
                        <div class="col-md-7">

                            <div class="modal-section-header">
                                Student Details
                            </div>
                            <h4 id="modal-student-name" class="mb-3"></h4>
                            <dl class="modal-details-grid">
                                <dt>Email</dt>
                                <dd><span id="modal-email"></span></dd>

                                <dt>LRN</dt>
                                <dd><span id="modal-lrn"></span></dd>

                                <dt>Age</dt>
                                <dd><span id="modal-age"></span></dd>

                                <dt>Gender</dt>
                                <dd><span id="modal-gender"></span></dd>

                                <dt>Address</dt>
                                <dd><span id="modal-address"></span></dd>
                            </dl>

                            <div class="modal-section-header">
                                Previous School
                            </div>
                            <dl class="modal-details-grid">
                                <dt>School Name</dt>
                                <dd><span id="modal-last-school"></span></dd>

                                <dt>Last School Year</dt>
                                <dd><span id="modal-last-school-year"></span></dd>

                                <dt>Honors/Awards</dt>
                                <dd><span id="modal-honors"></span></dd>
                            </dl>

                            <!-- MOVED: Parent Info is now here -->
                            <div class="modal-section-header">
                                Parent Information
                            </div>
                            <dl class="modal-details-grid">
                                <dt>Mother's Name</dt>
                                <dd><span id="modal-mother-name"></span></dd>
                                <dt>Occupation</dt>
                                <dd><span id="modal-mother-occ"></span></dd>

                                <dt>Father's Name</dt>
                                <dd><span id="modal-father-name"></span></dd>
                                <dt>Occupation</dt>
                                <dd><span id="modal-father-occ"></span></dd>
                            </dl>
                            <!-- End of Parent Info block -->

                        </div>

                        <!-- Right Column: ID Pic -->
                        <div class="col-md-5">
                            <div class="modal-section-header">
                                ID Picture
                            </div>
                            <img src="https://placehold.co/300x300/e9ecef/6c757d?text=Loading..." alt="Student ID" id="modal-id-picture" class="id-picture-modal mb-3">
                        </div>

                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>


<!--
==========================================================================
 CONFIRMATION MODALS
==========================================================================
-->

<!-- Approve Confirmation Modal -->
<div class="modal fade" id="approveModal" tabindex="-1" aria-labelledby="approveModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success-subtle border-0">
                <h5 class="modal-title text-success" id="approveModalLabel"><i class="bi bi-check-circle-fill me-2"></i>Confirm Approval</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to <strong>approve</strong> the application for <strong id="approve-student-name">this student</strong>?
                <p class="text-muted small mt-2">An email notification will be sent to the student.</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="confirm-approve-btn">Yes, Approve</button>
            </div>
        </div>
    </div>
</div>

<!-- Reject Confirmation Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-danger-subtle border-0">
                <h5 class="modal-title text-danger" id="rejectModalLabel"><i class="bi bi-exclamation-triangle-fill me-2"></i>Confirm Rejection</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                Are you sure you want to <strong>reject</strong> the application for <strong id="reject-student-name">this student</strong>?
                <p class="text-muted small mt-2">An email notification will be sent to the student.</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger" id="confirm-reject-btn">Yes, Reject</button>
            </div>
        </div>
    </div>
</div>


<?php include '../templates/footer.php'; ?>

