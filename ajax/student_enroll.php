<?php
// ajax/student_enroll.php
// Handles the submission of the student's enrollment form.

// 1. Include Database Connection & Start Session
// This file also starts the session.
global $pdo;
include '../config/db.php';

// NEW: Add PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
// This assumes your 'vendor' folder is in the project root (one level up)
require '../vendor/autoload.php';

// 2. Set response header to JSON
header('Content-Type: application/json');

// 3. Security Check: Ensure user is logged in and is a student
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    // If not a student, return an unauthorized error
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit;
}

// Get the logged-in student's user ID from the session
$student_user_id = $_SESSION['user_id'];

// --- NEW: Get Student's Email and Name for the email ---
try {
    $stmt_user = $pdo->prepare("SELECT email, first_name FROM users WHERE user_id = ?");
    $stmt_user->execute([$student_user_id]);
    $user = $stmt_user->fetch();
    if (!$user) {
        throw new Exception("Student details not found.");
    }
    $student_email = $user['email'];
    $student_name = $user['first_name'];
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Could not find student details to send email.']);
    exit;
}
// --- End Student Email/Name ---


// --- Form Data & Validation ---
// We use $_POST here because the form is 'multipart/form-data' (due to file upload)

// FIX: Added 'lrn'
$lrn = $_POST['lrn'] ?? '';
$age = $_POST['age'] ?? '';
$gender = $_POST['gender'] ?? '';
$address = $_POST['address'] ?? '';
$grade_level_to_enroll = $_POST['grade_level_to_enroll'] ?? '';

// Parent info
$mother_name = $_POST['mother_name'] ?? '';
$mother_occupation = $_POST['mother_occupation'] ?? '';
$father_name = $_POST['father_name'] ?? '';
$father_occupation = $_POST['father_occupation'] ?? '';

// School info
// FIX: Changed 'last_school' to 'last_school_attended' to match the form
$last_school_attended = $_POST['last_school_attended'] ?? '';
$last_school_year = $_POST['last_school_year'] ?? '';
$honors = $_POST['honors'] ?? ''; // This can be empty, so no check needed

// Basic server-side validation
// FIX: Updated validation to match the form fields and include 'lrn'
// FIX: Removed first_name, last_name, and contact numbers which are not in the form
if (empty($lrn) || empty($age) || empty($gender) || empty($address) || empty($grade_level_to_enroll) || empty($mother_name) || empty($father_name) || empty($last_school_attended) || empty($last_school_year)) {
    echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
    exit;
}

// LRN specific validation
if (strlen($lrn) !== 12 || !ctype_digit($lrn)) {
    echo json_encode(['success' => false, 'message' => 'Learner Reference Number (LRN) must be exactly 12 digits.']);
    exit;
}


// Check if the ID picture was uploaded
if (!isset($_FILES['id_picture']) || $_FILES['id_picture']['error'] != UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'ID picture is required and must be uploaded successfully.']);
    exit;
}

// --- Check for Existing Application ---
try {
    // Check if this student already has an application that is 'Pending' or 'Approved'
    // FIX: Updated table name from 'enrollment_applications' to match your schema
    $stmt = $pdo->prepare("SELECT id FROM enrollment_applications WHERE student_user_id = ? AND status IN ('Pending', 'Approved')");
    $stmt->execute([$student_user_id]);
    if ($stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You already have a pending or approved application. You cannot submit another.']);
        exit;
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error (checking existing): ' . $e->getMessage()]);
    exit;
}


// --- File Upload Logic ---
$upload_dir = '../uploads/id_pictures/'; // We go up one level, then into 'uploads'
// Create the directory if it doesn't exist
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

$file = $_FILES['id_picture'];
$file_name = $file['name'];
$file_tmp = $file['tmp_name'];
$file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
$allowed_exts = ['jpg', 'jpeg', 'png'];

if (!in_array($file_ext, $allowed_exts)) {
    echo json_encode(['success' => false, 'message' => 'Invalid file type. Only JPG, JPEG, and PNG are allowed.']);
    exit;
}

// Create a unique filename to prevent overwrites
// e.g., '15_1678886400.png' (userid_timestamp.ext)
$unique_file_name = $student_user_id . '_' . time() . '.' . $file_ext;
$file_path = $upload_dir . $unique_file_name;

// This is the path we will store in the database (relative to the web root)
// FIX: Removed leading slash to make path relative
$db_file_path = 'uploads/id_pictures/' . $unique_file_name;

if (move_uploaded_file($file_tmp, $file_path)) {
    // File uploaded successfully, now insert the application into the database

    try {
        // FIX: Added 'lrn' and corrected all column names to match the form and schema
        $sql = "INSERT INTO enrollment_applications (
                    student_user_id, lrn, age, gender, address, 
                    grade_level_to_enroll, 
                    mother_name, mother_occupation, 
                    father_name, father_occupation, 
                    last_school_attended, last_school_year, honors, id_picture_path, 
                    status
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending'
                )";

        $stmt = $pdo->prepare($sql);
        // FIX: Updated execute array to match the new SQL query
        $stmt->execute([
            $student_user_id, $lrn, $age, $gender, $address,
            $grade_level_to_enroll,
            $mother_name, $mother_occupation,
            $father_name, $father_occupation,
            $last_school_attended, $last_school_year, $honors, $db_file_path
        ]);

        // --- NEW: Send "Pending Review" Email ---
        try {
            $mail = new PHPMailer(true);

            //Server settings
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;

            // --- !!! UPDATE THESE !!! ---
            $mail->Username   = 'maylo.techy@gmail.com';     // Your Gmail address
            $mail->Password   = 'rlty slct ohks qqti'; // Your 16-digit App Password
            // --- !!! UPDATE THESE !!! ---

            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            //Recipients
            $mail->setFrom('maylo.techy@gmail.com', 'aringgaynationalhs@enrollment.com');
            $mail->addAddress($student_email, $student_name); // Add recipient
            $mail->addReplyTo('no-reply@school.com', 'Information');

            //Content
            $mail->isHTML(true);
            $mail->Subject = 'Enrollment Application Received - Under Review';
            $mail->Body    = "
                <p>Dear " . htmlspecialchars($student_name) . ",</p>
                <p>We have successfully received your enrollment application for Grade " . htmlspecialchars($grade_level_to_enroll) . ".</p>
                <p>Your application is now <strong>Pending Review</strong> by our faculty.</p>
                <p>You can check the status of your application at any time by logging into your student dashboard.</p>
                <p>Thank you,</p>
                <p>School Administration</p>
            ";

            $mail->send();

        } catch (Exception $e) {
            // Silently fail. The application was saved, but email failed.
            // We don't want to show an error to the user for this.
            // You could log this to a file for debugging:
            // error_log("Mailer Error: " . $mail->ErrorInfo);
        }
        // --- End of Email Logic ---


        echo json_encode(['success' => true, 'message' => 'Enrollment application submitted successfully!']);

    } catch (PDOException $e) {
        // If database insert fails, we should try to delete the file we just uploaded
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }

} else {
    // File move failed, likely a permissions issue on the 'uploads' folder
    echo json_encode(['success' => false, 'message' => 'Failed to upload ID picture. Check server folder permissions.']);
}
?>

