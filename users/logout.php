<?php
require_once __DIR__ . '/../include/server.php';

unset($_SESSION['user_email']);
session_write_close();
header('Location: ../login.php?logged_out=1');
exit;
