<?php

declare(strict_types=1);

/**
 * Certificate and Serial Number Helper
 * 
 * Centralized logic for generating sequential certificate and serial numbers.
 */

if (!function_exists('nipun_next_certificate_numbers')) {
    /**
     * Calculates the next unique certificate_number and serial_number.
     * 
     * RULES:
     * 1. Certificate Number: YYYYMMDD + NNNN (Sequential globally, starting from 15 as per original logic)
     * 2. Serial Number: NIPUN-YYYY-NNNN (Sequential per year, resetting to 0001 annually)
     * 
     * @param PDO $pdo
     * @return array{certificate_number: string, serial_number: string}
     */
    function nipun_next_certificate_numbers(PDO $pdo): array
    {
        // 1. ORIGINAL LOGIC FOR CERTIFICATE NUMBER (Must remain unchanged)
        // Fetch the global maximum suffix (last 4 digits) of 12-digit numeric certificate numbers.
        $lastCertStmt = $pdo->query("
            SELECT MAX(CAST(RIGHT(certificate_number, 4) AS UNSIGNED))
            FROM student_certificates
            WHERE certificate_number REGEXP '^[0-9]{12}$'
        ");
        $lastCertVal = $lastCertStmt->fetchColumn();
        
        // Start from 15 if no previous valid number exists, or increment the current max.
        $nextCertSuffix = ($lastCertVal !== null && (int)$lastCertVal >= 15)
            ? (int)$lastCertVal + 1
            : 15;
            
        $certificateNumber = date('Ymd') . str_pad((string)$nextCertSuffix, 4, '0', STR_PAD_LEFT);

        // 2. NEW FIXED LOGIC FOR SERIAL NUMBER (Sequential & Year-based)
        $currentYear = date('Y');
        $serialPrefix = 'NIPUN-' . $currentYear . '-';
        
        // Fetch the maximum numeric suffix for the current year only.
        $lastSerialStmt = $pdo->prepare("
            SELECT MAX(CAST(RIGHT(serial_number, 4) AS UNSIGNED))
            FROM student_certificates
            WHERE serial_number LIKE :prefix
        ");
        $lastSerialStmt->execute([':prefix' => $serialPrefix . '%']);
        $lastSerialVal = $lastSerialStmt->fetchColumn();
        
        // Start from 0001 for a new year, or increment the current max for this year.
        $nextSerialSuffix = ($lastSerialVal !== null) ? (int)$lastSerialVal + 1 : 1;
        
        $serialNumber = $serialPrefix . str_pad((string)$nextSerialSuffix, 4, '0', STR_PAD_LEFT);

        return [
            'certificate_number' => $certificateNumber,
            'serial_number' => $serialNumber,
        ];
    }
}

if (!function_exists('nipun_certificate_number_is_valid')) {
    /**
     * Validates if a certificate number follows the correct 12-digit numeric format.
     */
    function nipun_certificate_number_is_valid($num): bool
    {
        if ($num === null || (string)$num === '') {
            return false;
        }

        return (bool)preg_match('/^\d{12}$/', (string)$num);
    }
}
