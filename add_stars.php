<?php
$file = __DIR__ . '/auth/franchise/students-add.php';
$content = file_get_contents($file);

// Exclude these from getting the star
$excludes = [
    'Batch group',
    'Guardian\'s Contact No.',
    'Supporting Documents'
];

$content = preg_replace_callback('/(<label[^>]*>)(.*?)(<\/label>)/is', function($matches) use ($excludes) {
    $labelStart = $matches[1];
    $labelText = $matches[2];
    $labelEnd = $matches[3];

    // Check if it's an excluded label
    foreach ($excludes as $ex) {
        if (strpos($labelText, $ex) !== false) {
            // make sure we don't have required class
            $labelStart = str_replace(' required"', '"', $labelStart);
            return $labelStart . $labelText . $labelEnd;
        }
    }

    // Add star if not present
    if (strpos($labelText, '<span class="text-red-500">*</span>') === false && strpos($labelText, '(mandatory)') === false) {
        // Strip trailing spaces inside label
        $labelText = rtrim($labelText);
        $labelText .= ' <span class="text-red-500">*</span>';
    }
    
    // Add required class if not present
    if (strpos($labelStart, 'required') === false) {
        $labelStart = str_replace('mb-1"', 'mb-1 required"', $labelStart);
    }

    return $labelStart . $labelText . $labelEnd;
}, $content);

// Update JS validation to skip guardian_contact
$content = preg_replace(
    "/if\\(input\\.name === 'batch_id' \\|\\| input\\.name === 'supporting_documents\\[\\]'\\) \\{/",
    "if(input.name === 'batch_id' || input.name === 'supporting_documents[]' || input.name === 'guardian_contact') {",
    $content
);

file_put_contents($file, $content);
echo "Done replacing.";
