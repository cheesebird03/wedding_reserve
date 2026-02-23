<?php
require_once __DIR__ . '/../_inc/db.php';
require_once __DIR__ . '/../_inc/helpers.php';
require_once __DIR__ . '/../_inc/auth.php';
require_once __DIR__ . '/../_inc/upload.php';

$COMPANY_SLUG = 'direct01'; // 업체 폴더 복사할 때 여기만 바꾸면 됨
$company = get_company_by_slug($COMPANY_SLUG);
if(!$company){ http_response_code(404); echo "Company not found"; exit; }

/**
 * 상품 예약 규칙 기반으로 slots 테이블을 날짜 단위로 "동기화(추가/업데이트/미오픈은 닫기)".
 * - 기존 예약(slot_id)이 있을 수 있으니 delete 하지 않고, 미사용 슬롯은 is_open=0 처리.
 * - rules 테이블이 없거나(초기) 정책이 없으면 아무것도 하지 않음.
 */
if(!function_exists('is_weekend_date')){
  function is_weekend_date($ymd){
    $n = (int)date('N', strtotime($ymd)); // 1=Mon ... 6=Sat 7=Sun
    return $n >= 6;
  }
}

if(!function_exists('ensure_slots_for_product_date')){
  function ensure_slots_for_product_date(PDO $pdo, int $company_id, int $product_id, string $ymd){
    if($product_id <= 0) return;
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ymd)) return;

    try{
      // 상품 소속 확인
      $st = $pdo->prepare("SELECT id FROM products WHERE id=? AND company_id=? LIMIT 1");
      $st->execute([$product_id, $company_id]);
      if(!$st->fetch()) return;

      // 날짜 정책
      $st = $pdo->prepare("SELECT * FROM product_date_policy WHERE product_id=? LIMIT 1");
      $st->execute([$product_id]);
      $policy = $st->fetch();
      if(!$policy) return;

      $day_type = is_weekend_date($ymd) ? 'weekend' : 'weekday';

      // 기본 시간
      $st = $pdo->prepare("SELECT slot_time, is_open FROM product_time_rules WHERE product_id=? AND day_type=? ORDER BY sort_no ASC, slot_time ASC");
      $st->execute([$product_id, $day_type]);
      $time_rows = $st->fetchAll();
      $base_times = [];
      foreach($time_rows as $r){
        if((int)$r['is_open'] !== 1) continue;
        $base_times[] = (string)$r['slot_time'];
      }
      $base_times = array_values(array_unique($base_times));
      sort($base_times);

      // 기본 인원
      $st = $pdo->prepare("SELECT slot_time, capacity FROM product_capacity_rules WHERE product_id=? AND day_type=?");
      $st->execute([$product_id, $day_type]);
      $cap_map = [];
      foreach($st->fetchAll() as $r){
        $cap_map[(string)$r['slot_time']] = (int)$r['capacity'];
      }

      // 오버라이드(특정일/시간)
      $st = $pdo->prepare("SELECT slot_time, is_open, capacity FROM product_capacity_overrides WHERE product_id=? AND use_date=?");
      $st->execute([$product_id, $ymd]);
      $ov_map = [];
      foreach($st->fetchAll() as $r){
        $ov_map[(string)$r['slot_time']] = ['is_open'=>(int)$r['is_open'], 'capacity'=>($r['capacity']===null? null : (int)$r['capacity'])];
      }

      // 날짜 오픈 여부
      $date_open = 0;

      if(($policy['mode'] ?? 'specific') === 'range'){
        $rs = (string)($policy['range_start'] ?? '');
        $re = (string)($policy['range_end'] ?? '');
        if($rs !== '' && $re !== '' && $ymd >= $rs && $ymd <= $re){
          $df = (string)($policy['day_filter'] ?? 'all'); // all|weekday|weekend
          if($df === 'all') $date_open = 1;
          else if($df === 'weekday') $date_open = is_weekend_date($ymd) ? 0 : 1;
          else if($df === 'weekend') $date_open = is_weekend_date($ymd) ? 1 : 0;
          else $date_open = 1;
        }
      }else{
        // specific: 등록된 날짜만
        $st = $pdo->prepare("SELECT is_open FROM product_specific_dates WHERE product_id=? AND use_date=? LIMIT 1");
        $st->execute([$product_id, $ymd]);
        $row = $st->fetch();
        if($row) $date_open = ((int)$row['is_open'] === 1) ? 1 : 0;
        else $date_open = 0;
      }

      // 원하는 슬롯 계산
      $desired = []; // slot_time => ['open'=>0/1,'cap'=>int]
      if($date_open){
        foreach($base_times as $t){
          $cap = $cap_map[$t] ?? 0;
          $open = ($cap > 0) ? 1 : 0;

          if(isset($ov_map[$t])){
            $ov = $ov_map[$t];
            if((int)$ov['is_open'] === 0){
              $open = 0;
            }else{
              $open = 1;
              if($ov['capacity'] !== null) $cap = max(0, (int)$ov['capacity']);
            }
          }
          $desired[$t] = ['open'=>$open, 'cap'=>max(0,(int)$cap)];
        }
      }

      // 날짜가 기본 정책상 닫혀도, 오버라이드로 open이 있으면 열어줌(특정일자만 바꾸기 대응)
      foreach($ov_map as $t=>$ov){
        if((int)$ov['is_open'] !== 1) continue;
        if(isset($desired[$t])) continue;
        $cap = ($ov['capacity'] !== null) ? (int)$ov['capacity'] : ($cap_map[$t] ?? 1);
        $desired[$t] = ['open'=>1, 'cap'=>max(0,$cap)];
      }

      // 시간 정렬
      $times_sorted = array_keys($desired);
      sort($times_sorted);

      // 기존 slots 조회(날짜 단위)
      $st = $pdo->prepare("SELECT id, slot_time FROM slots WHERE product_id=? AND slot_date=?");
      $st->execute([$product_id, $ymd]);
      $existing = [];
      foreach($st->fetchAll() as $r){
        $existing[(string)$r['slot_time']] = (int)$r['id'];
      }

      // 기존 슬롯 업데이트(있는데 desired 없으면 닫기)
      foreach($existing as $t=>$slot_id){
        if(isset($desired[$t])){
          $open = (int)$desired[$t]['open'];
          $cap  = (int)$desired[$t]['cap'];
          $up = $pdo->prepare("UPDATE slots SET is_open=?, capacity=? WHERE id=?");
          $up->execute([$open, $cap, $slot_id]);
        }else{
          $up = $pdo->prepare("UPDATE slots SET is_open=0 WHERE id=?");
          $up->execute([$slot_id]);
        }
      }

      // 신규 슬롯 insert
      foreach($times_sorted as $t){
        if(isset($existing[$t])) continue;
        $open = (int)$desired[$t]['open'];
        $cap  = (int)$desired[$t]['cap'];
        $ins = $pdo->prepare("INSERT INTO slots (product_id, slot_date, slot_time, capacity, is_open) VALUES (?,?,?,?,?)");
        $ins->execute([$product_id, $ymd, $t, $cap, $open]);
      }

    }catch(PDOException $e){
      // 테이블이 아직 없거나 초기 상태면 조용히 스킵(화면은 계속 동작)
      return;
    }
  }
}
