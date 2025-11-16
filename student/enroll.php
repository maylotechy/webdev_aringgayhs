<?php
global $pdo;
// 1. Include db.php FIRST to start the session and create $pdo
include '../config/db.php';

// 2. Include security.php SECOND to load the function
include '../config/security.php';

// 3. This is the CORRECT function call
if (!is_role($pdo, $_SESSION['user_id'], 'student')) {
    // If they are NOT a student, redirect to login
    header('Location: /enrollment_system/login.php');
    exit;
}

// --- Page logic continues ---
include '../templates/header.php';
?>

    <!-- Custom styles for this page -->
    <style>
        .main-content {
            background-color: #f8f9fa; /* Light gray background */
            min-height: 100vh;
        }
        .form-card {
            border: none;
            border-radius: 0.75rem; /* Bootstrap's 'rounded-4' */
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.07);
        }
        .form-card h4 {
            font-weight: 600;
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 0.75rem;
            margin-bottom: 1.5rem;
            color: #0d6efd; /* Primary blue color */
        }

        /* --- ADDED THIS RULE --- */
        .form-header {
            background-color: #e7f3ff; /* Pastel blue background */
            padding: 1.5rem;
            border-radius: 0.75rem; /* Match card rounding */
        }

        .form-header h2 {
            font-weight: 700;
            margin-bottom: 0.25rem;
        }
        .form-header .lead {
            font-size: 1.15rem;
            color: #6c757d; /* text-muted */
            margin-bottom: 0; /* Remove default paragraph margin */
        }
    </style>

    <div class="d-flex">
        <?php include '../templates/sidebar_student.php'; ?>

        <div class="main-content">
            <div class="container-fluid p-4">

                <!-- Check if user already applied -->
                <?php
                // NOTE: $pdo is already available from db.php
                $stmt = $pdo->prepare("SELECT status FROM enrollment_applications WHERE student_user_id = ? ORDER BY created_at DESC LIMIT 1");
                $stmt->execute([$_SESSION['user_id']]);
                $application = $stmt->fetch();

                if ($application && ($application['status'] == 'Pending' || $application['status'] == 'Approved')):
                    ?>
                    <!-- Already Applied / Pending / Approved -->
                    <div class="form-header mb-4">
                        <h2>Enrollment Application</h2>
                        <p class="lead">
                            Submitting as: <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>
                        </p>
                    </div>
                    <div class="row d-flex justify-content-center mt-4">
                        <div class="col-lg-8">
                            <div class="card form-card">
                                <div class="card-body p-4 p-md-5 text-center">
                                    <i class="bi bi-info-circle-fill text-primary" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                    <h3 class="fw-600">Application Status: <?php echo htmlspecialchars($application['status']); ?></h3>
                                    <p class="text-muted">
                                        You have already submitted an application or it is currently under review.
                                    </p>
                                    <a href="transaction.php" class="btn btn-primary mt-3">
                                        <i class="bi bi-eye-fill me-2"></i>
                                        View My Transactions
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <!--
                      THE FORM
                      Shows if status is 'Rejected' or no application exists.
                    -->
                    <div class="form-header mb-4">
                        <h2>Enrollment Application</h2>
                        <p class="lead">
                            Submitting as: <strong><?php echo htmlspecialchars($_SESSION['name']); ?></strong>
                        </p>
                    </div>

                    <div class="card form-card">
                        <div class="card-body p-4 p-md-5">
                            <form id="enrollment-form" enctype="multipart/form-data">
                                <div id="enroll-alert-msg" class="mb-3"></div>

                                <!-- Personal Info -->
                                <h4>Personal Information</h4>
                                <div class="row">
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Age</label>
                                        <input type="number" name="age" class="form-control" required>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Gender</label>
                                        <!-- UPDATED: Changed from input to select -->
                                        <select name="gender" class="form-select" required>
                                            <option value="">Select Gender...</option>
                                            <option value="Male">Male</option>
                                            <option value="Female">Female</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Grade Level to Enroll</label>
                                        <select name="grade_level_to_enroll" class="form-select" required>
                                            <option value="">Select Grade...</option>
                                            <option value="7">Grade 7</option>
                                            <option value="8">Grade 8</option>
                                            <option value="9">Grade 9</option>
                                            <option value="10">Grade 10</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- LRN FIELD ADDED HERE -->
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Learner Reference Number (LRN)</label>
                                        <input type="text" name="lrn" class="form-control" placeholder="Enter 12-digit LRN" maxlength="12" minlength="12" oninput="this.value = this.value.replace(/[^0-9]/g, '');" required>
                                        <div class="form-text">Your 12-digit LRN from your previous school.</div>
                                    </div>
                                </div>
                                <!-- END LRN FIELD -->

                                <div class="mb-3">
                                    <label class="form-label">Address</label>
                                    <textarea name="address" class="form-control" rows="3"></textarea>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">ID Picture (PNG, JPG)</label>
                                    <input type="file" name="id_picture" class="form-control" accept="image/png, image/jpeg" required>
                                </div>

                                <!-- Parent Info -->
                                <h4>Parent's Information</h4>
                                <div class="row">
                                    <div class="col-md-6 mb-3"><label class="form-label">Mother's Name</label><input type="text" name="mother_name" class="form-control"></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Mother's Occupation</label><input type="text" name="mother_occupation" class="form-control"></div>
                                </div>
                                <div class="row mb-4">
                                    <div class="col-md-6 mb-3"><label class="form-label">Father's Name</label><input type="text" name="father_name" class="form-control"></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Father's Occupation</label><input type="text" name="father_occupation" class="form-control"></div>
                                </div>

                                <!-- School Info -->
                                <h4>Previous School</h4>
                                <div class="row">
                                    <div class="col-md-6 mb-3"><label class="form-label">Last School Attended</label><input type="text" name="last_school_attended" class="form-control"></div>
                                    <div class="col-md-6 mb-3"><label class="form-label">Year Attended (e.g., 2023-2024)</label><input type="text" name="last_school_year" class="form-control"></div>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label">Honors/Awards (if applicable)</label>
                                    <textarea name="honors" class="form-control" rows="3"></textarea>
                                </div>

                                <hr class="my-4">

                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="bi bi-check-circle-fill me-2"></i>
                                    Submit Application
                                </button>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php include '../templates/footer.php'; ?>