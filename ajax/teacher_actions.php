<?php
// ajax/teacher_actions.php
// This script handles 'view', 'approve', and 'reject' actions from the teacher dashboard.

// --- Use PHPMailer ---
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// 1. Load Composer's autoloader
require '../vendor/autoload.php';

// 2. Include Database & Security
global $pdo;
include '../config/db.php';
include '../config/security.php';

// 3. Set response header to JSON
header('Content-Type: application/json');

// 4. Security Check: Ensure user is a logged-in teacher
if (!is_role($pdo, $_SESSION['user_id'], 'teacher')) {
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

// 5. Get Input
$action = $_POST['action'] ?? '';
$app_id = $_POST['app_id'] ?? 0;
$teacher_id = $_SESSION['user_id'];

if (empty($action) || empty($app_id)) {
    echo json_encode(['success' => false, 'message' => 'Invalid action or application ID.']);
    exit;
}

try {
    // --- Security Check: Can this teacher modify this application? ---

    // Get teacher's assigned grade
    $stmt_teacher = $pdo->prepare("SELECT assigned_grade_level FROM teachers WHERE user_id = ?");
    $stmt_teacher->execute([$teacher_id]);
    $teacher = $stmt_teacher->fetch();

    if (!$teacher) {
        throw new Exception("Teacher account is not configured correctly.");
    }

    // Get application's grade
    $stmt_app_grade = $pdo->prepare("SELECT grade_level_to_enroll, status FROM enrollment_applications WHERE id = ?");
    $stmt_app_grade->execute([$app_id]);
    $application = $stmt_app_grade->fetch();

    if (!$application) {
        throw new Exception("Application not found.");
    }

    // Check for mismatch
    if ($teacher['assigned_grade_level'] != $application['grade_level_to_enroll']) {
        throw new Exception("You are not authorized to review applications for this grade level.");
    }

    // --- Handle the Action ---

    switch ($action) {
        // --- ACTION: VIEW ---
        case 'view':
            // Fetch all details for the modal
            $sql = "SELECT app.*, u.first_name, u.last_name, u.email 
                    FROM enrollment_applications app
                    JOIN users u ON app.student_user_id = u.user_id
                    WHERE app.id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$app_id]);
            $details = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($details) {
                echo json_encode(['success' => true, 'data' => $details]);
            } else {
                throw new Exception("Could not find application details.");
            }
            break;

        // --- ACTION: APPROVE or REJECT ---
        case 'approve':
        case 'reject':
            // Check if already processed
            if ($application['status'] != 'Pending') {
                throw new Exception("This application has already been processed.");
            }

            $new_status = ($action == 'approve') ? 'Approved' : 'Rejected';

            // 1. Update the application status
            $sql_update = "UPDATE enrollment_applications 
                           SET status = ?, reviewed_by_teacher_id = ?, updated_at = CURRENT_TIMESTAMP
                           WHERE id = ?";
            $pdo->prepare($sql_update)->execute([$new_status, $teacher_id, $app_id]);

            // 2. Get student email for notification
            $stmt_student = $pdo->prepare(
                "SELECT u.email, u.first_name FROM users u
                 JOIN enrollment_applications app ON u.user_id = app.student_user_id
                 WHERE app.id = ?"
            );
            $stmt_student->execute([$app_id]);
            $student = $stmt_student->fetch();

            // 3. Send Email Notification
            if ($student) {
                $mail = new PHPMailer(true);
                try {
                    // --- Server settings (PUT YOUR CREDENTIALS HERE) ---
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = 'maylo.techy@gmail.com'; // Your Gmail address
                    $mail->Password   = 'rlty slct ohks qqti'; // Your Gmail 16-digit App Password
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                    $mail->Port       = 465;

                    // --- Recipients ---
                    $mail->setFrom($mail, 'aringgaynationalhs@enrollment.com');
                    $mail->addAddress($student['email'], $student['first_name']);

                    // --- Content ---
                    $mail->isHTML(true);
                    $subject = "Enrollment Application Status: $new_status";
                    $body_approved = "
                        <p>Dear " . htmlspecialchars($student['first_name']) . ",</p>
                        <p>Congratulations! Your application for enrollment has been <strong>Approved</strong>.</p>
                        <p>Please come to the school registrar to submit your physical requirements (Report Card, Birth Certificate) as soon as possible.</p>
                        <p>Thank you,<br>School Administration</p>
                    ";
                    $body_rejected = "
                        <p>Dear " . htmlspecialchars($student['first_name']) . ",</p>
                        <p>We are writing to inform you about an update to your enrollment application. After careful review, your application has been <strong>Rejected</strong> at this time.</p>
                        <p>If you believe this is an error or wish to re-apply, please visit your student dashboard.</p>
                        <p>Thank you,<br>School Administration</p>
                    ";

                    $mail->Subject = $subject;
                    $mail->Body    = ($new_status == 'Approved') ? $body_approved : $body_rejected;
                    $mail->AltBody = strip_tags(($new_status == 'Approved') ? $body_approved : $body_rejected);

                    $mail->send();
                } catch (Exception $e) {
                    // Email failed, but we don't stop the script. Log it.
                    // error_log("Mailer Error: " . $mail->ErrorInfo);
                }
            }

            echo json_encode(['success' => true, 'message' => "Application $new_status."]);
            break;

        default:
            throw new Exception("Invalid action specified.");
    }

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>

