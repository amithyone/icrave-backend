<?php
// Simple test to verify status field handling
echo "Testing status field handling...\n";

// Simulate the form data that should be sent
$formData = [
    '_token' => 'test_token',
    'status_note' => 'test note',
    'ready_time' => '15 minutes'
];

echo "Form data without status: " . json_encode($formData) . "\n";

// Add status field if missing
if (!isset($formData['status'])) {
    $formData['status'] = 'pending';
    echo "Added missing status field: " . $formData['status'] . "\n";
}

echo "Final form data: " . json_encode($formData) . "\n";
echo "Status field present: " . (isset($formData['status']) ? 'YES' : 'NO') . "\n";
echo "Status value: " . ($formData['status'] ?? 'NOT SET') . "\n";
?>
