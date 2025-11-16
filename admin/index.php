<?php
global $pdo;
// 1. Include db.php FIRST
include '../config/db.php';
// 2. Include security.php SECOND
include '../config/security.php';

// 3. Security Check: Only 'admin'
if (!is_role($pdo, $_SESSION['user_id'], 'admin')) {
    header('Location: /enrollment_system/login.php');
    exit;
}

$pageTitle = "Admin Dashboard";
include '../templates/header.php';

// 4. Get current page from URL, default to 'dashboard'
$page = $_GET['page'] ?? 'dashboard';

// Helper function to format dates
function format_admin_date($date_string) {
    if (empty($date_string)) return 'N/A';
    $date = new DateTime($date_string);
    return $date->format('F j, Y');
}
?>

    <!-- Custom styles for this page -->
    <style>
        .main-content {
            background-color: #f8f9fa;
            min-height: 100vh;
            flex-grow: 1; /* Ensure it fills remaining space */
        }
        .welcome-banner {
            background: #0d6efd;
            color: white;
            padding: 1.5rem 2rem;
            border-radius: 0.75rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        .welcome-banner h2 { font-weight: 700; margin-bottom: 0.25rem; }
        .welcome-banner p { color: rgba(255, 255, 255, 0.85); margin-bottom: 0; }
        .welcome-banner img {
            max-height: 70px;
            background-color: white;
            border-radius: 50%;
            padding: 5px;
        }
        .form-card, .table-card {
            border: none;
            border-radius: 0.75rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
        }
        .form-card .card-header, .table-card .card-header {
            background-color: #fff;
            border-bottom: 1px solid #e9ecef;
            font-weight: 600;
            font-size: 1.1rem;
            padding: 1.25rem;
        }
        .profile-img-preview {
            max-width: 150px;
            height: 150px;
            border-radius: 50%;
            border: 2px solid #e9ecef;
            object-fit: cover;
            margin-top: 10px;
        }
        .teacher-list-img, .student-list-img { /* Added student-list-img */
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
        }
        .table th {
            font-weight: 600;
            font-size: 0.9rem;
            text-transform: uppercase;
            vertical-align: middle;
        }
        .table td {
            vertical-align: middle;
        }

        /* --- NEW STYLES FOR STATS --- */
        .stat-card {
            border: none;
            border-radius: 0.75rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.75rem 1.5rem rgba(0, 0, 0, 0.07);
        }
        .stat-icon {
            font-size: 3rem; /* Updated size */
            display: inline-flex;
            align-items: center;
            justify-content: center;
            /* Removed padding, border-radius */
        }
        .stat-value { font-weight: 700; font-size: 2.5rem; margin-bottom: 0; }
        .stat-label { font-size: 1rem; color: #6c757d; margin-bottom: 0; }

        /* UPDATED: Removed background-color */
        .icon-students { color: #0d6efd; } /* Blue */
        .icon-teachers { color: #3f51b5; } /* Indigo */
        .icon-pending { color: #ffc107; } /* Yellow */
        .icon-approved { color: #198754; } /* Green */
        /* --- END NEW STYLES --- */

        /* --- NEW: AVATAR FALLBACK --- */
        .avatar-fallback {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            color: white;
            font-weight: 600;
            font-size: 1.1rem; /* Smaller font for avatar */
            line-height: 1;
        }

    </style>

    <div class="d-flex">
        <?php include '../templates/sidebar_admin.php'; ?>

        <div class="main-content">
            <div class="container-fluid p-4">

                <!-- Page Header -->
                <div class="welcome-banner">
                    <div>
                        <h2>Welcome, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h2>
                        <p>This is the Admin Dashboard. Manage all users and applications from here.</p>
                    </div>
                    <img src="/enrollment_system/img/logo.png" alt="School Logo" class="school-logo d-none d-md-block"
                         onerror="this.style.display='none'">
                </div>

                <!-- This div is where AJAX responses will appear -->
                <div id="admin-alert-msg" class="mb-3"></div>

                <!-- Page Content Router -->
                <?php
                // We use a simple include system to show different pages
                switch ($page) {
                    case 'manage_teachers':
                        // --- Fetch all teachers for the list ---
                        $search = $_GET['search'] ?? '';
                        $page_num = (int)($_GET['p'] ?? 1);
                        $perPage = 10;
                        $offset = ($page_num - 1) * $perPage;

                        $sqlWhere = "WHERE u.role = 'teacher'";
                        $params = [];

                        if (!empty($search)) {
                            $sqlWhere .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
                            $search_param = "%$search%";
                            $params[] = $search_param;
                            $params[] = $search_param;
                            $params[] = $search_param;
                        }

                        // Get total count
                        $sqlCount = "SELECT COUNT(u.user_id) FROM users u $sqlWhere";
                        $stmtCount = $pdo->prepare($sqlCount);
                        $stmtCount->execute($params);
                        $totalTeachers = $stmtCount->fetchColumn();
                        $totalPages = ceil($totalTeachers / $perPage);

                        // Get paginated results
                        $sqlTeachers = "SELECT u.user_id, u.first_name, u.last_name, u.email, u.created_at, u.profile_picture_path, t.assigned_grade_level 
                                    FROM users u
                                    LEFT JOIN teachers t ON u.user_id = t.user_id
                                    $sqlWhere
                                    ORDER BY u.created_at DESC
                                    LIMIT $perPage OFFSET $offset";
                        $stmtTeachers = $pdo->prepare($sqlTeachers);
                        $stmtTeachers->execute($params);
                        $teachers = $stmtTeachers->fetchAll();
                        ?>

                        <!-- "Add Teacher" Form Card -->
                        <div class="card form-card mb-4" id="add-teacher-section">
                            <div class="card-header">
                                <i class="bi bi-person-plus-fill me-2"></i>Add New Teacher
                            </div>
                            <div class="card-body p-4">
                                <!-- UPDATED: Added enctype for file upload -->
                                <form id="add-teacher-form" enctype="multipart/form-data">
                                    <div class="row">
                                        <div class="col-md-9">
                                            <div class="row">
                                                <div class="col-md-6 mb-3"><label class="form-label">First Name</label><input type="text" name="first_name" class="form-control" required></div>
                                                <div class="col-md-6 mb-3"><label class="form-label">Last Name</label><input type="text" name="last_name" class="form-control" required></div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
                                                <div class="col-md-6 mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6 mb-3">
                                                    <label class="form-label">Assign to Grade Level</label>
                                                    <select name="assigned_grade_level" class="form-select" required>
                                                        <option value="">Select Grade...</option>
                                                        <option value="7">Grade 7</option>
                                                        <option value="8">Grade 8</option>
                                                        <option value="9">Grade 9</option>
                                                        <option value="10">Grade 10</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-3 text-center">
                                            <label class="form-label">Profile Picture</label>
                                            <input type="file" name="profile_picture" class="form-control" accept="image/png, image/jpeg">
                                            <img src="https://placehold.co/150x150/e9ecef/6c757d?text=Preview" alt="Profile Preview" class="profile-img-preview mt-2">
                                        </div>
                                    </div>
                                    <hr class="my-3">
                                    <button type="submit" class="btn btn-primary btn-lg">
                                        <i class="bi bi-check-circle-fill me-2"></i>Add Teacher
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- "Manage Teachers" List Card -->
                        <div class="card table-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-people-fill me-2"></i>Manage Teachers (<?php echo $totalTeachers; ?>)</span>
                                <form method="GET" action="index.php" class="d-flex mb-0" style="width: 300px;">
                                    <input type="hidden" name="page" value="manage_teachers">
                                    <input type="text" class="form-control form-control-sm" name="search" placeholder="Search teachers..." value="<?php echo htmlspecialchars($search); ?>">
                                    <button class="btn btn-primary btn-sm ms-2" type="submit">Search</button>
                                </form>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover table-borderless mb-0">
                                        <thead class="table-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Grade Assigned</th>
                                            <th>Date Added</th>
                                            <th>Actions</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php if (empty($teachers)): ?>
                                            <tr><td colspan="5" class="text-center p-4 text-muted">No teachers found.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($teachers as $teacher): ?>
                                            <tr id="user-row-<?php echo $teacher['user_id']; ?>">
                                                <td>
                                                    <!-- UPDATED: Avatar Fallback Logic -->
                                                    <?php if (!empty($teacher['profile_picture_path'])): ?>
                                                        <img src="/enrollment_system/<?php echo htmlspecialchars($teacher['profile_picture_path']); ?>"
                                                             alt="<?php echo htmlspecialchars($teacher['first_name']); ?>" class="teacher-list-img me-2">
                                                    <?php else:
                                                        // Create a fallback avatar
                                                        $first_char = strtoupper(substr($teacher['first_name'], 0, 1));
                                                        $colors = ['#0d6efd', '#6f42c1', '#198754', '#ffc107', '#dc3545', '#fd7e14'];
                                                        $color_index = ord($first_char) % count($colors);
                                                        $fallback_style = "background-color: {$colors[$color_index]};";
                                                        ?>
                                                        <span class="teacher-list-img me-2 avatar-fallback" style="<?php echo $fallback_style; ?>">
                                                            <?php echo htmlspecialchars($first_char); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($teacher['email']); ?></td>
                                                <td>Grade <?php echo htmlspecialchars($teacher['assigned_grade_level']); ?></td>
                                                <td><?php echo format_admin_date($teacher['created_at']); ?></td>
                                                <td>
                                                    <!-- UPDATED: Buttons now trigger modals -->
                                                    <button class="btn btn-primary-subtle text-primary btn-sm btn-admin-edit" title="Edit"
                                                            data-bs-toggle="modal" data-bs-target="#editTeacherModal"
                                                            data-user-id="<?php echo $teacher['user_id']; ?>">
                                                        <i class="bi bi-pencil-fill"></i>
                                                    </button>
                                                    <button class="btn btn-danger-subtle text-danger btn-sm btn-admin-delete" title="Delete"
                                                            data-bs-toggle="modal" data-bs-target="#deleteUserModal"
                                                            data-user-id="<?php echo $teacher['user_id']; ?>"
                                                            data-user-name="<?php echo htmlspecialchars($teacher['first_name'] . ' ' . $teacher['last_name']); ?>"
                                                            data-user-role="teacher">
                                                        <i class="bi bi-trash-fill"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination for Teacher List -->
                        <?php if ($totalPages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?php echo ($i == $page_num) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=manage_teachers&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>

                        <?php
                        break;
                    case 'manage_students':
                        // --- NEW: MANAGE STUDENTS LOGIC ---
                        $search = $_GET['search'] ?? '';
                        $page_num = (int)($_GET['p'] ?? 1);
                        $perPage = 10;
                        $offset = ($page_num - 1) * $perPage;

                        $sqlWhere = "WHERE u.role = 'student'";
                        $params = [];

                        if (!empty($search)) {
                            $sqlWhere .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
                            $search_param = "%$search%";
                            $params[] = $search_param;
                            $params[] = $search_param;
                            $params[] = $search_param;
                        }

                        // Get total count
                        $sqlCount = "SELECT COUNT(u.user_id) FROM users u $sqlWhere";
                        $stmtCount = $pdo->prepare($sqlCount);
                        $stmtCount->execute($params);
                        $totalStudents = $stmtCount->fetchColumn();
                        $totalPages = ceil($totalStudents / $perPage);

                        // Get paginated results
                        $sqlStudents = "SELECT u.user_id, u.first_name, u.last_name, u.email, u.created_at, u.is_verified, u.profile_picture_path
                                    FROM users u
                                    $sqlWhere
                                    ORDER BY u.created_at DESC
                                    LIMIT $perPage OFFSET $offset";
                        $stmtStudents = $pdo->prepare($sqlStudents);
                        $stmtStudents->execute($params);
                        $students = $stmtStudents->fetchAll();
                        ?>

                        <!-- "Manage Students" List Card -->
                        <div class="card table-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-people-fill me-2"></i>Manage Students (<?php echo $totalStudents; ?>)</span>
                                <form method="GET" action="index.php" class="d-flex mb-0" style="width: 300px;">
                                    <input type="hidden" name="page" value="manage_students">
                                    <input type="text" class="form-control form-control-sm" name="search" placeholder="Search students..." value="<?php echo htmlspecialchars($search); ?>">
                                    <button class="btn btn-primary btn-sm ms-2" type="submit">Search</button>
                                </form>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover table-borderless mb-0">
                                        <thead class="table-light">
                                        <tr>
                                            <th>Name</th>
                                            <th>Email</th>
                                            <th>Verified</th>
                                            <th>Date Registered</th>
                                            <th>Actions</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php if (empty($students)): ?>
                                            <tr><td colspan="5" class="text-center p-4 text-muted">No students found.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($students as $student): ?>
                                            <tr id="user-row-<?php echo $student['user_id']; ?>">
                                                <td>
                                                    <!-- UPDATED: Avatar Fallback Logic -->
                                                    <?php if (!empty($student['profile_picture_path'])): ?>
                                                        <img src="/enrollment_system/<?php echo htmlspecialchars($student['profile_picture_path']); ?>"
                                                             alt="<?php echo htmlspecialchars($student['first_name']); ?>" class="student-list-img me-2">
                                                    <?php else:
                                                        // Create a fallback avatar
                                                        $first_char = strtoupper(substr($student['first_name'], 0, 1));
                                                        $colors = ['#0d6efd', '#6f42c1', '#198754', '#ffc107', '#dc3545', '#fd7e14'];
                                                        $color_index = ord($first_char) % count($colors);
                                                        $fallback_style = "background-color: {$colors[$color_index]};";
                                                        ?>
                                                        <span class="student-list-img me-2 avatar-fallback" style="<?php echo $fallback_style; ?>">
                                                            <?php echo htmlspecialchars($first_char); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                    <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($student['email']); ?></td>
                                                <td>
                                                    <?php if ($student['is_verified']): ?>
                                                        <span class="badge text-bg-success">Verified</span>
                                                    <?php else: ?>
                                                        <span class="badge text-bg-warning">Not Verified</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo format_admin_date($student['created_at']); ?></td>
                                                <td>
                                                    <!-- UPDATED: Buttons now trigger modals -->
                                                    <button class="btn btn-primary-subtle text-primary btn-sm btn-admin-edit" title="Edit"
                                                            data-bs-toggle="modal" data-bs-target="#editStudentModal"
                                                            data-user-id="<?php echo $student['user_id']; ?>">
                                                        <i class="bi bi-pencil-fill"></i>
                                                    </button>
                                                    <button class="btn btn-danger-subtle text-danger btn-sm btn-admin-delete" title="Delete"
                                                            data-bs-toggle="modal" data-bs-target="#deleteUserModal"
                                                            data-user-id="<?php echo $student['user_id']; ?>"
                                                            data-user-name="<?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?>"
                                                            data-user-role="student">
                                                        <i class="bi bi-trash-fill"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination for Student List -->
                        <?php if ($totalPages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?php echo ($i == $page_num) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=manage_students&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>

                        <?php
                        break;
                    case 'all_applications':
                        // --- NEW: ALL APPLICATIONS LOGIC ---
                        $search = $_GET['search'] ?? '';
                        $page_num = (int)($_GET['p'] ?? 1);
                        $perPage = 10;
                        $offset = ($page_num - 1) * $perPage;

                        // Base query and parameters
                        $sqlWhere = "WHERE 1=1"; // Start with a true condition
                        $params = [];

                        if (!empty($search)) {
                            // Search by name, email, or status
                            $sqlWhere .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR app.status LIKE ?)";
                            $search_param = "%$search%";
                            $params[] = $search_param;
                            $params[] = $search_param;
                            $params[] = $search_param;
                            $params[] = $search_param;
                        }

                        // Get total count
                        $sqlCount = "SELECT COUNT(app.id) 
                                 FROM enrollment_applications app
                                 JOIN users u ON app.student_user_id = u.user_id
                                 $sqlWhere";
                        $stmtCount = $pdo->prepare($sqlCount);
                        $stmtCount->execute($params);
                        $totalApplications = $stmtCount->fetchColumn();
                        $totalPages = ceil($totalApplications / $perPage);

                        // Get paginated results
                        $sqlApps = "SELECT app.*, u.first_name, u.last_name, u.email
                                FROM enrollment_applications app
                                JOIN users u ON app.student_user_id = u.user_id
                                $sqlWhere
                                ORDER BY app.created_at DESC
                                LIMIT $perPage OFFSET $offset";
                        $stmtApps = $pdo->prepare($sqlApps);
                        $stmtApps->execute($params);
                        $applications = $stmtApps->fetchAll();
                        ?>

                        <!-- "All Applications" List Card -->
                        <div class="card table-card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-files me-2"></i>All Applications (<?php echo $totalApplications; ?>)</span>
                                <form method="GET" action="index.php" class="d-flex mb-0" style="width: 300px;">
                                    <input type="hidden" name="page" value="all_applications">
                                    <input type="text" class="form-control form-control-sm" name="search" placeholder="Search by name, email, status..." value="<?php echo htmlspecialchars($search); ?>">
                                    <button class="btn btn-primary btn-sm ms-2" type="submit">Search</button>
                                </form>
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover table-borderless mb-0">
                                        <thead class="table-light">
                                        <tr>
                                            <th>Student Name</th>
                                            <th>Email</th>
                                            <th>Grade</th>
                                            <th>Status</th>
                                            <th>Date Submitted</th>
                                            <th>Actions</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php if (empty($applications)): ?>
                                            <tr><td colspan="6" class="text-center p-4 text-muted">No applications found.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($applications as $app): ?>
                                            <tr id="app-row-<?php echo $app['id']; ?>">
                                                <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                                                <td><?php echo htmlspecialchars($app['email']); ?></td>
                                                <td>Grade <?php echo htmlspecialchars($app['grade_level_to_enroll']); ?></td>
                                                <td>
                                                    <?php if ($app['status'] == 'Approved'): ?>
                                                        <span class="badge text-bg-success">Approved</span>
                                                    <?php elseif ($app['status'] == 'Rejected'): ?>
                                                        <span class="badge text-bg-danger">Rejected</span>
                                                    <?php else: ?>
                                                        <span class="badge text-bg-warning">Pending</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo format_admin_date($app['created_at']); ?></td>
                                                <td>

                                                    <!-- NEW: Edit Application Button -->
                                                    <button class="btn btn-info-subtle text-info btn-sm btn-admin-edit-app" title="Edit Application Details"
                                                            data-bs-toggle="modal" data-bs-target="#editApplicationModal"
                                                            data-app-id="<?php echo $app['id']; ?>">
                                                        <i class="bi bi-pencil-fill"></i>
                                                    </button>
                                                    <!-- UPDATED: Buttons now trigger modals -->
                                                    <button class="btn btn-danger-subtle text-danger btn-sm btn-admin-delete-app" title="Delete"
                                                            data-bs-toggle="modal" data-bs-target="#deleteUserModal"
                                                            data-app-id="<?php echo $app['id']; ?>"
                                                            data-user-name="Application #<?php echo $app['id']; ?>"
                                                            data-user-role="application">
                                                        <i class="bi bi-trash-fill"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Pagination for All Applications List -->
                        <?php if ($totalPages > 1): ?>
                        <nav class="mt-4">
                            <ul class="pagination justify-content-center">
                                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                    <li class="page-item <?php echo ($i == $page_num) ? 'active' : ''; ?>">
                                        <a class="page-link" href="?page=all_applications&p=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>"><?php echo $i; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>

                        <?php
                        break;
                    default:
                        // 'dashboard' case

                        // --- 1. Fetch Stats ---
                        $stmt_students = $pdo->query("SELECT COUNT(user_id) FROM users WHERE role = 'student'");
                        $total_students = $stmt_students->fetchColumn();

                        $stmt_teachers = $pdo->query("SELECT COUNT(user_id) FROM users WHERE role = 'teacher'");
                        $total_teachers = $stmt_teachers->fetchColumn();

                        $stmt_pending = $pdo->query("SELECT COUNT(id) FROM enrollment_applications WHERE status = 'Pending'");
                        $total_pending = $stmt_pending->fetchColumn();

                        $stmt_approved = $pdo->query("SELECT COUNT(id) FROM enrollment_applications WHERE status = 'Approved'");
                        $total_approved = $stmt_approved->fetchColumn();

                        // --- 2. Fetch Recent Pending Applications ---
                        $stmt_recent = $pdo->prepare(
                            "SELECT app.*, u.first_name, u.last_name 
                         FROM enrollment_applications app
                         JOIN users u ON app.student_user_id = u.user_id
                         WHERE app.status = 'Pending'
                         ORDER BY app.created_at DESC
                         LIMIT 5"
                        );
                        $stmt_recent->execute();
                        $recent_apps = $stmt_recent->fetchAll();
                        ?>
                        <!-- Stats Cards -->
                        <div class="row g-4 mb-4">
                            <div class="col-md-6 col-xl-3">
                                <div class="card stat-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <!-- UPDATED: Added me-3 and removed ms-3 from div below -->
                                            <div class="stat-icon icon-students me-3"><i class="bi bi-people-fill"></i></div>
                                            <div>
                                                <h3 class="stat-value"><?php echo $total_students; ?></h3>
                                                <p class="stat-label">Total Students</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-xl-3">
                                <div class="card stat-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <!-- UPDATED: Added me-3 and removed ms-3 from div below -->
                                            <div class="stat-icon icon-teachers me-3"><i class="bi bi-person-video3"></i></div>
                                            <div>
                                                <h3 class="stat-value"><?php echo $total_teachers; ?></h3>
                                                <p class="stat-label">Total Teachers</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-xl-3">
                                <div class="card stat-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <!-- UPDATED: Added me-3 and removed ms-3 from div below -->
                                            <div class="stat-icon icon-pending me-3"><i class="bi bi-hourglass-split"></i></div>
                                            <div>
                                                <h3 class="stat-value"><?php echo $total_pending; ?></h3>
                                                <p class="stat-label">Pending Applications</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6 col-xl-3">
                                <div class="card stat-card h-100">
                                    <div class="card-body">
                                        <div class="d-flex align-items-center">
                                            <!-- UPDATED: Added me-3 and removed ms-3 from div below -->
                                            <div class="stat-icon icon-approved me-3"><i class="bi bi-check-circle-fill"></i></div>
                                            <div>
                                                <h3 class="stat-value"><?php echo $total_approved; ?></h3>
                                                <p class="stat-label">Total Approved</p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Recent Pending Applications List -->
                        <div class="card table-card">
                            <div class="card-header">
                                <i class="bi bi-clock-history me-2"></i>Recent Pending Applications
                            </div>
                            <div class="card-body p-0">
                                <div class="table-responsive">
                                    <table class="table table-hover table-borderless mb-0">
                                        <thead class="table-light">
                                        <tr>
                                            <th>Student Name</th>
                                            <th>Grade</th>
                                            <th>Submitted On</th>
                                            <th>Action</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        <?php if (empty($recent_apps)): ?>
                                            <tr><td colspan="4" class="text-center p-4 text-muted">No pending applications found.</td></tr>
                                        <?php endif; ?>
                                        <?php foreach ($recent_apps as $app): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></td>
                                                <td>Grade <?php echo htmlspecialchars($app['grade_level_to_enroll']); ?></td>
                                                <td><?php echo format_admin_date($app['created_at']); ?></td>
                                                <td>
                                                    <a href="index.php?page=all_applications" class="btn btn-primary-subtle text-primary btn-sm">View</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <?php if (!empty($recent_apps)): ?>
                                <div class="card-footer text-center bg-white border-0 pt-3">
                                    <a href="index.php?page=all_applications" class="text-primary fw-bold">View All Applications...</a>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php
                        break;
                }
                ?>

            </div> <!-- /.container-fluid -->
        </div> <!-- /.main-content -->
    </div> <!-- /.d-flex -->


    <!--
    ==========================================================================
     MODALS
    ==========================================================================
    -->

    <!-- NEW: Edit Teacher Modal -->
    <div class="modal fade" id="editTeacherModal" tabindex="-1" aria-labelledby="editTeacherModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editTeacherModalLabel">Edit Teacher</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="edit-teacher-form" enctype="multipart/form-data">
                    <div class="modal-body">
                        <!-- Alert for modal errors -->
                        <div id="edit-teacher-alert-msg" class="mb-3"></div>
                        <!-- Spinner -->
                        <div id="edit-teacher-spinner" class="text-center my-5">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </div>
                        <!-- Form Content (hidden by default) -->
                        <div id="edit-teacher-content" style="display: none;">
                            <input type="hidden" name="user_id" id="edit-user-id">
                            <input type="hidden" name="action" value="update_teacher">
                            <div class="row">
                                <div class="col-md-9">
                                    <div class="row">
                                        <div class="col-md-6 mb-3"><label class="form-label">First Name</label><input type="text" name="first_name" id="edit-first-name" class="form-control" required></div>
                                        <div class="col-md-6 mb-3"><label class="form-label">Last Name</label><input type="text" name="last_name" id="edit-last-name" class="form-control" required></div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" name="email" id="edit-email" class="form-control" required></div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Assign to Grade Level</label>
                                            <select name="assigned_grade_level" id="edit-assigned-grade-level" class="form-select" required>
                                                <option value="">Select Grade...</option>
                                                <option value="7">Grade 7</option>
                                                <option value="8">Grade 8</option>
                                                <option value="9">Grade 9</option>
                                                <option value="10">Grade 10</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">New Password (Optional)</label>
                                            <input type="password" name="password" class="form-control" placeholder="Leave blank to keep same password">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 text-center">
                                    <label class="form-label">Profile Picture</label>
                                    <input type="file" name="profile_picture" class="form-control" accept="image/png, image/jpeg">
                                    <img src="https" alt="Profile Preview" id="edit-profile-img-preview" class="profile-img-preview mt-2">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- NEW: Edit Student Modal -->
    <div class="modal fade" id="editStudentModal" tabindex="-1" aria-labelledby="editStudentModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editStudentModalLabel">Edit Student</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="edit-student-form" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div id="edit-student-alert-msg" class="mb-3"></div>
                        <div id="edit-student-spinner" class="text-center my-5">
                            <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                        </div>
                        <div id="edit-student-content" style="display: none;">
                            <input type="hidden" name="user_id" id="edit-student-user-id">
                            <input type="hidden" name="action" value="update_student">
                            <div class="row">
                                <div class="col-md-9">
                                    <div class="row">
                                        <div class="col-md-6 mb-3"><label class="form-label">First Name</label><input type="text" name="first_name" id="edit-student-first-name" class="form-control" required></div>
                                        <div class="col-md-6 mb-3"><label class="form-label">Last Name</label><input type="text" name="last_name" id="edit-student-last-name" class="form-control" required></div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3"><label class="form-label">Email</label><input type="email" name="email" id="edit-student-email" class="form-control" required></div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Account Verified</label>
                                            <select name="is_verified" id="edit-student-is-verified" class="form-select" required>
                                                <option value="1">Yes, Verified</option>
                                                <option value="0">No, Not Verified</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">New Password (Optional)</label>
                                            <input type="password" name="password" class="form-control" placeholder="Leave blank to keep same password">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3 text-center">
                                    <label class="form-label">Profile Picture</label>
                                    <input type="file" name="profile_picture" class="form-control" accept="image/png, image/jpeg">
                                    <img src="https" alt="Profile Preview" id="edit-student-profile-img-preview" class="profile-img-preview mt-2">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- NEW: Edit Application Modal (Added the missing modal structure) -->
    <div class="modal fade" id="editApplicationModal" tabindex="-1" aria-labelledby="editApplicationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="editApplicationModalLabel">Edit Enrollment Application Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="edit-application-form">
                    <div class="modal-body">
                        <div id="edit-application-alert-msg" class="mb-3"></div>
                        <div id="edit-application-spinner" class="text-center my-5">
                            <div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>
                        </div>
                        <div id="edit-application-content" style="display: none;">
                            <input type="hidden" name="app_id" id="edit-app-id">
                            <input type="hidden" name="action" value="update_application">
                            <!-- NEW: Hidden field to ensure Status is submitted, as PHP likely requires it. -->
                            <input type="hidden" name="status" id="edit-app-status-hidden">

                            <h6 class="mb-3 text-primary">Application Details for: <strong id="edit-app-student-name"></strong></h6>
                            <hr>
                            <div class="row g-3">
                                <!-- REMOVED: The ability to change application status. Only Teachers can do this. -->
                                <div class="col-md-4">
                                    <label class="form-label">Current LRN</label>
                                    <input type="text" name="lrn" id="edit-app-lrn" class="form-control">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Grade Level to Enroll</label>
                                    <select name="grade_level_to_enroll" id="edit-app-grade-level" class="form-select" required>
                                        <option value="7">Grade 7</option>
                                        <option value="8">Grade 8</option>
                                        <option value="9">Grade 9</option>
                                        <option value="10">Grade 10</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Age</label>
                                    <input type="number" name="age" id="edit-app-age" class="form-control" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label">Gender</label>
                                    <select name="gender" id="edit-app-gender" class="form-select" required>
                                        <option value="Male">Male</option>
                                        <option value="Female">Female</option>
                                        <option value="Other">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Address</label>
                                    <input type="text" name="address" id="edit-app-address" class="form-control" required>
                                </div>
                            </div>
                            <h6 class="mt-4 mb-3 text-primary">Family/School Background</h6>
                            <hr>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Mother's Full Name</label>
                                    <input type="text" name="mother_name" id="edit-app-mother-name" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Father's Full Name</label>
                                    <input type="text" name="father_name" id="edit-app-father-name" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Last School Attended</label>
                                    <input type="text" name="last_school_attended" id="edit-app-last-school" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Last School Year</label>
                                    <input type="text" name="last_school_year" id="edit-app-last-school-year" class="form-control" required>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Honors/Awards Received</label>
                                    <textarea name="honors" id="edit-app-honors" class="form-control" rows="3"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-primary">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <!-- NEW: Delete Confirmation Modal (Universal) -->
    <div class="modal fade" id="deleteUserModal" tabindex="-1" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="deleteUserModalLabel">Confirm Deletion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Are you sure you want to delete <strong id="delete-item-name">this item</strong>?</p>
                    <p class="text-danger">This action is permanent and cannot be undone.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <!-- This button will be given data attributes by JS -->
                    <button type="button" class="btn btn-danger" id="confirmDeleteButton">Yes, Delete</button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript block integrated here -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // Utility function to display custom alerts (Bootstrap)
            const showAlert = (formId, message, type) => {
                const form = document.getElementById(formId);
                // Check for non-form container first (like admin-alert-msg)
                if (!form) {
                    const alertDiv = document.getElementById(formId);
                    if (alertDiv) {
                        alertDiv.className = `alert alert-${type} alert-dismissible fade show`;
                        alertDiv.innerHTML = `${message} <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>`;
                        alertDiv.style.display = 'block';
                    }
                    return;
                }

                // Fallback for form-specific alerts
                const msgDiv = form.querySelector('#alert-msg, .alert-msg');
                if (msgDiv) {
                    msgDiv.className = `alert alert-${type} mb-3`;
                    msgDiv.textContent = message;
                    msgDiv.style.display = 'block';
                }
            };

            // Utility function for authentication forms (login/register)
            const submitAuthForm = (formId, endpoint, action) => {
                const form = document.getElementById(formId);
                if (form) {
                    form.addEventListener('submit', function(e) {
                        e.preventDefault();
                        const submitBtn = form.querySelector('button[type="submit"]');
                        const btnText = submitBtn.textContent;

                        const formData = new FormData(this);
                        formData.append('action', action);
                        // Convert FormData to JSON for fetch (excluding file uploads)
                        const data = Object.fromEntries(formData);

                        submitBtn.disabled = true;
                        submitBtn.textContent = 'Loading...';

                        const msgDiv = form.querySelector('#alert-msg, .alert-msg');
                        if (msgDiv) msgDiv.style.display = 'none';

                        fetch(endpoint, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify(data)
                        })
                            .then(res => res.json())
                            .then(json => {
                                if (json.success) {
                                    showAlert(formId, json.message, 'success');

                                    if (json.redirect) {
                                        setTimeout(() => window.location.href = json.redirect, 1500);
                                    } else if (json.reload) {
                                        setTimeout(() => window.location.reload(), 1000);
                                    } else {
                                        submitBtn.disabled = false;
                                        submitBtn.textContent = btnText;
                                    }
                                } else {
                                    showAlert(formId, json.message, 'danger');
                                    submitBtn.disabled = false;
                                    submitBtn.textContent = btnText;
                                }
                            })
                            .catch(err => {
                                console.error('Fetch Error:', err);
                                showAlert(formId, 'A network error occurred. Please try again.', 'danger');
                                submitBtn.disabled = false;
                                submitBtn.textContent = btnText;
                            });
                    });
                }
            };

            // Initialize Authentication Forms
            submitAuthForm('register-form', '/enrollment_system/ajax/auth.php', 'register');
            submitAuthForm('login-form', '/enrollment_system/ajax/auth.php', 'login');
            submitAuthForm('verify-form', '/enrollment_system/ajax/verify.php', 'verify');
            submitAuthForm('resend-form', '/enrollment_system/ajax/verify.php', 'resend');

            // Enrollment Form (Student Side Logic)
            const enrollForm = document.getElementById('enrollment-form');
            if (enrollForm) {
                enrollForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    const msgDiv = document.getElementById('enroll-alert-msg');
                    const submitBtn = enrollForm.querySelector('button[type="submit"]');

                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Submitting...';
                    if (msgDiv) msgDiv.style.display = 'none';

                    fetch('/enrollment_system/ajax/student_enroll.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                showAlert('enroll-alert-msg', data.message, 'success');
                                setTimeout(() => window.location.href = '/enrollment_system/student/transaction.php', 2000);
                            } else {
                                showAlert('enroll-alert-msg', data.message, 'danger');
                                submitBtn.disabled = false;
                                submitBtn.textContent = 'Submit Application';
                            }
                        })
                        .catch(err => {
                            console.error('Fetch Error:', err);
                            showAlert('enroll-alert-msg', 'A network error occurred. Please try again.', 'danger');
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Submit Application';
                        });
                });
            }

            // --- Teacher Dashboard Logic (View/Approve/Reject) ---
            // These are included as the script might be used in both admin/teacher context
            const teacherMainContent = document.querySelector('.main-content');
            const detailsModalElement = document.getElementById('detailsModal');
            const approveModalElement = document.getElementById('approveModal');
            const rejectModalElement = document.getElementById('rejectModal');

            if (teacherMainContent && detailsModalElement && approveModalElement && rejectModalElement) {

                const detailsModal = new bootstrap.Modal(detailsModalElement);

                detailsModalElement.addEventListener('show.bs.modal', function(event) {
                    const button = event.relatedTarget;
                    const appId = button.dataset.id;

                    const modalSpinner = document.getElementById('modal-loading-spinner');
                    const modalContent = document.getElementById('modal-details-content');
                    const modalAlert = document.getElementById('modal-alert-msg');

                    modalSpinner.style.display = 'block';
                    modalContent.style.display = 'none';
                    modalAlert.style.display = 'none';

                    const formData = new FormData();
                    formData.append('action', 'view');
                    formData.append('app_id', appId);

                    fetch('/enrollment_system/ajax/teacher_actions.php', {
                        method: 'POST',
                        body: formData
                    })
                        .then(res => res.json())
                        .then(response => {
                            modalSpinner.style.display = 'none';
                            if (response.success) {
                                modalContent.style.display = 'block';
                                const data = response.data;

                                document.getElementById('modal-student-name').textContent = `${data.first_name} ${data.last_name}`;
                                document.getElementById('modal-email').textContent = data.email || 'N/A';
                                document.getElementById('modal-lrn').textContent = data.lrn || 'N/A';
                                document.getElementById('modal-age').textContent = data.age || 'N/A';
                                document.getElementById('modal-gender').textContent = data.gender || 'N/A';
                                document.getElementById('modal-address').textContent = data.address || 'N/A';
                                document.getElementById('modal-last-school').textContent = data.last_school_attended || 'N/A';
                                document.getElementById('modal-last-school-year').textContent = data.last_school_year || 'N/A';
                                document.getElementById('modal-honors').textContent = data.honors || 'N/A';
                                document.getElementById('modal-mother-name').textContent = data.mother_name || 'N/A';
                                document.getElementById('modal-mother-occ').textContent = data.mother_occupation || 'N/A';
                                document.getElementById('modal-father-name').textContent = data.father_name || 'N/A';
                                document.getElementById('modal-father-occ').textContent = data.father_occupation || 'N/A';

                                const idPic = document.getElementById('modal-id-picture');
                                idPic.src = `/enrollment_system/${data.id_picture_path}`;
                                idPic.onerror = () => { idPic.src = 'https://placehold.co/300x300/e9ecef/6c757d?text=Image+Not+Found'; };

                            } else {
                                modalAlert.textContent = response.message;
                                modalAlert.style.display = 'block';
                            }
                        })
                        .catch(err => {
                            modalSpinner.style.display = 'none';
                            modalAlert.textContent = 'A network error occurred. Please try again.';
                            modalAlert.style.display = 'block';
                        });
                });

                const approveModal = new bootstrap.Modal(approveModalElement);
                const approveStudentName = document.getElementById('approve-student-name');
                const confirmApproveBtn = document.getElementById('confirm-approve-btn');

                const rejectModal = new bootstrap.Modal(rejectModalElement);
                const rejectStudentName = document.getElementById('reject-student-name');
                const confirmRejectBtn = document.getElementById('confirm-reject-btn');

                approveModalElement.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    const appId = button.dataset.id;
                    const studentName = button.dataset.name;

                    approveStudentName.textContent = studentName;
                    confirmApproveBtn.dataset.id = appId;
                });

                rejectModalElement.addEventListener('show.bs.modal', function (event) {
                    const button = event.relatedTarget;
                    const appId = button.dataset.id;
                    const studentName = button.dataset.name;

                    rejectStudentName.textContent = studentName;
                    confirmRejectBtn.dataset.id = appId;
                });

                confirmApproveBtn.addEventListener('click', function () {
                    const appId = this.dataset.id;
                    handleTeacherAction('approve', appId, approveModal, this);
                });

                confirmRejectBtn.addEventListener('click', function () {
                    const appId = this.dataset.id;
                    handleTeacherAction('reject', appId, rejectModal, this);
                });

                function handleTeacherAction(action, appId, modalInstance, button) {
                    const row = document.getElementById('app-row-' + appId);
                    const msgDiv = document.getElementById('teacher-alert-msg');
                    msgDiv.style.display = 'none';

                    const formData = new FormData();
                    formData.append('action', action);
                    formData.append('app_id', appId);

                    const btnText = button.textContent;
                    button.disabled = true;
                    button.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Processing...';

                    fetch('/enrollment_system/ajax/teacher_actions.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            modalInstance.hide();
                            button.disabled = false;
                            button.textContent = btnText;

                            if (data.success) {
                                showAlert('teacher-alert-msg', data.message, 'success');

                                // Animate row removal
                                row.style.opacity = '0';
                                row.style.transition = 'opacity 0.5s ease-out, transform 0.5s ease-out';
                                row.style.transform = 'translateX(50px)';
                                setTimeout(() => {
                                    row.remove();
                                    const tableBody = document.querySelector('.table tbody');
                                    if (tableBody && tableBody.children.length === 0) {
                                        window.location.reload();
                                    }
                                }, 500);
                            } else {
                                showAlert('teacher-alert-msg', data.message, 'danger');
                            }
                        })
                        .catch(err => {
                            modalInstance.hide();
                            button.disabled = false;
                            button.textContent = btnText;
                            console.error('Fetch Error:', err);
                            showAlert('teacher-alert-msg', 'A network error occurred. Please try again.', 'danger');
                        });
                }
            }

            // --- ADMIN: Add Teacher ---
            const addTeacherForm = document.getElementById('add-teacher-form');
            if (addTeacherForm) {
                const picInput = addTeacherForm.querySelector('input[name="profile_picture"]');
                const picPreview = addTeacherForm.querySelector('.profile-img-preview');
                if (picInput && picPreview) {
                    picInput.addEventListener('change', function() {
                        const file = this.files[0];
                        if (file) {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                picPreview.src = e.target.result;
                            }
                            reader.readAsDataURL(file);
                        } else {
                            picPreview.src = 'https://placehold.co/150x150/e9ecef/6c757d?text=Preview';
                        }
                    });
                }

                addTeacherForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    formData.append('action', 'add_teacher');

                    const msgDiv = document.getElementById('admin-alert-msg');
                    if (msgDiv) msgDiv.style.display = 'none';
                    const submitBtn = this.querySelector('button[type="submit"]');
                    const btnText = submitBtn.textContent;

                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Adding Teacher...';

                    fetch('/enrollment_system/ajax/admin_actions.php', {
                        method: 'POST',
                        body: formData
                    })
                        .then(res => res.json())
                        .then(data => {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = btnText;
                            if (data.success) {
                                showAlert('admin-alert-msg', data.message, 'success');
                                addTeacherForm.reset();
                                picPreview.src = 'https://placehold.co/150x150/e9ecef/6c757d?text=Preview';
                                setTimeout(() => window.location.reload(), 1500);
                            } else {
                                showAlert('admin-alert-msg', data.message, 'danger');
                            }
                        })
                        .catch(err => {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = btnText;
                            console.error('Fetch Error:', err);
                            showAlert('admin-alert-msg', 'A network error occurred. Please try again.', 'danger');
                        });
                });
            }

            // --- ADMIN: Edit Teacher ---
            const editTeacherModalElement = document.getElementById('editTeacherModal');
            if (editTeacherModalElement) {

                const editTeacherModal = new bootstrap.Modal(editTeacherModalElement);
                const editTeacherForm = document.getElementById('edit-teacher-form');
                const editTeacherPicInput = editTeacherForm.querySelector('input[name="profile_picture"]');
                const editTeacherPicPreview = editTeacherForm.querySelector('.profile-img-preview');

                if(editTeacherPicInput && editTeacherPicPreview) {
                    editTeacherPicInput.addEventListener('change', function() {
                        const file = this.files[0];
                        if (file) {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                editTeacherPicPreview.src = e.target.result;
                            }
                            reader.readAsDataURL(file);
                        }
                    });
                }

                editTeacherModalElement.addEventListener('show.bs.modal', (event) => {
                    const button = event.relatedTarget;
                    const userId = button.dataset.userId;

                    const spinner = document.getElementById('edit-teacher-spinner');
                    const content = document.getElementById('edit-teacher-content');
                    const alert = document.getElementById('edit-teacher-alert-msg');

                    spinner.style.display = 'block';
                    content.style.display = 'none';
                    alert.style.display = 'none';
                    editTeacherForm.reset(); // Reset form fields

                    const formData = new FormData();
                    formData.append('action', 'get_teacher');
                    formData.append('user_id', userId);

                    fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(response => {
                            spinner.style.display = 'none';
                            if (response.success) {
                                content.style.display = 'block';
                                const data = response.data;
                                document.getElementById('edit-user-id').value = userId;
                                document.getElementById('edit-first-name').value = data.first_name;
                                document.getElementById('edit-last-name').value = data.last_name;
                                document.getElementById('edit-email').value = data.email;
                                document.getElementById('edit-assigned-grade-level').value = data.assigned_grade_level;

                                const preview = document.getElementById('edit-profile-img-preview');
                                if (data.profile_picture_path) {
                                    preview.src = `/enrollment_system/${data.profile_picture_path}`;
                                } else {
                                    preview.src = 'https://placehold.co/150x150/e9ecef/6c757d?text=Preview';
                                }
                            } else {
                                alert.textContent = response.message;
                                alert.style.display = 'block';
                            }
                        })
                        .catch(err => {
                            spinner.style.display = 'none';
                            alert.textContent = 'Failed to fetch teacher data due to a network error.';
                            alert.style.display = 'block';
                            console.error('Fetch Error:', err);
                        });
                });

                editTeacherForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    formData.append('action', 'update_teacher'); // Explicitly set action

                    const msgDiv = document.getElementById('edit-teacher-alert-msg');
                    const submitBtn = editTeacherForm.querySelector('button[type="submit"]');

                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Saving...';
                    if (msgDiv) msgDiv.style.display = 'none';

                    fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                showAlert('edit-teacher-alert-msg', data.message, 'success');
                                setTimeout(() => window.location.reload(), 1500);
                            } else {
                                showAlert('edit-teacher-alert-msg', data.message, 'danger');
                            }
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Save Changes';
                        })
                        .catch(err => {
                            console.error('Fetch Error:', err);
                            showAlert('edit-teacher-alert-msg', 'A network error occurred. Please try again.', 'danger');
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Save Changes';
                        });
                });
            }

            // --- ADMIN: Edit Student ---
            const editStudentModalElement = document.getElementById('editStudentModal');
            if (editStudentModalElement) {

                const editStudentModal = new bootstrap.Modal(editStudentModalElement);
                const editStudentForm = document.getElementById('edit-student-form');
                const editStudentPicInput = editStudentForm.querySelector('input[name="profile_picture"]');
                const editStudentPicPreview = editStudentForm.querySelector('.profile-img-preview');

                if(editStudentPicInput && editStudentPicPreview) {
                    editStudentPicInput.addEventListener('change', function() {
                        const file = this.files[0];
                        if (file) {
                            const reader = new FileReader();
                            reader.onload = function(e) {
                                editStudentPicPreview.src = e.target.result;
                            }
                            reader.readAsDataURL(file);
                        }
                    });
                }

                editStudentModalElement.addEventListener('show.bs.modal', (event) => {
                    const button = event.relatedTarget;
                    const userId = button.dataset.userId;

                    const spinner = document.getElementById('edit-student-spinner');
                    const content = document.getElementById('edit-student-content');
                    const alert = document.getElementById('edit-student-alert-msg');

                    spinner.style.display = 'block';
                    content.style.display = 'none';
                    alert.style.display = 'none';
                    editStudentForm.reset();

                    const formData = new FormData();
                    formData.append('action', 'get_student');
                    formData.append('user_id', userId);

                    fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(response => {
                            spinner.style.display = 'none';
                            if (response.success) {
                                content.style.display = 'block';
                                const data = response.data;
                                document.getElementById('edit-student-user-id').value = userId;
                                document.getElementById('edit-student-first-name').value = data.first_name;
                                document.getElementById('edit-student-last-name').value = data.last_name;
                                document.getElementById('edit-student-email').value = data.email;
                                document.getElementById('edit-student-is-verified').value = data.is_verified;

                                const preview = document.getElementById('edit-student-profile-img-preview');
                                if (data.profile_picture_path) {
                                    preview.src = `/enrollment_system/${data.profile_picture_path}`;
                                } else {
                                    preview.src = 'https://placehold.co/150x150/e9ecef/6c757d?text=Preview';
                                }
                            } else {
                                alert.textContent = response.message;
                                alert.style.display = 'block';
                            }
                        })
                        .catch(err => {
                            spinner.style.display = 'none';
                            alert.textContent = 'Failed to fetch student data due to a network error.';
                            alert.style.display = 'block';
                            console.error('Fetch Error:', err);
                        });
                });

                editStudentForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    formData.append('action', 'update_student'); // Explicitly set action

                    const msgDiv = document.getElementById('edit-student-alert-msg');
                    const submitBtn = editStudentForm.querySelector('button[type="submit"]');

                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Saving...';
                    if (msgDiv) msgDiv.style.display = 'none';

                    fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                showAlert('edit-student-alert-msg', data.message, 'success');
                                setTimeout(() => window.location.reload(), 1500);
                            } else {
                                showAlert('edit-student-alert-msg', data.message, 'danger');
                            }
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Save Changes';
                        })
                        .catch(err => {
                            console.error('Fetch Error:', err);
                            showAlert('edit-student-alert-msg', 'A network error occurred. Please try again.', 'danger');
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Save Changes';
                        });
                });
            }

            // --- ADMIN: Edit Application ---
            const editApplicationModalElement = document.getElementById('editApplicationModal');
            if (editApplicationModalElement) {
                const editApplicationModal = new bootstrap.Modal(editApplicationModalElement);
                const editApplicationForm = document.getElementById('edit-application-form');

                editApplicationModalElement.addEventListener('show.bs.modal', (event) => {
                    const button = event.relatedTarget;
                    const appId = button.dataset.appId; // FIX: Correctly reading data-app-id

                    const spinner = document.getElementById('edit-application-spinner');
                    const content = document.getElementById('edit-application-content');
                    const alert = document.getElementById('edit-application-alert-msg');

                    spinner.style.display = 'block';
                    content.style.display = 'none';
                    alert.style.display = 'none';
                    editApplicationForm.reset();

                    const formData = new FormData();
                    formData.append('action', 'get_application');
                    formData.append('app_id', appId);

                    fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(response => {
                            spinner.style.display = 'none';
                            if (response.success) {
                                content.style.display = 'block';
                                const data = response.data;
                                document.getElementById('edit-app-id').value = appId;
                                document.getElementById('edit-app-student-name').textContent = `${data.first_name} ${data.last_name} (${data.email})`;

                                // NEW: Populate hidden status field
                                document.getElementById('edit-app-status-hidden').value = data.status || 'Pending'; // Default to Pending if null

                                // Ensure all fields are safely populated with current data
                                document.getElementById('edit-app-lrn').value = data.lrn || '';
                                document.getElementById('edit-app-grade-level').value = data.grade_level_to_enroll || '';
                                document.getElementById('edit-app-age').value = data.age || '';
                                document.getElementById('edit-app-gender').value = data.gender || '';
                                document.getElementById('edit-app-address').value = data.address || '';
                                document.getElementById('edit-app-mother-name').value = data.mother_name || '';
                                document.getElementById('edit-app-father-name').value = data.father_name || '';
                                document.getElementById('edit-app-last-school').value = data.last_school_attended || '';
                                document.getElementById('edit-app-last-school-year').value = data.last_school_year || '';
                                document.getElementById('edit-app-honors').value = data.honors || '';

                            } else {
                                alert.textContent = response.message;
                                alert.style.display = 'block';
                            }
                        })
                        .catch(err => {
                            spinner.style.display = 'none';
                            alert.textContent = 'Failed to fetch application data due to a network error.';
                            alert.style.display = 'block';
                            console.error('Fetch Error:', err);
                        });
                });

                editApplicationForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    const formData = new FormData(this);
                    formData.append('action', 'update_application'); // Explicitly set action

                    const msgDiv = document.getElementById('edit-application-alert-msg');
                    const submitBtn = editApplicationForm.querySelector('button[type="submit"]');

                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Saving...';
                    if (msgDiv) msgDiv.style.display = 'none';

                    fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                showAlert('edit-application-alert-msg', data.message, 'success');
                                setTimeout(() => window.location.reload(), 1500);
                            } else {
                                showAlert('edit-application-alert-msg', data.message, 'danger');
                            }
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Save Changes';
                        })
                        .catch(err => {
                            console.error('Fetch Error:', err);
                            showAlert('edit-application-alert-msg', 'A network error occurred. Please try again.', 'danger');
                            submitBtn.disabled = false;
                            submitBtn.textContent = 'Save Changes';
                        });
                });
            }


            // --- ADMIN: Delete User/Application Logic (Universal) ---
            const deleteModalElement = document.getElementById('deleteUserModal');
            if (deleteModalElement) {
                const deleteModal = new bootstrap.Modal(deleteModalElement);
                const confirmDeleteBtn = document.getElementById('confirmDeleteButton');

                deleteModalElement.addEventListener('show.bs.modal', (event) => {
                    const button = event.relatedTarget;
                    const userName = button.dataset.userName;
                    const userId = button.dataset.userId;
                    const appId = button.dataset.appId;
                    const role = button.dataset.userRole;

                    document.getElementById('delete-item-name').textContent = userName;

                    // Store data attributes on the confirmation button
                    confirmDeleteBtn.dataset.userId = userId || '';
                    confirmDeleteBtn.dataset.appId = appId || '';
                    confirmDeleteBtn.dataset.role = role || '';
                    // Reset button state
                    confirmDeleteBtn.disabled = false;
                    confirmDeleteBtn.textContent = 'Yes, Delete';
                });

                confirmDeleteBtn.addEventListener('click', function() {
                    const userId = this.dataset.userId;
                    const appId = this.dataset.appId;
                    const role = this.dataset.role;
                    const msgDiv = document.getElementById('admin-alert-msg');

                    const formData = new FormData();
                    let rowId;

                    if (role === 'teacher' || role === 'student') {
                        formData.append('action', 'delete_user');
                        formData.append('user_id', userId);
                        rowId = `user-row-${userId}`;
                    } else if (role === 'application') {
                        formData.append('action', 'delete_application');
                        formData.append('app_id', appId);
                        rowId = `app-row-${appId}`;
                    } else {
                        return;
                    }

                    this.disabled = true;
                    this.textContent = 'Deleting...';
                    if (msgDiv) msgDiv.style.display = 'none';

                    fetch('/enrollment_system/ajax/admin_actions.php', { method: 'POST', body: formData })
                        .then(res => res.json())
                        .then(data => {
                            deleteModal.hide();
                            this.disabled = false;
                            this.textContent = 'Yes, Delete';

                            if (data.success) {
                                showAlert('admin-alert-msg', data.message, 'success');
                                const row = document.getElementById(rowId);
                                if (row) {
                                    // Animate row removal
                                    row.style.opacity = '0.5';
                                    row.style.transition = 'opacity 0.5s ease';
                                    setTimeout(() => row.remove(), 500);
                                }
                            } else {
                                showAlert('admin-alert-msg', data.message, 'danger');
                            }
                        })
                        .catch(err => {
                            deleteModal.hide();
                            this.disabled = false;
                            this.textContent = 'Yes, Delete';
                            console.error('Fetch Error:', err);
                            showAlert('admin-alert-msg', 'A network error occurred. Please try again.', 'danger');
                        });
                });
            }

        });
    </script>
<?php include '../templates/footer.php'; ?>