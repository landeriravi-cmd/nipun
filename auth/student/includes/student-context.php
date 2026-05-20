<?php
if (!function_exists('assetUrl')) {
    function assetUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return rtrim(AppConfig::getBaseUrl(), '/') . '/' . ltrim($path, '/');
    }
}

if (!function_exists('resolveStudentContext')) {
    function resolveStudentContext(PDO $pdo): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        if (isset($_SESSION['student_context']) && is_array($_SESSION['student_context'])) {
            return $_SESSION['student_context'];
        }

        $userStmt = $pdo->prepare("SELECT id, username, email, name FROM users WHERE id = :id AND role = 'student' LIMIT 1");
        $userStmt->execute([':id' => $_SESSION['user_id']]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        $studentId = null;

        if (!empty($user['username']) && preg_match('/^STU-(\d{5,})$/', $user['username'], $matches)) {
            $studentId = (int)$matches[1];
        }

        if (!$studentId && !empty($user['email'])) {
            $emailStmt = $pdo->prepare('SELECT id FROM students WHERE email = :email LIMIT 1');
            $emailStmt->execute([':email' => $user['email']]);
            $studentId = (int)($emailStmt->fetchColumn() ?: 0) ?: null;
        }

        if (!$studentId) {
            return null;
        }

        $studentStmt = $pdo->prepare("SELECT s.*, COALESCE(c1.title, c2.title) AS course_title
            FROM students s
            LEFT JOIN courses c1 ON c1.id = s.class_id
            LEFT JOIN courses c2 ON c2.id = s.course_id
            WHERE s.id = :id
            LIMIT 1");
        $studentStmt->execute([':id' => $studentId]);
        $student = $studentStmt->fetch(PDO::FETCH_ASSOC);

        if (!$student) {
            return null;
        }

        $context = [
            'student' => $student,
            'user' => $user,
        ];

        $_SESSION['student_context'] = $context;
        $_SESSION['student_id'] = $student['id'];

        return $context;
    }
}

if (!function_exists('ensureStudentContext')) {
    function ensureStudentContext(PDO $pdo): array
    {
        $context = resolveStudentContext($pdo);
        if (!$context) {
            // STOP THE REDIRECT LOOP
            // Instead of redirecting to login.php (which might redirect back here), show an error.
            echo "<!DOCTYPE html><body style='background:#010409;color:#ff4444;font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;text-align:center;'>";
            echo "<div><h1 style='font-size:4rem;'>⚠️</h1>";
            echo "<h2>QUANTUM LINK FAILURE</h2>";
            echo "<p style='color:#666;'>Your User ID (#" . ($_SESSION['user_id'] ?? 'N/A') . ") is not properly linked to a Student Record.</p>";
            echo "<p style='color:#666;'>Please ensure your email in the 'users' table matches an email in the 'students' table.</p>";
            echo "<a href='../logout.php' style='color:#58a6ff;text-decoration:none;font-weight:bold;'>[ CLEAR SESSION & RETRY ]</a></div></body>";
            exit();
        }
        return $context;
    }
}
