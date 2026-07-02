<?php
session_start();

// 清除所有 Session
$_SESSION = [];
session_unset();
session_destroy();

// 跳回登录页
header("Location: index.php");
exit();
