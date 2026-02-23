<?php
require_once __DIR__.'/../_inc.php';
require_admin((int)$company['id']);
$pdo = db();

$product_id = (int)($_GET['product_id'] ?? 0);
$date = trim($_GET['date'] ?? '');

header('Content-Type: application/json; charset=utf-8');

if($product_id<=0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/',$date)){
  echo json_encode(['ok'=>false,'slots'=>[]], JSON_UNESCAPED_UNICODE);
  exit;
}

// 상품 소속 검증
$stp = $pdo->prepare("SELECT company_id FROM products WHERE id=? LIMIT 1");
$stp->execute([$product_id]);
$prod = $stp->fetch();
if(!$prod || (int)$prod['company_id'] !== (int)$company['id']){
  echo json_encode(['ok'=>false,'slots'=>[]], JSON_UNESCAPED_UNICODE);
  exit;
}

$st = $pdo->prepare("
  SELECT s.*,
    (SELECT COUNT(*) FROM reservations r WHERE r.slot_id=s.id AND r.status='reserved') AS reserved_cnt
  FROM slots s
  WHERE s.product_id=? AND s.slot_date=? AND s.is_open=1
  ORDER BY s.slot_time ASC
");
$st->execute([$product_id,$date]);
$rows = $st->fetchAll();

$slots = [];
foreach($rows as $r){
  $cap = (int)$r['capacity'];
  $reserved = (int)$r['reserved_cnt'];
  $time = substr((string)$r['slot_time'],0,5);
  $full = ($reserved >= $cap);
  $slots[] = [
    'id' => (int)$r['id'],
    'time' => $time,
    'capacity' => $cap,
    'reserved' => $reserved,
    'full' => $full,
    'label' => $time.'  '.$reserved.'/'.$cap
  ];
}

echo json_encode(['ok'=>true,'slots'=>$slots], JSON_UNESCAPED_UNICODE);
