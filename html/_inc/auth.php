<?php
function auth_boot(){
  $cfg = require __DIR__ . '/config.php';
  if (session_status() === PHP_SESSION_NONE){
    session_name($cfg['app']['session_name']);
    session_set_cookie_params([
      'lifetime' => 0,
      'path' => '/',
      'httponly' => true,
      'samesite' => 'Lax',
      'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    ]);
    session_start();
  }
}
function require_admin($company_id){
  auth_boot();
  if (empty($_SESSION['admin']) || (int)$_SESSION['admin']['company_id'] !== (int)$company_id){
    header("Location: ./login.php");
    exit;
  }
}
