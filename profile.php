<?php
require 'db.php';
require_customer();
$id = customer_id();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $f = fn($k) => trim($_POST[$k] ?? '');
    if ($f('first_name') === '' || $f('last_name') === '') { flash('Name cannot be empty.', 'danger'); redirect('profile.php'); }
    $pdo->prepare('UPDATE Customer SET first_name=?, last_name=?, phone=?, address=?, country=? WHERE customer_id=?')
        ->execute([$f('first_name'), $f('last_name'), $f('phone'), $f('address'), $f('country'), $id]);
    if (($_POST['password'] ?? '') !== '') {
        if (strlen($_POST['password']) < 6) { flash('Password must be at least 6 characters.', 'danger'); redirect('profile.php'); }
        $pdo->prepare('UPDATE Customer SET password_hash=? WHERE customer_id=?')->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $id]);
    }
    $_SESSION['customer_name'] = $f('first_name') . ' ' . $f('last_name');
    flash('Profile updated.');
    redirect('profile.php');
}
$c = $pdo->prepare('SELECT * FROM Customer WHERE customer_id=?'); $c->execute([$id]); $c = $c->fetch();
require 'header.php';
?>
<h3>My profile</h3>
<form method="post" class="row g-3 bg-white p-3 border rounded">
  <div class="col-md-6"><label class="form-label">First name</label><input class="form-control" name="first_name" value="<?= e($c['first_name']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Last name</label><input class="form-control" name="last_name" value="<?= e($c['last_name']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Email (cannot be changed)</label><input class="form-control" value="<?= e($c['email']) ?>" disabled></div>
  <div class="col-md-6"><label class="form-label">Driver license (cannot be changed)</label><input class="form-control" value="<?= e($c['license_no']) ?>" disabled></div>
  <div class="col-md-4"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($c['phone']) ?>"></div>
  <div class="col-md-5"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= e($c['address']) ?>"></div>
  <div class="col-md-3"><label class="form-label">Country</label><input class="form-control" name="country" value="<?= e($c['country']) ?>"></div>
  <div class="col-md-6"><label class="form-label">New password (leave empty to keep)</label><input type="password" class="form-control" name="password"></div>
  <div class="col-12"><button class="btn btn-primary">Save</button></div>
</form>
<?php require 'footer.php'; ?>
