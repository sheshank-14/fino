<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// Get user name
$stmt = $pdo->prepare("SELECT name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
$user_name = $user['name'] ?? 'User';

// =============================================
// HANDLE ACTIONS
// =============================================

// Add Investment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_investment'])) {
    $name = trim($_POST['name'] ?? '');
    $type = $_POST['type'] ?? 'other';
    $amount_invested = $_POST['amount_invested'] ?? 0;
    $current_value = $_POST['current_value'] ?? $amount_invested;
    $purchase_date = $_POST['purchase_date'] ?? date('Y-m-d');
    $description = trim($_POST['description'] ?? '');

    if (empty($name) || $amount_invested <= 0) {
        $error = 'Please fill all required fields.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO investments (user_id, name, type, amount_invested, current_value, purchase_date, description) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $name, $type, $amount_invested, $current_value, $purchase_date, $description])) {
            logActivity($user_id, 'Add Investment', "Added investment: $name (₹$amount_invested)");
            $success = 'Investment added successfully!';
        } else {
            $error = 'Failed to add investment.';
        }
    }
}

// Update Investment Value (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $id = $_POST['id'] ?? 0;

    if ($action === 'update_value') {
        $current_value = $_POST['current_value'] ?? 0;
        $stmt = $pdo->prepare("UPDATE investments SET current_value = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$current_value, $id, $user_id])) {
            logActivity($user_id, 'Update Investment', "Updated investment ID: $id to ₹$current_value");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM investments WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$id, $user_id])) {
            logActivity($user_id, 'Delete Investment', "Deleted investment ID: $id");
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }
}

// =============================================
// FETCH DATA
// =============================================

// Get all investments
$stmt = $pdo->prepare("SELECT * FROM investments WHERE user_id = ? ORDER BY purchase_date DESC");
$stmt->execute([$user_id]);
$investments = $stmt->fetchAll();

// Calculate stats
$total_invested = 0;
$total_current = 0;
$total_profit_loss = 0;
$total_count = count($investments);
$winning = 0;
$losing = 0;

foreach ($investments as $inv) {
    $total_invested += $inv['amount_invested'];
    $total_current += $inv['current_value'];
    $profit = $inv['current_value'] - $inv['amount_invested'];
    $total_profit_loss += $profit;
    if ($profit > 0) $winning++;
    elseif ($profit < 0) $losing++;
}

$return_percentage = $total_invested > 0 ? ($total_profit_loss / $total_invested) * 100 : 0;

// Group by type for chart
$type_data = [];
$type_colors = [
    'stocks' => '#6c5ce7',
    'bonds' => '#00b894',
    'mutual_funds' => '#fdcb6e',
    'real_estate' => '#e17055',
    'crypto' => '#74b9ff',
    'other' => '#a29bfe'
];
$type_totals = [];
foreach ($investments as $inv) {
    $type = $inv['type'];
    if (!isset($type_totals[$type])) $type_totals[$type] = 0;
    $type_totals[$type] += $inv['current_value'];
}

