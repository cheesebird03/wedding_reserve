<?php
require_once __DIR__.'/_inc.php';

$pdo = db();

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
if($product_id <= 0){
  header('Location: ./index.php');
  exit;
}

$today = date('Y-m-d');
$selected_date = $_GET['date'] ?? $today;

// 상품 로드(회사 소속 + 활성 여부까지 체크)
$st = $pdo->prepare("SELECT * FROM products WHERE id=? AND company_id=? AND is_active=1 LIMIT 1");
$st->execute([$product_id, (int)$company['id']]);
$product = $st->fetch();
if(!$product){
  header('Location: ./index.php');
  exit;
}

/* =========================
   예약 가능 날짜 계산 (단일/다중 판정)
========================= */
function _is_weekend_date_local($ymd){
  $n = (int)date('N', strtotime($ymd)); // 6=Sat 7=Sun
  return $n >= 6;
}

$policy = null;
try{
  $st = $pdo->prepare("SELECT * FROM product_date_policy WHERE product_id=? LIMIT 1");
  $st->execute([$product_id]);
  $policy = $st->fetch();
}catch(Exception $e){
  $policy = null;
}

$mode = $policy['mode'] ?? '';
$day_filter = $policy['day_filter'] ?? 'all';
$range_start = $policy['range_start'] ?? '';
$range_end = $policy['range_end'] ?? '';

$open_dates = [];   // specific
$close_dates = [];  // range에서 특정일 닫힘
try{
  $st = $pdo->prepare("SELECT use_date,is_open FROM product_specific_dates WHERE product_id=? ORDER BY use_date ASC");
  $st->execute([$product_id]);
  foreach($st->fetchAll() as $r){
    if((int)$r['is_open'] === 1) $open_dates[] = $r['use_date'];
    else $close_dates[] = $r['use_date'];
  }
}catch(Exception $e){}

// 시간 룰 존재 여부(요일에 따라 가능 여부 표시)
$has_weekday_time = false;
$has_weekend_time = false;
try{
  $st = $pdo->prepare("SELECT day_type, COUNT(*) cnt FROM product_time_rules WHERE product_id=? AND is_open=1 GROUP BY day_type");
  $st->execute([$product_id]);
  foreach($st->fetchAll() as $r){
    if(($r['day_type'] ?? '') === 'weekday' && (int)$r['cnt'] > 0) $has_weekday_time = true;
    if(($r['day_type'] ?? '') === 'weekend' && (int)$r['cnt'] > 0) $has_weekend_time = true;
  }
}catch(Exception $e){}

function _date_has_time_rule_local($ymd, $has_weekday_time, $has_weekend_time){
  $isW = _is_weekend_date_local($ymd);
  return $isW ? $has_weekend_time : $has_weekday_time;
}

$available_count = 0;
$single_date = '';
$reserve_enabled = false;

