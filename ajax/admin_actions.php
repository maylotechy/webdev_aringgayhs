<?php
// ajax/admin_actions.php
// Handles all admin-level AJAX requests

global $pdo;
include '../config/db.php'; // Includes session_start()
include '../config/security.php'; // Includes is_role()

// --- Security Check ---
// We must be logged in, and we must be an admin.
if (!is_role($pdo, $_SESSION['user_id'], 'admin')) {
    http_response_code(403); // Forbidden
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Admin access required.']);
    exit;
}

header('Content-Type: application/json');

// Get the requested action
// For 'add_teacher', it comes from FormData. For others, from JSON or FormData.
$action = $_POST['action'] ?? '';

// --- Simple function to handle file upload ---
// Returns the new database path on success, or null on failure/no file.
function handle_profile_picture_upload(int $user_id): ?string {
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] == UPLOAD_ERR_OK) {
        $upload_dir = '../uploads/profile_pictures/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $file = $_FILES['profile_picture'];
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed_exts = ['jpg', 'jpeg', 'png'];

        if (!in_array($file_ext, $allowed_exts)) {
            // Optional: return error message
            return null;
        }

        $unique_file_name = $user_id . '_' . time() . '.' . $file_ext;
        $file_path = $upload_dir . $unique_file_name;

        // This is the relative path we store in the DB
        $db_file_path = 'uploads/profile_pictures/' . $unique_file_name;

        if (move_uploaded_file($file['tmp_name'], $file_path)) {
            return $db_file_path;
        }
    }
    return null; // No file uploaded or error
}

