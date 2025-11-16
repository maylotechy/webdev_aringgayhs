<?php
// ajax/verify.php

// --- PHPMailer setup ---
// This is needed for the 'resend' functionality.
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Make sure to run 'composer require phpmailer/phpmailer' in your project root
require '../vendor/autoload.php';

// --- Database & Session ---
global $pdo;
include '../config/db.php'; // Starts session
header('Content-Type: application/json');

// Get the JSON data sent from main.js
$data = json_decode(file_get_contents('php://input'), true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid request.']);
    exit;
}

$action = $data['action'] ?? '';
$email = $data['email'] ?? '';

try {
    if ($action == 'verify') {
        // --- ACTION 1: VERIFY THE CODE ---

        $code = $data['verification_code'] ?? '';

        if (empty($code)) {
            echo json_encode(['success' => false, 'message' => 'Please enter the verification code.']);
            exit;
        }

        // Find the user by their email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user) {
            if ($user['is_verified'] == 1) {
                echo json_encode(['success' => true, 'message' => 'Account already verified. Redirecting...', 'redirect' => 'login.php']);
                exit;
            }

            if ($user['verification_code'] == $code) {
                // --- SUCCESS: CODE MATCHES! ---

                // 1. Mark user as verified and clear the code
                $update_stmt = $pdo->prepare("UPDATE users SET is_verified = 1, verification_code = NULL WHERE user_id = ?");
                $update_stmt->execute([$user['user_id']]);

                // 2. Log the user in by setting session variables
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['name'] = $user['first_name'];

                // 3. Unset the temporary session variable
                unset($_SESSION['verification_email']);

                // 4. Tell the browser to redirect to the student dashboard
                echo json_encode([
                    'success' => true,
                    'message' => 'Verification successful! Logging you in...',
                    'redirect' => 'student/index.php' // <-- Redirect to dashboard
                ]);

            } else {
                // --- FAILED: Code does not match ---
                echo json_encode(['success' => false, 'message' => 'Invalid verification code. Please try again.']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found.']);
        }

    } elseif ($action == 'resend') {
        // --- ACTION 2: RESEND A NEW CODE ---

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && $user['is_verified'] == 0) {
            // User exists and is not verified, so send a new code.

            // 1. Generate a new 6-digit code
            $new_code = random_int(100000, 999999);

            // 2. Update the user's code in the database
            $update_stmt = $pdo->prepare("UPDATE users SET verification_code = ? WHERE id = ?");
            $update_stmt->execute([$new_code, $user['id']]);

            // 3. Send the new code via email (copied from auth.php)
            $mail = new PHPMailer(true);

            // --- Your Email Credentials ---
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'maylo.techy@gmail.com';
            $mail->Password = 'rlty slct ohks qqti';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port = 465;
            $mail->isHTML(true);
            $mail->CharSet = 'UTF-8';
            $mail->setFrom('maylo.techy@gmail.com', 'aringgaynationalhs@enrollment.com'); // Updated name
            // --- End Credentials ---

            $mail->addAddress($email, $user['first_name']);
            $mail->Subject = 'Your New Verification Code';

            // Modern Email Body
            $mail->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: auto; padding: 20px; border: 1px solid #ddd; border-radius: 10px;'>
                    <h2 style='color: #004aad; text-align: center;'>New Verification Code</h2>
                    <p style='font-size: 16px;'>Hi " . htmlspecialchars($user['first_name']) . ",</p>
                    <p style='font-size: 16px;'>Your new verification code is:</p>
                    <div style='font-size: 42px; font-weight: bold; text-align: center; color: #004aad; letter-spacing: 5px; margin: 25px 0; padding: 10px; background-color: #f4f7fc; border-radius: 5px;'>
                        " . $new_code . "
                    </div>
                    <p style='font-size: 16px;'>This code will expire in 10 minutes.</p>
                    <p style='font-size: 14px; color: #888;'>If you did not request this, you can safely ignore this email.</p>
                </div>
            ";

            $mail->send();

            echo json_encode(['success' => true, 'message' => 'A new verification code has been sent to your email.']);

        } elseif ($user && $user['is_verified'] == 1) {
            echo json_encode(['success' => false, 'message' => 'This account is already verified.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'User not found.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Invalid action.']);
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    // This catches PHPMailer errors
    echo json_encode(['success' => false, 'message' => 'Email could not be sent. Mailer Error: ' . $mail->ErrorInfo]);
}
?>

<?php
