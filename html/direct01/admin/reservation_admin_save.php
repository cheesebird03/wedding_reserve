<?php
require_once __DIR__.'/../_inc.php';
require_admin((int)$company['id']);
$pdo = db();

$mode = $_POST['mode'] ?? '';
$company_id = (int)($_POST['company_id'] ?? 0);
if($company_id !== (int)$company['id']){ http_response_code(403); exit('forbidden'); }

function back($msg){
  $ret = $_POST['return'] ?? './reservations.php';
  $sep = (str_contains($ret,'?') ? '&' : '?');
  header('Location: '.$ret.$sep.'msg='.urlencode($msg));
  exit;
}

function lock_slot_and_check($pdo, $slot_id){
  $st = $pdo->prepare("SELECT * FROM slots WHERE id=? FOR UPDATE");
  $st->execute([$slot_id]);
  $slot = $st->fetch();
  if(!$slot) throw new Exception('슬롯이 존재하지 않습니다.');

  $st3 = $pdo->prepare("SELECT COUNT(*) AS cnt FROM reservations WHERE slot_id=? AND status='reserved'");
  $st3->execute([$slot_id]);
  $reserved_cnt = (int)$st3->fetch()['cnt'];

  return [$slot, $reserved_cnt];
}

try{
  if($mode === 'create'){
    $product_id = (int)($_POST['product_id'] ?? 0);
    $slot_id    = (int)($_POST['slot_id'] ?? 0);

    $name   = trim($_POST['customer_name'] ?? '');
    $tel    = trim($_POST['customer_tel'] ?? '');
    $email  = trim($_POST['customer_email'] ?? '');
    $wedding= trim($_POST['wedding_date'] ?? '');
    $status = trim($_POST['status'] ?? 'reserved');
    if(!in_array($status, ['reserved','cancelled','done'], true)) $status = 'reserved';

    if(!$product_id || !$slot_id || $name==='' || $tel==='') throw new Exception('필수값 누락');

    $stp = $pdo->prepare("SELECT id, company_id FROM products WHERE id=? LIMIT 1");
    $stp->execute([$product_id]);
    $prod = $stp->fetch();
    if(!$prod || (int)$prod['company_id'] !== (int)$company['id']) throw new Exception('잘못된 상품입니다.');

    $pdo->beginTransaction();

    [$slot, $reserved_cnt] = lock_slot_and_check($pdo, $slot_id);
    if((int)$slot['product_id'] !== $product_id) throw new Exception('슬롯/상품 매칭이 올바르지 않습니다.');
    if((int)$slot['is_open'] !== 1) throw new Exception('닫힌 슬롯입니다.');

    // reserved로 추가할 때만 정원 체크
    if($status === 'reserved'){
      $cap = (int)$slot['capacity'];
      if($reserved_cnt >= $cap) throw new Exception('해당 시간은 마감되었습니다.');
    }

    $code = '';
    for($i=0;$i<10;$i++){
      $try = gen_reserve_code();
      $chk = $pdo->prepare("SELECT id FROM reservations WHERE reserve_code=? LIMIT 1");
      $chk->execute([$try]);
      if(!$chk->fetch()){ $code=$try; break; }
    }
    if($code==='') throw new Exception('예약 코드 생성 실패');

    $ins = $pdo->prepare("
      INSERT INTO reservations (company_id, product_id, slot_id, reserve_code, customer_name, customer_tel, customer_email, wedding_date, status)
      VALUES (?,?,?,?,?,?,?,?,?)
    ");
    $ins->execute([(int)$company['id'], $product_id, $slot_id, $code, $name, $tel, $email, $wedding, $status]);

    $pdo->commit();
    back('등록 완료 ('.$code.')');
  }

  if($mode === 'update'){
    $id      = (int)($_POST['id'] ?? 0);
    $product_id = (int)($_POST['product_id'] ?? 0);
    $slot_id = (int)($_POST['slot_id'] ?? 0);
    $slot_date = trim($_POST['slot_date'] ?? '');

    $name   = trim($_POST['customer_name'] ?? '');
    $tel    = trim($_POST['customer_tel'] ?? '');
    $email  = trim($_POST['customer_email'] ?? '');
    $wedding= trim($_POST['wedding_date'] ?? '');
    $status = trim($_POST['status'] ?? 'reserved');

    if($id<=0) throw new Exception('잘못된 요청');
    if($name==='' || $tel==='') throw new Exception('이름/연락처는 필수입니다.');
    if(!in_array($status, ['reserved','cancelled','done'], true)) $status='reserved';

    $st = $pdo->prepare("SELECT * FROM reservations WHERE id=? AND company_id=? LIMIT 1");
    $st->execute([$id,(int)$company['id']]);
    $cur = $st->fetch();
    if(!$cur) throw new Exception('예약을 찾지 못했습니다.');

    $pdo->beginTransaction();

    if($slot_id>0){
      [$slot, $reserved_cnt] = lock_slot_and_check($pdo, $slot_id);

      $stp = $pdo->prepare("SELECT company_id FROM products WHERE id=? LIMIT 1");
      $stp->execute([(int)$slot['product_id']]);
      $prod = $stp->fetch();
      if(!$prod || (int)$prod['company_id'] !== (int)$company['id']) throw new Exception('잘못된 접근입니다.');

      if((int)$slot['is_open'] !== 1) throw new Exception('닫힌 슬롯입니다.');

      if($status === 'reserved'){
        $cap = (int)$slot['capacity'];
        if((int)$cur['slot_id'] !== $slot_id && $reserved_cnt >= $cap) throw new Exception('선택한 시간은 마감입니다.');
      }

      $product_id = (int)$slot['product_id'];
    } else {
      $slot_id = (int)$cur['slot_id'];
      $product_id = (int)$cur['product_id'];
    }

    $up = $pdo->prepare("
      UPDATE reservations
      SET product_id=?, slot_id=?, customer_name=?, customer_tel=?, customer_email=?, wedding_date=?, status=?
      WHERE id=? AND company_id=?
    ");
    $up->execute([$product_id, $slot_id, $name, $tel, $email, $wedding, $status, $id, (int)$company['id']]);

    $pdo->commit();
    back('저장 완료');
  }

  throw new Exception('bad request');
}catch(Exception $e){
  if($pdo->inTransaction()) $pdo->rollBack();
  back($e->getMessage());
}
