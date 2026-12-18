<?php
require 'db.php';
$_SESSION = [];
session_destroy();
session_start();
flash('Logged out.', 'info');
redirect('index.php');