/* policy 자체가 없으면 예약 불가 */
if(!$policy){
  $available_count = 0;
  $reserve_enabled = false;
}else{
  if($mode === 'specific'){
    $filtered = [];
    foreach($open_dates as $d){
      if(_date_has_time_rule_local($d, $has_weekday_time, $has_weekend_time)) $filtered[] = $d;
    }
    $open_dates = $filtered;

    $available_count = count($open_dates);
    if($available_count === 1){
      $single_date = $open_dates[0];
      $selected_date = $single_date;
      $reserve_enabled = true;
    }else if($available_count > 1){
      if(!$selected_date || !in_array($selected_date, $open_dates, true)){
        $pick = null;
        foreach($open_dates as $d){ if($d >= $today){ $pick = $d; break; } }
        if(!$pick) $pick = $open_dates[0];
        $selected_date = $pick;
      }
      $reserve_enabled = true;
    }
  }

  if($mode === 'range'){
    if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $range_start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $range_end)){
      $available_count = 0;
      $reserve_enabled = false;
    }else{
      $cnt = 0;
      $first = '';
      $d = $range_start;
      $guard = 0;

      while($d <= $range_end){
        $guard++; if($guard > 4000) break;

        $isW = _is_weekend_date_local($d);
        $pass = true;

        if(in_array($d, $close_dates, true)) $pass = false;
        if($day_filter === 'weekday' && $isW) $pass = false;
        if($day_filter === 'weekend' && !$isW) $pass = false;

        if($pass && _date_has_time_rule_local($d, $has_weekday_time, $has_weekend_time)){
          $cnt++;
          if($first === '') $first = $d;
          if($cnt >= 2) break;
        }

        $d = date('Y-m-d', strtotime($d.' +1 day'));
      }

      $available_count = $cnt;

      if($cnt === 1){
        $single_date = $first;
        $selected_date = $single_date;
        $reserve_enabled = true;
      }else if($cnt >= 2){
        $ok = true;
        if(!$selected_date) $ok = false;
        if($selected_date < $range_start || $selected_date > $range_end) $ok = false;

        if($ok){
          if(in_array($selected_date, $close_dates, true)) $ok = false;
          $isW = _is_weekend_date_local($selected_date);
          if($day_filter === 'weekday' && $isW) $ok = false;
          if($day_filter === 'weekend' && !$isW) $ok = false;
          if(!_date_has_time_rule_local($selected_date, $has_weekday_time, $has_weekend_time)) $ok = false;
        }

        if(!$ok){
          $start = ($today > $range_start) ? $today : $range_start;
          $d = $start; $guard = 0; $pick = '';

          while($d <= $range_end){
            $guard++; if($guard > 4000) break;

            $isW = _is_weekend_date_local($d);
            $pass = true;

            if(in_array($d, $close_dates, true)) $pass = false;
            if($day_filter === 'weekday' && $isW) $pass = false;
            if($day_filter === 'weekend' && !$isW) $pass = false;

            if($pass && _date_has_time_rule_local($d, $has_weekday_time, $has_weekend_time)){ $pick = $d; break; }
            $d = date('Y-m-d', strtotime($d.' +1 day'));
          }

          if($pick) $selected_date = $pick;
        }

        $reserve_enabled = ($selected_date !== '');
      }else{
        $reserve_enabled = false;
      }
    }
  }
}

/* =========================
   선택 날짜 기준 slots 동기화
========================= */
if($reserve_enabled && function_exists('ensure_slots_for_product_date')){
  ensure_slots_for_product_date($pdo, (int)$company['id'], (int)$product_id, (string)$selected_date);
}

