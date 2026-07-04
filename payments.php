<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$user = getUserById($user_id);
$eligible = checkEligibility($user_id);
$earnings = calculateEarnings($user_id);
$total_paid = getTotalEarnings($user_id);

// Get payment history
$stmt = $pdo->prepare("SELECT * FROM payments WHERE user_id = ? ORDER BY payment_date DESC");
$stmt->execute([$user_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get subscriber count and views
$subscriber_count = getSubscriberCount($user_id);
$total_views = $user['total_views'] ?? 0;

// Helper function
if (!function_exists('safeHtml')) {
    function safeHtml($string) {
        return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
    }
}

function formatNumber($num) {
    if ($num >= 1000000000) return number_format($num / 1000000000, 1) . 'B';
    if ($num >= 1000000) return number_format($num / 1000000, 1) . 'M';
    if ($num >= 1000) return number_format($num / 1000, 1) . 'K';
    return number_format($num);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments - RayTube</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #00b894;
            --primary-dark: #00a67e;
            --primary-light: #00d2a0;
            --primary-gradient: linear-gradient(135deg, #00b894, #00a67e);
            --primary-shadow: rgba(0, 184, 148, 0.3);
        }

        .payments-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .payments-header {
            margin-bottom: 2.5rem;
            text-align: center;
        }

        .payments-header .header-icon {
            display: inline-block;
            background: var(--primary-gradient);
            padding: 1rem 1.2rem;
            border-radius: 16px;
            margin-bottom: 1rem;
            box-shadow: 0 10px 30px rgba(0, 184, 148, 0.3);
        }

        .payments-header .header-icon i {
            font-size: 2.5rem;
            color: #FFFFFF;
        }

        .payments-header h1 {
            font-size: 2.2rem;
            font-weight: 800;
            color: #0A0A0A;
            letter-spacing: -0.5px;
        }

        .payments-header h1 .highlight {
            background: var(--primary-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .payments-header p {
            color: #606060;
            font-size: 1rem;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: #FFFFFF;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
            border: 1px solid #E5E5E5;
            transition: all 0.4s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            opacity: 0;
            transition: opacity 0.4s ease;
        }

        .stat-card:hover::before {
            opacity: 1;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0, 184, 148, 0.12);
            border-color: var(--primary);
        }

        .stat-card .stat-icon {
            display: inline-block;
            background: #E6F9F1;
            padding: 0.5rem 0.6rem;
            border-radius: 10px;
            margin-bottom: 0.8rem;
        }

        .stat-card .stat-icon i {
            font-size: 1.5rem;
            color: var(--primary);
        }

        .stat-card .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #0A0A0A;
            margin-bottom: 0.2rem;
        }

        .stat-card .stat-label {
            color: #606060;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .stat-card .stat-change {
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 0.5rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
        }

        .stat-card .stat-change.eligible {
            color: var(--primary-dark);
            background: #E6F9F1;
        }

        .stat-card .stat-change.not-eligible {
            color: #DC3545;
            background: #FFEBEE;
        }

        /* Payout Section */
        .payout-section {
            background: linear-gradient(135deg, #F8FFFC 0%, #E6F9F1 100%);
            border: 1px solid var(--primary-light);
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 2rem;
            transition: all 0.3s ease;
        }

        .payout-section:hover {
            box-shadow: 0 8px 25px rgba(0, 184, 148, 0.12);
        }

        .payout-section .payout-title {
            font-weight: 700;
            color: var(--primary-dark);
            margin-bottom: 0.5rem;
            font-size: 1.1rem;
        }

        .payout-section .payout-title i {
            margin-right: 0.5rem;
        }

        .payout-section .payout-amount {
            font-size: 2.5rem;
            font-weight: 800;
            color: #0A0A0A;
            margin: 0.5rem 0;
        }

        .payout-section .payout-amount .currency {
            color: var(--primary);
        }

        .payout-section .payout-info {
            color: #606060;
            font-size: 0.95rem;
        }

        .payout-section .payout-info i {
            color: var(--primary);
            margin-right: 0.3rem;
        }

        .btn-payout {
            padding: 0.8rem 2rem;
            background: var(--primary-gradient);
            color: #FFFFFF;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-payout i {
            font-size: 1rem;
        }

        .btn-payout:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0, 184, 148, 0.4);
        }

        .btn-payout:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-payout.secondary {
            background: #F1F1F1;
            color: #0A0A0A;
            border: 1px solid #E5E5E5;
        }

        .btn-payout.secondary:hover {
            background: #E5E5E5;
            transform: translateY(-2px);
        }

        /* Progress Bars */
        .progress-section {
            margin: 1.5rem 0;
        }

        .progress-item {
            margin-bottom: 1rem;
        }

        .progress-item .progress-label {
            display: flex;
            justify-content: space-between;
            font-size: 0.9rem;
            color: #606060;
            margin-bottom: 0.3rem;
        }

        .progress-item .progress-label span i {
            margin-right: 0.3rem;
            color: var(--primary);
        }

        .progress-item .progress-bar {
            height: 8px;
            background: #E5E5E5;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-item .progress-bar .progress-fill {
            height: 100%;
            background: var(--primary-gradient);
            border-radius: 4px;
            transition: width 1.2s ease;
        }

        /* Payment History Table */
        .payment-history {
            background: #FFFFFF;
            border-radius: 16px;
            border: 1px solid #E5E5E5;
            overflow: hidden;
            box-shadow: 0 2px 15px rgba(0,0,0,0.06);
        }

        .payment-history .table-header {
            padding: 1.5rem;
            border-bottom: 1px solid #E5E5E5;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .payment-history .table-header h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #0A0A0A;
        }

        .payment-history .table-header h3 i {
            color: var(--primary);
            margin-right: 0.5rem;
        }

        .payment-history table {
            width: 100%;
            border-collapse: collapse;
        }

        .payment-history table thead {
            background: #F8FFFC;
        }

        .payment-history table thead th {
            padding: 1rem 1.5rem;
            text-align: left;
            font-weight: 600;
            color: #0A0A0A;
            font-size: 0.9rem;
        }

        .payment-history table tbody tr {
            border-top: 1px solid #F5F5F5;
            transition: all 0.3s ease;
        }

        .payment-history table tbody tr:hover {
            background: #F8FFFC;
        }

        .payment-history table tbody td {
            padding: 1rem 1.5rem;
            color: #0A0A0A;
            font-size: 0.95rem;
        }

        .payment-history table tbody td .status-badge {
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }

        .payment-history table tbody td .status-badge.completed {
            background: #E6F9F1;
            color: var(--primary-dark);
        }

        .payment-history table tbody td .status-badge.pending {
            background: #FFF3E0;
            color: #E65100;
        }

        .payment-history table tbody td .status-badge.failed {
            background: #FFEBEE;
            color: #DC3545;
        }

        .payment-history table tbody td .status-badge.cancelled {
            background: #F5F5F5;
            color: #888888;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #888888;
        }

        .empty-state i {
            font-size: 3rem;
            display: block;
            margin-bottom: 1rem;
            color: var(--primary);
        }

        .empty-state h4 {
            color: #0A0A0A;
            margin-bottom: 0.5rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .payments-container {
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }

            .stat-card .stat-value {
                font-size: 1.5rem;
            }

            .payout-section {
                padding: 1.5rem;
            }

            .payout-section .payout-amount {
                font-size: 2rem;
            }

            .payment-history table thead th,
            .payment-history table tbody td {
                padding: 0.8rem 1rem;
                font-size: 0.85rem;
            }

            .payment-history .table-header {
                padding: 1rem;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 0.8rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-card .stat-value {
                font-size: 1.2rem;
            }

            .payments-header h1 {
                font-size: 1.5rem;
            }

            .payout-section .payout-amount {
                font-size: 1.5rem;
            }

            .payment-history table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }

            .payment-history table thead th,
            .payment-history table tbody td {
                padding: 0.6rem 0.8rem;
                font-size: 0.8rem;
            }

            .btn-payout {
                width: 100%;
                justify-content: center;
            }
        }

        /* Animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .fade-in-up {
            animation: fadeInUp 0.5s ease-out;
        }

        .fade-in-up-d1 { animation-delay: 0.1s; }
        .fade-in-up-d2 { animation-delay: 0.2s; }
        .fade-in-up-d3 { animation-delay: 0.3s; }
        .fade-in-up-d4 { animation-delay: 0.4s; }
    </style>
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="payments-container">
        <!-- Header -->
        <div class="payments-header">
            <div class="header-icon">
                <i class="fas fa-wallet"></i>
            </div>
            <h1><span class="highlight">Payments</span> Dashboard</h1>
            <p>Track your earnings, view payment history, and manage your payouts</p>
        </div>

        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card fade-in-up fade-in-up-d1">
                <div class="stat-icon">
                    <i class="fas fa-dollar-sign"></i>
                </div>
                <div class="stat-value">$<?= number_format($earnings, 2) ?></div>
                <div class="stat-label">Total Earnings</div>
            </div>
            
            <div class="stat-card fade-in-up fade-in-up-d2">
                <div class="stat-icon">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="stat-value">$<?= number_format($total_paid, 2) ?></div>
                <div class="stat-label">Total Paid</div>
            </div>
            
            <div class="stat-card fade-in-up fade-in-up-d3">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-value"><?= formatNumber($subscriber_count) ?></div>
                <div class="stat-label">Subscribers</div>
            </div>
            
            <div class="stat-card fade-in-up fade-in-up-d4">
                <div class="stat-icon">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="stat-value"><?= formatNumber($total_views) ?></div>
                <div class="stat-label">Total Views</div>
            </div>
        </div>

        <!-- Payout Section -->
        <div class="payout-section fade-in-up">
            <div class="payout-title">
                <i class="fas fa-credit-card"></i> Payout Information
            </div>
            
            <div class="payout-amount">
                <span class="currency">$</span><?= number_format($earnings, 2) ?>
            </div>
            
            <?php if ($eligible): ?>
                <p class="payout-info">
                    <i class="fas fa-check-circle" style="color: var(--primary);"></i> 
                    You are eligible for payouts!
                </p>
            <?php else: ?>
                <p class="payout-info">
                    <i class="fas fa-info-circle"></i> 
                    You need <?= VIEWS_THRESHOLD ?> views and <?= SUBSCRIBERS_THRESHOLD ?> subscribers to become eligible.
                </p>
            <?php endif; ?>

            <!-- Progress Bars -->
            <div class="progress-section">
                <div class="progress-item">
                    <div class="progress-label">
                        <span><i class="fas fa-eye"></i> Views Progress</span>
                        <span><?= formatNumber($total_views) ?> / <?= formatNumber(VIEWS_THRESHOLD) ?></span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= min(100, ($total_views / VIEWS_THRESHOLD) * 100) ?>%;"></div>
                    </div>
                </div>
                <div class="progress-item">
                    <div class="progress-label">
                        <span><i class="fas fa-users"></i> Subscribers Progress</span>
                        <span><?= formatNumber($subscriber_count) ?> / <?= formatNumber(SUBSCRIBERS_THRESHOLD) ?></span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= min(100, ($subscriber_count / SUBSCRIBERS_THRESHOLD) * 100) ?>%;"></div>
                    </div>
                </div>
            </div>

            <!-- Status -->
            <div style="display: flex; align-items: center; gap: 0.8rem; margin-bottom: 1rem;">
                <span class="stat-change <?= $eligible ? 'eligible' : 'not-eligible' ?>">
                    <i class="fas <?= $eligible ? 'fa-check-circle' : 'fa-clock' ?>"></i>
                    <?= $eligible ? 'Eligible for Monetization' : 'Not Yet Eligible' ?>
                </span>
            </div>
            
            <?php if ($eligible && $earnings >= MIN_PAYOUT): ?>
                <form method="POST" action="api/request-payout.php" style="margin-top: 1rem;">
                    <button type="submit" class="btn-payout">
                        <i class="fas fa-money-bill-wave"></i> Request Payout ($<?= number_format($earnings, 2) ?>)
                    </button>
                </form>
            <?php elseif ($eligible): ?>
                <p style="color: #606060;">
                    <i class="fas fa-info-circle" style="color: var(--primary);"></i> 
                    Need $<?= number_format(MIN_PAYOUT - $earnings, 2) ?> more to reach minimum payout of $<?= number_format(MIN_PAYOUT) ?>
                </p>
            <?php else: ?>
                <p style="color: #606060;">
                    <i class="fas fa-info-circle" style="color: var(--primary);"></i> 
                    Requirements: <?= formatNumber(VIEWS_THRESHOLD) ?> views and <?= formatNumber(SUBSCRIBERS_THRESHOLD) ?> subscribers
                </p>
            <?php endif; ?>
        </div>

        <!-- Payment History -->
        <div class="payment-history fade-in-up">
            <div class="table-header">
                <h3><i class="fas fa-history"></i> Payment History</h3>
                <span style="color: #888888; font-size: 0.9rem;">
                    <i class="fas fa-file-invoice"></i> <?= count($payments) ?> transactions
                </span>
            </div>
            
            <?php if (!empty($payments)): ?>
                <table>
                    <thead>
                        <tr>
                            <th><i class="fas fa-calendar-alt"></i> Date</th>
                            <th><i class="fas fa-dollar-sign"></i> Amount</th>
                            <th><i class="fas fa-check-circle"></i> Status</th>
                            <th><i class="fas fa-credit-card"></i> Method</th>
                            <th><i class="fas fa-hashtag"></i> Transaction ID</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td>
                                    <i class="far fa-calendar-alt" style="color: #888888;"></i>
                                    <?= date('M d, Y', strtotime($payment['payment_date'])) ?>
                                </td>
                                <td>
                                    <strong>$<?= number_format($payment['amount'], 2) ?></strong>
                                </td>
                                <td>
                                    <span class="status-badge <?= $payment['status'] ?>">
                                        <?php if ($payment['status'] === 'completed'): ?>
                                            <i class="fas fa-check-circle"></i>
                                        <?php elseif ($payment['status'] === 'pending'): ?>
                                            <i class="fas fa-clock"></i>
                                        <?php elseif ($payment['status'] === 'failed'): ?>
                                            <i class="fas fa-times-circle"></i>
                                        <?php else: ?>
                                            <i class="fas fa-minus-circle"></i>
                                        <?php endif; ?>
                                        <?= ucfirst($payment['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <i class="fas fa-credit-card" style="color: #888888;"></i>
                                    <?= ucfirst($payment['payment_method'] ?? 'N/A') ?>
                                </td>
                                <td style="font-size: 0.85rem; color: #888888;">
                                    <?php if (!empty($payment['transaction_id'])): ?>
                                        <i class="fas fa-hashtag"></i> <?= substr($payment['transaction_id'], 0, 10) ?>...
                                    <?php else: ?>
                                        <span style="color: #CCCCCC;">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-wallet"></i>
                    <h4>No Payment History</h4>
                    <p>You haven't received any payments yet. Keep creating great content!</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Quick Actions -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-top: 2rem;">
            <a href="upload.php" class="btn-payout secondary" style="justify-content: center;">
                <i class="fas fa-upload"></i> Upload Video
            </a>
            <a href="dashboard.php" class="btn-payout secondary" style="justify-content: center;">
                <i class="fas fa-chart-pie"></i> Dashboard
            </a>
            <a href="settings.php" class="btn-payout secondary" style="justify-content: center;">
                <i class="fas fa-cog"></i> Settings
            </a>
            <a href="channel.php?id=<?= $user_id ?>" class="btn-payout secondary" style="justify-content: center;">
                <i class="fas fa-tv"></i> My Channel
            </a>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>