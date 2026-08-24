<?php
require_once 'config.php';
require_once 'auth.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$filters = [];
if (isset($_GET['category']) && $_GET['category']) $filters['category'] = $_GET['category'];
if (isset($_GET['from']) && $_GET['from']) $filters['from'] = $_GET['from'];
if (isset($_GET['to']) && $_GET['to']) $filters['to'] = $_GET['to'];
if (isset($_GET['search']) && $_GET['search']) $filters['search'] = $_GET['search'];

$expenses = getUserExpenses($user_id, $filters);

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="expenses.csv"');
$output = fopen('php://output', 'w');
fputcsv($output, ['Date', 'Category', 'Description', 'Amount']);
foreach ($expenses as $row) {
    fputcsv($output, [
        $row['expense_date'],
        $row['category_name'],
        $row['description'],
        $row['amount']
    ]);
}
fclose($output);
exit;