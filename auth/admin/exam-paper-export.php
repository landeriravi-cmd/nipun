<?php
require_once __DIR__ . '/../../config/app_config.php';
require_once __DIR__ . '/../../config/database_config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo 'Forbidden';
    exit();
}

$paperId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($paperId <= 0) {
    http_response_code(400);
    echo 'Invalid exam paper id';
    exit();
}

try {
    $pdo = getDB();
} catch (Exception $e) {
    http_response_code(500);
    echo 'Database connection failed';
    exit();
}

$pdo->exec("CREATE TABLE IF NOT EXISTS exam_papers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    course_id INT NULL,
    question_ids JSON NOT NULL,
    total_questions INT NOT NULL,
    total_marks INT NOT NULL DEFAULT 0,
    duration_minutes INT NOT NULL DEFAULT 30,
    instructions TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_exam_papers_courses FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$hasTotalMarks = $pdo->query("SHOW COLUMNS FROM exam_papers LIKE 'total_marks'")->fetch();
if (!$hasTotalMarks) {
    $pdo->exec("ALTER TABLE exam_papers ADD COLUMN total_marks INT NOT NULL DEFAULT 0 AFTER total_questions");
}

$pdo->exec("CREATE TABLE IF NOT EXISTS course_questions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NULL,
    question_text TEXT NOT NULL,
    option_a VARCHAR(255) NOT NULL,
    option_b VARCHAR(255) NOT NULL,
    option_c VARCHAR(255) NOT NULL,
    option_d VARCHAR(255) NOT NULL,
    correct_option CHAR(1) NOT NULL,
    difficulty VARCHAR(20) DEFAULT 'medium',
    marks INT NOT NULL DEFAULT 1,
    explanation TEXT NULL,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_exam_export_questions_course FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$hasMarks = $pdo->query("SHOW COLUMNS FROM course_questions LIKE 'marks'")->fetch();
if (!$hasMarks) {
    $pdo->exec("ALTER TABLE course_questions ADD COLUMN marks INT NOT NULL DEFAULT 1 AFTER difficulty");
}

$stmt = $pdo->prepare("SELECT ep.*, c.title AS course_title FROM exam_papers ep LEFT JOIN courses c ON c.id = ep.course_id WHERE ep.id = :id");
$stmt->execute([':id' => $paperId]);
$paper = $stmt->fetch();

if (!$paper) {
    http_response_code(404);
    echo 'Exam paper not found';
    exit();
}

$questionIds = [];
if (!empty($paper['question_ids'])) {
    $decoded = json_decode($paper['question_ids'], true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        $questionIds = array_filter(array_map('intval', $decoded));
    }
}

$questions = [];
$calculatedMarks = 0;
if (!empty($questionIds)) {
    $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
    $questionStmt = $pdo->prepare("SELECT * FROM course_questions WHERE id IN ($placeholders) ORDER BY FIELD(id," . implode(',', $questionIds) . ")");
    $questionStmt->execute($questionIds);
    $results = $questionStmt->fetchAll();

    foreach ($results as $row) {
        $questionMarks = (int)($row['marks'] ?? 0);
        $calculatedMarks += $questionMarks;

        $questions[] = [
            'id' => (int)$row['id'],
            'course_id' => $row['course_id'] !== null ? (int)$row['course_id'] : null,
            'question_text' => $row['question_text'],
            'options' => [
                'A' => $row['option_a'],
                'B' => $row['option_b'],
                'C' => $row['option_c'],
                'D' => $row['option_d'],
            ],
            'correct_option' => strtoupper($row['correct_option']),
            'difficulty' => $row['difficulty'] ?? 'medium',
            'marks' => $questionMarks,
            'explanation' => $row['explanation'] ?? null
        ];
    }
}

$totalMarks = (int)($paper['total_marks'] ?? 0);
if ($calculatedMarks > 0) {
    $totalMarks = $calculatedMarks;
}

$payload = [
    'paper' => [
        'id' => (int)$paper['id'],
        'title' => $paper['title'],
        'course' => [
            'id' => $paper['course_id'] !== null ? (int)$paper['course_id'] : null,
            'title' => $paper['course_title'] ?? null
        ],
        'total_questions' => (int)$paper['total_questions'],
        'total_marks' => $totalMarks,
        'duration_minutes' => (int)$paper['duration_minutes'],
        'instructions' => $paper['instructions'],
        'created_at' => $paper['created_at'],
        'updated_at' => $paper['updated_at'] ?? $paper['created_at']
    ],
    'questions' => $questions
];

$filename = 'exam-paper-' . preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($paper['title'])) . '-' . $paper['id'] . '.json';

header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
exit();
