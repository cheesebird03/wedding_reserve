<?php
require_once __DIR__.'/../_inc.php';
require_admin((int)$company['id']);

header('Content-Type: application/json; charset=utf-8');

if($_SERVER['REQUEST_METHOD'] !== 'POST'){
  http_response_code(405);
  echo json_encode(['ok'=>false,'error'=>'Method not allowed']);
  exit;
}

if(empty($_FILES['image'])){
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'No image file']);
  exit;
}

$product_id = (int)($_POST['product_id'] ?? 0);
if($product_id <= 0){
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'product_id required']);
  exit;
}

// 상품 소유 검증
$pdo = db();
$st = $pdo->prepare("SELECT id FROM products WHERE id=? AND company_id=? LIMIT 1");
$st->execute([$product_id, (int)$company['id']]);
if(!$st->fetch()){
  http_response_code(403);
  echo json_encode(['ok'=>false,'error'=>'Forbidden']);
  exit;
}

// 업로드 경로: /direct01/uploads/products/{id}/landing/
$company_slug = $company['slug'];
$abs = $_SERVER['DOCUMENT_ROOT'].'/'.$company_slug.'/uploads/products/'.$product_id.'/landing';
$web = '/'.$company_slug.'/uploads/products/'.$product_id.'/landing';

// 업로드 실행 (upload.php의 upload_image 사용)
[$url, $err] = upload_image($_FILES['image'], $abs, $web);
if($err){
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>$err]);
  exit;
}

echo json_encode(['ok'=>true,'url'=>$url]);
