<?php
/** Sends an update image to the student who owns the report. */
require_once __DIR__ . '/../includes/init.php';
require_role('student');

$updateId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$stmt = $conn->prepare(
    'SELECT u.image_path
     FROM updates u
     JOIN reports r ON r.report_id = u.report_id
     WHERE u.update_id = ? AND r.student_id = ?'
);
$stmt->execute([$updateId, current_user()['user_id']]);
$imagePath = (string) $stmt->fetchColumn();

if ($imagePath === '') {
    http_response_code(404);
    exit('Image not found.');
}

send_private_image($imagePath);
