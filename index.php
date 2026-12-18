<?php
require 'db.php';
$stats = [
  'Cars available now' => $pdo->query("SELECT COUNT(*) FROM Car WHERE status='Active'")->fetchColumn(),
  'Offices'            => $pdo->query("SELECT COUNT(*) FROM Office")->fetchColumn(),
  'Customers'          => $pdo->query("SELECT COUNT(*) FROM Customer")->fetchColumn(),
  'Reservations'       => $pdo->query("SELECT COUNT(*) FROM Reservation")->fetchColumn(),
];
require 'header.php';
?>
<div class="p-5 mb-4 bg-white rounded-3 border">
  <h1 class="display-6">Car Rental System</h1>
  <p class="lead">Search cars, reserve from any of our offices, pick up, return and pay &mdash; all in one place.</p>
  <a class="btn btn-primary btn-lg" href="search.php">Search available cars</a>
  <?php if (!logged_in()): ?><a class="btn btn-outline-secondary btn-lg" href="register.php">Create an account</a><?php endif; ?>
</div>
<div class="row g-3">
<?php foreach ($stats as $label => $n): ?>
  <div class="col-6 col-md-3"><div class="card text-center"><div class="card-body"><div class="fs-2"><?= e($n) ?></div><div class="text-muted"><?= e($label) ?></div></div></div></div>
<?php endforeach; ?>
</div>
<?php require 'footer.php'; ?>
