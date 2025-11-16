<?php
include 'config/db.php'; // Starts session

// This is the email the user just registered with or tried to log in with.
// We stored it in the session from ajax/auth.php
if (!isset($_SESSION['verification_email'])) {
    // If they land here without that session, send them to login.
    // FIX: Made redirect root-relative
    header('Location: /enrollment_system/login.php');
    exit;
}

$email = $_SESSION['verification_email'];
$pageTitle = "Verify Your Account";
include 'templates/header.php';
?>

<!-- Custom styles for the verification page (matches login.php) -->
<style>
    body, html {
        height: 100%;
    }
    .login-container {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        background-color: #f8f9fa; /* Light gray background */
        padding: 2rem 0;
    }
    .login-card {
        border: none;
        border-radius: 0.75rem; /* Bootstrap's 'rounded-4' */
        box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.08);
        overflow: hidden; /* Ensures rounded corners contain the card body */
    }
    .login-logo-img {
        width: 100px;
        height: 100px;
        object-fit: contain;
    }
    .login-card h3 {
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

<div class="login-container">
    <div class="container">
        <div class="row justify-content-center w-100 m-0">
            <div class="col-lg-5 col-md-8 col-sm-11">
                <div class="login-card">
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

                            <h3 class="mt-3 mb-1">Check Your Email</h3>
                            <p class="text-muted">
                                We sent a 6-digit code to <br>
                                <strong class="d-block mt-1"><?php echo htmlspecialchars($email); ?></strong>
                            </p>
                        </div>

                        <!-- Main verification form -->
                        <form id="verify-form">

                            <!-- Alert box for AJAX messages -->
                            <div id="alert-msg" class="alert-msg" role="alert"></div>

                            <div class="form-floating mb-3">
                                <input type="text" class="form-control text-center" id="verification_code" name="verification_code"
                                       placeholder="123456" maxlength="6" required
                                       oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                                       style="font-size: 1.2rem; letter-spacing: 0.5rem;">
                                <label for="verification_code">Enter 6-Digit Code</label>
                            </div>

                            <!-- We must include the email so the backend knows who to verify -->
                            <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">

                            <button type="submit" class="btn btn-pastel-blue w-100 btn-lg mt-3">
                                <i class="bi bi-patch-check-fill me-2"></i>
                                Verify Account
                            </button>
                        </form>

                        <div class="text-center mt-4">
                            <p class="text-muted mb-0">Didn't receive the code?</p>
                            <!-- This "Resend Code" form is now styled like a link -->
                            <form id="resend-form" class="d-inline">
                                <input type="hidden" name="email" value="<?php echo htmlspecialchars($email); ?>">
                                <button type.submit" class="btn btn-link fw-bold text-decoration-none link-pastel-blue p-0">
                                Resend Code
                                </button>
                            </form>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'templates/footer.php'; ?>
