<?php
require_once __DIR__ . '/db.php';
$flash = $_SESSION['flash'] ?? null; unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Car Rental System</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="index.php">&#128663; Car Rental</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item"><a class="nav-link" href="search.php">Search Cars</a></li>
        <?php if (is_admin()): ?>
          <li class="nav-item"><a class="nav-link" href="cars.php">Cars &amp; Offices</a></li>
          <li class="nav-item"><a class="nav-link" href="reservations.php">Reservations</a></li>
          <li class="nav-item"><a class="nav-link" href="payments.php">Payments</a></li>
          <li class="nav-item"><a class="nav-link" href="reports.php">Reports</a></li>
        <?php elseif (customer_id()): ?>
          <li class="nav-item"><a class="nav-link" href="reservations.php">My Reservations</a></li>
          <li class="nav-item"><a class="nav-link" href="payments.php">Payments</a></li>
          <li class="nav-item"><a class="nav-link" href="profile.php">My Profile</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <?php if (logged_in()): ?>
          <li class="nav-item"><span class="navbar-text me-3"><?= is_admin() ? 'Admin' : e($_SESSION['customer_name']) ?></span></li>
          <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
          <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
          <li class="nav-item"><a class="nav-link" href="login.php?admin=1">Admin</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<div class="container pb-5">
<?php if ($flash): ?><div class="alert alert-<?= e($flash[1]) ?>"><?= e($flash[0]) ?></div><?php endif; ?>
