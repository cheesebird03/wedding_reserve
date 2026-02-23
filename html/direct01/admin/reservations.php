<?php
require_once __DIR__.'/../_inc.php';
require_admin((int)$company['id']);
$pdo = db();

function q($k,$d=''){ return isset($_GET[$k]) ? trim((string)$_GET[$k]) : $d; }

$products = get_active_products((int)$company['id']);

$f_product = (int)q('product_id','0');
$f_date    = q('date','');
$f_status  = q('status','');
$f_q       = q('q','');
$page      = max(1, (int)q('page','1'));
$per       = 30;
$off       = ($page-1)*$per;

$where = ["r.company_id=?"];
$args  = [(int)$company['id']];

if($f_product>0){ $where[]="r.product_id=?"; $args[]=$f_product; }
if($f_status!==''){ $where[]="r.status=?"; $args[]=$f_status; }
if($f_date!==''){ $where[]="s.slot_date=?"; $args[]=$f_date; }
if($f_q!==''){
  $where[]="(r.reserve_code LIKE ? OR r.customer_name LIKE ? OR r.customer_tel LIKE ? OR r.customer_email LIKE ?)";
  $like = '%'.$f_q.'%';
  array_push($args,$like,$like,$like,$like);
}
$whereSql = 'WHERE '.implode(' AND ',$where);

