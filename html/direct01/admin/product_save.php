<?php
require_once __DIR__.'/../_inc.php';
require_admin((int)$company['id']);

$pdo = db();

function go($msg, $id=0){
  $q = $id ? ('./product_edit.php?id='.$id.'&msg='.urlencode($msg)) : ('./products_list.php?msg='.urlencode($msg));
  header('Location: '.$q);
  exit;
}

function starts_with($s, $prefix){
  $s = (string)$s;
  $prefix = (string)$prefix;
  if($prefix === '') return true;
  return strncmp($s, $prefix, strlen($prefix)) === 0;
}

function product_upload_dir($company_slug, $product_id){
  $abs = $_SERVER['DOCUMENT_ROOT'].'/'.$company_slug.'/uploads/products/'.$product_id;
  $web = '/'.$company_slug.'/uploads/products/'.$product_id;
  return [$abs, $web];
}

function rrmdir_safe($dir){
  if(!$dir) return;
  if(!is_dir($dir)) return;
  $items = scandir($dir);
  if($items === false) return;
  foreach($items as $it){
    if($it === '.' || $it === '..') continue;
    $path = $dir.DIRECTORY_SEPARATOR.$it;
    if(is_dir($path)) rrmdir_safe($path);
    else @unlink($path);
  }
  @rmdir($dir);
}

function unlink_by_weburl($weburl, $company_slug, $product_id){
  if(!$weburl) return;
  $prefix = '/'.$company_slug.'/uploads/products/'.$product_id.'/';
  if(!starts_with($weburl, $prefix)) return; // 안전장치
  $abs = $_SERVER['DOCUMENT_ROOT'].$weburl;
  if(is_file($abs)) @unlink($abs);
}

function parse_csv_times($s){
  // "11:00,12:30" -> ["11:00:00","12:30:00"]
  $s = trim((string)$s);
  if($s==='') return [];
  $s = str_replace(["\n","\r"," "], '', $s);
  $arr = array_filter(explode(',', $s));
  $out = [];
  foreach($arr as $t){
    if(preg_match('/^\d{2}:\d{2}$/', $t)) $out[] = $t.':00';
  }
  $out = array_values(array_unique($out));
  sort($out);
  return $out;
}

function parse_caps($s){
  // "11:00=10,12:30=5" -> ["11:00:00"=>10, ...]
  $s = trim((string)$s);
  if($s==='') return [];
  $s = str_replace(["\n","\r"," "], '', $s);
  $pairs = array_filter(explode(',', $s));
  $out = [];
  foreach($pairs as $p){
    $kv = explode('=', $p);
    if(count($kv)!==2) continue;
    $t = $kv[0];
    $c = (int)$kv[1];
    if(!preg_match('/^\d{2}:\d{2}$/', $t)) continue;
    if($c < 0) $c = 0;
    $out[$t.':00'] = $c;
  }
  ksort($out);
  return $out;
}

function parse_specific_dates($s){
  // "2026-02-15,!2026-02-16"
  $s = trim((string)$s);
  if($s==='') return [];
  $s = str_replace(["\n","\r"," "], '', $s);
  $arr = array_filter(explode(',', $s));
  $out = [];
  foreach($arr as $d){
    $open = 1;
    if(substr($d,0,1) === '!'){ $open = 0; $d = substr($d,1); }
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) continue;
    $out[$d] = $open; // 중복 제거
  }
  ksort($out);
  $res = [];
  foreach($out as $d=>$o) $res[] = ['date'=>$d,'open'=>$o];
  return $res;
}

function parse_overrides($s){
  // "2026-02-15 11:00=5,2026-02-16 12:30=close,2026-02-17 11:00=open"
  $s = trim((string)$s);
  if($s==='') return [];
  $s = str_replace(["\n","\r"], '', $s);
  $arr = array_filter(array_map('trim', explode(',', $s)));
  $out = [];
  foreach($arr as $one){
    $kv = explode('=', $one);
    if(count($kv)!==2) continue;
    $left = trim($kv[0]);
    $val = trim($kv[1]);

    if(!preg_match('/^(\d{4}-\d{2}-\d{2})\s+(\d{2}:\d{2})$/', $left, $m)) continue;
    $date = $m[1];
    $time = $m[2].':00';

    $is_open = 1;
    $capacity = null;

    $v = strtolower($val);
    if($v==='close'){ $is_open = 0; $capacity = null; }
    else if($v==='open'){ $is_open = 1; $capacity = null; }
    else {
      $is_open = 1;
      $capacity = (int)$val;
      if($capacity < 0) $capacity = 0;
    }

    $key = $date.' '.$time;
    $out[$key] = ['date'=>$date,'time'=>$time,'open'=>$is_open,'cap'=>$capacity];
  }
  ksort($out);
  return array_values($out);
}