// --- Main Action Router ---
try {
    switch ($action) {
        case 'add_teacher':
            // --- 1. Get Data ---
            $first_name = $_POST['first_name'] ?? '';
            $last_name = $_POST['last_name'] ?? '';
            $email = $_POST['email'] ?? '';
            $password = $_POST['password'] ?? '';
            $assigned_grade_level = $_POST['assigned_grade_level'] ?? '';

            // --- 2. Validation ---
            if (empty($first_name) || empty($last_name) || empty($email) || empty($password) || empty($assigned_grade_level)) {
                throw new Exception("All fields are required.");
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Invalid email address.");
            }
            // Check if email already exists
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                throw new Exception("Email address is already in use.");
            }

            // --- 3. Create User (Transaction) ---
            $pdo->beginTransaction();

            // Create in 'users' table
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $sqlUser = "INSERT INTO users (first_name, last_name, email, password, role, is_verified) 
                        VALUES (?, ?, ?, ?, 'teacher', 1)";
            $stmtUser = $pdo->prepare($sqlUser);
            $stmtUser->execute([$first_name, $last_name, $email, $hashed_password]);

            $new_teacher_user_id = $pdo->lastInsertId();

            // Handle file upload
            $db_file_path = handle_profile_picture_upload($new_teacher_user_id);
            if ($db_file_path) {
                // Update user with their new profile pic path
                $stmtPic = $pdo->prepare("UPDATE users SET profile_picture_path = ? WHERE user_id = ?");
                $stmtPic->execute([$db_file_path, $new_teacher_user_id]);
            }

            // Create in 'teachers' table
            $sqlTeacher = "INSERT INTO teachers (user_id, assigned_grade_level) VALUES (?, ?)";
            $stmtTeacher = $pdo->prepare($sqlTeacher);
            $stmtTeacher->execute([$new_teacher_user_id, $assigned_grade_level]);

            $pdo->commit();

            echo json_encode(['success' => true, 'message' => 'Teacher account created successfully! The page will now reload.']);
            break;

        // --- Get Teacher Details for Edit Modal ---
        case 'get_teacher':
            $user_id = $_POST['user_id'] ?? 0;

            $stmt = $pdo->prepare("SELECT u.first_name, u.last_name, u.email, u.profile_picture_path, t.assigned_grade_level
                                   FROM users u
                                   LEFT JOIN teachers t ON u.user_id = t.user_id
                                   WHERE u.user_id = ? AND u.role = 'teacher'");
            $stmt->execute([$user_id]);
            $teacher = $stmt->fetch();

            if (!$teacher) {
                throw new Exception("Teacher not found.");
            }

            echo json_encode(['success' => true, 'data' => $teacher]);
            break;

        // --- Update Teacher Details ---
        case 'update_teacher':
            $user_id = $_POST['user_id'] ?? 0;
            $first_name = $_POST['first_name'] ?? '';
            $last_name = $_POST['last_name'] ?? '';
            $email = $_POST['email'] ?? '';
            $assigned_grade_level = $_POST['assigned_grade_level'] ?? '';
            $password = $_POST['password'] ?? ''; // Optional

            if (empty($user_id) || empty($first_name) || empty($last_name) || empty($email) || empty($assigned_grade_level)) {
                throw new Exception("Missing required fields.");
            }

            // Check if email is being changed to one that already exists
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                throw new Exception("Email address is already in use by another account.");
            }

            $pdo->beginTransaction();

            // 1. Handle file upload (if any)
            $db_file_path = handle_profile_picture_upload($user_id);

            // 2. Build SQL for 'users' table
            $sqlUser = "UPDATE users SET first_name = ?, last_name = ?, email = ?";
            $paramsUser = [$first_name, $last_name, $email];

            if ($db_file_path) {
                $sqlUser .= ", profile_picture_path = ?";
                $paramsUser[] = $db_file_path;
            }
            if (!empty($password)) {
                $sqlUser .= ", password = ?";
                $paramsUser[] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sqlUser .= " WHERE user_id = ?";
            $paramsUser[] = $user_id;

            $pdo->prepare($sqlUser)->execute($paramsUser);

            // 3. Update 'teachers' table
            $sqlTeacher = "UPDATE teachers SET assigned_grade_level = ? WHERE user_id = ?";
            $pdo->prepare($sqlTeacher)->execute([$assigned_grade_level, $user_id]);

            $pdo->commit();

            echo json_encode(['success' => true, 'message' => 'Teacher details updated successfully! The page will now reload.']);
            break;

        // --- Get Student Details for Edit Modal ---
        case 'get_student':
            $user_id = $_POST['user_id'] ?? 0;

            $stmt = $pdo->prepare("SELECT first_name, last_name, email, is_verified, profile_picture_path
                                   FROM users
                                   WHERE user_id = ? AND role = 'student'");
            $stmt->execute([$user_id]);
            $student = $stmt->fetch();

            if (!$student) {
                throw new Exception("Student not found.");
            }

            echo json_encode(['success' => true, 'data' => $student]);
            break;

        // --- Update Student Details ---
        case 'update_student':
            $user_id = $_POST['user_id'] ?? 0;
            $first_name = $_POST['first_name'] ?? '';
            $last_name = $_POST['last_name'] ?? '';
            $email = $_POST['email'] ?? '';
            $is_verified = $_POST['is_verified'] ?? 0;
            $password = $_POST['password'] ?? ''; // Optional

            if (empty($user_id) || empty($first_name) || empty($last_name) || empty($email)) {
                throw new Exception("Missing required fields.");
            }

            // Check if email is being changed to one that already exists
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ? AND user_id != ?");
            $stmt->execute([$email, $user_id]);
            if ($stmt->fetch()) {
                throw new Exception("Email address is already in use by another account.");
            }

            // 1. Handle file upload (if any)
            $db_file_path = handle_profile_picture_upload($user_id);

            // 2. Build SQL for 'users' table
            $sqlUser = "UPDATE users SET first_name = ?, last_name = ?, email = ?, is_verified = ?";
            $paramsUser = [$first_name, $last_name, $email, $is_verified];

            if ($db_file_path) {
                $sqlUser .= ", profile_picture_path = ?";
                $paramsUser[] = $db_file_path;
            }
            if (!empty($password)) {
                $sqlUser .= ", password = ?";
                $paramsUser[] = password_hash($password, PASSWORD_DEFAULT);
            }
            $sqlUser .= " WHERE user_id = ?";
            $paramsUser[] = $user_id;

            $pdo->prepare($sqlUser)->execute($paramsUser);

            echo json_encode(['success' => true, 'message' => 'Student details updated successfully! The page will now reload.']);
            break;

        // --- NEW: Get Application Details for Edit Modal ---
        case 'get_application':
            $app_id = $_POST['app_id'] ?? 0;

            $stmt = $pdo->prepare("SELECT * FROM enrollment_applications WHERE id = ?");
            $stmt->execute([$app_id]);
            $application = $stmt->fetch();

            if (!$application) {
                throw new Exception("Application not found.");
            }

            // To display the student's name/email in the modal
            $stmtUser = $pdo->prepare("SELECT first_name, last_name, email FROM users WHERE user_id = ?");
            $stmtUser->execute([$application['student_user_id']]);
            $user = $stmtUser->fetch();

            $application['student_name'] = $user['first_name'] . ' ' . $user['last_name'];
            $application['student_email'] = $user['email'];

            echo json_encode(['success' => true, 'data' => $application]);
            break;

        // --- NEW: Update Application Details ---
        case 'update_application':
            $app_id = $_POST['app_id'] ?? 0;
            // Get fields directly from FormData/POST (no file upload here, only data update)
            $status = $_POST['status'] ?? '';
            $lrn = $_POST['lrn'] ?? '';
            $grade_level = $_POST['grade_level_to_enroll'] ?? '';
            $age = $_POST['age'] ?? '';
            $gender = $_POST['gender'] ?? '';
            $address = $_POST['address'] ?? '';
            $mother_name = $_POST['mother_name'] ?? '';
            $father_name = $_POST['father_name'] ?? '';
            $last_school_attended = $_POST['last_school_attended'] ?? '';
            $last_school_year = $_POST['last_school_year'] ?? '';
            $honors = $_POST['honors'] ?? '';

            // Minimal validation
            if (empty($app_id) || empty($status) || empty($lrn) || empty($grade_level)) {
                throw new Exception("Missing required application fields (ID, Status, LRN, Grade).");
            }

            $sql = "UPDATE enrollment_applications SET 
                        status = ?, lrn = ?, grade_level_to_enroll = ?, age = ?, gender = ?, address = ?,
                        mother_name = ?, father_name = ?, last_school_attended = ?, 
                        last_school_year = ?, honors = ?
                    WHERE id = ?";

            $params = [
                $status, $lrn, $grade_level, $age, $gender, $address,
                $mother_name, $father_name, $last_school_attended,
                $last_school_year, $honors,
                $app_id
            ];

            $pdo->prepare($sql)->execute($params);

            echo json_encode(['success' => true, 'message' => 'Application updated successfully! The page will now reload.']);
            break;


        // --- Delete User (Teacher or Student) ---
        case 'delete_user':
            $user_id = $_POST['user_id'] ?? 0;
            if (empty($user_id)) {
                throw new Exception("User ID not provided.");
            }

            // Delete from users. 'teachers' table will cascade delete (based on schema)
            $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
            $stmt->execute([$user_id]);

            echo json_encode(['success' => true, 'message' => 'User has been deleted.']);
            break;

        // --- Delete Application ---
        case 'delete_application':
            $app_id = $_POST['app_id'] ?? 0;
            if (empty($app_id)) {
                throw new Exception("Application ID not provided.");
            }

            $stmt = $pdo->prepare("DELETE FROM enrollment_applications WHERE id = ?");
            $stmt->execute([$app_id]);

            echo json_encode(['success' => true, 'message' => 'Application has been deleted.']);
            break;


        default:
            throw new Exception("Invalid action specified.");
    }

} catch (Exception $e) {
    // Rollback transaction if something failed
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    // Return a generic error
    http_response_code(400); // Bad Request
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>