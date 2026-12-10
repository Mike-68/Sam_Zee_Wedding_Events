<?php
// Run once after importing database.sql, then DELETE this file from the server.
require 'config.php';
$username='admin';
$password='ChangeMe_123!';
$hash=password_hash($password,PASSWORD_DEFAULT);
try {
  $q=db()->prepare('INSERT INTO admins(username,password_hash) VALUES(?,?)');
  $q->execute([$username,$hash]);
  echo "Admin created. Username: admin | Password: ChangeMe_123!<br>Log in at admin/login.php and delete setup_admin.php immediately.";
} catch(Throwable $e) { echo "Could not create admin. It may already exist. Delete setup_admin.php after setup."; }