$mode = $_POST['mode'] ?? '';

/**
 * 상품 삭제
 * - 관련 규칙/갤러리/오버라이드 모두 정리
 * - 업로드 폴더도 best-effort 삭제
 */
if($mode === 'delete'){
  $id = (int)($_POST['id'] ?? 0);
  if($id<=0) go('잘못된 요청입니다.');

  $st0 = $pdo->prepare("SELECT id FROM products WHERE id=? AND company_id=? LIMIT 1");
  $st0->execute([$id,(int)$company['id']]);
  if(!$st0->fetch()) go('권한이 없거나 상품을 찾지 못했습니다.');

  $pdo->beginTransaction();
  try{
    $pdo->prepare("DELETE FROM product_capacity_overrides WHERE product_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM product_capacity_rules WHERE product_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM product_time_rules WHERE product_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM product_specific_dates WHERE product_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM product_date_policy WHERE product_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM product_gallery WHERE product_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM products WHERE id=? AND company_id=?")->execute([$id,(int)$company['id']]);
    $pdo->commit();
  }catch(Exception $e){
    $pdo->rollBack();
    go('삭제 실패: '.$e->getMessage(), $id);
  }

  $absDir = $_SERVER['DOCUMENT_ROOT'].'/'.$company['slug'].'/uploads/products/'.$id;
  rrmdir_safe($absDir);

  header('Location: ./products_list.php?msg='.urlencode('삭제되었습니다.'));
  exit;
}

/**
 * 갤러리 이미지 삭제
 */
if($mode === 'delete_gallery'){
  $pid = (int)($_POST['id'] ?? 0);
  $gid = (int)($_POST['gallery_id'] ?? 0);
  if($pid<=0 || $gid<=0) go('잘못된 요청입니다.', $pid);

  $st0 = $pdo->prepare("SELECT id FROM products WHERE id=? AND company_id=? LIMIT 1");
  $st0->execute([$pid, (int)$company['id']]);
  if(!$st0->fetch()) go('권한이 없거나 상품을 찾지 못했습니다.', $pid);

  $st1 = $pdo->prepare("SELECT img_url FROM product_gallery WHERE id=? AND product_id=? LIMIT 1");
  $st1->execute([$gid, $pid]);
  $row = $st1->fetch();

  if($row && !empty($row['img_url'])){
    unlink_by_weburl($row['img_url'], $company['slug'], $pid);
  }

  $pdo->prepare("DELETE FROM product_gallery WHERE id=? AND product_id=?")->execute([$gid, $pid]);
  go('갤러리 이미지가 삭제되었습니다.', $pid);
}

if($mode !== 'create_all' && $mode !== 'update_all') go('잘못된 요청입니다.');

$id = (int)($_POST['id'] ?? 0);
$is_update = ($mode === 'update_all');

$title = trim($_POST['title'] ?? '');
$subtitle = trim($_POST['subtitle'] ?? '');
$is_active = (int)($_POST['is_active'] ?? 1);

$detail_mode = ($_POST['detail_mode'] ?? 'basic') === 'landing' ? 'landing' : 'basic';
$landing_html = $_POST['landing_html'] ?? null;
$basic_desc = $_POST['basic_desc'] ?? null;

$date_mode = ($_POST['date_mode'] ?? 'specific') === 'range' ? 'range' : 'specific';
$range_start = $_POST['range_start'] ?? null;
$range_end = $_POST['range_end'] ?? null;
$day_filter = $_POST['day_filter'] ?? 'all';
$day_filter = in_array($day_filter, ['all','weekday','weekend'], true) ? $day_filter : 'all';

$specific_dates = parse_specific_dates($_POST['specific_dates'] ?? '');

$times_weekday = parse_csv_times($_POST['times_weekday'] ?? '');
$times_weekend = parse_csv_times($_POST['times_weekend'] ?? '');

$overrides = parse_overrides($_POST['overrides'] ?? '');

if($title === '') go('상품명을 입력해 주세요.', $id);

