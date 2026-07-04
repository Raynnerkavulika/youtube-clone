<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

if (!checkEligibility($user_id)) {
    header('Location: ../payments.php?error=not_eligible');
    exit;
}

$payout_id = requestPayout($user_id);

if ($payout_id) {
    header('Location: ../payments.php?success=payout_requested');
} else {
    header('Location: ../payments.php?error=payout_failed');
}