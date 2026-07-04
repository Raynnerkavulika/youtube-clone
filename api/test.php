<?php
// api/test.php – just to verify includes work
require_once '../includes/config.php';
require_once '../includes/functions.php';
echo json_encode(['success' => true, 'message' => 'API is reachable']);