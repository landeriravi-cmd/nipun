<?php
/**
 * Certificate PDF Generator
 *
 * Uses shared certificate HTML builder (same design as certificate.php).
 * Images resolve from ref/nippun_india_landscape_certificate_psd - Copy (1).
 */

$autoloadPath = __DIR__ . '/../vendor/autoload.php';
if (!file_exists($autoloadPath)) {
    throw new RuntimeException(
        "Composer dependencies not installed. Please run 'composer install' in the project root directory. " .
        "If you don't have Composer, download it from https://getcomposer.org/download/"
    );
}
require_once $autoloadPath;
require_once __DIR__ . '/student_batches.php';
require_once __DIR__ . '/certificate_html_builder.php';

use Dompdf\Dompdf;
use Dompdf\Options;

if (!class_exists('CertificateGenerator')) {
    class CertificateGenerator
    {
        private static function getProjectRoot(): string
        {
            return realpath(__DIR__ . '/..') ?: __DIR__ . '/..';
        }

        private static function getTemplateBasePath(): ?string
        {
            $path = self::getProjectRoot() . DIRECTORY_SEPARATOR . 'ref' . DIRECTORY_SEPARATOR . 'nippun_india_landscape_certificate_psd - Copy (1)';
            $real = realpath($path);

            return ($real !== false && is_dir($real)) ? $real : null;
        }

        /**
         * One query for both generate() and generateToStream() so payload stays in sync.
         */
        private static function fetchCertificatePayload(PDO $pdo, int $certificateId): ?array
        {
            $stmt = $pdo->prepare('
                SELECT sc.*,
                    s.student_name, s.father_name, s.gender, s.date_of_birth, s.photo_path,
                    s.batch_start_date, s.batch_end_date,
                    c.title AS course_title, c.duration AS course_duration,
                    fa.institute_name, fa.application_number, fa.district, fa.state,
                    sb.name AS batch_group_name,
                    COALESCE(sb.certification_track, :track_private) AS batch_certification_track,
                    sb.scheme_reference AS batch_scheme_reference,
                    ser.theory_marks,
                    ser.practical_marks,
                    ser.total_marks_combined,
                    ser.percentage,
                    ser.grade,
                    ser.attempt_date,
                    ser.result_status,
                    fa.center_head_signature
                FROM student_certificates sc
                INNER JOIN students s ON s.id = sc.student_id
                LEFT JOIN courses c ON c.id = sc.course_id
                LEFT JOIN franchise_applications fa ON fa.id = s.franchise_id
                LEFT JOIN (
                    SELECT student_id, MIN(batch_id) AS first_bid
                    FROM batch_students
                    GROUP BY student_id
                ) bse ON bse.student_id = s.id
                LEFT JOIN student_batches sb ON sb.id = COALESCE(s.batch_id, bse.first_bid) AND sb.franchise_id = s.franchise_id
                LEFT JOIN student_exam_results ser
                    ON ser.student_id = s.id AND (ser.course_id <=> sc.course_id)
                WHERE sc.id = :certificate_id
                ORDER BY ser.attempt_date DESC, ser.id DESC
                LIMIT 1
            ');
            $stmt->execute([
                ':certificate_id' => $certificateId,
                ':track_private' => STUDENT_BATCH_TRACK_PRIVATE,
            ]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row ?: null;
        }

        private static function isCourseEndInFuture(array $certificate): bool
        {
            $courseEndDate = $certificate['batch_end_date'] ?? null;
            if (empty($courseEndDate)) {
                return false;
            }
            $today = date('Y-m-d');

            return strtotime($today) < strtotime((string)$courseEndDate);
        }

        public static function generate(PDO $pdo, int $certificateId): ?string
        {
            try {
                $certificate = self::fetchCertificatePayload($pdo, $certificateId);

                if (!$certificate) {
                    throw new RuntimeException("Certificate not found: {$certificateId}");
                }

                // Do not block saving the issued PDF by batch end date — admins must be able to
                // run "Approve & Generate" repeatedly (regenerate). Preview/stream still uses the guard.
                if (empty($certificate['certificate_number'])) {
                    throw new RuntimeException("Certificate generation skipped: empty certificate_number for id={$certificateId}");
                }

                $html = self::generateHTML($certificate, [
                    'pdf_rectangle_left' => 18,
                ]);

                $options = new Options();
                $options->set('isHtml5ParserEnabled', true);
                $options->set('isRemoteEnabled', true);
                $options->set('defaultFont', 'DejaVu Sans');
                $options->set('dpi', 300);
                $projectRoot = self::getProjectRoot();
                if ($projectRoot !== '') {
                    $options->setChroot($projectRoot);
                }

                $dompdf = new Dompdf($options);
                $templateBase = self::getTemplateBasePath();
                if ($templateBase !== null) {
                    $dompdf->setBasePath($templateBase);
                }
                $dompdf->loadHtml($html);
                $dompdf->setPaper([0, 0, 842, 596]);
                $dompdf->render();

                $storageDir = __DIR__ . '/../storage/students/certificates/';
                if (!is_dir($storageDir)) {
                    mkdir($storageDir, 0775, true);
                }

                $safeBase = preg_replace('/[^A-Za-z0-9_-]+/', '_', (string)$certificate['certificate_number']);
                // Unique name each run (same pattern as marksheets) so repeat "Approve & Generate" never
                // overwrites a PDF that may still be open on disk — that used to yield empty/corrupt files.
                $filename = 'certificate_' . $safeBase . '_' . time() . '_' . uniqid() . '.pdf';
                $filepath = $storageDir . $filename;

                $pdfBinary = $dompdf->output();
                if ($pdfBinary === '' || $pdfBinary === false) {
                    throw new RuntimeException("Certificate generation error: empty PDF output for certificate_id={$certificateId}");
                }
                $written = @file_put_contents($filepath, $pdfBinary, LOCK_EX);
                if ($written === false || !is_file($filepath)) {
                    throw new RuntimeException("Certificate generation error: failed to write file at {$filepath}");
                }

                $relative = 'storage/students/certificates/' . $filename;
                $oldRel = trim((string)($certificate['document_path'] ?? ''));
                if ($oldRel !== '' && $oldRel !== $relative) {
                    $root = rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, self::getProjectRoot()), DIRECTORY_SEPARATOR);
                    $oldAbs = $root . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, ltrim($oldRel, '/\\'));
                    if ($oldAbs !== $filepath && is_file($oldAbs)) {
                        @unlink($oldAbs);
                    }
                }
                $updateStmt = $pdo->prepare('UPDATE student_certificates SET document_path = :path, status = \'issued\' WHERE id = :id');
                $updateStmt->execute([
                    ':path' => $relative,
                    ':id'   => $certificateId,
                ]);

                return $relative;
            } catch (Throwable $e) {
                error_log('Certificate generation error: ' . $e->getMessage());
                throw $e;
            }
        }

        public static function generateToStream(PDO $pdo, int $certificateId): ?string
        {
            try {
                $certificate = self::fetchCertificatePayload($pdo, $certificateId);

                if (!$certificate) {
                    return null;
                }

                if (self::isCourseEndInFuture($certificate)) {
                    error_log('Certificate view blocked: course not completed yet for student_id=' . ($certificate['student_id'] ?? ''));
                    return null;
                }

                $html = self::generateHTML($certificate);

                $options = new Options();
                $options->set('isHtml5ParserEnabled', true);
                $options->set('isRemoteEnabled', true);
                $options->set('defaultFont', 'DejaVu Sans');
                $options->set('dpi', 300);
                $projectRoot = self::getProjectRoot();
                if ($projectRoot !== '') {
                    $options->setChroot($projectRoot);
                }

                $dompdf = new Dompdf($options);
                $templateBase = self::getTemplateBasePath();
                if ($templateBase !== null) {
                    $dompdf->setBasePath($templateBase);
                }
                $dompdf->loadHtml($html);
                $dompdf->setPaper([0, 0, 842, 596]);
                $dompdf->render();

                return $dompdf->output();
            } catch (Throwable $e) {
                error_log('Certificate stream error: ' . $e->getMessage());
                return null;
            }
        }

        private static function generateHTML(array $certificate, array $builderOptions = []): string
        {
            return buildCertificateHtml($certificate, array_merge([
                'add_viewport' => false,
                'base_href'    => null,
                'project_root' => self::getProjectRoot(),
            ], $builderOptions));
        }
    }
}