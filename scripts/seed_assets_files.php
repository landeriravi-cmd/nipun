<?php
declare(strict_types=1);

require_once __DIR__ . '/seed_lib.php';

SeedLib::start('Phase: Seed Assets (Storage Cleanup + Photos + Templates)');
$pdo = SeedLib::pdo(); // Kept for consistent runtime setup.
unset($pdo);

$studentsCertDir = SeedLib::ensureDir('storage/students/certificates');
$studentsMarksheetDir = SeedLib::ensureDir('storage/students/marksheets');
$photosDir = SeedLib::ensureDir('storage/students/photos');
$docsDir = SeedLib::ensureDir('storage/students/documents');
$materialsDir = SeedLib::ensureDir('storage/materials');
$franchiseDocDir = SeedLib::ensureDir('storage/franchises/documents');
$franchiseImgDir = SeedLib::ensureDir('storage/franchises/images');
unset($studentsCertDir, $studentsMarksheetDir, $materialsDir, $franchiseDocDir, $franchiseImgDir);

SeedLib::section('Cleaning storage junk from previous runs');
$deletedFiles = 0;
$storageRoot = SeedLib::projectRoot() . '/storage';
if (is_dir($storageRoot)) {
    $iter = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($storageRoot, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($iter as $entry) {
        $path = $entry->getPathname();
        $name = $entry->getFilename();
        if ($name === 'index.php' || $name === '.htaccess' || $name === '.gitignore') {
            continue;
        }
        if ($entry->isFile()) {
            if (@unlink($path)) {
                $deletedFiles++;
            }
            continue;
        }
        if ($entry->isDir()) {
            @rmdir($path);
        }
    }
}
SeedLib::ok("Deleted old storage files: {$deletedFiles}");

SeedLib::section('Generating Indian student portrait pool');
$photoCount = 0;
$fallbackCount = 0;
for ($i = 1; $i <= 12; $i++) {
    $filename = 'seed_photo_' . str_pad((string)$i, 3, '0', STR_PAD_LEFT) . '.jpg';
    $relative = 'storage/students/photos/' . $filename;
    $gender = ($i % 2 === 0) ? 'female' : 'male';

    $apiUrl = 'https://randomuser.me/api/?nat=in&inc=picture&gender=' . $gender;
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 20,
            'ignore_errors' => true,
            'header' => "User-Agent: nipun-seeder/1.0\r\n",
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ],
    ]);
    $raw = @file_get_contents($apiUrl, false, $ctx);
    $photoUrl = null;
    if (is_string($raw) && $raw !== '') {
        $json = json_decode($raw, true);
        $photoUrl = $json['results'][0]['picture']['large'] ?? null;
    }

    $ok = false;
    if (is_string($photoUrl) && $photoUrl !== '') {
        $ok = SeedLib::downloadPortrait($photoUrl, $relative);
    }
    if (!$ok) {
        $avatar = 'https://ui-avatars.com/api/?name=Student+' . $i . '&background=0D8ABC&color=fff&size=512';
        $ok = SeedLib::downloadPortrait($avatar, $relative);
        if ($ok) {
            $fallbackCount++;
        }
    }
    if ($ok) {
        $photoCount++;
    }
}
SeedLib::ok("Photo files prepared: {$photoCount} (fallback avatars: {$fallbackCount})");

SeedLib::section('Generating reusable document templates');
$templates = [
    'aadhaar_template.pdf' => 'Aadhaar Support Document',
    'education_template.pdf' => 'Education Qualification Certificate',
    'address_template.pdf' => 'Address Verification Document',
    'income_template.pdf' => 'Income Declaration Letter',
];
foreach ($templates as $file => $title) {
    SeedLib::writeDummyPdf('storage/students/documents/' . $file, $title);
}
SeedLib::ok('Document templates generated in storage/students/documents');
SeedLib::ok("Photos path: {$photosDir}");
SeedLib::ok("Docs path: {$docsDir}");

exit(0);
