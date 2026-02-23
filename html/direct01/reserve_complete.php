<?php
require_once __DIR__.'/_inc.php';
$pdo = db();

$code = strtoupper(trim($_GET['code'] ?? ''));
if($code===''){ http_response_code(404); exit('Not found'); }

// 예약 + 슬롯 + 상품 같이 조회 (회사 검증 포함)
$st = $pdo->prepare("
  SELECT r.*, s.slot_date, s.slot_time, p.title AS product_title
  FROM reservations r
  JOIN slots s ON s.id=r.slot_id
  JOIN products p ON p.id=r.product_id
  WHERE r.reserve_code=? AND r.company_id=? 
  LIMIT 1
");
$st->execute([$code, (int)$company['id']]);
$r = $st->fetch();
if(!$r){ http_response_code(404); exit('Not found'); }

$time = substr((string)$r['slot_time'], 0, 5);
$dtText = $r['slot_date'].' '.$time;


?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>예약 완료</title>
  <link rel="stylesheet" href="/_assets/common.css">
  <script src="/_assets/common.js"></script>
  <style>
    .wrap{padding:18px 14px;}
    .card{max-width:520px;margin:0 auto;}
    .topbar{display:flex;align-items:center;gap:10px;margin-bottom:12px;}
    .back{width:40px;height:40px;border-radius:14px;border:1px solid var(--line);background:#fff;display:flex;align-items:center;justify-content:center;text-decoration:none;color:inherit;}
    .h1{font-size:18px;letter-spacing:-.4px;font-weight:600;}
    .panel{border:1px solid var(--line);border-radius:20px;background:rgba(255,255,255,.86);box-shadow:0 14px 36px rgba(15,23,42,.08);padding:16px;}
    .panel + .panel{margin-top:12px;}
    .center{display:flex;flex-direction:column;align-items:center;text-align:center;gap:10px;}
    .check{width:44px;height:44px;border-radius:999px;background:rgba(34,197,94,.18);display:flex;align-items:center;justify-content:center;}
    .check svg{width:22px;height:22px;fill:#16a34a;}
    .title{font-size:16px;font-weight:600;letter-spacing:-.3px;}
    .sub{font-size:12px;color:var(--muted);line-height:1.5;font-weight:500;}
    .secTitle{font-size:13px;font-weight:600;letter-spacing:-.2px;margin-bottom:10px;}
    .tbl{width:100%;border:1px solid rgba(226,232,240,.9);border-radius:16px;overflow:hidden;background:#fff;}
    .row{display:flex;justify-content:space-between;gap:10px;padding:12px 12px;border-top:1px solid rgba(226,232,240,.8);align-items:center;}
    .row:first-child{border-top:0;}
    .k{font-size:12px;color:var(--muted);font-weight:500;white-space:nowrap;}
    .v{font-size:13px;color:var(--text);font-weight:600;white-space:nowrap;}
    .v.mono{font-variant-numeric:tabular-nums;}
    .copyBtn{display:inline-flex;align-items:center;gap:8px;border:1px solid var(--line);background:rgba(248,250,252,.9);height:34px;padding:0 12px;border-radius:999px;font-weight:600;font-size:12px;cursor:pointer;}
    .copyBtn svg{width:16px;height:16px;opacity:.85;}
    .btnRow{display:flex;gap:10px;margin-top:12px;}
    .btnRow a{flex:1;height:46px;}
    .btnLight{border:1px solid var(--line);background:#fff;color:inherit;}
    .btnLight:hover{background:rgba(15,23,42,.03);}
    .toast{position:fixed;left:50%;transform:translateX(-50%);bottom:22px;z-index:60;background:rgba(17,24,39,.92);color:#fff;padding:10px 14px;border-radius:999px;font-weight:600;font-size:13px;display:none;}
    .smallBtn{width:100%;height:44px;margin-top:12px;border-radius:14px;border:1px solid var(--line);background:#fff;font-weight:600;}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="topbar">
        <a class="back" href="javascript:history.back()" aria-label="뒤로">←</a>
        <div class="h1">예약 완료</div>
      </div>

      <div class="panel">
        <div class="center">
          <div class="check" aria-hidden="true">
            <svg viewBox="0 0 24 24"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>
          </div>
          <div class="title">예약이 접수되었습니다</div>
          
        </div>
      </div>

      <div class="panel">
        <div class="secTitle">예약 상세 정보</div>
        <div class="tbl">
          <div class="row"><div class="k">상품</div><div class="v"><?=h($r['product_title'] ?? '')?></div></div>
          <div class="row"><div class="k">예약자명</div><div class="v"><?=h($r['customer_name'] ?? '')?></div></div>
          <div class="row"><div class="k">예약날짜/시간</div><div class="v mono"><?=h($dtText)?></div></div>
          <div class="row"><div class="k">연락처</div><div class="v mono"><?=h($r['customer_tel'] ?? '')?></div></div>
          <div class="row"><div class="k">이메일</div><div class="v"><?=h($r['customer_email'] ?: '-')?></div></div>
          <div class="row"><div class="k">예식 예정일</div><div class="v mono"><?=h(($r['wedding_date'] ?? '') !== '' ? $r['wedding_date'] : '-')?></div></div>
        
          <div class="row">
            <div class="k">예약번호</div>
            <div class="v mono" style="display:flex;gap:10px;align-items:center;">
              <span><?=h($code)?></span>
              <button type="button" class="copyBtn" data-copy="<?=h($code)?>">
                <svg viewBox="0 0 24 24"><path d="M16 1H4c-1.1 0-2 .9-2 2v12h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>
                복사
              </button>
            </div>
          </div>
        </div>

        <div class="btnRow">
          <a class="btn btnPrimary" href="./my.php">예약 조회하기</a>
          <a class="btn btnLight" href="./index.php">홈으로</a>
        </div>
      </div>

    </div>
  </div>

  <div class="toast" id="toast">복사 완료</div>

<script>
const toast = document.getElementById('toast');
let t=null;
function showToast(msg){
  toast.textContent = msg || '복사 완료';
  toast.style.display='block';
  clearTimeout(t);
  t=setTimeout(()=>toast.style.display='none', 1200);
}
async function copyText(txt){
  try{ await navigator.clipboard.writeText(txt); return true; }
  catch(e){
    try{
      const ta=document.createElement('textarea');
      ta.value=txt; ta.style.position='fixed'; ta.style.left='-9999px';
      document.body.appendChild(ta); ta.select();
      document.execCommand('copy'); document.body.removeChild(ta);
      return true;
    }catch(e2){ return false; }
  }
}
document.querySelectorAll('[data-copy]').forEach(btn=>{
  btn.addEventListener('click', async ()=>{
    const v = btn.getAttribute('data-copy') || '';
    const ok = await copyText(v);
    showToast(ok ? '복사 완료' : '복사 실패');
  });
});
document.getElementById('copyAll')?.addEventListener('click', async ()=>{
  const txt = `결제수단: <?=h($pay_method)?>\n은행: <?=h($pay_bank)?>\n계좌번호: <?=h($pay_account)?>\n예금주: <?=h($pay_holder)?>`;
  const ok = await copyText(txt);
  showToast(ok ? '계좌정보 전체 복사 완료' : '복사 실패');
});
</script>
</body>
</html>
