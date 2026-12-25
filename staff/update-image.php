<?php
/** Sends an update image to the staff member assigned to the report. */
require_once __DIR__ . '/../includes/init.php';
require_role('staff');
require_once APP_ROOT . '/includes/tasks.php';

send_private_image(require_staff_update_image(current_user()['user_id']));
