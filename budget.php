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

// ===== STATS =====
$total_expenses = getTotalExpenses($user_id);

// Get all budgets with spending
$stmt = $pdo->prepare("SELECT b.*, c.name as category_name,
                       COALESCE(SUM(e.amount), 0) as spent
                       FROM budgets b
                       JOIN categories c ON b.category_id = c.id
                       LEFT JOIN expenses e ON e.category_id = b.category_id
                           AND e.user_id = ?
                           AND DATE_FORMAT(e.expense_date, '%Y-%m') = b.month
                       WHERE b.user_id = ?
                       GROUP BY b.id
                       ORDER BY b.month DESC, c.name");
$stmt->execute([$user_id, $user_id]);
$budgets = $stmt->fetchAll();

// Calculate totals
$total_budgeted = array_sum(array_column($budgets, 'monthly_limit'));
$total_spent = array_sum(array_column($budgets, 'spent'));
$total_remaining = $total_budgeted - $total_spent;
$avg_utilization = $total_budgeted > 0 ? ($total_spent / $total_budgeted) * 100 : 0;

// Categories for dropdown
$categories = getCategories($user_id);

// Current month
$current_month = date('Y-m');
$available_months = [];
for ($i = 0; $i < 6; $i++) {
    $available_months[] = date('Y-m', strtotime("-$i months"));
}

// Handle add/update budget
$message = '';
$message_type = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_budget'])) {
    $category_id = $_POST['category_id'] ?? 0;
    $monthly_limit = $_POST['monthly_limit'] ?? 0;
    $month = $_POST['month'] ?? date('Y-m');
    
    if ($category_id && $monthly_limit > 0) {
        // Check if budget already exists for this category and month
        $stmt = $pdo->prepare("SELECT id FROM budgets WHERE user_id = ? AND category_id = ? AND month = ?");
        $stmt->execute([$user_id, $category_id, $month]);
        if ($stmt->fetch()) {
            // Update existing
            $stmt = $pdo->prepare("UPDATE budgets SET monthly_limit = ? WHERE user_id = ? AND category_id = ? AND month = ?");
            $stmt->execute([$monthly_limit, $user_id, $category_id, $month]);
            $message = 'Budget updated successfully!';
        } else {
            // Insert new
            $stmt = $pdo->prepare("INSERT INTO budgets (user_id, category_id, monthly_limit, month) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $category_id, $monthly_limit, $month]);
            $message = 'Budget added successfully!';
        }
        $message_type = 'success';
        logActivity($user_id, 'Add/Update Budget', "Budget for category $category_id set to ₹$monthly_limit");
        // Refresh budgets
        header('Location: budget.php');
        exit;
    } else {
        $message = 'Please fill all required fields.';
        $message_type = 'error';
    }
}

// Handle delete budget (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    header('Content-Type: application/json');
    $id = $_POST['id'] ?? 0;
    $stmt = $pdo->prepare("DELETE FROM budgets WHERE id = ? AND user_id = ?");
    if ($stmt->execute([$id, $user_id])) {
        logActivity($user_id, 'Delete Budget', "Deleted budget ID: $id");
        echo json_encode(['success' => true, 'message' => 'Budget deleted.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Delete failed.']);
    }
    exit;
}

