<?php
require 'db.php';
$admin = isset($_GET['admin']);
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['admin_login'])) {
        if (hash_equals(ADMIN_USER, $_POST['username'] ?? '') && hash_equals(ADMIN_PASS, $_POST['password'] ?? '')) {
            session_regenerate_id(true);
            $_SESSION = ['admin' => true];
            redirect('cars.php');
        }
        $err = 'Wrong admin username or password.'; $admin = true;
    } else {
        $st = $pdo->prepare('SELECT * FROM Customer WHERE email = ?');
        $st->execute([trim($_POST['email'] ?? '')]);
        $c = $st->fetch();
        if ($c && password_verify($_POST['password'] ?? '', $c['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION = ['customer_id' => $c['customer_id'], 'customer_name' => $c['first_name'] . ' ' . $c['last_name']];
            redirect('search.php');
        }
        $err = 'Wrong email or password.';
    }
}
require 'header.php';
?>
<div class="row justify-content-center"><div class="col-md-5">
<h3><?= $admin ? 'Admin login' : 'Customer login' ?></h3>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="bg-white p-3 border rounded">
<?php if ($admin): ?>
  <input type="hidden" name="admin_login" value="1">
  <div class="mb-3"><label class="form-label">Username</label><input class="form-control" name="username" required></div>
<?php else: ?>
  <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email" required></div>
<?php endif; ?>
  <div class="mb-3"><label class="form-label">Password</label><input type="password" class="form-control" name="password" required></div>
  <button class="btn btn-primary">Login</button>
  <a class="btn btn-link" href="<?= $admin ? 'login.php' : 'login.php?admin=1' ?>"><?= $admin ? 'Customer login' : 'Admin login' ?></a>
</form>
</div></div>
<?php require 'footer.php'; ?>