// range 유효성(실수 방지)
if($date_mode === 'range'){
  if($range_start && $range_end && $range_start > $range_end){
    $tmp = $range_start; $range_start = $range_end; $range_end = $tmp;
  }
}else{
  $range_start = null;
  $range_end = null;
  $day_filter = 'all';
}

/**
 * 통합 인원 서버 안전장치:
 * - cap_all_apply 체크 + cap_all 숫자
 * - cap_weekday/cap_weekend가 비어있으면 시간 기준으로 자동 생성
 */
$cap_all_apply = isset($_POST['cap_all_apply']);
$cap_all_raw = trim((string)($_POST['cap_all'] ?? ''));
$cap_all_n = ($cap_all_raw !== '' && preg_match('/^\d+$/', $cap_all_raw)) ? (int)$cap_all_raw : -1;

$cap_weekday_str = (string)($_POST['cap_weekday'] ?? '');
$cap_weekend_str = (string)($_POST['cap_weekend'] ?? '');

if($cap_all_apply && $cap_all_n >= 0){
  if(trim($cap_weekday_str) === '' && !empty($times_weekday)){
    $tmp = [];
    foreach($times_weekday as $t) $tmp[] = substr($t,0,5).'='.$cap_all_n;
    $cap_weekday_str = implode(',', $tmp);
  }
  if(trim($cap_weekend_str) === '' && !empty($times_weekend)){
    $tmp = [];
    foreach($times_weekend as $t) $tmp[] = substr($t,0,5).'='.$cap_all_n;
    $cap_weekend_str = implode(',', $tmp);
  }
}

$cap_weekday = parse_caps($cap_weekday_str);
$cap_weekend = parse_caps($cap_weekend_str);

