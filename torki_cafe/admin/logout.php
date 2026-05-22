<?php
if (session_status() === PHP_SESSION_NONE) session_start();
session_destroy();
header('Location: /torki_cafe/admin/login.php');
exit;
