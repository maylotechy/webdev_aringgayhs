<?php
// --- ERROR & HEADER SETUP ---
// 1. Force this file to *only* speak JSON.
global $pdo;
header('Content-Type: application/json');
// 2. Prevent any PHP warnings (like <br><b>) from being printed
//    and breaking our JSON response.
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL); // We'll still log them, just not display them

// --- INCLUDES ---
include '../config/db.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// 3. Make the path robust. dirname(__FILE__) gets the
//    current file's directory (e.g., /ajax)
require dirname(__FILE__) . '/../vendor/autoload.php';

// --- MAIN LOGIC ---

// 4. Get the raw POST data and check if it's valid JSON
$data = json_decode(file_get_contents('php://input'), true);
if (json_last_error() !== JSON_ERROR_NONE || !$data) {
    // Send a valid JSON error if the request isn't JSON
    echo json_encode(['success' => false, 'message' => 'Invalid JSON request.']);
    exit;
}

// 5. Use null coalescing (??) to safely get values
//    This prevents "Undefined index" warnings.
$action = $data['action'] ?? null;
$email = $data['email'] ?? null;

// We use a main try/catch to handle *all* errors and
// ensure we always send a JSON response.
try {

    if ($action == 'register') {
        // --- REGISTRATION ---
        $firstName = $data['first_name'] ?? '';
        $lastName = $data['last_name'] ?? '';
        $password = $data['password'] ?? '';

        // Basic validation
        if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
            throw new Exception('All fields are required.');
        }

        // Check if email already exists
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            throw new Exception('This email is already registered.');
        }

        // Generate 6-digit code
        $verification_code = random_int(100000, 999999);
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Save new user
        $sql = "INSERT INTO users (first_name, last_name, email, password, verification_code, is_verified) 
                VALUES (?, ?, ?, ?, ?, 0)";
        $pdo->prepare($sql)->execute([
            $firstName,
            $lastName,
            $email,
            $hashed_password,
            $verification_code
        ]);

        // --- Send Verification Email ---
        $mail = new PHPMailer(true);
        try {
            // Server settings (from your credentials)
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'maylo.techy@gmail.com';
            $mail->Password = 'rlty slct ohks qqti';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465;

            // Recipients
            $mail->setFrom('maylo.techy@gmail.com', 'aringgaynationalhs@enrollment.com');
            $mail->addAddress($email, $firstName . ' ' . $lastName);

            // Content
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->Subject = 'Verify Your Email Address';
            $mail->Body    = "<div style='font-family: Arial, sans-serif; line-height: 1.6;'>
                                <h2>Welcome, $firstName!</h2>
                                <p>Thank you for registering. Please use the following 6-digit code to verify your email address:</p>
                                <p style='font-size: 24px; font-weight: bold; letter-spacing: 3px; background: #f4f4f4; padding: 10px 20px; display: inline-block;'>
                                    $verification_code
                                </p>
                                <p>This code will expire in 10 minutes.</p>
                                <p>If you did not request this, please ignore this email.</p>
                            </div>";
            $mail->AltBody = "Your verification code is: $verification_code";

            $mail->send();

            // Store email in session for the verification page
            $_SESSION['verification_email'] = $email;

            // Send the final JSON response
            echo json_encode([
                'success' => true,
                'message' => 'Registration successful! Please check your email.',
                'redirect' => 'verification_pending.php'
            ]);

        } catch (Exception $e) {
            // Mailer-specific error
            throw new Exception("Your account was created, but the email could not be sent. Mailer Error: {$mail->ErrorInfo}");
        }

    } elseif ($action == 'login') {
        // --- LOGIN ---
        $password = $data['password'] ?? '';
        if (empty($email) || empty($password)) {
            throw new Exception('Email and password are required.');
        }

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Check 1: User exists & password is correct
        if ($user && password_verify($password, $user['password'])) {

            // Check 2: Is user verified?
            if ($user['is_verified'] == 0) {
                // User is not verified. Send them to the verification page.
                $_SESSION['verification_email'] = $user['email'];
                throw new Exception('Please verify your email. Redirecting...', 302); // Use 302 as a special code
            }

            // --- All checks passed! Log them in. ---
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['name'] = $user['first_name'];

            // Role-based redirect
            $redirect_url = 'student/index.php'; // Default
            if ($user['role'] == 'admin') {
                $redirect_url = 'admin/index.php';
            } elseif ($user['role'] == 'teacher') {
                $redirect_url = 'teacher/index.php';
            }

            echo json_encode([
                'success' => true,
                'message' => 'Login successful! Redirecting...',
                'redirect' => $redirect_url
            ]);

        } else {
            // Invalid email or password
            throw new Exception('Invalid email or password.');
        }

    } else {
        // No valid action (e.g., 'register' or 'login') was provided
        throw new Exception('Invalid action specified.');
    }

} catch (Exception $e) {
    // This is the global error handler. ANY error in the try block
    // will end up here, ensuring we *always* send a valid JSON response.
    $redirect = ($e->getCode() == 302) ? 'verification_pending.php' : null;
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'redirect' => $redirect
    ]);
}

// No 'exit' needed here as the script ends, but it's good practice
exit;