$pdo->beginTransaction();
try{
  if($is_update){
    if($id<=0) throw new Exception('상품 ID가 없습니다.');

    $st0 = $pdo->prepare("SELECT thumb_url FROM products WHERE id=? AND company_id=? LIMIT 1");
    $st0->execute([$id,(int)$company['id']]);
    $cur = $st0->fetch();
    if(!$cur) throw new Exception('권한이 없거나 상품을 찾지 못했습니다.');

    $thumb_url = $cur['thumb_url'] ?? '';

    // 썸네일 업로드(선택)
    if(!empty($_FILES['thumb_file']) && ($_FILES['thumb_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE){
      [$abs, $web] = product_upload_dir($company['slug'], $id);
      [$url, $err] = upload_image($_FILES['thumb_file'], $abs, $web);
      if($err) throw new Exception('썸네일 업로드 실패: '.$err);
      $thumb_url = $url;
    }

    $st = $pdo->prepare("UPDATE products SET title=?,subtitle=?,thumb_url=?,is_active=?,detail_mode=?,landing_html=?,basic_desc=? WHERE id=? AND company_id=?");
    $st->execute([$title,$subtitle,$thumb_url,$is_active,$detail_mode,$landing_html,$basic_desc,$id,(int)$company['id']]);

  } else {
    $st = $pdo->prepare("INSERT INTO products (company_id,title,subtitle,thumb_url,is_active,detail_mode,landing_html,basic_desc) VALUES (?,?,?,?,?,?,?,?)");
    $st->execute([(int)$company['id'],$title,$subtitle,'',$is_active,$detail_mode,$landing_html,$basic_desc]);
    $id = (int)$pdo->lastInsertId();

    // 썸네일 업로드(선택)
    if(!empty($_FILES['thumb_file']) && ($_FILES['thumb_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE){
      [$abs, $web] = product_upload_dir($company['slug'], $id);
      [$url, $err] = upload_image($_FILES['thumb_file'], $abs, $web);
      if($err) throw new Exception('썸네일 업로드 실패: '.$err);
      $pdo->prepare("UPDATE products SET thumb_url=? WHERE id=? AND company_id=?")->execute([$url,$id,(int)$company['id']]);
    }
  }

  // 갤러리 업로드(최대 5장 유지)
  if(!empty($_FILES['gallery_files']) && !empty($_FILES['gallery_files']['name'][0])){
    $stc = $pdo->prepare("SELECT COUNT(*) AS cnt FROM product_gallery WHERE product_id=?");
    $stc->execute([$id]);
    $cnt = (int)($stc->fetch()['cnt'] ?? 0);
    $maxKeep = 5;
    $remain = max(0, $maxKeep - $cnt);

    if($remain > 0){
      [$abs, $web] = product_upload_dir($company['slug'], $id);
      $names = $_FILES['gallery_files']['name'];
      $tmp = $_FILES['gallery_files']['tmp_name'];
      $errA = $_FILES['gallery_files']['error'];
      $size = $_FILES['gallery_files']['size'];

      for($i=0;$i<count($names) && $remain>0;$i++){
        if(($errA[$i] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) continue;
        $one = ['name'=>$names[$i],'tmp_name'=>$tmp[$i],'error'=>$errA[$i],'size'=>$size[$i]];
        [$url, $e] = upload_image($one, $abs, $web);
        if($e) continue;

        $sort = $cnt + 1;
        $pdo->prepare("INSERT INTO product_gallery (product_id,img_url,sort_no) VALUES (?,?,?)")->execute([$id,$url,$sort]);
        $cnt++;
        $remain--;
      }
    }
  }

  // 1) 일자 정책 upsert
  $stp = $pdo->prepare("SELECT product_id FROM product_date_policy WHERE product_id=?");
  $stp->execute([$id]);
  if($stp->fetch()){
    $pdo->prepare("UPDATE product_date_policy SET mode=?, range_start=?, range_end=?, day_filter=? WHERE product_id=?")
      ->execute([$date_mode, ($date_mode==='range'?$range_start:null), ($date_mode==='range'?$range_end:null), ($date_mode==='range'?$day_filter:'all'), $id]);
  }else{
    $pdo->prepare("INSERT INTO product_date_policy (product_id,mode,range_start,range_end,day_filter) VALUES (?,?,?,?,?)")
      ->execute([$id,$date_mode, ($date_mode==='range'?$range_start:null), ($date_mode==='range'?$range_end:null), ($date_mode==='range'?$day_filter:'all')]);
  }

  // 2) 특정일자 교체
  $pdo->prepare("DELETE FROM product_specific_dates WHERE product_id=?")->execute([$id]);
  foreach($specific_dates as $d){
    $pdo->prepare("INSERT INTO product_specific_dates (product_id,use_date,is_open) VALUES (?,?,?)")
      ->execute([$id,$d['date'],(int)$d['open']]);
  }

  // 3) 시간 규칙 교체
  $pdo->prepare("DELETE FROM product_time_rules WHERE product_id=?")->execute([$id]);
  $sortNo = 1;
  foreach($times_weekday as $t){
    $pdo->prepare("INSERT INTO product_time_rules (product_id,day_type,slot_time,is_open,sort_no) VALUES (?,?,?,?,?)")
      ->execute([$id,'weekday',$t,1,$sortNo++]);
  }
  $sortNo = 1;
  foreach($times_weekend as $t){
    $pdo->prepare("INSERT INTO product_time_rules (product_id,day_type,slot_time,is_open,sort_no) VALUES (?,?,?,?,?)")
      ->execute([$id,'weekend',$t,1,$sortNo++]);
  }

  // 4) 기본 인원 교체
  $pdo->prepare("DELETE FROM product_capacity_rules WHERE product_id=?")->execute([$id]);
  foreach($cap_weekday as $t=>$c){
    $pdo->prepare("INSERT INTO product_capacity_rules (product_id,day_type,slot_time,capacity) VALUES (?,?,?,?)")
      ->execute([$id,'weekday',$t,(int)$c]);
  }
  foreach($cap_weekend as $t=>$c){
    $pdo->prepare("INSERT INTO product_capacity_rules (product_id,day_type,slot_time,capacity) VALUES (?,?,?,?)")
      ->execute([$id,'weekend',$t,(int)$c]);
  }

  // 5) 오버라이드 교체
  $pdo->prepare("DELETE FROM product_capacity_overrides WHERE product_id=?")->execute([$id]);
  foreach($overrides as $o){
    $pdo->prepare("INSERT INTO product_capacity_overrides (product_id,use_date,slot_time,capacity,is_open) VALUES (?,?,?,?,?)")
      ->execute([$id,$o['date'],$o['time'],$o['cap'],$o['open']]);
  }

  $pdo->commit();
  header('Location: ../product.php?id='.$id.'&from=admin=1&saved=1');
  exit;

}catch(Exception $e){
  $pdo->rollBack();
  go('저장 실패: '.$e->getMessage(), $id);
}