$cntSt = $pdo->prepare("
  SELECT COUNT(*) AS cnt
  FROM reservations r
  JOIN products p ON p.id=r.product_id
  JOIN slots s ON s.id=r.slot_id
  $whereSql
");
$cntSt->execute($args);
$total = (int)$cntSt->fetch()['cnt'];
$pages = max(1, (int)ceil($total/$per));

$st = $pdo->prepare("
  SELECT r.*, p.title AS product_title, s.slot_date, s.slot_time, s.capacity,
    (SELECT COUNT(*) FROM reservations rr WHERE rr.slot_id=s.id AND rr.status='reserved') AS reserved_cnt
  FROM reservations r
  JOIN products p ON p.id=r.product_id
  JOIN slots s ON s.id=r.slot_id
  $whereSql
  ORDER BY r.id DESC
  LIMIT $per OFFSET $off
");
$st->execute($args);
$list = $st->fetchAll();

$msg = q('msg','');
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>예약자 관리</title>
  <link rel="stylesheet" href="/_assets/common.css">
  <style>
    /* ✅ font-weight 600 통일(600 이상 금지) */
    body{font-weight:400;}
    .h1,.btn,.cellBtn,.cellInput,thead th,.codeBtn,.pill{font-weight:600;}

    .card{width:min(1250px,100%);}
    .topRow{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px;}
    .h1{font-size:18px;letter-spacing:-.4px;}
    .bar{display:flex;gap:8px;flex-wrap:wrap;align-items:center;}
    .bar .input,.bar select{height:38px;}
    .bar .btn{height:38px;width:auto;padding:6px 14px;}
    .panel{background:var(--card);border:1px solid var(--line);border-radius:22px;box-shadow:0 14px 36px rgba(15,23,42,.08);padding:14px;}
    .msg{padding:10px 12px;border:1px solid var(--line);border-radius:14px;background:rgba(255,255,255,.75);font-size:13px;margin-bottom:10px;}
    .mini{font-size:12px;color:var(--muted);font-weight:500;}

    .tools{display:flex;gap:8px;flex-wrap:wrap;align-items:center;justify-content:flex-end;}
    .tools .btn{height:38px;width:auto;padding:6px 14px;}

    /* ✅ 테이블: 한 줄 유지 + 컬럼 폭 넉넉하게 + 가로 스크롤 */
    .tblWrap{overflow:auto;border:1px solid var(--line);border-radius:18px;background:#fff;}
    table{border-collapse:separate;border-spacing:0;width:100%;min-width:1420px;table-layout:auto;}
    thead th{position:sticky;top:0;background:rgba(248,250,252,.96);backdrop-filter:blur(8px);border-bottom:1px solid var(--line);text-align:left;font-size:12px;color:var(--muted);letter-spacing:-.1px;padding:12px 12px;white-space:nowrap;}
    tbody td{border-bottom:1px solid rgba(226,232,240,.75);padding:10px 12px;vertical-align:middle;white-space:nowrap;}
    tbody tr:hover{background:rgba(15,23,42,.02);}

    /* column widths */
    thead th:nth-child(1), tbody td:nth-child(1){min-width:170px;}
    thead th:nth-child(2), tbody td:nth-child(2){min-width:260px;}
    thead th:nth-child(3), tbody td:nth-child(3){min-width:360px;}
    thead th:nth-child(4), tbody td:nth-child(4){min-width:120px;}
    thead th:nth-child(5), tbody td:nth-child(5){min-width:160px;}
    thead th:nth-child(6), tbody td:nth-child(6){min-width:170px;}
    thead th:nth-child(7), tbody td:nth-child(7){min-width:220px;}
    thead th:nth-child(8), tbody td:nth-child(8){min-width:180px;}
    thead th:nth-child(9), tbody td:nth-child(9){min-width:150px;}
    thead th:nth-child(10), tbody td:nth-child(10){min-width:120px;}

    .pill{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line);background:rgba(248,250,252,.9);border-radius:999px;padding:4px 10px;font-size:12px;}
    .pill.ok{border-color:rgba(16,185,129,.35);background:rgba(16,185,129,.08);color:#065f46;}
    .pill.full{border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.08);color:#7f1d1d;}

    .cellInput{height:34px;border-radius:12px;border:1px solid var(--line);padding:0 10px;outline:none;width:auto;min-width:140px;}
    .cellInput:focus{box-shadow:0 0 0 4px rgba(59,130,246,.12);border-color:rgba(59,130,246,.35);}
    .cellBtn{height:34px;border-radius:12px;border:1px solid var(--line);background:rgba(255,255,255,.85);padding:0 12px;width:auto;}
    .cellBtn.primary{background:rgba(15,23,42,.92);color:#fff;border-color:rgba(15,23,42,.92);}

    .rowForm{display:flex;gap:8px;align-items:center;flex-wrap:nowrap;}

    .pager{display:flex;gap:8px;align-items:center;justify-content:flex-end;margin-top:10px;flex-wrap:wrap;}
    .pager a{display:inline-flex;align-items:center;justify-content:center;height:34px;min-width:34px;padding:0 10px;border:1px solid var(--line);border-radius:12px;background:#fff;font-weight:600;color:inherit;text-decoration:none;}
    .pager a.on{background:rgba(15,23,42,.92);border-color:rgba(15,23,42,.92);color:#fff;}

    /* ✅ 예약번호 클릭 복사 */
    .codeBtn{display:inline-flex;align-items:center;gap:8px;border:0;background:transparent;padding:0;cursor:pointer;color:inherit;}
    .codeBtn .copyIcon{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:10px;border:1px solid var(--line);background:rgba(255,255,255,.8);font-size:12px;}
    .codeBtn:hover .copyIcon{background:rgba(15,23,42,.04);}
    .toast{position:fixed;left:50%;transform:translateX(-50%);bottom:22px;z-index:60;background:rgba(17,24,39,.92);color:#fff;padding:10px 14px;border-radius:999px;font-weight:600;font-size:13px;display:none;}

    /* modal */
    .modal{position:fixed;inset:0;z-index:50;display:none;align-items:center;justify-content:center;padding:16px;}
    .modal.open{display:flex;}
    .modalBack{position:absolute;inset:0;background:rgba(2,6,23,.55);backdrop-filter:blur(6px);}
    .modalCard{position:relative;z-index:1;width:min(860px,100%);background:rgba(255,255,255,.92);border:1px solid rgba(226,232,240,.9);border-radius:26px;box-shadow:0 30px 90px rgba(15,23,42,.22);overflow:hidden;}
    .modalHead{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:14px;border-bottom:1px solid rgba(226,232,240,.8);}
    .modalTitle{font-size:16px;letter-spacing:-.3px;font-weight:600;}
    .modalClose{height:36px;width:36px;border-radius:12px;border:1px solid var(--line);background:#fff;font-weight:600;}
    .modalBody{padding:14px;}
    .gridForm{display:grid;grid-template-columns:1fr 1fr;gap:10px;}
    @media(max-width:860px){.gridForm{grid-template-columns:1fr;}}
    .modalFoot{display:flex;gap:10px;justify-content:flex-end;padding:14px;border-top:1px solid rgba(226,232,240,.8);background:rgba(248,250,252,.75);}
    .note{padding:10px 12px;border:1px solid rgba(226,232,240,.9);border-radius:16px;background:rgba(248,250,252,.85);font-size:12px;color:var(--muted);font-weight:500;line-height:1.5;margin-bottom:12px;}
  </style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="topRow">
      <div class="h1">예약자 관리</div>
      <div class="tools">
        <button class="btn btnPrimary" type="button" id="openAdd">예약자 추가</button>
        <!-- <a class="btn" href="./products_list.php" style="width:auto;">상품관리</a> -->
        <!-- <a class="btn" href="./reservations_export.php?fmt=csv" style="width:auto;">CSV 다운로드</a> -->
        <a class="btn" href="./reservations_export.php?fmt=xls" style="width:auto;">엑셀 XLS 다운로드</a>
      </div>
    </div>

    <div class="panel">
      <?php if($msg!==''){ ?><div class="msg"><?=h($msg)?></div><?php } ?>

      <form class="bar" method="get" action="">
        <select class="input" name="product_id">
          <option value="0">전체 상품</option>
          <?php foreach($products as $pp){ ?>
            <option value="<?=h($pp['id'])?>" <?=((int)$pp['id']===$f_product?'selected':'')?>><?=h($pp['title'])?></option>
          <?php } ?>
        </select>

        <input class="input" type="date" name="date" value="<?=h($f_date)?>" style="width:170px;">
        <select class="input" name="status" style="width:150px;">
          <option value="">전체 상태</option>
          <option value="reserved" <?=($f_status==='reserved'?'selected':'')?>>reserved</option>
          <option value="cancelled" <?=($f_status==='cancelled'?'selected':'')?>>cancelled</option>
          <option value="done" <?=($f_status==='done'?'selected':'')?>>done</option>
        </select>

        <input class="input" name="q" value="<?=h($f_q)?>" placeholder="예약번호/이름/연락처/이메일 검색" style="width:260px;">
        <button class="btn" type="submit">필터 적용</button>
      </form>

      <div class="hr" style="margin:12px 0;"></div>

      <div class="tblWrap">
        <table>
          <thead>
            <tr>
              <th>예약번호</th>
              <th>상품</th>
              <th>일자/시간</th>
              <th>정원</th>
              <th>예약자</th>
              <th>연락처</th>
              <th>이메일</th>
              <th>예식예정일</th>
              <th>상태</th>
              <th style="text-align:right;">액션</th>
            </tr>
          </thead>
          <tbody>
          <?php if(!$list){ ?>
            <tr><td colspan="10" style="padding:18px;color:var(--muted);font-weight:500;">예약 데이터가 없습니다.</td></tr>
          <?php } ?>

          <?php foreach($list as $r){
            $cap = (int)$r['capacity'];
            $reserved = (int)$r['reserved_cnt'];
            $is_full = $reserved >= $cap;
            $pillCls = $is_full ? 'full' : 'ok';
            $pillTxt = $reserved.'/'.$cap;
            $time = substr((string)$r['slot_time'],0,5);
          ?>
            <tr>
              <td>
                <button type="button" class="codeBtn" data-copy="<?=h($r['reserve_code'])?>">
                  <span class="code"><?=h($r['reserve_code'])?></span>
                  <span class="copyIcon">⧉</span>
                </button>
                <div class="mini">#<?=h((int)$r['id'])?></div>
              </td>

              <td>
                <div style="font-weight:600;"><?=h($r['product_title'])?></div>
                <div class="mini">product_id: <?=h((int)$r['product_id'])?></div>
              </td>

              <td>
                <form class="rowForm" method="post" action="./reservation_admin_save.php">
                  <input type="hidden" name="mode" value="update">
                  <input type="hidden" name="company_id" value="<?=h((int)$company['id'])?>">
                  <input type="hidden" name="id" value="<?=h((int)$r['id'])?>">
                  <input type="hidden" name="return" value="<?=h($_SERVER['REQUEST_URI'] ?? './reservations.php')?>">
                  <input type="hidden" name="product_id" value="<?=h((int)$r['product_id'])?>">

                  <input class="cellInput" type="date" name="slot_date" value="<?=h($r['slot_date'])?>" style="min-width:160px;">
                  <select class="cellInput js-slotSel" name="slot_id" data-product="<?=h((int)$r['product_id'])?>" style="min-width:170px;">
                    <option value="<?=h((int)$r['slot_id'])?>"><?=h($r['slot_date'])?> <?=h($time)?> (현재)</option>
                  </select>
                  <button class="cellBtn js-loadSlots" type="button">시간불러오기</button>
              </td>

              <td>
                <span class="pill <?=$pillCls?>"><?=$pillTxt?></span>
                <div class="mini" style="margin-top:6px;"><?= $is_full ? '마감' : '예약가능' ?></div>
              </td>

              <td><input class="cellInput" name="customer_name" value="<?=h($r['customer_name'])?>" required></td>
              <td><input class="cellInput js-phone" name="customer_tel" value="<?=h($r['customer_tel'])?>" required></td>
              <td><input class="cellInput" name="customer_email" value="<?=h($r['customer_email'] ?? '')?>"></td>
              <td><input class="cellInput" name="wedding_date" value="<?=h($r['wedding_date'] ?? '')?>"></td>

              <td>
                <select class="cellInput" name="status" style="min-width:140px;">
                  <option value="reserved" <?=($r['status']==='reserved'?'selected':'')?>>reserved</option>
                  <option value="cancelled" <?=($r['status']==='cancelled'?'selected':'')?>>cancelled</option>
                  <option value="done" <?=($r['status']==='done'?'selected':'')?>>done</option>
                </select>
              </td>

              <td style="text-align:right;">
                <button class="cellBtn primary" type="submit">저장</button>
                </form>
              </td>
            </tr>
          <?php } ?>
          </tbody>
        </table>
      </div>

      <div class="pager">
        <?php
          $baseQ = $_GET;
          for($i=1;$i<=$pages;$i++){
            if($i===1 || $i===$pages || abs($i-$page)<=2){
              $baseQ['page']=$i;
              $href='?'.http_build_query($baseQ);
              echo '<a class="'.($i===$page?'on':'').'" href="'.h($href).'">'.$i.'</a>';
            }
          }
        ?>
      </div>

    </div>
  </div>
</div>

<!-- 예약자 추가 모달 -->
<div class="modal" id="addModal" aria-hidden="true">
  <div class="modalBack" data-close="1"></div>
  <div class="modalCard" role="dialog" aria-modal="true" aria-labelledby="addTitle">
    <div class="modalHead">
      <div class="modalTitle" id="addTitle">예약자 추가</div>
      <button type="button" class="modalClose" id="closeAdd" aria-label="닫기">✕</button>
    </div>

    <form method="post" action="./reservation_admin_save.php" id="addForm">
      <input type="hidden" name="mode" value="create">
      <input type="hidden" name="company_id" value="<?=h((int)$company['id'])?>">
      <input type="hidden" name="return" value="<?=h($_SERVER['REQUEST_URI'] ?? './reservations.php')?>">

      <div class="modalBody">
        <div class="note">모달이 열리면 “오늘/가장 가까운 예약 가능 일자”로 자동 세팅되고, 상품/날짜 변경 시 자동으로 시간이 갱신됩니다.</div>

        <div class="gridForm">
          <select class="cellInput" name="product_id" id="add_product" required>
            <?php foreach($products as $pp){ ?>
              <option value="<?=h($pp['id'])?>"><?=h($pp['title'])?></option>
            <?php } ?>
          </select>

          <input class="cellInput" type="date" name="slot_date" id="add_date" value="<?=h(date('Y-m-d'))?>" required>

          <select class="cellInput" name="slot_id" id="add_slot" required>
            <option value="">시간 선택</option>
          </select>

          <select class="cellInput" name="status" id="add_status" required>
            <option value="reserved" selected>reserved</option>
            <option value="cancelled">cancelled</option>
            <option value="done">done</option>
          </select>

          <input class="cellInput" name="customer_name" placeholder="예약자명*" required>
          <input class="cellInput js-phone" name="customer_tel" placeholder="연락처*" required>
          <input class="cellInput" name="customer_email" placeholder="이메일(선택)">
          <input class="cellInput" name="wedding_date" placeholder="예식예정일(선택)">
        </div>
      </div>

      <div class="modalFoot">
        <button type="button" class="cellBtn" data-close="1">취소</button>
        <button type="submit" class="cellBtn primary">추가</button>
      </div>
    </form>
  </div>
</div>

<div class="toast" id="toast">복사 완료</div>

<script>
async function fetchSlots(productId, dateStr){
  const url = './slots_api.php?product_id='+encodeURIComponent(productId)+'&date='+encodeURIComponent(dateStr);
  const res = await fetch(url, {headers:{'Accept':'application/json'}});
  if(!res.ok) throw new Error('slots api error');
  return await res.json();
}

function fillSlotSelect(sel, slots){
  sel.innerHTML = '';
  const opt0 = document.createElement('option');
  opt0.value = '';
  opt0.textContent = slots && slots.length ? '시간 선택' : '예약 가능한 시간이 없습니다';
  sel.appendChild(opt0);

  let firstEnabled = null;
  (slots || []).forEach(s=>{
    const o = document.createElement('option');
    o.value = s.id;
    o.textContent = s.label + (s.full ? ' (마감)' : '');
    o.disabled = !!s.full;
    sel.appendChild(o);
    if(!o.disabled && firstEnabled === null) firstEnabled = o.value;
  });

  if(firstEnabled) sel.value = firstEnabled;
}

/* ✅ 가장 가까운 예약 가능 날짜 찾기(오늘부터 N일 탐색) */
function toYMD(d){
  const y = d.getFullYear();
  const m = String(d.getMonth()+1).padStart(2,'0');
  const dd= String(d.getDate()).padStart(2,'0');
  return y+'-'+m+'-'+dd;
}
let addLoadToken = 0;
async function setNearestDateAndLoadSlots(productId){
  const token = ++addLoadToken;
  const dateInput = document.getElementById('add_date');
  const slotSel = document.getElementById('add_slot');

  const start = new Date();
  const limitDays = 120;

  slotSel.innerHTML = '<option value="">불러오는 중…</option>';

  for(let i=0;i<limitDays;i++){
    if(token !== addLoadToken) return; // 취소
    const d = new Date(start.getTime());
    d.setDate(start.getDate()+i);
    const ymd = toYMD(d);

    try{
      const data = await fetchSlots(productId, ymd);
      const slots = (data && data.ok) ? data.slots : [];
      if(slots && slots.length){
        dateInput.value = ymd;
        fillSlotSelect(slotSel, slots);
        return;
      }
    }catch(e){
      // API 오류면 탐색 중단(무한루프 방지)
      break;
    }
  }
  if(token !== addLoadToken) return;
  dateInput.value = toYMD(new Date());
  fillSlotSelect(slotSel, []);
}

/* ✅ 특정 날짜로 시간만 갱신 */
async function loadSlotsForDate(productId, ymd){
  const token = ++addLoadToken;
  const slotSel = document.getElementById('add_slot');
  slotSel.innerHTML = '<option value="">불러오는 중…</option>';
  try{
    const data = await fetchSlots(productId, ymd);
    if(token !== addLoadToken) return;
    fillSlotSelect(slotSel, (data && data.ok) ? data.slots : []);
  }catch(e){
    if(token !== addLoadToken) return;
    fillSlotSelect(slotSel, []);
  }
}

/* ✅ 모달 open/close */
const modal = document.getElementById('addModal');
const openBtn = document.getElementById('openAdd');
const closeBtn = document.getElementById('closeAdd');
function openModal(){
  modal.classList.add('open');
  modal.setAttribute('aria-hidden','false');
  document.documentElement.style.overflow = 'hidden';

  // 모달 열릴 때: 오늘/가까운 날짜 자동
  const pid = document.getElementById('add_product').value;
  setNearestDateAndLoadSlots(pid);

  setTimeout(()=>{ document.getElementById('add_product')?.focus(); }, 0);
}
function closeModal(){
  modal.classList.remove('open');
  modal.setAttribute('aria-hidden','true');
  document.documentElement.style.overflow = '';
}
openBtn?.addEventListener('click', openModal);
closeBtn?.addEventListener('click', closeModal);
modal?.addEventListener('click', (e)=>{ if(e.target && e.target.getAttribute('data-close')==='1') closeModal(); });
document.addEventListener('keydown', (e)=>{ if(e.key==='Escape' && modal.classList.contains('open')) closeModal(); });

/* ✅ 모달: 상품/날짜 바꾸면 자동으로 시간 갱신(버튼 없음) */
document.getElementById('add_product')?.addEventListener('change', (e)=>{
  const pid = e.target.value;
  setNearestDateAndLoadSlots(pid);
});
document.getElementById('add_date')?.addEventListener('change', (e)=>{
  const pid = document.getElementById('add_product').value;
  loadSlotsForDate(pid, e.target.value);
});

/* ✅ 목록 테이블: 시간 불러오기(수정용) */
document.querySelectorAll('.js-loadSlots').forEach(btn=>{
  btn.addEventListener('click', async ()=>{
    const form = btn.closest('form');
    const dateInput = form.querySelector('input[name="slot_date"]');
    const sel = form.querySelector('.js-slotSel');
    const pid = sel.getAttribute('data-product');
    const dt  = dateInput.value;
    sel.innerHTML = '<option value="">불러오는 중…</option>';
    try{
      const data = await fetchSlots(pid, dt);
      const slots = (data && data.ok) ? data.slots : [];
      sel.innerHTML = '';
      const opt0 = document.createElement('option');
      opt0.value = '';
      opt0.textContent = slots.length ? '시간 선택' : '시간 없음';
      sel.appendChild(opt0);
      let firstEnabled = null;
      slots.forEach(s=>{
        const o = document.createElement('option');
        o.value = s.id;
        o.textContent = s.label + (s.full ? ' (마감)' : '');
        o.disabled = !!s.full;
        sel.appendChild(o);
        if(!o.disabled && firstEnabled === null) firstEnabled = o.value;
      });
      if(firstEnabled) sel.value = firstEnabled;
    }catch(e){
      sel.innerHTML = '<option value="">시간 불러오기 실패</option>';
    }
  });
});

/* ✅ 연락처 자동 하이픈 */
function formatPhone(v){
  const d = (v || '').replace(/\D/g,'').slice(0,11);
  if(!d) return '';
  if(d.startsWith('02')){
    if(d.length<=2) return d;
    if(d.length<=5) return d.slice(0,2)+'-'+d.slice(2);
    if(d.length<=9) return d.slice(0,2)+'-'+d.slice(2,5)+'-'+d.slice(5);
    return d.slice(0,2)+'-'+d.slice(2,6)+'-'+d.slice(6);
  }
  if(d.length<=3) return d;
  if(d.length<=7) return d.slice(0,3)+'-'+d.slice(3);
  return d.slice(0,3)+'-'+d.slice(3,7)+'-'+d.slice(7);
}
function attachPhone(el){
  el.addEventListener('input', ()=>{
    const cur = el.value;
    const f = formatPhone(cur);
    el.value = f;
  });
}
document.querySelectorAll('.js-phone').forEach(attachPhone);

/* ✅ 예약번호 클릭 복사 */
const toast = document.getElementById('toast');
let toastT = null;
function showToast(txt){
  if(!toast) return;
  toast.textContent = txt || '복사 완료';
  toast.style.display = 'block';
  clearTimeout(toastT);
  toastT = setTimeout(()=>{ toast.style.display='none'; }, 1200);
}
async function copyText(text){
  try{
    await navigator.clipboard.writeText(text);
    return true;
  }catch(e){
    try{
      const ta = document.createElement('textarea');
      ta.value = text;
      ta.style.position='fixed'; ta.style.left='-9999px';
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
      return true;
    }catch(e2){
      return false;
    }
  }
}
document.querySelectorAll('.codeBtn').forEach(btn=>{
  btn.addEventListener('click', async ()=>{
    const v = btn.getAttribute('data-copy') || '';
    const ok = await copyText(v);
    showToast(ok ? '예약번호 복사 완료' : '복사 실패');
  });
});
</script>
</body>
</html>
