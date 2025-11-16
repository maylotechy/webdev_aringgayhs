<?php
// We still include db.php to start the session
include 'config/db.php';

// If the user is already logged in,
// redirect them to their correct dashboard.
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    $role = $_SESSION['role'];

    // FIX: All redirects are now root-relative
    if ($role == 'admin') {
        header('Location: /enrollment_system/admin/index.php');
    } elseif ($role == 'teacher') {
        header('Location: /enrollment_system/teacher/index.php');
    } elseif ($role == 'student') {
        header('Location: /enrollment_system/student/index.php');
    }
    exit;
}
?>
<?php
// Set a page title and include the header
$pageTitle = "Register - School Enrollment";
include 'templates/header.php';
?>

<!-- Custom styles for the registration page (matches login.php) -->
<style>
    body, html {
        height: 100%;
    }
    .register-container {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        background-color: #f8f9fa; /* Light gray background */
        padding: 2rem 0;
    }
    .register-card {
        border: none;
        border-radius: 0.75rem; /* Bootstrap's 'rounded-4' */
        box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.08);
        overflow: hidden; /* Ensures rounded corners contain the card body */
    }
    .login-logo-img { /* Reusing login logo style */
        width: 100px;
        height: 100px;
        object-fit: contain;
    }
    .register-card h3 {
        font-weight: 700;
    }

    /* Define the custom pastel blue color */
    :root {
        --pastel-blue: #0d6efd; /* Using Bootstrap's primary blue */
        --pastel-blue-hover: #0b5ed7; /* A darker shade for hover */
    }

    .btn-pastel-blue {
        background-color: var(--pastel-blue);
        border-color: var(--pastel-blue);
        color: #fff;
        font-weight: 600;
        padding: 0.75rem 1rem;
    }
    .btn-pastel-blue:hover {
        background-color: var(--pastel-blue-hover);
        border-color: var(--pastel-blue-hover);
        color: #fff;
    }

    .link-pastel-blue {
        color: var(--pastel-blue);
    }
    .link-pastel-blue:hover {
        color: var(--pastel-blue-hover);
    }

    /* Style for the alert box */
    .alert-msg {
        display: none; /* Hidden by default */
        padding: 0.75rem 1rem;
        margin-bottom: 1rem;
        border: 1px solid transparent;
        border-radius: 0.375rem; /* Bootstrap's 'rounded-3' */
    }
    .alert-msg-error {
        color: #842029;
        background-color: #f8d7da;
        border-color: #f5c2c7;
    }
    .alert-msg-success {
        color: #0f5132;
        background-color: #d1e7dd;
        border-color: #badbcc;
    }
</style>

<!-- FIX: Corrected class.login-container to class="register-container" -->
<div class="register-container">
    <div class="container">
        <div class="row justify-content-center w-100 m-0">
            <div class="col-lg-6 col-md-9 col-sm-11">
                <div class="register-card">
                    <div class="card-body p-4 p-md-5">

                        <!-- School Logo -->
                        <div class="text-center mb-4">
                            <img src="img/logo.png" alt="School Logo" class="login-logo-img"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='block'">
                            <!-- Fallback SVG in case logo.png fails to load -->
                            <svg style="display:none;" xmlns="http://www.w3.org/2000/svg" width="80" height="80" fill="currentColor" class="bi bi-mortarboard-fill" viewBox="0 0 16 16">
                                <path d="M8.211 2.047a.5.5 0 0 0-.422 0l-7.5 3.5a.5.5 0 0 0 .025.917l7.5 3.5a.5.5 0 0 0 .372 0L15.5 6.464a.5.5 0 0 0 .025-.917l-7.5-3.5Z"/>
                                <path d="M4.176 9.032a.5.5 0 0 0-.656.327l-.5 1.7a.5.5 0 0 0 .294.605l4.5 1.8a.5.5 0 0 0 .372 0l4.5-1.8a.5.5 0 0 0 .294-.605l-.5-1.7a.5.5 0 0 0-.656-.327L8 10.466 4.176 9.032Zm-.068 1.873.22-.748 3.496 1.311a.5.5 0 0 0 .372 0l3.496-1.311.22.748L8 12.46l-3.892-1.556Z"/>
                            </svg>
                            <h3 class="mt-3 mb-0">Create Student Account</h3>
                            <p class="text-muted">Get started with your enrollment</p>
                        </div>

                        <!-- Registration Form (targets AJAX) -->
                        <form id="register-form">

                            <!-- Alert box for AJAX messages -->
                            <div id="alert-msg" class="alert-msg" role="alert"></div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-floating mb-3">
                                        <input type="text" class="form-control" id="first_name" name="first_name" placeholder="John" required>
                                        <label for="first_name">First Name</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-floating mb-3">
                                        <input type="text" class="form-control" id="last_name" name="last_name" placeholder="Doe" required>
                                        <label for="last_name">Last Name</label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="email" class="form-control" id="email" name="email" placeholder="name@example.com" required>
                                <label for="email">Email address</label>
                            </div>

                            <div class="form-floating mb-3">
                                <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                                <label for="password">Password</label>
                            </div>

                            <button type="submit" class="btn btn-pastel-blue w-100 btn-lg mt-3">
                                <i class="bi bi-person-plus-fill me-2"></i>
                                Create Account
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <p class="text-muted mb-0">Already have an account?</p>
                            <!-- FIX: Made link root-relative -->
                            <a href="/enrollment_system/login.php" class="fw-bold text-decoration-none link-pastel-blue">Login here</a>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>
