<?php
/** Sends a report image to an admin. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');

$reportId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$stmt = $conn->prepare('SELECT image_path FROM reports WHERE report_id = ?');
$stmt->execute([$reportId]);
$imagePath = (string) $stmt->fetchColumn();

if ($imagePath === '') {
    http_response_code(404);
    exit('Image not found.');
}

send_private_image($imagePath);
