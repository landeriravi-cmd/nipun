<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit();
}

$page_title = 'Add School';
$current_page = 'schools-manage';
$message = null;
$messageType = null;
$errors = [];

try {
    $pdo = getDB();
} catch (Exception $e) {
    $pdo = null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $pdo) {
    $fields = [
        'school_code' => trim($_POST['school_code'] ?? ''),
        'school_name' => trim($_POST['school_name'] ?? ''),
        'contact_person' => trim($_POST['contact_person'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'phone' => trim($_POST['phone'] ?? ''),
        'address' => trim($_POST['address'] ?? ''),
        'city' => trim($_POST['city'] ?? ''),
        'state' => trim($_POST['state'] ?? ''),
        'status' => $_POST['status'] ?? 'active',
    ];

    if (empty($fields['school_code'])) $errors[] = "School code is required.";
    if (empty($fields['school_name'])) $errors[] = "School name is required.";
    if (empty($fields['email'])) $errors[] = "Email is required.";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO schools (school_code, school_name, contact_person, email, phone, address, city, state, status) 
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $fields['school_code'],
                $fields['school_name'],
                $fields['contact_person'],
                $fields['email'],
                $fields['phone'],
                $fields['address'],
                $fields['city'],
                $fields['state'],
                $fields['status']
            ]);

            // Create a user for this school if needed, or link an existing one
            // For now, just redirect
            header('Location: schools-manage.php?notice=created');
            exit();
        } catch (Exception $e) {
            $errors[] = "Failed to add school: " . $e->getMessage();
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Super Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#002443',
                        secondary: '#eaad3a'
                    },
                    fontFamily: {
                        heading: ['Poppins', 'system-ui'],
                        sans: ['Inter', 'system-ui']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <div class="min-h-screen flex">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
        
        <div class="flex-1 flex flex-col">
            <header class="bg-white shadow px-6 py-4 flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-800">Add New School</h2>
                <a href="schools-manage.php" class="text-primary hover:underline text-sm font-medium">Back to Schools</a>
            </header>

            <main class="p-6 max-w-4xl">
                <?php if (!empty($errors)): ?>
                    <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg text-sm">
                        <ul class="list-disc ml-5">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-6 space-y-6">
                        <div class="grid md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">School Code (Unique ID)</label>
                                <input type="text" name="school_code" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary outline-none" placeholder="e.g. SCH-001">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">School Name</label>
                                <input type="text" name="school_name" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary outline-none">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Contact Person / Principal</label>
                                <input type="text" name="contact_person" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary outline-none">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                                <input type="email" name="email" required class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary outline-none">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Phone Number</label>
                                <input type="text" name="phone" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary outline-none">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                                <select name="status" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary outline-none">
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid md:grid-cols-3 gap-6">
                            <div class="md:col-span-3">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                                <textarea name="address" rows="2" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary outline-none"></textarea>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">City / District</label>
                                <input type="text" name="city" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary outline-none">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1">State</label>
                                <input type="text" name="state" class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary outline-none">
                            </div>
                        </div>
                    </div>

                    <div class="px-6 py-4 bg-gray-50 border-t flex justify-end gap-3">
                        <button type="reset" class="px-4 py-2 text-sm font-medium text-gray-600 hover:text-gray-800">Reset</button>
                        <button type="submit" class="px-6 py-2 bg-primary text-white rounded-lg font-semibold hover:bg-[#001a33] transition">Create School</button>
                    </div>
                </form>
            </main>
        </div>
    </div>
</body>
</html>
