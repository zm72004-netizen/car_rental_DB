<?php
require 'db.php';
$err = '';
$v = ['first_name'=>'','last_name'=>'','email'=>'','phone'=>'','national_id'=>'','license_no'=>'','address'=>'','country'=>''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($v['first_name']==='' || $v['last_name']==='' || $v['license_no']==='') $err = 'First name, last name and license number are required.';
    elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL)) $err = 'Please enter a valid email.';
    elseif (strlen($pass) < 6) $err = 'Password must be at least 6 characters.';
    else {
        try {
            $st = $pdo->prepare('INSERT INTO Customer (first_name,last_name,email,password_hash,phone,national_id,license_no,address,country,created_at)
                                 VALUES (?,?,?,?,?,?,?,?,?,CURDATE())');
            $st->execute([$v['first_name'],$v['last_name'],$v['email'],password_hash($pass, PASSWORD_DEFAULT),
                          $v['phone'] ?: null, $v['national_id'] ?: null, $v['license_no'], $v['address'], $v['country']]);
            flash('Account created. You can log in now.');
            redirect('login.php');
        } catch (PDOException $ex) {
            $err = $ex->getCode() == 23000 ? 'Email, national ID or license number is already registered.' : 'Database error.';
        }
    }
}
require 'header.php';
?>
<h3>Create an account</h3>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<form method="post" class="row g-3 bg-white p-3 border rounded">
  <div class="col-md-6"><label class="form-label">First name *</label><input class="form-control" name="first_name" value="<?= e($v['first_name']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Last name *</label><input class="form-control" name="last_name" value="<?= e($v['last_name']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Email *</label><input type="email" class="form-control" name="email" value="<?= e($v['email']) ?>" required></div>
  <div class="col-md-6"><label class="form-label">Password * (min 6)</label><input type="password" class="form-control" name="password" required></div>
  <div class="col-md-4"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($v['phone']) ?>"></div>
  <div class="col-md-4"><label class="form-label">National ID</label><input class="form-control" name="national_id" value="<?= e($v['national_id']) ?>"></div>
  <div class="col-md-4"><label class="form-label">Driver license no. *</label><input class="form-control" name="license_no" value="<?= e($v['license_no']) ?>" required></div>
  <div class="col-md-8"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= e($v['address']) ?>"></div>
  <div class="col-md-4"><label class="form-label">Country</label><input class="form-control" name="country" value="<?= e($v['country']) ?>"></div>
  <div class="col-12"><button class="btn btn-primary">Register</button></div>
</form>
<?php require 'footer.php'; ?>
