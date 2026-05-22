<?php
// Run this ONCE to reset all employee passwords to "password"
// Access: http://localhost/torki_cafe/setup_passwords.php
// DELETE this file after running!

require_once __DIR__ . '/config/db.php';

$newHash = password_hash('password', PASSWORD_DEFAULT);
$pdo->prepare("UPDATE employees SET password_hash = ?")->execute([$newHash]);

echo "<h2 style='font-family:sans-serif; color:green; padding:2rem;'>✅ All passwords reset to: <code>password</code><br>
      <small>Delete this file now for security.</small><br><br>
      <a href='/torki_cafe/admin/login.php'>Go to Admin Login</a></h2>";
