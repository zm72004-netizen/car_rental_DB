<?php
// Database connection + shared helpers. Every page includes this file first.
session_start();

$DB_HOST = 'localhost';
$DB_NAME = 'car_rental';
$DB_USER = 'root';   // XAMPP default
$DB_PASS = '';       // XAMPP default (empty)

define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'admin123');

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die('Database connection failed. Start MySQL in XAMPP and import database.sql. (' . htmlspecialchars($e->getMessage()) . ')');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function is_admin() { return !empty($_SESSION['admin']); }
function customer_id() { return $_SESSION['customer_id'] ?? null; }
function logged_in() { return is_admin() || customer_id(); }
function flash($msg, $type = 'success') { $_SESSION['flash'] = [$msg, $type]; }
function redirect($url) { header("Location: $url"); exit; }
function require_admin() { if (!is_admin()) { flash('Admin access only.', 'danger'); redirect('login.php?admin=1'); } }
function require_customer() { if (!customer_id()) { flash('Please log in first.', 'warning'); redirect('login.php'); } }
function require_login() { if (!logged_in()) { flash('Please log in first.', 'warning'); redirect('login.php'); } }

// Render any array of rows as a Bootstrap table
function render_table($rows, $money = []) {
    if (!$rows) { echo '<div class="alert alert-info">No results.</div>'; return; }
    echo '<div class="table-responsive"><table class="table table-striped table-bordered table-sm bg-white"><thead class="table-dark"><tr>';
    foreach (array_keys($rows[0]) as $h) echo '<th>' . e(str_replace('_', ' ', $h)) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $k => $v) echo '<td>' . (in_array($k, $money) && $v !== null ? number_format((float)$v, 2) : e($v)) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}
