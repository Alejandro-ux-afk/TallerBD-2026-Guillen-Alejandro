<?php
ini_set('session.gc_probability', '0');
session_start();
$_SESSION = [];
session_destroy();
header('Location: login.php');
exit;
