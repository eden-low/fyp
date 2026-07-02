<?php
// auth_guard.php
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }

function require_role(string $role) {
  if (!isset($_SESSION['role']) || $_SESSION['role'] !== $role) {
    header("Location: login.php"); exit();
  }
}
function require_any(array $roles) {
  if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], $roles, true)) {
    header("Location: login.php"); exit();
  }
}
