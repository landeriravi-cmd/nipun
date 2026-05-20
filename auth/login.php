<?php
require_once dirname(__DIR__) . '/config/app_config.php';
require_once dirname(__DIR__) . '/config/database_config.php';
require_once __DIR__ . '/franchise/includes/school-saas-context.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    $role_input = $_POST['role'] ?? 'franchise';

    try {
        $pdo = getDB();
        
        if ($role_input === 'admin') {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND role = 'admin' LIMIT 1");
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch();
            
            $adminHash = $user['password'] ?? $user['password_hash'] ?? null;
            if ($user && is_string($adminHash) && $adminHash !== '' && password_verify($password, $adminHash)) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = 'admin';
                $_SESSION['username'] = $user['username'];
                header('Location: admin/dashboard.php');
                exit();
            }
        } elseif ($role_input === 'student') {
            $stmt = $pdo->prepare("SELECT * FROM students WHERE (mobile = ? OR email = ?) LIMIT 1");
            $stmt->execute([$username, $username]);
            $student = $stmt->fetch();
            
            if ($student && ($password === substr($student['mobile'], -10))) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $student['id'];
                $_SESSION['role'] = 'student';
                $_SESSION['email'] = $student['email'];
                $_SESSION['name'] = $student['first_name'];
                header('Location: student/dashboard.php');
                exit();
            }
        } elseif ($role_input === 'parent') {
            $stmt = $pdo->prepare("SELECT * FROM students WHERE (mobile = ? OR email = ?) LIMIT 1");
            $stmt->execute([$username, $username]);
            $student = $stmt->fetch();
            
            if ($student && ($password === substr($student['mobile'], -10))) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $student['id'];
                $_SESSION['role'] = 'parent';
                $_SESSION['student_id'] = $student['id'];
                $_SESSION['name'] = "Parent of " . $student['first_name'];
                header('Location: parent/dashboard.php');
                exit();
            }
        } elseif (in_array($role_input, ['accountant', 'librarian', 'hostel'])) {
            $db_role = ($role_input === 'hostel') ? 'other' : $role_input;
            $stmt = $pdo->prepare("SELECT * FROM staff WHERE (username = ? OR email = ?) AND staff_role = ? AND status = 'active' LIMIT 1");
            $stmt->execute([$username, $username, $db_role]);
            $staff = $stmt->fetch();

            if ($staff && password_verify($password, $staff['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $staff['id'];
                $_SESSION['role'] = 'staff';
                $_SESSION['franchise_id'] = $staff['school_id'];
                $_SESSION['staff_role'] = $staff['staff_role'];
                $_SESSION['name'] = $staff['full_name'] ?? $staff['first_name'];
                saas_franchise_redirect_to_hold_if_blocked($pdo);
                header('Location: franchise/dashboard.php');
                exit();
            }
        } else {
            $stmt = $pdo->prepare("SELECT * FROM franchise_applications WHERE (application_number = ? OR business_phone = ?) AND LOWER(status) = 'approved' LIMIT 1");
            $stmt->execute([$username, $username]);
            $franchise = $stmt->fetch();

            if ($franchise && password_verify($password, $franchise['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $franchise['id'];
                $_SESSION['role'] = 'franchise';
                $_SESSION['franchise_id'] = $franchise['id'];
                $_SESSION['name'] = $franchise['director_name'];
                saas_franchise_redirect_to_hold_if_blocked($pdo);
                header('Location: franchise/dashboard.php');
                exit();
            } else {
                $stmt = $pdo->prepare("SELECT * FROM staff WHERE (username = ? OR email = ?) AND status = 'active' LIMIT 1");
                $stmt->execute([$username, $username]);
                $staff = $stmt->fetch();

                if ($staff && password_verify($password, $staff['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $staff['id'];
                    $_SESSION['role'] = 'staff';
                    $_SESSION['franchise_id'] = $staff['school_id'];
                    $_SESSION['staff_role'] = $staff['staff_role'];
                    $_SESSION['name'] = $staff['full_name'] ?? $staff['first_name'];
                    saas_franchise_redirect_to_hold_if_blocked($pdo);
                    header('Location: franchise/dashboard.php');
                    exit();
                }
            }
        }
        $error = "Invalid credentials or unauthorized access.";
    } catch (Throwable $e) {
        error_log('auth/login: ' . $e->getMessage());
        $error = AppConfig::isDevelopment()
            ? 'System error: ' . $e->getMessage()
            : 'System error. Please try again later.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Login — Nipun India (National School ERP)</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/index.css">
    <style>
        body {
            background-color: var(--bg-soft);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            padding: 2rem;
        }
        .login-card {
            background: white;
            width: 100%;
            max-width: 520px;
            padding: 3rem;
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            border: 1px solid var(--border);
        }
        .role-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0.75rem;
            margin-bottom: 2rem;
        }
        .role-option input { display: none; }
        .role-option label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1rem 0.5rem;
            background: var(--bg-soft);
            border-radius: var(--radius-lg);
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--text-muted);
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }
        .role-option label i {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            opacity: 0.7;
        }
        .role-option input:checked + label {
            background: white;
            color: var(--primary);
            border-color: var(--primary);
            box-shadow: var(--shadow-sm);
        }
        .role-option input:checked + label i {
            opacity: 1;
            color: var(--primary);
        }
        .input-group {
            margin-bottom: 1.5rem;
        }
        .input-group label {
            display: block;
            font-size: 0.75rem;
            font-weight: 800;
            text-transform: uppercase;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
            letter-spacing: 0.05em;
        }
        .input-field {
            width: 100%;
            padding: 1rem 1.25rem;
            border-radius: var(--radius-lg);
            border: 2px solid var(--border);
            font-family: inherit;
            font-weight: 600;
            transition: all 0.3s ease;
            outline: none;
        }
        .input-field:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 4px var(--primary-soft);
        }
        .error-message {
            background: #fef2f2;
            color: #ef4444;
            padding: 1rem;
            border-radius: var(--radius-lg);
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .create-account-btn {
            display: block;
            width: 100%;
            padding: 1rem;
            margin-top: 1rem;
            background: transparent;
            border: 2px solid var(--primary);
            color: var(--primary);
            border-radius: var(--radius-lg);
            font-weight: 800;
            text-align: center;
            transition: all 0.3s ease;
            text-decoration: none;
        }
        .create-account-btn:hover {
            background: var(--primary);
            color: white;
        }
    </style>
</head>
<body>

    <div class="login-card animate-fade-in">
        <div style="text-align: center; margin-bottom: 2.5rem;">
            <div style="background: var(--primary); color: white; width: 3.5rem; height: 3.5rem; border-radius: 1rem; display: flex; align-items: center; justify-content: center; margin: 0 auto 1.5rem auto; font-size: 1.5rem; box-shadow: 0 10px 20px -5px rgba(37, 99, 235, 0.4);">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <h1 style="font-size: 1.75rem; color: var(--text-main);">Welcome Back</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem;">Select your role to access the national Nipun India school platform</p>
        </div>

        <?php if ($error): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= $error ?></span>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="role-grid">
                <div class="role-option">
                    <input type="radio" name="role" id="role-franchise" value="franchise" checked>
                    <label for="role-franchise"><i class="fas fa-school"></i>School</label>
                </div>
                <div class="role-option">
                    <input type="radio" name="role" id="role-student" value="student">
                    <label for="role-student"><i class="fas fa-user-graduate"></i>Student</label>
                </div>
                <div class="role-option">
                    <input type="radio" name="role" id="role-parent" value="parent">
                    <label for="role-parent"><i class="fas fa-users"></i>Parent</label>
                </div>
                <div class="role-option">
                    <input type="radio" name="role" id="role-accountant" value="accountant">
                    <label for="role-accountant"><i class="fas fa-calculator"></i>Accountant</label>
                </div>
                <div class="role-option">
                    <input type="radio" name="role" id="role-librarian" value="librarian">
                    <label for="role-librarian"><i class="fas fa-book"></i>Library</label>
                </div>
                <div class="role-option">
                    <input type="radio" name="role" id="role-hostel" value="hostel">
                    <label for="role-hostel"><i class="fas fa-bed"></i>Hostel</label>
                </div>
                <div class="role-option" style="grid-column: span 3;">
                    <input type="radio" name="role" id="role-admin" value="admin">
                    <label for="role-admin" style="flex-direction: row; gap: 0.5rem;"><i class="fas fa-user-shield" style="margin-bottom: 0;"></i> Admin Access</label>
                </div>
            </div>

            <div class="input-group">
                <label for="username">Username / Email / Mobile</label>
                <input type="text" name="username" id="username" class="input-field" required placeholder="Enter your identifier">
            </div>

            <div class="input-group">
                <label for="password">Access Key</label>
                <input type="password" name="password" id="password" class="input-field" required placeholder="••••••••">
            </div>

            <div style="display: flex; justify-content: flex-end; margin-bottom: 2rem;">
                <a href="#" style="font-size: 0.85rem; font-weight: 700; color: var(--primary);">Forgot Key?</a>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1.1rem; font-size: 1.1rem;">
                Sign In Securely
            </button>
            
            <a href="../pages/franchise-registration.php" class="create-account-btn">
                <i class="fas fa-user-plus" aria-hidden="true"></i> Create an account
            </a>
        </form>

        <div style="margin-top: 2rem; padding-top: 2rem; border-top: 1px solid var(--border); text-align: center;">
            <a href="../index.php" style="font-size: 0.9rem; font-weight: 600; color: var(--text-muted);"><i class="fas fa-arrow-left" style="margin-right: 0.5rem;"></i> Back to Home</a>
        </div>
    </div>

</body>
</html>