/* =========================
   슬롯 조회
========================= */
$slots = [];
if($reserve_enabled){
  $st = $pdo->prepare("
    SELECT s.*,
      (SELECT COUNT(*) FROM reservations r WHERE r.slot_id=s.id AND r.status='reserved') AS reserved_cnt
    FROM slots s
    WHERE s.product_id=? AND s.slot_date=? AND s.is_open=1
    ORDER BY s.slot_time ASC
  ");
  $st->execute([$product_id, $selected_date]);
  $slots = $st->fetchAll();
}

$page_title = ($company['name'] ?? '예약').' 예약하기';
$page_head = <<<'HTML'
<style>
  .hint{padding:10px 12px;border-radius:16px;border:1px solid var(--line);background:rgba(255,255,255,.78);font-size:12px;color:var(--muted);font-weight:900;line-height:1.6;}
  .fixedBox{border:1px solid var(--line);border-radius:18px;background:rgba(255,255,255,.86);padding:12px;margin-bottom:10px;}
  .fixedLabel{font-size:12px;color:var(--muted);font-weight:900;margin-bottom:6px;}
  .fixedVal{font-weight:950;letter-spacing:-.6px;line-height:1.4;}
  .selBox{margin-top:10px;border-radius:14px;border:1px solid rgba(16,185,129,.25);background:rgba(16,185,129,.08);padding:12px;}
  .selLabel{font-size:12px;color:#065f46;font-weight:950;margin-bottom:4px;}
  .selDate{font-weight:950;letter-spacing:-.4px;}
  .selLock{margin-top:6px;font-size:12px;color:var(--muted);font-weight:850;}
  .cal{margin-top:10px;border:1px solid var(--line);border-radius:18px;background:#fff;padding:12px;}
  .calHead{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px;}
  .calNav{width:38px;height:38px;border-radius:12px;border:1px solid var(--line);background:rgba(255,255,255,.9);font-weight:950;cursor:pointer;}
  .calNav:disabled{opacity:.35;cursor:not-allowed;}
  .calYM{font-weight:950;letter-spacing:-.4px;}
  .calDow{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;margin-bottom:6px;font-size:12px;color:var(--muted);font-weight:900;text-align:center;}
  .calGrid{display:grid;grid-template-columns:repeat(7,1fr);gap:6px;}
  .dayBtn{position:relative;height:44px;border-radius:12px;border:1px solid var(--line);background:#fff;font-weight:900;cursor:pointer;display:flex;align-items:center;justify-content:center;}
  .dayBtn.off{opacity:.35;cursor:not-allowed;}
  .dayBtn.sel{border-color:rgba(16,185,129,.65);box-shadow:0 0 0 3px rgba(16,185,129,.15);}
  .dayDot{position:absolute;right:8px;bottom:8px;width:7px;height:7px;border-radius:999px;background:#9ca3af;}
  .dayBtn.av .dayDot{background:#22c55e;}
  .legend{display:flex;gap:14px;align-items:center;margin-top:10px;font-size:12px;color:var(--muted);font-weight:900;}
  .legend i{display:inline-block;width:8px;height:8px;border-radius:999px;margin-right:6px;vertical-align:middle;}
  .legend .ok i{background:#22c55e;}
  .legend .no i{background:#9ca3af;}
</style>
HTML;

include __DIR__.'/_parts/head.php';
?>
  <div class="wrap">
    <div class="card">
      <div class="topbar">
        <a class="back" href="./product.php?id=<?=h($product_id)?>" aria-label="뒤로">←</a>
        <div class="h1">예약하기</div>
      </div>

      <?php if(!$reserve_enabled){ ?>
        <div class="hint">현재 예약 가능한 일정이 없습니다.</div>
      <?php } ?>

      <form class="form" method="post" action="./reservation_update.php" onsubmit="return window.__checkSubmit && window.__checkSubmit();">
        <input type="hidden" name="mode" value="create">
        <input type="hidden" name="company_id" value="<?=h($company['id'])?>">
        <input type="hidden" name="slot_id" id="slot_id" value="">

        <div class="fixedBox">
          <div class="fixedLabel">상품</div>
          <div class="fixedVal"><?=h($product['title'])?></div>
          <?php if(!empty($product['subtitle'])){ ?><div class="fixedLabel" style="margin-top:6px;"><?=h($product['subtitle'])?></div><?php } ?>
        </div>

        <div class="label">예약희망 날짜</div>

        <?php if($reserve_enabled && $available_count <= 1){ ?>
          <div class="selBox">
            <div class="selLabel">예약희망 날짜</div>
            <div class="selDate"><?=h($selected_date)?></div>
            <?php if($available_count === 1){ ?><div class="selLock">단일 일정 상품이라 날짜 변경이 불가능합니다.</div><?php } ?>
          </div>
        <?php } ?>

        <?php if($reserve_enabled && $available_count > 1){ ?>
          <div class="cal" aria-label="예약 가능 달력">
            <div class="calHead">
              <button type="button" class="calNav" id="calPrev" aria-label="이전 달">‹</button>
              <div class="calYM" id="calYM">-</div>
              <button type="button" class="calNav" id="calNext" aria-label="다음 달">›</button>
            </div>
            <div class="calDow">
              <span>일</span><span>월</span><span>화</span><span>수</span><span>목</span><span>금</span><span>토</span>
            </div>
            <div class="calGrid" id="calGrid"></div>
            <div class="legend">
              <span class="ok"><i></i>예약가능</span>
              <span class="no"><i></i>예약마감</span>
            </div>
          </div>

          <div class="selBox">
            <div class="selLabel">예약희망 날짜</div>
            <div class="selDate" id="selDateTxt"><?=h($selected_date)?></div>
          </div>

          <script id="cal-data" type="application/json"><?=
            json_encode([
              'mode' => $mode,
              'product_id' => (int)$product_id,
              'selected' => $selected_date,
              'today' => $today,
              'range_start' => $range_start,
              'range_end' => $range_end,
              'day_filter' => $day_filter,
              'open_dates' => $open_dates,
              'close_dates' => $close_dates,
              'has_weekday_time' => $has_weekday_time ? 1 : 0,
              'has_weekend_time' => $has_weekend_time ? 1 : 0,
            ], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
          ?></script>
        <?php } ?>

        <div class="label">시간 선택</div>
        <div class="slotGrid">
          <?php if(!$reserve_enabled){ ?>
            <div class="notice">예약 가능 일정이 없습니다.</div>
          <?php } else if(!$slots){ ?>
            <div class="notice">해당 날짜에 오픈된 시간이 없습니다. 다른 날짜를 선택해 주세요.</div>
          <?php } ?>
          <?php foreach($slots as $s){
            $cap = (int)$s['capacity'];
            $reserved = (int)$s['reserved_cnt'];
            $is_full = $reserved >= $cap;
            $time = substr((string)$s['slot_time'],0,5);
          ?>
            <div class="slot <?=($is_full?'disabled':'')?>" data-slot-id="<?=h($s['id'])?>">
              <span style="font-weight:900"><?=h($time)?></span>
              <span class="pill <?=($is_full?'full':'ok')?>"><?=h($reserved)?>/<?=h($cap)?></span>
            </div>
          <?php } ?>
        </div>

        <div class="hr"></div>

        <div class="label">예약 필수 정보 입력 <span class="err">(필수)</span></div>
        <input class="input" name="customer_name" placeholder="예약자명(필수)" required>
        <input class="input" name="customer_tel" placeholder="연락처(숫자만입력 필수)" required>
        <input class="input" name="customer_email" placeholder="이메일 주소(선택)">
        <div class="label">예식 예정일(선택)</div>
        <input class="input" type="date" name="wedding_date" placeholder="예식 예정일(선택) 예: 2024-12-31">


        <div class="box">
          <div class="row" style="justify-content:space-between;align-items:center;">
        <label class="check">
          <input type="checkbox" id="agree" required>
          <span>이벤트 참여를 위한 개인정보 제공에 동의합니다.<span class="err">(비동의 시 예약불가)</span></span>
        </label>

        <div class="notice err" id="form_err" style="display:none;"></div>

        <button type="submit" class="btn btnPrimary" <?=(!$reserve_enabled?'disabled':'')?>>예약하기</button>
        <div class="notice">예약취소는 마이페이지에서 내 예약 정보 확인이 가능합니다.</div>
      </form>
    </div>
  </div>

<script>
bindSlotPicker({hiddenSel:'#slot_id', itemSel:'.slot'});
window.__checkSubmit = function(){
  const slotId = $('#slot_id').value.trim();
  if(!slotId){
    const e = $('#form_err'); e.style.display='block'; e.textContent='시간을 선택해 주세요.';
    return false;
  }
  return true;
};

(function(){
  const node = document.getElementById('cal-data');
  if(!node) return;

  const data = JSON.parse(node.textContent);
  const $YM = document.getElementById('calYM');
  const $Grid = document.getElementById('calGrid');
  const $Prev = document.getElementById('calPrev');
  const $Next = document.getElementById('calNext');
  const $SelTxt = document.getElementById('selDateTxt');

  const openSet = new Set((data.open_dates || []).map(String));
  const closeSet = new Set((data.close_dates || []).map(String));

  function pad(n){ return (n<10?'0':'')+n; }
  function ymd(y,m,d){ return y+'-'+pad(m)+'-'+pad(d); }
  function isWeekend(y,m,d){
    const dt = new Date(y, m-1, d);
    const w = dt.getDay();
    return (w === 0 || w === 6);
  }
  function hasTimesForDate(y,m,d){
    const w = isWeekend(y,m,d);
    return w ? (data.has_weekend_time === 1) : (data.has_weekday_time === 1);
  }
  function inRange(s, start, end){
    if(!start || !end) return false;
    return (s >= start && s <= end);
  }
  function isAvailable(s){
    if(!hasTimesForDate(+s.slice(0,4), +s.slice(5,7), +s.slice(8,10))) return false;

    if(data.mode === 'specific'){
      return openSet.has(s);
    }
    if(data.mode === 'range'){
      if(!inRange(s, data.range_start, data.range_end)) return false;
      if(closeSet.has(s)) return false;

      const y = +s.slice(0,4), m = +s.slice(5,7), d = +s.slice(8,10);
      const w = isWeekend(y,m,d);

      if(data.day_filter === 'weekday' && w) return false;
      if(data.day_filter === 'weekend' && !w) return false;
      return true;
    }
    return false;
  }

  let sel = data.selected;
  let viewY = +sel.slice(0,4);
  let viewM = +sel.slice(5,7);

  function monthKey(y,m){ return y+'-'+pad(m); }
  function canGoPrev(y,m){
    if(data.mode === 'specific'){
      const arr = data.open_dates || [];
      if(!arr.length) return false;
      const min = arr[0].slice(0,7);
      const prev = new Date(y, m-2, 1);
      return monthKey(prev.getFullYear(), prev.getMonth()+1) >= min;
    }
    if(data.mode === 'range'){
      if(!data.range_start) return true;
      const min = data.range_start.slice(0,7);
      const prev = new Date(y, m-2, 1);
      return monthKey(prev.getFullYear(), prev.getMonth()+1) >= min;
    }
    return true;
  }
  function canGoNext(y,m){
    if(data.mode === 'specific'){
      const arr = data.open_dates || [];
      if(!arr.length) return false;
      const max = arr[arr.length-1].slice(0,7);
      const next = new Date(y, m, 1);
      return monthKey(next.getFullYear(), next.getMonth()+1) <= max;
    }
    if(data.mode === 'range'){
      if(!data.range_end) return true;
      const max = data.range_end.slice(0,7);
      const next = new Date(y, m, 1);
      return monthKey(next.getFullYear(), next.getMonth()+1) <= max;
    }
    return true;
  }

  function applySelected(newSel){
    sel = newSel;
    if($SelTxt) $SelTxt.textContent = sel;
    location.href = '?product_id=' + encodeURIComponent(data.product_id) + '&date=' + encodeURIComponent(sel);
  }

  function render(){
    $YM.textContent = viewY + '-' + pad(viewM);
    $Prev.disabled = !canGoPrev(viewY, viewM);
    $Next.disabled = !canGoNext(viewY, viewM);
    $Grid.innerHTML = '';

    const first = new Date(viewY, viewM-1, 1);
    const firstDay = first.getDay();
    const last = new Date(viewY, viewM, 0);
    const lastDate = last.getDate();

    for(let i=0;i<firstDay;i++){
      const ph = document.createElement('div');
      ph.style.height = '44px';
      $Grid.appendChild(ph);
    }

    for(let d=1; d<=lastDate; d++){
      const s = ymd(viewY, viewM, d);
      const av = isAvailable(s);

      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'dayBtn' + (av ? ' av' : ' off') + (s === sel ? ' sel' : '');
      btn.textContent = d;

      const dot = document.createElement('span');
      dot.className = 'dayDot';
      btn.appendChild(dot);

      if(av){
        btn.addEventListener('click', ()=> applySelected(s));
      }else{
        btn.disabled = true;
      }
      $Grid.appendChild(btn);
    }
  }

  $Prev.addEventListener('click', ()=>{
    if($Prev.disabled) return;
    const dt = new Date(viewY, viewM-2, 1);
    viewY = dt.getFullYear();
    viewM = dt.getMonth()+1;
    render();
  });
  $Next.addEventListener('click', ()=>{
    if($Next.disabled) return;
    const dt = new Date(viewY, viewM, 1);
    viewY = dt.getFullYear();
    viewM = dt.getMonth()+1;
    render();
  });

  render();
})();
</script>
<?php include __DIR__.'/_parts/footer.php'; ?>