// Get message
$message = '';
$message_type = '';
if (isset($_GET['msg'])) {
    $message = $_GET['msg'] ?? '';
    $message_type = 'success';
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investments - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* =============================================
           DARK THEME – INVESTMENTS PAGE
           ============================================= */
        :root {
            --bg: #0f0f1a;
            --card-bg: rgba(255,255,255,0.04);
            --card-border: rgba(255,255,255,0.06);
            --text: #e8edf2;
            --text-secondary: #8892a0;
            --primary: #6c5ce7;
            --primary-light: #a29bfe;
            --success: #00b894;
            --danger: #e17055;
            --warning: #fdcb6e;
            --shadow: 0 4px 24px rgba(0,0,0,0.3);
            --glass-bg: rgba(255,255,255,0.03);
        }

        [data-theme="light"] {
            --bg: #f0f4ff;
            --card-bg: rgba(255,255,255,0.85);
            --card-border: #e2e8f0;
            --text: #1a2332;
            --text-secondary: #94a3b8;
            --shadow: 0 8px 32px rgba(0,0,0,0.08);
            --glass-bg: rgba(255,255,255,0.7);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            background: var(--bg);
            font-family: 'Inter', sans-serif;
            color: var(--text);
            min-height: 100vh;
            transition: background 0.3s, color 0.3s;
        }

        /* ===== TOP NAV ===== */
        .top-nav {
            background: var(--card-bg);
            border-bottom: 1px solid var(--card-border);
            padding: 0 2rem;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 100;
            backdrop-filter: blur(20px);
        }
        .top-nav .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1.2rem;
            color: var(--text);
            text-decoration: none;
        }
        .top-nav .brand i {
            color: var(--primary);
            font-size: 1.4rem;
        }
        .top-nav .nav-links {
            display: flex;
            gap: 0.3rem;
            align-items: center;
            list-style: none;
        }
        .top-nav .nav-links a {
            text-decoration: none;
            color: var(--text-secondary);
            font-weight: 500;
            font-size: 0.85rem;
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            transition: 0.3s;
        }
        .top-nav .nav-links a:hover,
        .top-nav .nav-links a.active {
            background: var(--primary);
            color: #fff;
        }
        .top-nav .nav-actions {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        .top-nav .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
        }
        .theme-btn {
            background: none;
            border: none;
            font-size: 1.1rem;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 0.4rem;
            border-radius: 8px;
        }
        .theme-btn:hover {
            background: var(--card-bg);
            color: var(--text);
        }
        .logout-link {
            color: var(--danger);
            text-decoration: none;
            padding: 0.3rem 0.6rem;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        .logout-link:hover {
            background: rgba(225,112,85,0.1);
        }
        .menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: var(--text);
            cursor: pointer;
        }

        /* ===== TABS ===== */
        .tabs-bar {
            display: flex;
            gap: 0.5rem;
            padding: 0.8rem 2rem 0;
            border-bottom: 1px solid var(--card-border);
            overflow-x: auto;
            background: var(--bg);
        }
        .tabs-bar .tab {
            padding: 0.5rem 1rem;
            border-radius: 8px 8px 0 0;
            color: var(--text-secondary);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.85rem;
            transition: 0.3s;
            border-bottom: 2px solid transparent;
        }
        .tabs-bar .tab:hover {
            color: var(--text);
        }
        .tabs-bar .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        /* ===== PAGE WRAPPER ===== */
        .page-wrapper {
            display: flex;
            max-width: 1400px;
            margin: 0 auto;
            padding: 1.5rem 2rem;
            gap: 2rem;
        }

        /* ===== SIDEBAR ===== */
        .sidebar-nav {
            flex-shrink: 0;
            width: 200px;
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.2rem;
            height: fit-content;
            position: sticky;
            top: 80px;
        }
        .sidebar-nav .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0.6rem 0.8rem;
            border-radius: 8px;
            color: var(--text-secondary);
            text-decoration: none;
            font-size: 0.85rem;
            transition: 0.3s;
        }
        .sidebar-nav .nav-item:hover {
            background: rgba(108,92,231,0.08);
            color: var(--text);
        }
        .sidebar-nav .nav-item.active {
            background: var(--primary);
            color: #fff;
        }
        .sidebar-nav .nav-item i {
            width: 18px;
        }
        .sidebar-nav .nav-divider {
            border-top: 1px solid var(--card-border);
            margin: 0.8rem 0;
        }

        /* ===== MAIN CONTENT ===== */
        .main-content {
            flex: 1;
            min-width: 0;
        }

        /* ===== PAGE HEADER ===== */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        .page-header h2 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.5rem;
        }
        .page-header .btn-add {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.2rem;
            border-radius: 10px;
            border: none;
            background: var(--primary);
            color: #fff;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: 0.3s;
        }
        .page-header .btn-add:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108,92,231,0.3);
        }

        /* ===== ALERT ===== */
        .alert {
            padding: 0.8rem 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            animation: fadeIn 0.4s ease;
        }
        .alert-success {
            background: rgba(0,184,148,0.1);
            border: 1px solid var(--success);
            color: var(--success);
        }
        .alert-error {
            background: rgba(225,112,85,0.1);
            border: 1px solid var(--danger);
            color: var(--danger);
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* ===== STATS OVERVIEW ===== */
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }
        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 12px;
            padding: 1.2rem 1.5rem;
            text-align: center;
            transition: 0.3s;
        }
        .stat-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        .stat-card .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
        }
        .stat-card .stat-label {
            font-size: 0.7rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
            margin-top: 2px;
        }
        .stat-card .stat-number.primary { color: var(--primary); }
        .stat-card .stat-number.success { color: var(--success); }
        .stat-card .stat-number.danger { color: var(--danger); }
        .stat-card .stat-number.orange { color: var(--warning); }

        /* ===== CHART ===== */
        .chart-section {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
        }
        .chart-section h3 {
            font-weight: 600;
            font-size: 1rem;
            margin-bottom: 1rem;
            color: var(--text-secondary);
        }
        .chart-wrapper {
            position: relative;
            height: 200px;
        }

        /* ===== INVESTMENT LIST ===== */
        .investments-container {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            overflow-x: auto;
        }
        .investments-container table {
            width: 100%;
            border-collapse: collapse;
        }
        .investments-container th {
            text-align: left;
            padding: 0.8rem 1rem;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-secondary);
            font-weight: 600;
            border-bottom: 1px solid var(--card-border);
        }
        .investments-container td {
            padding: 0.7rem 1rem;
            font-size: 0.85rem;
            border-bottom: 1px solid var(--card-border);
            color: var(--text);
            vertical-align: middle;
        }
        .investments-container tr:last-child td {
            border-bottom: none;
        }
        .investments-container tr:hover td {
            background: rgba(108,92,231,0.03);
        }
        .investments-container .type-badge {
            font-size: 0.65rem;
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-weight: 600;
        }
        .investments-container .type-badge.stocks { background: rgba(108,92,231,0.15); color: var(--primary); }
        .investments-container .type-badge.bonds { background: rgba(0,184,148,0.15); color: var(--success); }
        .investments-container .type-badge.mutual_funds { background: rgba(253,203,110,0.15); color: var(--warning); }
        .investments-container .type-badge.real_estate { background: rgba(225,112,85,0.15); color: var(--danger); }
        .investments-container .type-badge.crypto { background: rgba(116,185,255,0.15); color: #74b9ff; }
        .investments-container .type-badge.other { background: rgba(162,155,254,0.15); color: var(--primary-light); }
        .investments-container .profit-positive { color: var(--success); }
        .investments-container .profit-negative { color: var(--danger); }
        .investments-container .actions-cell {
            display: flex;
            gap: 0.3rem;
            align-items: center;
        }
        .investments-container .actions-cell button {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            transition: 0.3s;
        }
        .investments-container .actions-cell button:hover {
            background: var(--card-border);
            color: var(--text);
        }
        .investments-container .actions-cell .delete-btn:hover { color: var(--danger); }
        .investments-container .actions-cell .update-btn:hover { color: var(--primary); }

        .empty-state {
            text-align: center;
            padding: 2.5rem 0;
            color: var(--text-secondary);
        }
        .empty-state i {
            font-size: 2.5rem;
            color: var(--card-border);
            display: block;
            margin-bottom: 0.5rem;
        }

        /* =============================================
           MODAL – ADD INVESTMENT
           ============================================= */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal-content {
            background: var(--bg);
            border: 1px solid var(--card-border);
            border-radius: 20px;
            max-width: 520px;
            width: 92%;
            padding: 2rem;
            animation: slideUp 0.3s ease;
            max-height: 90vh;
            overflow-y: auto;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        .modal-header h3 {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            font-size: 1.3rem;
        }
        .modal-close {
            background: none;
            border: none;
            font-size: 1.8rem;
            color: var(--text-secondary);
            cursor: pointer;
            transition: 0.3s;
        }
        .modal-close:hover {
            color: var(--danger);
            transform: rotate(90deg);
        }
        .modal-content .form-group {
            margin-bottom: 1.2rem;
        }
        .modal-content label {
            display: block;
            font-weight: 500;
            font-size: 0.85rem;
            margin-bottom: 0.3rem;
            color: var(--text-secondary);
        }
        .modal-content label .required {
            color: var(--danger);
        }
        .modal-content input,
        .modal-content select,
        .modal-content textarea {
            width: 100%;
            padding: 0.7rem 1rem;
            border: 1px solid var(--card-border);
            border-radius: 10px;
            background: var(--card-bg);
            color: var(--text);
            font-family: 'Inter', sans-serif;
            font-size: 0.95rem;
            transition: 0.3s;
        }
        .modal-content input:focus,
        .modal-content select:focus,
        .modal-content textarea:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(108,92,231,0.2);
        }
        .modal-content .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        .modal-content .btn-add {
            width: 100%;
            padding: 0.8rem;
            border: none;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 0.5rem;
        }
        .modal-content .btn-add:hover {
            background: var(--primary-light);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(108,92,231,0.3);
        }

        /* =============================================
           RESPONSIVE
           ============================================= */
        @media (max-width: 1024px) {
            .page-wrapper {
                flex-direction: column;
                padding: 1rem;
            }
            .sidebar-nav {
                display: flex;
                flex-wrap: wrap;
                gap: 0.3rem;
                width: 100%;
                position: static;
                padding: 0.8rem;
            }
            .sidebar-nav .nav-item {
                font-size: 0.75rem;
                padding: 0.3rem 0.6rem;
            }
            .stats-overview {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .top-nav .nav-links {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 64px;
                left: 0;
                width: 100%;
                background: var(--card-bg);
                padding: 1rem;
                border-bottom: 1px solid var(--card-border);
            }
            .top-nav .nav-links.open { display: flex; }
            .menu-toggle { display: block; }
            .tabs-bar { padding: 0.5rem 1rem; }
            .tabs-bar .tab { font-size: 0.75rem; padding: 0.4rem 0.8rem; }
            .page-header { flex-direction: column; align-items: stretch; }
            .page-header .btn-add { width: 100%; justify-content: center; }
            .modal-content .form-row { grid-template-columns: 1fr; }
            .investments-container { padding: 0.5rem; }
            .investments-container th, .investments-container td { padding: 0.4rem 0.6rem; font-size: 0.75rem; }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .stats-overview { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<!-- ===== TOP NAV ===== -->
<nav class="top-nav">
    <a href="dashboard.php" class="brand">
        <i class="fas fa-wallet"></i> Fino Crete
    </a>
    <button class="menu-toggle" id="menuToggle">
        <i class="fas fa-bars"></i>
    </button>
    <ul class="nav-links" id="navLinks">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="view_expenses.php">Transactions</a></li>
        <li><a href="categories.php">Categories</a></li>
        <li><a href="reports.php">Reports</a></li>
        <li><a href="income.php">Income</a></li>
        <li><a href="budget.php">Budget</a></li>
        <li><a href="goals.php">Goals</a></li>
        <li><a href="investments.php" class="active">Investments</a></li>
        <li><a href="profile.php">Profile</a></li>
    </ul>
    <div class="nav-actions">
        <button class="theme-btn" id="themeToggle"><i class="fas fa-moon"></i></button>
        <div class="user-avatar"><?php echo strtoupper(substr($user_name, 0, 1)); ?></div>
        <a href="logout.php" class="logout-link"><i class="fas fa-sign-out-alt"></i></a>
    </div>
</nav>

<!-- ===== TABS ===== -->
<div class="tabs-bar">
    <a href="add_expense.php" class="tab"><i class="fas fa-plus-circle"></i> Add transaction</a>
    <a href="view_expenses.php" class="tab">Transactions</a>
    <a href="recurring.php" class="tab">Recurring</a>
    <a href="reports.php" class="tab">Analytics</a>
    <a href="budget.php" class="tab">Budgets</a>
    <a href="goals.php" class="tab">Goals</a>
    <a href="investments.php" class="tab active">Investments</a>
</div>

<!-- ===== PAGE WRAPPER ===== -->
<div class="page-wrapper">

    <!-- ===== SIDEBAR ===== -->
    <div class="sidebar-nav">
        <a href="wallets.php" class="nav-item"><i class="fas fa-wallet"></i> Wallets</a>
        <a href="categories.php" class="nav-item"><i class="fas fa-tags"></i> Categories</a>
        <a href="#" class="nav-item"><i class="fas fa-users"></i> Family</a>
        <a href="#" class="nav-item"><i class="fas fa-puzzle-piece"></i> Integrations</a>
        <a href="#" class="nav-item"><i class="fas fa-address-book"></i> Contacts</a>
        <a href="profile.php" class="nav-item"><i class="fas fa-cog"></i> Settings</a>
        <div class="nav-divider"></div>
        <a href="#" class="nav-item"><i class="fas fa-crown" style="color:var(--warning);"></i> Upgrade to Pro</a>
        <a href="logout.php" class="nav-item" style="color:var(--danger);"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- ===== PAGE HEADER ===== -->
        <div class="page-header">
            <h2><i class="fas fa-chart-line" style="color:var(--primary);"></i> Investments</h2>
            <button class="btn-add" id="openAddModal">
                <i class="fas fa-plus"></i> Add Investment
            </button>
        </div>

        <!-- ===== ALERT ===== -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <div id="alertContainer"></div>

        <!-- ===== STATS ===== -->
        <div class="stats-overview">
            <div class="stat-card">
                <div class="stat-number primary">₹<?php echo number_format($total_invested, 2); ?></div>
                <div class="stat-label">Total Invested</div>
            </div>
            <div class="stat-card">
                <div class="stat-number success">₹<?php echo number_format($total_current, 2); ?></div>
                <div class="stat-label">Current Value</div>
            </div>
            <div class="stat-card">
                <div class="stat-number <?php echo $total_profit_loss >= 0 ? 'success' : 'danger'; ?>">
                    <?php echo $total_profit_loss >= 0 ? '+' : ''; ?>₹<?php echo number_format($total_profit_loss, 2); ?>
                </div>
                <div class="stat-label">Profit / Loss</div>
            </div>
            <div class="stat-card">
                <div class="stat-number orange"><?php echo number_format($return_percentage, 1); ?>%</div>
                <div class="stat-label">Return</div>
            </div>
        </div>

        <!-- ===== CHART ===== -->
        <?php if (!empty($type_totals)): ?>
        <div class="chart-section">
            <h3><i class="fas fa-chart-pie" style="color:var(--primary);"></i> Investment Portfolio by Type</h3>
            <div class="chart-wrapper">
                <canvas id="investmentChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== INVESTMENT LIST ===== -->
        <div class="investments-container">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Invested</th>
                        <th>Current</th>
                        <th>Profit</th>
                        <th>Return</th>
                        <th>Purchase Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($investments)): ?>
                        <?php foreach ($investments as $inv):
                            $profit = $inv['current_value'] - $inv['amount_invested'];
                            $return_pct = $inv['amount_invested'] > 0 ? ($profit / $inv['amount_invested']) * 100 : 0;
                        ?>
                            <tr data-id="<?php echo $inv['id']; ?>">
                                <td><?php echo htmlspecialchars($inv['name']); ?></td>
                                <td><span class="type-badge <?php echo $inv['type']; ?>"><?php echo ucfirst(str_replace('_', ' ', $inv['type'])); ?></span></td>
                                <td>₹<?php echo number_format($inv['amount_invested'], 2); ?></td>
                                <td>
                                    <span class="update-value" data-id="<?php echo $inv['id']; ?>" style="cursor:pointer;color:var(--primary);">
                                        ₹<?php echo number_format($inv['current_value'], 2); ?>
                                    </span>
                                </td>
                                <td class="<?php echo $profit >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                    <?php echo $profit >= 0 ? '+' : ''; ?>₹<?php echo number_format($profit, 2); ?>
                                </td>
                                <td class="<?php echo $return_pct >= 0 ? 'profit-positive' : 'profit-negative'; ?>">
                                    <?php echo $return_pct >= 0 ? '+' : ''; ?><?php echo number_format($return_pct, 1); ?>%
                                </td>
                                <td><?php echo date('d M Y', strtotime($inv['purchase_date'])); ?></td>
                                <td>
                                    <div class="actions-cell">
                                        <button class="update-btn" data-id="<?php echo $inv['id']; ?>" title="Update Value">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button class="delete-btn" data-id="<?php echo $inv['id']; ?>" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8">
                                <div class="empty-state">
                                    <i class="fas fa-chart-line"></i>
                                    <p>No investments yet. Start building your portfolio!</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- =============================================
     ADD INVESTMENT MODAL
     ============================================= -->
<div class="modal-overlay" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--primary);"></i> Add Investment</h3>
            <button class="modal-close" id="closeModal">&times;</button>
        </div>
        <form id="addInvestmentForm" method="POST">
            <div class="form-group">
                <label>Investment Name <span class="required">*</span></label>
                <input type="text" name="name" placeholder="e.g. S&P 500, Tesla Stock, Real Estate" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Type <span class="required">*</span></label>
                    <select name="type" required>
                        <option value="stocks">Stocks</option>
                        <option value="bonds">Bonds</option>
                        <option value="mutual_funds">Mutual Funds</option>
                        <option value="real_estate">Real Estate</option>
                        <option value="crypto">Crypto</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Purchase Date <span class="required">*</span></label>
                    <input type="date" name="purchase_date" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Amount Invested (₹) <span class="required">*</span></label>
                    <input type="number" name="amount_invested" placeholder="0.00" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label>Current Value (₹)</label>
                    <input type="number" name="current_value" placeholder="0.00" step="0.01" min="0">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2" placeholder="Additional details"></textarea>
            </div>
            <button type="submit" name="add_investment" class="btn-add">
                <i class="fas fa-save"></i> Add Investment
            </button>
        </form>
        <div id="modalMsg" style="margin-top:0.8rem;"></div>
    </div>
</div>

<!-- =============================================
     UPDATE VALUE MODAL
     ============================================= -->
<div class="modal-overlay" id="updateModal">
    <div class="modal-content" style="max-width:400px;">
        <div class="modal-header">
            <h3><i class="fas fa-edit" style="color:var(--primary);"></i> Update Current Value</h3>
            <button class="modal-close" id="closeUpdateModal">&times;</button>
        </div>
        <form id="updateValueForm">
            <input type="hidden" id="updateId">
            <div class="form-group">
                <label>Current Value (₹)</label>
                <input type="number" id="updateCurrentValue" step="0.01" min="0" required>
            </div>
            <button type="submit" class="btn-add" style="background:var(--success);">
                <i class="fas fa-save"></i> Update Value
            </button>
        </form>
        <div id="updateModalMsg" style="margin-top:0.8rem;"></div>
    </div>
</div>

<!-- =============================================
     SCRIPTS
     ============================================= -->
<script>
document.addEventListener('DOMContentLoaded', function() {

    // ===== MOBILE MENU =====
    const menuToggle = document.getElementById('menuToggle');
    const navLinks = document.getElementById('navLinks');
    if (menuToggle) {
        menuToggle.addEventListener('click', function() {
            navLinks.classList.toggle('open');
        });
    }

    // ===== DARK MODE =====
    const themeToggle = document.getElementById('themeToggle');
    if (themeToggle) {
        themeToggle.addEventListener('click', function() {
            const html = document.documentElement;
            const current = html.getAttribute('data-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', next);
            document.cookie = `theme=${next}; path=/`;
            localStorage.setItem('theme', next);
            const icon = this.querySelector('i');
            icon.className = next === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
        });
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        themeToggle.querySelector('i').className = isDark ? 'fas fa-sun' : 'fas fa-moon';
    }

    // ===== INVESTMENT CHART =====
    const chartCtx = document.getElementById('investmentChart');
    if (chartCtx) {
        const types = <?php echo json_encode(array_keys($type_totals)); ?>;
        const values = <?php echo json_encode(array_values($type_totals)); ?>;
        const labels = types.map(t => t.charAt(0).toUpperCase() + t.slice(1).replace('_', ' '));
        const colors = types.map(t => {
            const map = {
                'stocks': '#6c5ce7',
                'bonds': '#00b894',
                'mutual_funds': '#fdcb6e',
                'real_estate': '#e17055',
                'crypto': '#74b9ff',
                'other': '#a29bfe'
            };
            return map[t] || '#a29bfe';
        });
        if (types.length > 0) {
            new Chart(chartCtx.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: values,
                        backgroundColor: colors,
                        borderWidth: 2,
                        borderColor: 'var(--card-bg)',
                        hoverOffset: 12
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                padding: 16,
                                usePointStyle: true,
                                pointStyle: 'circle',
                                font: { size: 11, family: "'Inter', sans-serif" }
                            }
                        }
                    },
                    cutout: '60%',
                    animation: { duration: 1500 }
                }
            });
        }
    }

    // ===== MODAL (ADD) =====
    const openModal = document.getElementById('openAddModal');
    const addModal = document.getElementById('addModal');
    const closeModal = document.getElementById('closeModal');
    const modalMsg = document.getElementById('modalMsg');

    openModal.addEventListener('click', function() {
        addModal.classList.add('active');
        document.querySelector('#addInvestmentForm input[name="name"]').focus();
    });

    closeModal.addEventListener('click', function() {
        addModal.classList.remove('active');
        modalMsg.innerHTML = '';
    });

    addModal.addEventListener('click', function(e) {
        if (e.target === this) {
            addModal.classList.remove('active');
            modalMsg.innerHTML = '';
        }
    });

    // ===== MODAL (UPDATE) =====
    const updateModal = document.getElementById('updateModal');
    const closeUpdateModal = document.getElementById('closeUpdateModal');
    const updateIdInput = document.getElementById('updateId');
    const updateCurrentValueInput = document.getElementById('updateCurrentValue');
    const updateModalMsg = document.getElementById('updateModalMsg');

    document.querySelectorAll('.update-btn, .update-value').forEach(function(el) {
        el.addEventListener('click', function() {
            const row = this.closest('tr');
            const id = row.dataset.id;
            const currentValueText = row.querySelector('.update-value')?.textContent?.replace('₹', '').replace(/,/g, '').trim() || '0';
            updateIdInput.value = id;
            updateCurrentValueInput.value = parseFloat(currentValueText) || 0;
            updateModal.classList.add('active');
            updateCurrentValueInput.focus();
        });
    });

    closeUpdateModal.addEventListener('click', function() {
        updateModal.classList.remove('active');
        updateModalMsg.innerHTML = '';
    });

    updateModal.addEventListener('click', function(e) {
        if (e.target === this) {
            updateModal.classList.remove('active');
            updateModalMsg.innerHTML = '';
        }
    });

    // ===== UPDATE VALUE SUBMIT =====
    document.getElementById('updateValueForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = updateIdInput.value;
        const value = parseFloat(updateCurrentValueInput.value);

        if (isNaN(value) || value < 0) {
            updateModalMsg.innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Please enter a valid amount.</div>';
            return;
        }

        const formData = new FormData();
        formData.append('action', 'update_value');
        formData.append('id', id);
        formData.append('current_value', value);

        fetch('investments.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    updateModalMsg.innerHTML = '<div class="alert alert-success"><i class="fas fa-check-circle"></i> Value updated successfully!</div>';
                    setTimeout(function() {
                        location.reload();
                    }, 1000);
                } else {
                    updateModalMsg.innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Failed to update value.</div>';
                }
            });
    });

    // ===== DELETE INVESTMENT =====
    document.querySelectorAll('.delete-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (confirm('Delete this investment?')) {
                const id = this.dataset.id;
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);

                fetch('investments.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Delete failed.');
                        }
                    });
            }
        });
    });

    // ===== FORM VALIDATION (ADD) =====
    document.getElementById('addInvestmentForm').addEventListener('submit', function(e) {
        const name = this.querySelector('input[name="name"]').value.trim();
        const invested = this.querySelector('input[name="amount_invested"]').value;

        if (!name) {
            e.preventDefault();
            modalMsg.innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Name is required.</div>';
            return false;
        }
        if (!invested || invested <= 0) {
            e.preventDefault();
            modalMsg.innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Valid invested amount is required.</div>';
            return false;
        }
        return true;
    });

    // ===== AUTO-CLOSE MOBILE MENU =====
    document.querySelectorAll('.nav-links a').forEach(function(link) {
        link.addEventListener('click', function() {
            navLinks.classList.remove('open');
        });
    });

    // ===== AUTO-DISMISS ALERTS =====
    document.querySelectorAll('.alert').forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(function() {
                if (alert.parentElement) {
                    alert.parentElement.innerHTML = '';
                }
            }, 300);
        }, 4000);
    });
});
</script>

</body>
</html>