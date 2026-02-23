<?php
require_once __DIR__.'/../_inc.php';
auth_boot();

$pdo = db();
$company_id = (int)($_POST['company_id'] ?? 0);
$user = trim($_POST['username'] ?? '');
$pass = trim($_POST['password'] ?? '');

if($company_id !== (int)$company['id']){ http_response_code(403); exit; }

$st = $pdo->prepare("SELECT * FROM admin_users WHERE company_id=? AND username=? LIMIT 1");
$st->execute([(int)$company['id'], $user]);
$admin = $st->fetch();

if(!$admin || !password_verify($pass, $admin['password_hash'])){
  echo "<script>alert('로그인 정보가 올바르지 않습니다.');history.back();</script>";
  exit;
}

$_SESSION['admin'] = ['id'=>(int)$admin['id'], 'company_id'=>(int)$company['id'], 'username'=>$admin['username']];
redirect('./index.php');