// For chart: budget vs spent for each category
$chart_categories = [];
$chart_budget = [];
$chart_spent = [];
$chart_colors = ['#6c5ce7', '#00b894', '#fdcb6e', '#e17055', '#74b9ff', '#a29bfe', '#fd79a8', '#00cec9'];
$i = 0;
foreach ($budgets as $b) {
    if ($b['month'] == $current_month) {
        $chart_categories[] = $b['category_name'];
        $chart_budget[] = $b['monthly_limit'];
        $chart_spent[] = $b['spent'];
        $i++;
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="<?php echo isset($_COOKIE['theme']) ? $_COOKIE['theme'] : 'dark'; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budgets - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* =============================================
           DARK THEME – BUDGET PAGE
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
        .page-header .btn-add-budget {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1.2rem;
            border-radius: 10px;
            border: none;
            background: var(--warning);
            color: #1a2332;
            font-weight: 600;
            font-size: 0.85rem;
            cursor: pointer;
            transition: 0.3s;
        }
        .page-header .btn-add-budget:hover {
            background: #fdcb6ecc;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(253,203,110,0.3);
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
            transition: 0.3s;
        }
        .stat-card:hover {
            border-color: var(--primary);
            transform: translateY(-2px);
        }
        .stat-card .stat-label {
            font-size: 0.7rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }
        .stat-card .stat-value {
            font-size: 1.6rem;
            font-weight: 700;
            margin-top: 4px;
        }
        .stat-card .stat-value.primary { color: var(--primary); }
        .stat-card .stat-value.success { color: var(--success); }
        .stat-card .stat-value.danger { color: var(--danger); }
        .stat-card .stat-value.orange { color: var(--warning); }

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
            height: 220px;
        }

        /* ===== BUDGET LIST ===== */
        .budget-container {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
        }
        .budget-container .budget-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.85rem;
            padding: 0 0.5rem;
        }
        .budget-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem 0.5rem;
            border-bottom: 1px solid var(--card-border);
            transition: 0.3s;
        }
        .budget-item:last-child {
            border-bottom: none;
        }
        .budget-item:hover {
            background: rgba(108,92,231,0.03);
            border-radius: 8px;
        }
        .budget-item .budget-category {
            flex: 0 0 150px;
            font-weight: 500;
        }
        .budget-item .budget-progress {
            flex: 1;
            min-width: 100px;
        }
        .budget-item .budget-progress .progress-track {
            height: 6px;
            background: var(--card-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .budget-item .budget-progress .progress-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.6s ease;
        }
        .budget-item .budget-numbers {
            display: flex;
            gap: 1.5rem;
            font-size: 0.85rem;
            flex: 0 0 auto;
        }
        .budget-item .budget-numbers .spent {
            color: var(--danger);
        }
        .budget-item .budget-numbers .limit {
            color: var(--text-secondary);
        }
        .budget-item .budget-numbers .remaining {
            font-weight: 600;
        }
        .budget-item .budget-numbers .remaining.positive {
            color: var(--success);
        }
        .budget-item .budget-numbers .remaining.negative {
            color: var(--danger);
        }
        .budget-item .budget-actions {
            display: flex;
            gap: 0.3rem;
        }
        .budget-item .budget-actions button {
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            transition: 0.3s;
        }
        .budget-item .budget-actions button:hover {
            background: var(--card-border);
            color: var(--text);
        }
        .budget-item .budget-actions .delete-btn:hover {
            color: var(--danger);
        }
        .budget-item .status-badge {
            font-size: 0.65rem;
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .budget-item .status-badge.on-track {
            background: rgba(0,184,148,0.15);
            color: var(--success);
        }
        .budget-item .status-badge.near-limit {
            background: rgba(253,203,110,0.2);
            color: var(--warning);
        }
        .budget-item .status-badge.exceeded {
            background: rgba(225,112,85,0.15);
            color: var(--danger);
        }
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
           MODAL – ADD/EDIT BUDGET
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
            max-width: 480px;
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
        .modal-content input,
        .modal-content select {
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
        .modal-content select:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(108,92,231,0.2);
        }
        .modal-content .btn-add {
            width: 100%;
            padding: 0.8rem;
            border: none;
            border-radius: 10px;
            background: var(--warning);
            color: #1a2332;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 0.5rem;
        }
        .modal-content .btn-add:hover {
            background: #fdcb6ecc;
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(253,203,110,0.3);
        }
        .modal-content .btn-add i {
            margin-right: 8px;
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
            .page-header .btn-add-budget { width: 100%; justify-content: center; }
            .stats-overview { grid-template-columns: 1fr 1fr; }
            .budget-item { flex-wrap: wrap; gap: 0.5rem; }
            .budget-item .budget-category { flex: 0 0 100%; }
            .budget-item .budget-numbers { flex-wrap: wrap; }
            .modal-content { padding: 1.5rem; }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .stats-overview { grid-template-columns: 1fr; }
            .budget-item .budget-numbers { flex-direction: column; gap: 0.3rem; }
            .table-container th, .table-container td { padding: 0.4rem 0.6rem; font-size: 0.75rem; }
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
        <li><a href="budget.php" class="active">Budget</a></li>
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
    <a href="budget.php" class="tab active">Budgets</a>
    <a href="Goals.php" class="tab">Goals</a>
    <a href="investments.php" class="tab">Investments</a>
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
        <a href=" UpgradetoPro.php" class="nav-item"><i class="fas fa-crown" style="color:var(--warning);"></i> Upgrade to Pro</a>
        <a href="logout.php" class="nav-item" style="color:var(--danger);"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>

    <!-- ===== MAIN CONTENT ===== -->
    <div class="main-content">

        <!-- ===== PAGE HEADER ===== -->
        <div class="page-header">
            <h2><i class="fas fa-chart-line" style="color:var(--warning);"></i> Budget Planner</h2>
            <button class="btn-add-budget" id="openAddModal">
                <i class="fas fa-plus"></i> Set Budget
            </button>
        </div>

        <!-- ===== ALERT MESSAGES ===== -->
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        <div id="alertContainer"></div>

        <!-- ===== STATS OVERVIEW ===== -->
        <div class="stats-overview">
            <div class="stat-card">
                <div class="stat-label">Total Budgeted</div>
                <div class="stat-value primary">₹<?php echo number_format($total_budgeted, 2); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Spent</div>
                <div class="stat-value danger">₹<?php echo number_format($total_spent, 2); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Remaining</div>
                <div class="stat-value success">₹<?php echo number_format($total_remaining, 2); ?></div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Utilization</div>
                <div class="stat-value orange"><?php echo number_format($avg_utilization, 1); ?>%</div>
            </div>
        </div>

        <!-- ===== CHART (Budget vs Spending) ===== -->
        <?php if (!empty($chart_categories)): ?>
        <div class="chart-section">
            <h3><i class="fas fa-chart-bar" style="color:var(--warning);"></i> Budget vs Spending (This Month)</h3>
            <div class="chart-wrapper">
                <canvas id="budgetChart"></canvas>
            </div>
        </div>
        <?php endif; ?>

        <!-- ===== BUDGET LIST ===== -->
        <div class="budget-container">
            <div class="budget-header">
                <span>Category</span>
                <span>Progress</span>
                <span>Amount</span>
                <span>Status</span>
                <span>Actions</span>
            </div>
            <?php if (!empty($budgets)): ?>
                <?php foreach ($budgets as $b): 
                    $remaining = $b['monthly_limit'] - $b['spent'];
                    $percentage = $b['monthly_limit'] > 0 ? ($b['spent'] / $b['monthly_limit']) * 100 : 0;
                    $status_class = $percentage > 100 ? 'exceeded' : ($percentage > 80 ? 'near-limit' : 'on-track');
                    $status_label = $percentage > 100 ? 'Exceeded' : ($percentage > 80 ? 'Near Limit' : 'On Track');
                    $fill_color = $percentage > 100 ? 'var(--danger)' : ($percentage > 80 ? 'var(--warning)' : 'var(--success)');
                ?>
                    <div class="budget-item" data-id="<?php echo $b['id']; ?>">
                        <div class="budget-category">
                            <?php echo htmlspecialchars($b['category_name']); ?>
                            <div style="font-size:0.7rem;color:var(--text-secondary);"><?php echo date('M Y', strtotime($b['month'] . '-01')); ?></div>
                        </div>
                        <div class="budget-progress">
                            <div class="progress-track">
                                <div class="progress-fill" style="width: <?php echo min($percentage, 100); ?>%; background: <?php echo $fill_color; ?>;"></div>
                            </div>
                            <div style="font-size:0.7rem;color:var(--text-secondary);margin-top:2px;"><?php echo number_format($percentage, 1); ?>%</div>
                        </div>
                        <div class="budget-numbers">
                            <span class="spent">₹<?php echo number_format($b['spent'], 2); ?></span>
                            <span class="limit">/ ₹<?php echo number_format($b['monthly_limit'], 2); ?></span>
                            <span class="remaining <?php echo $remaining >= 0 ? 'positive' : 'negative'; ?>">₹<?php echo number_format($remaining, 2); ?></span>
                        </div>
                        <div>
                            <span class="status-badge <?php echo $status_class; ?>"><?php echo $status_label; ?></span>
                        </div>
                        <div class="budget-actions">
                            <button class="edit-btn" data-id="<?php echo $b['id']; ?>" title="Edit"><i class="fas fa-edit"></i></button>
                            <button class="delete-btn" data-id="<?php echo $b['id']; ?>" title="Delete"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-chart-line"></i>
                    <p>No budgets set yet. Click "Set Budget" to start planning.</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- =============================================
     ADD/EDIT BUDGET MODAL
     ============================================= -->
<div class="modal-overlay" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--warning);"></i> <span id="modalTitle">Set Budget</span></h3>
            <button class="modal-close" id="closeModal">&times;</button>
        </div>
        <form id="addBudgetForm">
            <input type="hidden" id="editId" value="0">
            <div class="form-group">
                <label>Category</label>
                <select id="budgetCategory" required>
                    <option value="">Select category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Monthly Limit (₹)</label>
                <input type="number" id="budgetLimit" placeholder="e.g. 10000" step="0.01" min="0" required>
            </div>
            <div class="form-group">
                <label>Month</label>
                <select id="budgetMonth">
                    <?php foreach ($available_months as $month): ?>
                        <option value="<?php echo $month; ?>" <?php echo $month === $current_month ? 'selected' : ''; ?>>
                            <?php echo date('F Y', strtotime($month . '-01')); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn-add"><i class="fas fa-save"></i> <span id="submitBtnText">Set Budget</span></button>
        </form>
        <div id="modalMsg" style="margin-top:0.8rem;"></div>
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

    // ===== BUDGET CHART =====
    const budgetCtx = document.getElementById('budgetChart');
    if (budgetCtx) {
        const categories = <?php echo json_encode($chart_categories); ?>;
        const budgets = <?php echo json_encode($chart_budget); ?>;
        const spent = <?php echo json_encode($chart_spent); ?>;
        const colors = <?php echo json_encode(array_slice($chart_colors, 0, count($chart_categories))); ?>;
        if (categories.length > 0) {
            new Chart(budgetCtx.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: categories,
                    datasets: [
                        {
                            label: 'Budget',
                            data: budgets,
                            backgroundColor: colors.map(c => c + '80'),
                            borderColor: colors,
                            borderWidth: 1,
                            borderRadius: 4,
                            hoverBackgroundColor: colors.map(c => c + 'CC')
                        },
                        {
                            label: 'Spent',
                            data: spent,
                            backgroundColor: 'rgba(225, 112, 85, 0.6)',
                            borderColor: '#e17055',
                            borderWidth: 1,
                            borderRadius: 4,
                            hoverBackgroundColor: 'rgba(225, 112, 85, 0.8)'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                color: 'var(--text-secondary)',
                                font: { family: "'Inter', sans-serif" },
                                usePointStyle: true,
                                pointStyle: 'circle'
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(255,255,255,0.05)', drawBorder: false },
                            ticks: { color: 'var(--text-secondary)', font: { family: "'Inter', sans-serif" } }
                        },
                        x: {
                            grid: { display: false },
                            ticks: { color: 'var(--text-secondary)', font: { family: "'Inter', sans-serif" } }
                        }
                    },
                    animation: { duration: 1500 }
                }
            });
        }
    }

    // ===== OPEN MODAL =====
    document.getElementById('openAddModal').addEventListener('click', function() {
        document.getElementById('addModal').classList.add('active');
        document.getElementById('modalTitle').textContent = 'Set Budget';
        document.getElementById('submitBtnText').textContent = 'Set Budget';
        document.getElementById('editId').value = '0';
        document.getElementById('budgetCategory').value = '';
        document.getElementById('budgetLimit').value = '';
        document.getElementById('budgetMonth').value = '<?php echo $current_month; ?>';
        document.getElementById('modalMsg').innerHTML = '';
        document.getElementById('budgetCategory').focus();
    });

    // ===== CLOSE MODAL =====
    document.getElementById('closeModal').addEventListener('click', function() {
        document.getElementById('addModal').classList.remove('active');
        document.getElementById('modalMsg').innerHTML = '';
        document.getElementById('addBudgetForm').reset();
    });

    // ===== CLOSE ON OUTSIDE CLICK =====
    document.getElementById('addModal').addEventListener('click', function(e) {
        if (e.target === this) {
            this.classList.remove('active');
            document.getElementById('modalMsg').innerHTML = '';
            document.getElementById('addBudgetForm').reset();
        }
    });

    // ===== EDIT BUDGET =====
    document.querySelectorAll('.edit-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            // Find the parent budget-item and extract data
            const item = this.closest('.budget-item');
            const category = item.querySelector('.budget-category').textContent.trim();
            const limitText = item.querySelector('.budget-numbers .limit').textContent.replace('/', '').trim();
            const limit = parseFloat(limitText.replace('₹', '').replace(/,/g, ''));
            const monthText = item.querySelector('.budget-category div').textContent.trim();
            // Convert "Aug 2026" to "2026-08"
            const monthMap = {
                'Jan': '01', 'Feb': '02', 'Mar': '03', 'Apr': '04', 'May': '05', 'Jun': '06',
                'Jul': '07', 'Aug': '08', 'Sep': '09', 'Oct': '10', 'Nov': '11', 'Dec': '12'
            };
            const parts = monthText.split(' ');
            const month = parts[1] + '-' + monthMap[parts[0]];
            
            // Set modal fields
            document.getElementById('editId').value = id;
            document.getElementById('modalTitle').textContent = 'Edit Budget';
            document.getElementById('submitBtnText').textContent = 'Update Budget';
            // Find the category option
            const catSelect = document.getElementById('budgetCategory');
            for (let opt of catSelect.options) {
                if (opt.text.trim() === category) {
                    opt.selected = true;
                    break;
                }
            }
            document.getElementById('budgetLimit').value = limit;
            document.getElementById('budgetMonth').value = month;
            document.getElementById('modalMsg').innerHTML = '';
            document.getElementById('addModal').classList.add('active');
        });
    });

    // ===== SUBMIT FORM =====
    document.getElementById('addBudgetForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const id = document.getElementById('editId').value;
        const category_id = document.getElementById('budgetCategory').value;
        const limit = document.getElementById('budgetLimit').value;
        const month = document.getElementById('budgetMonth').value;

        if (!category_id || !limit || limit <= 0) {
            document.getElementById('modalMsg').innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Please fill all required fields correctly.</div>';
            return;
        }

        const formData = new FormData();
        formData.append('add_budget', '1');
        formData.append('category_id', category_id);
        formData.append('monthly_limit', limit);
        formData.append('month', month);

        fetch('budget.php', { method: 'POST', body: formData })
            .then(res => res.text())
            .then(function() {
                location.reload();
            })
            .catch(function() {
                document.getElementById('modalMsg').innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Error saving budget.</div>';
            });
    });

    // ===== DELETE BUDGET =====
    document.querySelectorAll('.delete-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (confirm('Delete this budget?')) {
                const id = this.dataset.id;
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);

                fetch('budget.php', { method: 'POST', body: formData })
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

    // ===== AUTO-CLOSE MOBILE MENU =====
    document.querySelectorAll('.nav-links a').forEach(function(link) {
        link.addEventListener('click', function() {
            navLinks.classList.remove('open');
        });
    });
});
</script>

</body>
</html>