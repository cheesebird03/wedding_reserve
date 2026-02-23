<?php
require_once __DIR__.'/_inc.php';

$pdo = db();
$mode = $_POST['mode'] ?? '';
if($mode !== 'create'){ http_response_code(400); echo "bad request"; exit; }

$company_id = (int)($_POST['company_id'] ?? 0);
$slot_id = (int)($_POST['slot_id'] ?? 0);
$name = trim($_POST['customer_name'] ?? '');
$tel = trim($_POST['customer_tel'] ?? '');
$email = trim($_POST['customer_email'] ?? '');
$wedding = trim($_POST['wedding_date'] ?? '');

if($company_id !== (int)$company['id']){ http_response_code(403); echo "forbidden"; exit; }
if(!$slot_id || $name==='' || $tel===''){ http_response_code(400); echo "필수값 누락"; exit; }

try{
  $pdo->beginTransaction();

  // 슬롯 잠금 + 정원 체크
  $st = $pdo->prepare("SELECT s.*, p.id AS product_id FROM slots s JOIN products p ON p.id=s.product_id WHERE s.id=? FOR UPDATE");
  $st->execute([$slot_id]);
  $slot = $st->fetch();
  if(!$slot){ throw new Exception('슬롯이 존재하지 않습니다.'); }

  // 회사 검증(슬롯의 상품이 이 회사 소속인지)
  $st2 = $pdo->prepare("SELECT company_id FROM products WHERE id=? LIMIT 1");
  $st2->execute([(int)$slot['product_id']]);
  $prod = $st2->fetch();
  if(!$prod || (int)$prod['company_id'] !== (int)$company['id']){ throw new Exception('잘못된 접근입니다.'); }

  $st3 = $pdo->prepare("SELECT COUNT(*) AS cnt FROM reservations WHERE slot_id=? AND status='reserved'");
  $st3->execute([$slot_id]);
  $reserved_cnt = (int)$st3->fetch()['cnt'];
  $cap = (int)$slot['capacity'];
  if($reserved_cnt >= $cap){ throw new Exception('해당 시간은 마감되었습니다.'); }

  // 코드 생성(중복 방지 루프)
  $code = '';
  for($i=0;$i<10;$i++){
    $try = gen_reserve_code();
    $chk = $pdo->prepare("SELECT id FROM reservations WHERE reserve_code=? LIMIT 1");
    $chk->execute([$try]);
    if(!$chk->fetch()){ $code=$try; break; }
  }
  if($code===''){ throw new Exception('예약 코드 생성 실패'); }

  $ins = $pdo->prepare("
    INSERT INTO reservations (company_id, product_id, slot_id, reserve_code, customer_name, customer_tel, customer_email, wedding_date)
    VALUES (?,?,?,?,?,?,?,?)
  ");
  $ins->execute([(int)$company['id'], (int)$slot['product_id'], $slot_id, $code, $name, $tel, $email, $wedding]);

  $pdo->commit();

  redirect("./reserve_complete.php?code=".urlencode($code));

}catch(Exception $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  echo "<script>alert('".h($e->getMessage())."');history.back();</script>";
}
