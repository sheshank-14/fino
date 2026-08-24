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

// Add Goal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_goal'])) {
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $target_amount = $_POST['target_amount'] ?? 0;
    $current_amount = $_POST['current_amount'] ?? 0;
    $target_date = $_POST['target_date'] ?? date('Y-m-d');
    $category = $_POST['category'] ?? 'other';
    $priority = $_POST['priority'] ?? 'medium';

    if (empty($name) || $target_amount <= 0) {
        $error = 'Please fill all required fields.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO goals (user_id, name, description, target_amount, current_amount, target_date, category, priority) 
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$user_id, $name, $description, $target_amount, $current_amount, $target_date, $category, $priority])) {
            logActivity($user_id, 'Add Goal', "Added goal: $name (₹$target_amount)");
            $success = 'Goal created successfully!';
        } else {
            $error = 'Failed to create goal.';
        }
    }
}

// Update Goal Progress (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $action = $_POST['action'];
    $id = $_POST['id'] ?? 0;

    if ($action === 'update_progress') {
        $current_amount = $_POST['current_amount'] ?? 0;
        $is_completed = $_POST['is_completed'] ?? 0;
        
        $stmt = $pdo->prepare("UPDATE goals SET current_amount = ?, is_completed = ? WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$current_amount, $is_completed, $id, $user_id])) {
            // If completed, log it
            if ($is_completed) {
                logActivity($user_id, 'Complete Goal', "Completed goal ID: $id");
            }
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false]);
        }
        exit;
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM goals WHERE id = ? AND user_id = ?");
        if ($stmt->execute([$id, $user_id])) {
            logActivity($user_id, 'Delete Goal', "Deleted goal ID: $id");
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

// Get all goals
$stmt = $pdo->prepare("SELECT * FROM goals WHERE user_id = ? ORDER BY is_completed ASC, priority DESC, target_date ASC");
$stmt->execute([$user_id]);
$goals = $stmt->fetchAll();

// Calculate stats
$total_goals = count($goals);
$completed_goals = 0;
$total_target = 0;
$total_saved = 0;
$on_track = 0;
$behind = 0;

foreach ($goals as $g) {
    $total_target += $g['target_amount'];
    $total_saved += $g['current_amount'];
    if ($g['is_completed']) $completed_goals++;
    
    if (!$g['is_completed']) {
        $progress = $g['target_amount'] > 0 ? ($g['current_amount'] / $g['target_amount']) * 100 : 0;
        $days_left = max(0, (strtotime($g['target_date']) - time()) / 86400);
        $needed_per_day = $days_left > 0 ? ($g['target_amount'] - $g['current_amount']) / $days_left : 0;
        
        if ($progress >= 100) $on_track++;
        elseif ($days_left > 0 && $needed_per_day <= $g['current_amount'] / max(1, (strtotime('now') - strtotime($g['created_at'])) / 86400)) {
            $on_track++;
        } else {
            $behind++;
        }
    }
}

$completion_rate = $total_goals > 0 ? ($completed_goals / $total_goals) * 100 : 0;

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
    <title>Goals - Fino Crete</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Poppins:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* =============================================
           DARK THEME – GOALS PAGE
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

        /* ===== GOAL LIST ===== */
        .goal-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
            gap: 1.5rem;
        }
        .goal-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 1.5rem;
            transition: 0.3s;
            position: relative;
        }
        .goal-card:hover {
            border-color: var(--primary);
            transform: translateY(-4px);
        }
        .goal-card .goal-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 0.5rem;
        }
        .goal-card .goal-name {
            font-weight: 600;
            font-size: 1.1rem;
        }
        .goal-card .goal-priority {
            font-size: 0.6rem;
            padding: 0.15rem 0.6rem;
            border-radius: 10px;
            font-weight: 600;
            text-transform: uppercase;
        }
        .goal-card .goal-priority.high {
            background: rgba(225,112,85,0.15);
            color: var(--danger);
        }
        .goal-card .goal-priority.medium {
            background: rgba(253,203,110,0.15);
            color: var(--warning);
        }
        .goal-card .goal-priority.low {
            background: rgba(0,184,148,0.15);
            color: var(--success);
        }
        .goal-card .goal-description {
            color: var(--text-secondary);
            font-size: 0.85rem;
            margin-bottom: 1rem;
        }
        .goal-card .goal-progress {
            margin: 1rem 0;
        }
        .goal-card .goal-progress .progress-track {
            height: 8px;
            background: var(--card-border);
            border-radius: 10px;
            overflow: hidden;
        }
        .goal-card .goal-progress .progress-fill {
            height: 100%;
            border-radius: 10px;
            transition: width 0.8s ease;
        }
        .goal-card .goal-progress .progress-info {
            display: flex;
            justify-content: space-between;
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin-top: 4px;
        }
        .goal-card .goal-details {
            display: flex;
            gap: 1.5rem;
            font-size: 0.8rem;
            color: var(--text-secondary);
            margin: 0.5rem 0;
            flex-wrap: wrap;
        }
        .goal-card .goal-details span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .goal-card .goal-details .amount {
            font-weight: 600;
        }
        .goal-card .goal-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            flex-wrap: wrap;
        }
        .goal-card .goal-actions button,
        .goal-card .goal-actions .progress-input {
            padding: 0.4rem 0.8rem;
            border-radius: 8px;
            border: 1px solid var(--card-border);
            background: transparent;
            color: var(--text);
            font-size: 0.8rem;
            transition: 0.3s;
        }
        .goal-card .goal-actions .progress-input {
            flex: 1;
            min-width: 100px;
            background: var(--bg);
        }
        .goal-card .goal-actions button:hover {
            background: var(--card-border);
        }
        .goal-card .goal-actions .btn-update {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }
        .goal-card .goal-actions .btn-update:hover {
            background: var(--primary-light);
        }
        .goal-card .goal-actions .btn-complete {
            background: var(--success);
            color: #fff;
            border-color: var(--success);
        }
        .goal-card .goal-actions .btn-complete:hover {
            background: #00a884;
        }
        .goal-card .goal-actions .btn-delete {
            color: var(--danger);
            border-color: transparent;
        }
        .goal-card .goal-actions .btn-delete:hover {
            background: rgba(225,112,85,0.1);
        }
        .goal-card .completed-badge {
            position: absolute;
            top: 0.8rem;
            right: 0.8rem;
            background: var(--success);
            color: #fff;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            font-size: 0.65rem;
            font-weight: 600;
        }
        .goal-card .completed-overlay {
            opacity: 0.6;
        }

        .empty-state {
            text-align: center;
            padding: 3rem 0;
            color: var(--text-secondary);
            grid-column: 1 / -1;
        }
        .empty-state i {
            font-size: 3rem;
            color: var(--card-border);
            display: block;
            margin-bottom: 0.5rem;
        }

        /* =============================================
           MODAL – ADD GOAL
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
            .goal-grid { grid-template-columns: 1fr; }
            .modal-content .form-row { grid-template-columns: 1fr; }
        }
        @media (max-width: 480px) {
            .top-nav { padding: 0 1rem; }
            .stats-overview { grid-template-columns: 1fr; }
            .goal-card { padding: 1.2rem; }
            .goal-card .goal-actions { flex-direction: column; }
            .goal-card .goal-actions .progress-input { min-width: unset; }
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
    <a href="goals.php" class="tab active">Goals</a>
    <a href="#" class="tab">Investments</a>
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
            <h2><i class="fas fa-bullseye" style="color:var(--success);"></i> Goals</h2>
            <button class="btn-add" id="openAddModal">
                <i class="fas fa-plus"></i> Add Goal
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
                <div class="stat-number primary"><?php echo $total_goals; ?></div>
                <div class="stat-label">Total Goals</div>
            </div>
            <div class="stat-card">
                <div class="stat-number success"><?php echo $completed_goals; ?></div>
                <div class="stat-label">Completed</div>
            </div>
            <div class="stat-card">
                <div class="stat-number orange"><?php echo $on_track; ?></div>
                <div class="stat-label">On Track</div>
            </div>
            <div class="stat-card">
                <div class="stat-number danger"><?php echo $behind; ?></div>
                <div class="stat-label">Behind</div>
            </div>
        </div>

        <!-- ===== GOAL LIST ===== -->
        <div class="goal-grid">
            <?php if (!empty($goals)): ?>
                <?php foreach ($goals as $goal):
                    $progress = $goal['target_amount'] > 0 ? ($goal['current_amount'] / $goal['target_amount']) * 100 : 0;
                    $progress = min($progress, 100);
                    $is_completed = $goal['is_completed'] || $progress >= 100;
                    $status_color = $is_completed ? 'var(--success)' : ($progress > 80 ? 'var(--warning)' : 'var(--primary)');
                ?>
                    <div class="goal-card <?php echo $is_completed ? 'completed-overlay' : ''; ?>" data-id="<?php echo $goal['id']; ?>">
                        <?php if ($is_completed): ?>
                            <span class="completed-badge"><i class="fas fa-check"></i> Completed</span>
                        <?php endif; ?>

                        <div class="goal-header">
                            <span class="goal-name"><?php echo htmlspecialchars($goal['name']); ?></span>
                            <span class="goal-priority <?php echo $goal['priority']; ?>">
                                <?php echo ucfirst($goal['priority']); ?>
                            </span>
                        </div>

                        <?php if ($goal['description']): ?>
                            <div class="goal-description"><?php echo htmlspecialchars($goal['description']); ?></div>
                        <?php endif; ?>

                        <div class="goal-details">
                            <span><i class="fas fa-tag"></i> <?php echo ucfirst($goal['category']); ?></span>
                            <span><i class="fas fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($goal['target_date'])); ?></span>
                            <span class="amount">₹<?php echo number_format($goal['current_amount'], 2); ?> / ₹<?php echo number_format($goal['target_amount'], 2); ?></span>
                        </div>

                        <div class="goal-progress">
                            <div class="progress-track">
                                <div class="progress-fill" style="width: <?php echo $progress; ?>%; background: <?php echo $status_color; ?>;"></div>
                            </div>
                            <div class="progress-info">
                                <span><?php echo number_format($progress, 1); ?>%</span>
                                <span><?php echo $is_completed ? '✅ Goal achieved!' : '₹' . number_format($goal['target_amount'] - $goal['current_amount'], 2) . ' remaining'; ?></span>
                            </div>
                        </div>

                        <div class="goal-actions">
                            <input type="number" class="progress-input" placeholder="Update amount" step="0.01" min="0" value="<?php echo $goal['current_amount']; ?>">
                            <button class="btn-update" data-id="<?php echo $goal['id']; ?>"><i class="fas fa-sync"></i> Update</button>
                            <?php if (!$is_completed): ?>
                                <button class="btn-complete" data-id="<?php echo $goal['id']; ?>"><i class="fas fa-check"></i> Complete</button>
                            <?php endif; ?>
                            <button class="btn-delete" data-id="<?php echo $goal['id']; ?>"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-bullseye"></i>
                    <p>No goals yet. Set your financial goals and start tracking!</p>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<!-- =============================================
     ADD GOAL MODAL
     ============================================= -->
<div class="modal-overlay" id="addModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3><i class="fas fa-plus-circle" style="color:var(--success);"></i> Add Goal</h3>
            <button class="modal-close" id="closeModal">&times;</button>
        </div>
        <form id="addGoalForm" method="POST">
            <div class="form-group">
                <label>Goal Name <span class="required">*</span></label>
                <input type="text" name="name" placeholder="e.g. Save for Vacation, Pay off Debt" required>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="2" placeholder="Describe your goal"></textarea>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Target Amount (₹) <span class="required">*</span></label>
                    <input type="number" name="target_amount" placeholder="0.00" step="0.01" min="0" required>
                </div>
                <div class="form-group">
                    <label>Current Amount</label>
                    <input type="number" name="current_amount" placeholder="0.00" step="0.01" min="0" value="0">
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Target Date <span class="required">*</span></label>
                    <input type="date" name="target_date" value="<?php echo date('Y-m-d', strtotime('+3 months')); ?>" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category">
                        <option value="savings">Savings</option>
                        <option value="debt">Debt</option>
                        <option value="investment">Investment</option>
                        <option value="travel">Travel</option>
                        <option value="education">Education</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>
            <div class="form-group">
                <label>Priority</label>
                <select name="priority">
                    <option value="low">Low</option>
                    <option value="medium" selected>Medium</option>
                    <option value="high">High</option>
                </select>
            </div>
            <button type="submit" name="add_goal" class="btn-add">
                <i class="fas fa-save"></i> Create Goal
            </button>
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

    // ===== MODAL =====
    const openModal = document.getElementById('openAddModal');
    const modal = document.getElementById('addModal');
    const closeModal = document.getElementById('closeModal');
    const modalMsg = document.getElementById('modalMsg');

    openModal.addEventListener('click', function() {
        modal.classList.add('active');
        document.querySelector('#addGoalForm input[name="name"]').focus();
    });

    closeModal.addEventListener('click', function() {
        modal.classList.remove('active');
        modalMsg.innerHTML = '';
    });

    modal.addEventListener('click', function(e) {
        if (e.target === this) {
            modal.classList.remove('active');
            modalMsg.innerHTML = '';
        }
    });

    // ===== UPDATE PROGRESS =====
    document.querySelectorAll('.btn-update').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const card = this.closest('.goal-card');
            const id = this.dataset.id;
            const input = card.querySelector('.progress-input');
            const amount = parseFloat(input.value);

            if (isNaN(amount) || amount < 0) {
                alert('Please enter a valid amount.');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'update_progress');
            formData.append('id', id);
            formData.append('current_amount', amount);
            formData.append('is_completed', 0);

            fetch('goals.php', { method: 'POST', body: formData })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert('Failed to update progress.');
                    }
                });
        });
    });

    // ===== COMPLETE GOAL =====
    document.querySelectorAll('.btn-complete').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (confirm('Mark this goal as completed?')) {
                const id = this.dataset.id;
                const card = this.closest('.goal-card');
                const input = card.querySelector('.progress-input');
                const amount = parseFloat(input.value) || 0;

                const formData = new FormData();
                formData.append('action', 'update_progress');
                formData.append('id', id);
                formData.append('current_amount', amount);
                formData.append('is_completed', 1);

                fetch('goals.php', { method: 'POST', body: formData })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            location.reload();
                        } else {
                            alert('Failed to complete goal.');
                        }
                    });
            }
        });
    });

    // ===== DELETE GOAL =====
    document.querySelectorAll('.btn-delete').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (confirm('Delete this goal?')) {
                const id = this.dataset.id;
                const formData = new FormData();
                formData.append('action', 'delete');
                formData.append('id', id);

                fetch('goals.php', { method: 'POST', body: formData })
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

    // ===== FORM VALIDATION =====
    document.getElementById('addGoalForm').addEventListener('submit', function(e) {
        const name = this.querySelector('input[name="name"]').value.trim();
        const target = this.querySelector('input[name="target_amount"]').value;
        const date = this.querySelector('input[name="target_date"]').value;

        if (!name) {
            e.preventDefault();
            modalMsg.innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Goal name is required.</div>';
            return false;
        }
        if (!target || target <= 0) {
            e.preventDefault();
            modalMsg.innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Valid target amount is required.</div>';
            return false;
        }
        if (!date) {
            e.preventDefault();
            modalMsg.innerHTML = '<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> Target date is required.</div>';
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