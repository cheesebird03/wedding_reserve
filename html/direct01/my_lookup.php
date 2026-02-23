<?php
require_once __DIR__.'/_inc.php';

$pdo = db();
$company_id = (int)($_POST['company_id'] ?? 0);
if($company_id !== (int)$company['id']){ http_response_code(403); exit; }

$code = strtoupper(trim($_POST['reserve_code'] ?? ''));
$name = trim($_POST['customer_name'] ?? '');
$tel  = trim($_POST['customer_tel'] ?? '');

$res = null;

if($code !== ''){
  $st = $pdo->prepare("
    SELECT r.*, p.title, s.slot_date, s.slot_time
    FROM reservations r
    JOIN products p ON p.id=r.product_id
    JOIN slots s ON s.id=r.slot_id
    WHERE r.company_id=? AND r.reserve_code=?
    ORDER BY r.id DESC LIMIT 1
  ");
  $st->execute([(int)$company['id'], $code]);
  $res = $st->fetch();
}else if($name !== '' && $tel !== ''){
  $st = $pdo->prepare("
    SELECT r.*, p.title, s.slot_date, s.slot_time
    FROM reservations r
    JOIN products p ON p.id=r.product_id
    JOIN slots s ON s.id=r.slot_id
    WHERE r.company_id=? AND r.customer_name=? AND r.customer_tel=?
    ORDER BY r.id DESC LIMIT 1
  ");
  $st->execute([(int)$company['id'], $name, $tel]);
  $res = $st->fetch();
}

function status_label($s){
  $s = (string)$s;
  if($s==='done') return ['예약확정','ok'];
  if($s==='cancelled') return ['예약취소','full'];
  return ['입금대기','wait'];
}

$page_title = ($company['name'].' 예약조회');
$page_head = '<style>
  .wrap{padding:18px 14px;}
  .card{max-width:520px;margin:0 auto;}
  .topbar{display:flex;align-items:center;gap:10px;margin-bottom:12px;}
  .back{width:40px;height:40px;border-radius:14px;border:1px solid var(--line);background:#fff;display:flex;align-items:center;justify-content:center;text-decoration:none;color:inherit;}
  .h1{font-size:18px;letter-spacing:-.4px;font-weight:600;}
  .panel{border:1px solid var(--line);border-radius:20px;background:rgba(255,255,255,.86);box-shadow:0 14px 36px rgba(15,23,42,.08);padding:16px;}
  .panel + .panel{margin-top:12px;}
  .secTitle{font-size:13px;font-weight:600;letter-spacing:-.2px;margin-bottom:10px;}
  .tbl{width:100%;border:1px solid rgba(226,232,240,.9);border-radius:16px;overflow:hidden;background:#fff;}
  .row{display:flex;justify-content:space-between;gap:10px;padding:12px 12px;border-top:1px solid rgba(226,232,240,.8);align-items:center;}
  .row:first-child{border-top:0;}
  .k{font-size:12px;color:var(--muted);font-weight:500;white-space:nowrap;}
  .v{font-size:13px;color:var(--text);font-weight:600;white-space:nowrap;}
  .v.mono{font-variant-numeric:tabular-nums;}
  .btnRow{display:flex;gap:10px;margin-top:12px;}
  .btnRow a,.btnRow button{flex:1;height:46px;}
  .btnLight{border:1px solid var(--line);background:#fff;color:inherit;}
  .btnLight:hover{background:rgba(15,23,42,.03);}
  .copyBtn{display:inline-flex;align-items:center;gap:8px;border:1px solid var(--line);background:rgba(248,250,252,.9);height:34px;padding:0 12px;border-radius:999px;font-weight:600;font-size:12px;cursor:pointer;}
  .copyBtn svg{width:16px;height:16px;opacity:.85;}
  .pill{display:inline-flex;align-items:center;gap:6px;border:1px solid var(--line);background:rgba(248,250,252,.9);border-radius:999px;padding:4px 10px;font-size:12px;font-weight:600;}
  .pill.ok{border-color:rgba(16,185,129,.35);background:rgba(16,185,129,.08);color:#065f46;}
  .pill.full{border-color:rgba(239,68,68,.35);background:rgba(239,68,68,.08);color:#7f1d1d;}
  .pill.wait{border-color:rgba(234,179,8,.35);background:rgba(234,179,8,.10);color:#7c5b00;}
  .noticeBox{border:1px solid var(--line);border-radius:18px;background:rgba(255,255,255,.75);padding:14px;color:var(--muted);font-weight:500;line-height:1.6;}
  .noticeBox.err{color:#b91c1c;border-color:rgba(239,68,68,.25);background:rgba(239,68,68,.06);}
  .toast{position:fixed;left:50%;transform:translateX(-50%);bottom:22px;z-index:60;background:rgba(17,24,39,.92);color:#fff;padding:10px 14px;border-radius:999px;font-weight:600;font-size:13px;display:none;}
</style>';
include __DIR__.'/_parts/head.php';
?>

<div class="wrap">
  <div class="card">
    <div class="topbar">
      <a class="back" href="./my.php" aria-label="뒤로">←</a>
      <div class="h1">내 예약 정보</div>
    </div>

    <?php if(!$res){ ?>
      <div class="panel">
        <div class="noticeBox err">예약 정보를 찾지 못했습니다. 입력 정보를 확인해 주세요.</div>
        <div class="btnRow">
          <a class="btn btnPrimary" href="./my.php">다시 조회</a>
          <a class="btn btnLight" href="./index.php">홈으로</a>
        </div>
      </div>
    <?php } else { ?>

      <?php
        $time = substr((string)$res['slot_time'],0,5);
        $dtText = $res['slot_date'].' '.$time;
        [$stTxt, $stCls] = status_label($res['status'] ?? 'reserved');
        $canCancel = ((string)$res['status'] === 'reserved');
      ?>

      <div class="panel">
        <div class="secTitle">예약 상세 정보</div>
        <div class="tbl">
          <div class="row">
            <div class="k">예약번호</div>
            <div class="v mono" style="display:flex;gap:10px;align-items:center;">
              <span><?=h($res['reserve_code'])?></span>
              <button type="button" class="copyBtn" data-copy="<?=h($res['reserve_code'])?>">
                <svg viewBox="0 0 24 24"><path d="M16 1H4c-1.1 0-2 .9-2 2v12h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/></svg>
                복사
              </button>
            </div>
          </div>

          <div class="row"><div class="k">상품</div><div class="v"><?=h($res['title'])?></div></div>
          <div class="row"><div class="k">예약날짜/시간</div><div class="v mono"><?=h($dtText)?></div></div>
          <div class="row"><div class="k">예약자명</div><div class="v"><?=h($res['customer_name'])?></div></div>
          <div class="row"><div class="k">연락처</div><div class="v mono"><?=h($res['customer_tel'])?></div></div>
          <div class="row"><div class="k">이메일</div><div class="v"><?=h($res['customer_email'] ?: '-')?></div></div>
          <div class="row"><div class="k">예식 예정일</div><div class="v mono"><?=h(!empty($res['wedding_date']) ? $res['wedding_date'] : '-')?></div></div>
        </div>

        <div class="btnRow">
          <a class="btn" href="./index.php" style="font-size:14px">홈으로</a>

          <?php if($canCancel){ ?>
            <form method="post" action="./reservation_update.php" onsubmit="return confirm('예약을 취소할까요?');" style="margin:0;width:50%">
              <input type="hidden" name="mode" value="cancel">
              <input type="hidden" name="company_id" value="<?=h((int)$company['id'])?>">
              <input type="hidden" name="reserve_code" value="<?=h($res['reserve_code'])?>">
              <button type="submit" class="btn">예약취소</button>
            </form>
          <?php } else { ?>
            <button type="button" class="btn" disabled style="width:50%">예약취소</button>
          <?php } ?>
        </div>

      </div>
    <?php } ?>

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
</script>

<?php include __DIR__.'/_parts/footer.php'; ?>
