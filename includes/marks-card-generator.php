<?php
/**
 * Marks Card PDF Generator
 * 
 * Uses the shared buildMarksCardHtml() builder (pdf_mode: true) so the
 * generated PDF matches exactly what marks-card-view.php renders in the browser.
 */

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    throw new RuntimeException(
        "Composer dependencies not installed. Run 'composer install' in the project root."
    );
}
require_once $autoloadPath;
require_once __DIR__ . '/marks_card_html_builder.php';
require_once __DIR__ . '/subject_marks_calculator.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!class_exists('MarksCardGenerator')) {
    class MarksCardGenerator
    {
        private static function projectRoot(): string
        {
            return realpath(__DIR__ . '/..') ?: dirname(__DIR__);
        }

        // ── Public API ───────────────────────────────────────────────────────────

        /**
         * Generate and SAVE a marks card PDF for the given exam result.
         *
         * @return string|null Relative path (e.g. "storage/students/marksheets/…pdf") or null on failure
         */
        public static function generate(PDO $pdo, int $examResultId): ?string
        {
            try {
                $examResult = self::fetchExamResult($pdo, $examResultId);
                if (!$examResult) {
                    throw new RuntimeException("MarksCardGenerator: exam result $examResultId not found");
                }

                $subjectMarks = getSubjectMarksForExamResult($pdo, $examResultId);
                $pdf          = self::renderPdf($examResult, $subjectMarks);
                if ($pdf === null) {
                    throw new RuntimeException("MarksCardGenerator: renderPdf returned null");
                }

                $storageDir = self::projectRoot() . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'students' . DIRECTORY_SEPARATOR . 'marksheets' . DIRECTORY_SEPARATOR;
                if (!is_dir($storageDir)) {
                    mkdir($storageDir, 0775, true);
                }

                $filename = 'marksheet_' . $examResult['student_id'] . '_' . $examResultId . '_' . time() . '_' . uniqid() . '.pdf';
                $filePath = $storageDir . $filename;
                $written = @file_put_contents($filePath, $pdf);
                if ($written === false || !is_file($filePath)) {
                    throw new RuntimeException("MarksCardGenerator: failed to write file at {$filePath}");
                }
                
                // Persist path into student_exam_results
                $pdo->prepare("UPDATE student_exam_results SET document_path = :p, updated_at = NOW() WHERE id = :id")
                    ->execute([':p' => 'storage/students/marksheets/' . $filename, ':id' => $examResultId]);

                return 'storage/students/marksheets/' . $filename;

            } catch (Throwable $e) {
                error_log("MarksCardGenerator::generate error: " . $e->getMessage());
                throw $e;
            }
        }

        /**
         * Generate and STREAM (return binary PDF, no save, no DB update).
         * Used by certificate-download.php for on-the-fly view.
         *
         * @return string|null PDF binary or null on failure
         */
        public static function generateToStream(PDO $pdo, int $examResultId): ?string
        {
            try {
                $examResult = self::fetchExamResult($pdo, $examResultId);
                if (!$examResult) return null;

                $subjectMarks = getSubjectMarksForExamResult($pdo, $examResultId);
                return self::renderPdf($examResult, $subjectMarks);

            } catch (Throwable $e) {
                error_log("MarksCardGenerator::generateToStream error: " . $e->getMessage());
                return null;
            }
        }

        // ── Private helpers ──────────────────────────────────────────────────────

        private static function fetchExamResult(PDO $pdo, int $examResultId): ?array
        {
            $stmt = $pdo->prepare("
                SELECT ser.*,
                       s.student_name, s.father_name, s.mobile, s.email, s.photo_path, s.batch_end_date,
                       c.title AS course_title,
                       fa.institute_name, fa.application_number, fa.full_address AS address, fa.center_head_signature,
                       ep.title AS exam_paper_title,
                       sc.certificate_number,
                       sc.serial_number
                FROM student_exam_results ser
                INNER JOIN students s ON s.id = ser.student_id
                LEFT JOIN courses c ON c.id = ser.course_id
                LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
                LEFT JOIN exam_papers ep ON ep.id = ser.exam_paper_id
                LEFT JOIN student_certificates sc
ON sc.id = (
    SELECT id 
    FROM student_certificates 
    WHERE student_id = s.id 
    AND course_id = ser.course_id
    ORDER BY id DESC
    LIMIT 1
)
                WHERE ser.id = :id
                LIMIT 1
            ");
            $stmt->execute([':id' => $examResultId]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        /**
         * Build HTML via shared builder and render with Dompdf.
         * Uses the same settings as marks-card-view.php so the output is identical.
         */
        private static function renderPdf(array $examResult, array $subjectMarks): ?string
        {
            $projectRoot     = self::projectRoot();
            $refMarkscardDir = realpath($projectRoot . DIRECTORY_SEPARATOR . 'ref' . DIRECTORY_SEPARATOR . 'nippun india markscard');

            $html = buildMarksCardHtml($examResult, $subjectMarks, [
                'assets_base_path' => $refMarkscardDir ?: null,
                'add_viewport'     => false,
                'pdf_mode'         => true,
                'base_href'        => null,
                'project_root'     => $projectRoot,
            ]);

            $options = new Options();
            $options->set('isHtml5ParserEnabled', true);
            $options->set('isRemoteEnabled', true);
            $options->set('defaultFont', 'DejaVu Sans');
            $options->set('dpi', 300);
            $options->setChroot($projectRoot);

            $dompdf = new Dompdf($options);
            if ($refMarkscardDir !== false) {
                $dompdf->setBasePath($refMarkscardDir);
            }
            $dompdf->loadHtml($html);
             $dompdf->setPaper([0, 0, 595, 842]);
            $dompdf->render();

            return $dompdf->output() ?: null;
        }
    }
}
