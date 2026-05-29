<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role(['student']);

$user = current_user();
$student_id = $user['identifier'];
$student = get_student_profile($student_id);

// In a real app, this would stream a generated PDF or a stored file.
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="report-card-' . $student_id . '.pdf"');

$report = "FIBA School Report Card\n";
$report .= "Student: " . ($student['full_name'] ?? $user['full_name']) . "\n";
$report .= "Student ID: " . $student_id . "\n";
$report .= "Class: " . ($student['class'] ?? 'N/A') . "\n\n";
$report .= "--- This is a placeholder report card. ---\n";
$report .= "For a full report card, the school admin can upload generated files or implement a PDF export feature.\n";

echo $report;
exit;
