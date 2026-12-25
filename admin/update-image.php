<?php
/** Sends an update image to an admin. */
require_once __DIR__ . '/../includes/init.php';
require_role('admin');

$updateId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$stmt = $conn->prepare('SELECT image_path FROM updates WHERE update_id = ?');
$stmt->execute([$updateId]);
$imagePath = (string) $stmt->fetchColumn();

if ($imagePath === '') {
    http_response_code(404);
    exit('Image not found.');
}

send_private_image($imagePath);
