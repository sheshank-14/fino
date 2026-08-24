<?php
function flash($key, $message = null) {
    if ($message) {
        $_SESSION['flash'][$key] = $message;
    } else {
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        return null;
    }
}

function getCategories($user_id) {
    global $pdo;
    // Change ORDER BY name to ORDER BY id (or created_at, etc.)
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ? OR user_id = 0 ORDER BY id");
    $stmt->execute([$user_id]);
    return $stmt->fetchAll();
}

function getCategoryName($id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT name FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ? $row['name'] : 'Unknown';
}

function getUserExpenses($user_id, $filters = []) {
    global $pdo;
    $sql = "SELECT e.*, c.name as category_name FROM expenses e 
            JOIN categories c ON e.category_id = c.id 
            WHERE e.user_id = ?";
    $params = [$user_id];
    if (!empty($filters['category'])) {
        $sql .= " AND e.category_id = ?";
        $params[] = $filters['category'];
    }
    if (!empty($filters['from'])) {
        $sql .= " AND e.expense_date >= ?";
        $params[] = $filters['from'];
    }
    if (!empty($filters['to'])) {
        $sql .= " AND e.expense_date <= ?";
        $params[] = $filters['to'];
    }
    if (!empty($filters['search'])) {
        $sql .= " AND e.description LIKE ?";
        $params[] = '%' . $filters['search'] . '%';
    }
    $sql .= " ORDER BY e.expense_date DESC, e.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getTotalExpenses($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM expenses WHERE user_id = ?");
    $stmt->execute([$user_id]);
    return $stmt->fetch()['total'] ?? 0;
}

function getMonthExpenses($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT SUM(amount) as total FROM expenses WHERE user_id = ? AND MONTH(expense_date) = MONTH(CURRENT_DATE()) AND YEAR(expense_date) = YEAR(CURRENT_DATE())");
    $stmt->execute([$user_id]);
    return $stmt->fetch()['total'] ?? 0;
}

function getUserByEmail($email) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}
?>