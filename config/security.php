<?php

if (!isset($_SESSION['user_id'])) {

    header('Location: /enrollment_system/login.php');
    exit;
}

function is_role(PDO $pdo, int $user_id, string $required_role): bool
{
    try {
        if (isset($_SESSION['role']) && $_SESSION['role'] == $required_role) {
            return true;
        }
        $stmt = $pdo->prepare("SELECT role FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $user = $stmt->fetch();

        if ($user && $user['role'] == $required_role) {

            $_SESSION['role'] = $user['role'];
            return true;
        }
        return false;

    } catch (PDOException $e) {
        return false;
    }
}
?>
