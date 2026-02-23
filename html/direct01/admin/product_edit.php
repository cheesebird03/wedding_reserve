<?php
require_once __DIR__.'/../_inc.php';
require_admin((int)$company['id']);

$pdo = db();

$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$editing = null;
$gallery = [];
$pdp = null;
$psd = [];
$ptr = [];
$pcr = [];
$pco = [];
$msg = $_GET['msg'] ?? '';

if($edit_id > 0){
  $st = $pdo->prepare("SELECT * FROM products WHERE id=? AND company_id=? LIMIT 1");
  $st->execute([$edit_id, (int)$company['id']]);
  $editing = $st->fetch();

  if($editing){
    $stg = $pdo->prepare("SELECT * FROM product_gallery WHERE product_id=? ORDER BY sort_no ASC, id ASC");
    $stg->execute([(int)$editing['id']]);
    $gallery = $stg->fetchAll();

    $stp = $pdo->prepare("SELECT * FROM product_date_policy WHERE product_id=? LIMIT 1");
    $stp->execute([(int)$editing['id']]);
    $pdp = $stp->fetch();

    $std = $pdo->prepare("SELECT * FROM product_specific_dates WHERE product_id=? ORDER BY use_date ASC");
    $std->execute([(int)$editing['id']]);
    $psd = $std->fetchAll();

    $stt = $pdo->prepare("SELECT * FROM product_time_rules WHERE product_id=? ORDER BY day_type ASC, slot_time ASC");
    $stt->execute([(int)$editing['id']]);
    $ptr = $stt->fetchAll();

    $stc = $pdo->prepare("SELECT * FROM product_capacity_rules WHERE product_id=? ORDER BY day_type ASC, slot_time ASC");
    $stc->execute([(int)$editing['id']]);
    $pcr = $stc->fetchAll();

    $sto = $pdo->prepare("SELECT * FROM product_capacity_overrides WHERE product_id=? ORDER BY use_date ASC, slot_time ASC");
    $sto->execute([(int)$editing['id']]);
    $pco = $sto->fetchAll();
  }
}

function join_times($rows, $day_type){
  $out = [];
  foreach($rows as $r){
    if(($r['day_type'] ?? '') !== $day_type) continue;
    $out[] = substr((string)$r['slot_time'],0,5);
  }
  $out = array_values(array_unique($out));
  sort($out);
  return implode(',', $out);
}
function join_caps($rows, $day_type){
  $out = [];
  foreach($rows as $r){
    if(($r['day_type'] ?? '') !== $day_type) continue;
    $t = substr((string)$r['slot_time'],0,5);
    $out[] = $t.'='.(int)$r['capacity'];
  }
  return implode(',', $out);
}
function join_specific_dates($rows){
  $out = [];
  foreach($rows as $r){
    $d = $r['use_date'];
    $out[] = ((int)$r['is_open']===1) ? $d : '!'.$d;
  }
  return implode(',', $out);
}
function join_overrides($rows){
  $out = [];
  foreach($rows as $r){
    $d = $r['use_date'];
    $t = substr((string)$r['slot_time'],0,5);
    $open = (int)$r['is_open']===1;
    if(!$open){
      $out[] = $d.' '.$t.'=close';
    }else{
      if($r['capacity'] === null) $out[] = $d.' '.$t.'=open';
      else $out[] = $d.' '.$t.'='.(int)$r['capacity'];
    }
  }
  return implode(',', $out);
}

$dm = $editing['detail_mode'] ?? 'basic';
$date_mode = $pdp['mode'] ?? 'specific';
$day_filter = $pdp['day_filter'] ?? 'all';
$thumb_preview = $editing['thumb_url'] ?? '';
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title><?= $editing ? '상품 편집' : '상품 등록' ?></title>

  <link rel="stylesheet" href="/_assets/common.css">

  <link rel="stylesheet" href="https://uicdn.toast.com/editor/latest/toastui-editor.min.css">
  <script src="https://uicdn.toast.com/editor/latest/toastui-editor-all.min.js"></script>

  <style>
    .card{width:min(1040px,100%);}
    .msg{padding:10px 12px;border-radius:14px;border:1px solid var(--line);background:rgba(255,255,255,.78);font-size:13px;font-weight:900;}
    .panel{background:var(--card);border:1px solid var(--line);border-radius:22px;box-shadow:0 14px 36px rgba(15,23,42,.08);padding:16px;}
    .badge{display:inline-flex;align-items:center;gap:6px;height:28px;padding:0 10px;border-radius:999px;border:1px solid var(--line);background:rgba(255,255,255,.72);font-size:12px;font-weight:900;color:var(--muted);}
    .badge b{color:var(--text);}
    .subnav{position:sticky;top:10px;z-index:5;margin:12px 0;display:flex;gap:8px;flex-wrap:wrap;}
    .subnav .chip{height:34px;padding:0 12px;border-radius:999px;border:1px solid var(--line);background:rgba(255,255,255,.80);font-size:12px;font-weight:900;cursor:pointer;}
    .subnav .chip:hover{transform:translateY(-1px);}

    .sec{border:1px solid var(--line);border-radius:20px;background:rgba(255,255,255,.76);padding:14px;margin:12px 0;}
    .secTitle{display:flex;align-items:flex-end;justify-content:space-between;gap:10px;margin-bottom:10px;}
    .secTitle h3{margin:0;font-size:14px;font-weight:950;letter-spacing:-.6px;}
    .mini{font-size:12px;color:var(--muted);font-weight:850;line-height:1.6;}
    .note{padding:10px 12px;border-radius:16px;border:1px solid var(--line);background:linear-gradient(180deg,#fbfbfe,#f6f7fb);font-size:12px;color:var(--muted);font-weight:850;line-height:1.6;}

    /* 라인 정렬/간격 개선 */
    .form{display:flex;flex-direction:column;gap:14px;}
    .line{display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap;padding:6px 0;}
    .line .lab{width:140px;min-width:120px;font-size:12px;color:var(--muted);font-weight:900;letter-spacing:-.2px;padding-top:12px;}
    .line .ctl{flex:1;min-width:240px;display:flex;flex-direction:column;gap:8px;}
    .input{width:100%;height:44px;padding:0 14px;}
    select.input{height:44px;}
    textarea.input{height:110px;padding:12px 14px;resize:vertical;}
    .checkLine{display:flex;align-items:center;gap:8px;font-size:13px;font-weight:900;margin-top:6px;}

    /* 썸네일 미리보기 작게 */
    .thumbRow{display:grid;grid-template-columns:1fr 260px;gap:12px;align-items:start;}
    @media(max-width:760px){.thumbRow{grid-template-columns:1fr;}}
    .thumbPreview{border:1px solid var(--line);border-radius:16px;overflow:hidden;background:#fff;}
    .thumbPreview img{width:100%;height:160px;object-fit:cover;display:block;}

    /* 갤러리 */
    .gHead{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-top:8px;}
    .gGrid{display:grid;grid-template-columns:repeat(5,1fr);gap:8px;margin-top:8px;}
    @media(max-width:760px){.gGrid{grid-template-columns:repeat(3,1fr);}}
    .gItem{position:relative;border:1px solid var(--line);border-radius:14px;overflow:hidden;background:#fff;}
    .gItem img{width:100%;aspect-ratio:1/1;object-fit:cover;display:block;}
    .gDelForm{position:absolute;top:6px;right:6px;}
    .gDel{width:30px;height:30px;border-radius:999px;border:1px solid var(--line);background:rgba(255,255,255,.92);display:flex;align-items:center;justify-content:center;font-weight:900;cursor:pointer;box-shadow:0 6px 16px rgba(15,23,42,.10);}
    .gDel:hover{transform:translateY(-1px);}

    /* 저장 바 */
    .stickybar{position:sticky;bottom:10px;z-index:6;margin-top:12px;border:1px solid var(--line);border-radius:22px;background:rgba(255,255,255,.90);backdrop-filter:blur(10px);box-shadow:0 16px 42px rgba(15,23,42,.12);padding:10px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;}
    .stickybar .left{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}
    .stickybar .right{display:flex;align-items:center;gap:8px;flex-wrap:wrap;}
    .btnSm{height:38px;padding:0 14px;border-radius:999px;}
    .dangerZone{border-color:rgba(220,38,38,.22);background:rgba(255,245,245,.78);}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="topbar">
        <a class="back" href="./products_list.php" aria-label="뒤로">←</a>
        <div class="h1"><?= $editing ? '상품 편집' : '상품 등록' ?></div>
        <div style="margin-left:auto;"></div>
        <?php if($editing){ ?>
          <a class="btn btnSm" href="../product.php?id=<?=h($editing['id'])?>" target="_blank" rel="noopener" style="width:auto;">완성 페이지</a>
        <?php } ?>
        <a class="btn btnSm" href="./products_list.php" style="width:auto;">목록</a>
        <a class="btn btnSm" href="./logout.php" style="width:auto;">로그아웃</a>
      </div>

      <?php if($msg){ ?><div class="msg"><?=h($msg)?></div><?php } ?>

      <div class="panel">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
          <div class="badge">업체: <b><?=h($company['name'])?></b></div>
          <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <?php if($editing){ ?><div class="badge">상품 ID: <b><?=h($editing['id'])?></b></div><?php } ?>
          </div>
        </div>

        <div class="subnav" aria-label="섹션 이동">
          <button type="button" class="chip" data-to="#sec_product">상품</button>
          <button type="button" class="chip" data-to="#sec_detail">상세</button>
          <button type="button" class="chip" data-to="#sec_date">일자</button>
          <button type="button" class="chip" data-to="#sec_time">시간</button>
          <button type="button" class="chip" data-to="#sec_cap">인원</button>
          <button type="button" class="chip" data-to="#sec_override">오버라이드</button>
          <?php if($editing){ ?><button type="button" class="chip" data-to="#sec_delete">삭제</button><?php } ?>
        </div>

        <form id="productForm" class="form" method="post" action="./product_save.php" enctype="multipart/form-data" data-form="product">
          <input type="hidden" name="mode" value="<?= $editing ? 'update_all' : 'create_all' ?>">
          <?php if($editing){ ?><input type="hidden" name="id" value="<?=h($editing['id'])?>"><?php } ?>

          <section class="sec" id="sec_product">
            <div class="secTitle">
              <h3>상품 기본</h3>
              <div class="mini">필수: 상품명</div>
            </div>

            <div class="line"><div class="lab">상품명</div><div class="ctl"><input class="input" name="title" required value="<?=h($editing['title'] ?? '')?>" placeholder="예: 2026 얼리버드 본식 패키지"></div></div>
            <div class="line"><div class="lab">한줄소개</div><div class="ctl"><input class="input" name="subtitle" value="<?=h($editing['subtitle'] ?? '')?>" placeholder="예: 선착순 10팀 한정"></div></div>

            <div class="line">
              <div class="lab">노출</div>
              <div class="ctl">
                <?php $ia = isset($editing['is_active']) ? (int)$editing['is_active'] : 1; ?>
                <select class="input" name="is_active">
                  <option value="1" <?=($ia===1?'selected':'')?>>노출</option>
                  <option value="0" <?=($ia===0?'selected':'')?>>비노출</option>
                </select>
              </div>
            </div>

            <div class="line">
              <div class="lab">상세 방식</div>
              <div class="ctl">
                <select class="input" name="detail_mode" id="detail_mode">
                  <option value="basic" <?=($dm==='basic'?'selected':'')?>>기본(설명+갤러리)</option>
                  <option value="landing" <?=($dm==='landing'?'selected':'')?>>랜딩(에디터)</option>
                </select>
                <div class="mini">랜딩 방식은 에디터로 자유롭게 구성할 수 있어요.</div>
              </div>
            </div>

            <div class="line">
              <div class="lab">썸네일</div>
              <div class="ctl">
                <div class="thumbRow">
                  <div>
                    <input class="input" type="file" name="thumb_file" id="thumb_file" accept="image/*">
                    <div class="mini">선택하면 즉시 미리보기 갱신 · 저장하면 업로드됩니다</div>
                  </div>
                  <div>
                    <div class="thumbPreview" id="thumb_preview_box" style="<?=($thumb_preview?'':'display:none;')?>">
                      <img id="thumb_preview_img" src="<?=h($thumb_preview)?>" alt="">
                    </div>
                    <div class="note" id="thumb_empty_box" style="<?=($thumb_preview?'display:none;':'')?>">썸네일을 등록하면 미리보기가 표시됩니다.</div>
                  </div>
                </div>
              </div>
            </div>
          </section>

          <section class="sec" id="sec_detail">
            <div class="secTitle">
              <h3>상세</h3>
              <div class="mini">상세 방식에 따라 UI가 바뀝니다</div>
            </div>

            <div id="box_basic" style="<?=($dm==='basic'?'':'display:none;')?>">
              <div class="line">
                <div class="lab">기본 설명</div>
                <div class="ctl">
                  <textarea class="input" name="basic_desc" placeholder="예: 포함 구성, 주의사항, 상담 안내 등"><?=h($editing['basic_desc'] ?? '')?></textarea>
                </div>
              </div>

              <div class="line">
                <div class="lab">갤러리(최대5)</div>
                <div class="ctl">
                  <input class="input" type="file" name="gallery_files[]" accept="image/*" multiple>
                  <div class="gHead">
                    <div class="mini">업로드하면 자동으로 추가됩니다</div>
                    <div class="badge">현재 <b><?=count($gallery)?></b>/5</div>
                  </div>

                  <?php if($gallery){ ?>
                    <div class="gGrid">
                      <?php foreach($gallery as $g){ ?>
                        <div class="gItem">
                          <img src="<?=h($g['img_url'])?>" alt="">
                          <form class="gDelForm" method="post" action="./product_save.php" onsubmit="return confirm('이 갤러리 이미지를 삭제할까요?');">
                            <input type="hidden" name="mode" value="delete_gallery">
                            <input type="hidden" name="id" value="<?=h($editing['id'])?>">
                            <input type="hidden" name="gallery_id" value="<?=h($g['id'])?>">
                            <button type="submit" class="gDel" aria-label="갤러리 이미지 삭제">×</button>
                          </form>
                        </div>
                      <?php } ?>
                    </div>
                  <?php } else { ?>
                    <div class="note">갤러리 이미지를 추가하면 여기에 미리보기가 표시됩니다.</div>
                  <?php } ?>
                </div>
              </div>
            </div>

            <div id="box_landing" style="<?=($dm==='landing'?'':'display:none;')?>">
              <div class="line">
                <div class="lab">랜딩 에디터</div>
                <div class="ctl">
                  <div id="landing_editor" style="border:1px solid var(--line);border-radius:18px;overflow:hidden;background:#fff;"></div>
                  <textarea class="input" name="landing_html" id="landing_html" style="display:none;"><?=h($editing['landing_html'] ?? '')?></textarea>
                  <div class="mini">이미지 업로드: 에디터에서 업로드/붙여넣기하면 서버에 저장되고 URL이 삽입됩니다.</div>
                  <?php if(!$editing){ ?><div class="mini">신규 상품은 저장 후(상품 ID 생성 후) 이미지 업로드가 안정적입니다.</div><?php } ?>
                </div>
              </div>
            </div>
          </section>

          <section class="sec" id="sec_date">
            <div class="secTitle">
              <h3>예약 가능 일자</h3>
              <div class="mini">특정날짜 또는 기간 지정</div>
            </div>

            <div class="line">
              <div class="lab">일자 방식</div>
              <div class="ctl">
                <select class="input" name="date_mode" id="date_mode">
                  <option value="specific" <?=($date_mode==='specific'?'selected':'')?>>특정날짜만</option>
                  <option value="range" <?=($date_mode==='range'?'selected':'')?>>기간 지정</option>
                </select>
              </div>
            </div>

            <div id="date_specific_box" style="<?=($date_mode==='specific'?'':'display:none;')?>">
              <div class="line">
                <div class="lab">특정날짜 목록</div>
                <div class="ctl">
                  <input class="input" name="specific_dates" value="<?=h(join_specific_dates($psd))?>" placeholder="2026-02-15,2026-02-16,!2026-02-17">
                  <div class="mini">콤마로 구분 · !날짜는 닫힘</div>
                </div>
              </div>
            </div>

            <div id="date_range_box" style="<?=($date_mode==='range'?'':'display:none;')?>">
              <div class="line">
                <div class="lab">기간</div>
                <div class="ctl">
                  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <input class="input" type="date" name="range_start" value="<?=h($pdp['range_start'] ?? '')?>">
                    <input class="input" type="date" name="range_end" value="<?=h($pdp['range_end'] ?? '')?>">
                  </div>
                </div>
              </div>

              <div class="line">
                <div class="lab">평일/주말</div>
                <div class="ctl">
                  <select class="input" name="day_filter">
                    <option value="all" <?=($day_filter==='all'?'selected':'')?>>둘다</option>
                    <option value="weekday" <?=($day_filter==='weekday'?'selected':'')?>>평일만</option>
                    <option value="weekend" <?=($day_filter==='weekend'?'selected':'')?>>주말만</option>
                  </select>
                </div>
              </div>
            </div>
          </section>

          <section class="sec" id="sec_time">
            <div class="secTitle">
              <h3>예약 가능 시간</h3>
              <div class="mini">HH:MM 콤마 구분</div>
            </div>

            <div class="line"><div class="lab">평일 시간</div><div class="ctl"><input class="input" name="times_weekday" value="<?=h(join_times($ptr,'weekday'))?>" placeholder="11:00,12:30,14:00"></div></div>

            <div class="line">
              <div class="lab">주말 시간</div>
              <div class="ctl">
                <input class="input" name="times_weekend" id="times_weekend" value="<?=h(join_times($ptr,'weekend'))?>" placeholder="11:00,12:30,14:00">
                <label class="checkLine"><input type="checkbox" id="same_times"> 주말 = 평일 동일</label>
              </div>
            </div>
          </section>

          <section class="sec" id="sec_cap">
            <div class="secTitle">
              <h3>타임별 인원</h3>
              <div class="mini">통합 인원으로 빠르게 세팅 가능</div>
            </div>

            <div class="line">
              <div class="lab">통합 인원</div>
              <div class="ctl">
                <input class="input" type="number" min="0" step="1" name="cap_all" id="cap_all" placeholder="예: 10">
                <label class="checkLine"><input type="checkbox" name="cap_all_apply" id="cap_all_apply" value="1" checked> 입력값으로 인원 자동 생성</label>
                <div class="mini">시간 값 기준으로 11:00=10 형태 자동 생성</div>
              </div>
            </div>

            <div class="line"><div class="lab">평일 인원</div><div class="ctl"><input class="input" name="cap_weekday" value="<?=h(join_caps($pcr,'weekday'))?>" placeholder="11:00=10,12:30=10"></div></div>

            <div class="line">
              <div class="lab">주말 인원</div>
              <div class="ctl">
                <input class="input" name="cap_weekend" id="cap_weekend" value="<?=h(join_caps($pcr,'weekend'))?>" placeholder="11:00=10,12:30=10">
                <label class="checkLine"><input type="checkbox" id="same_caps"> 주말 인원 = 평일 인원 동일</label>
              </div>
            </div>
          </section>

          <section class="sec" id="sec_override">
            <div class="secTitle">
              <h3>특정일자 오버라이드</h3>
              <div class="mini">특정 날짜/시간만 인원 변경 또는 close</div>
            </div>

            <div class="line">
              <div class="lab">오버라이드</div>
              <div class="ctl">
                <input class="input" name="overrides" value="<?=h(join_overrides($pco))?>" placeholder="2026-02-15 11:00=5,2026-02-16 12:30=close">
                <div class="mini">값: 숫자 / close / open</div>
              </div>
            </div>
          </section>

          <div class="stickybar" aria-label="저장 바">
            <div class="left">
              <div class="badge">단축키: <b>Ctrl + S</b></div>
              <?php if($editing){ ?><div class="badge">현재: <b><?=h($editing['title'])?></b></div><?php } else { ?><div class="badge">현재: <b>신규 상품</b></div><?php } ?>
            </div>
            <div class="right">
              <button class="btn btnPrimary btnSm" type="submit">저장</button>
            </div>
          </div>
        </form>

        <?php if($editing){ ?>
          <section class="sec dangerZone" id="sec_delete">
            <div class="secTitle">
              <h3>삭제</h3>
              <div class="mini">상품/규칙/갤러리/업로드 폴더까지 정리됩니다</div>
            </div>
            <form method="post" action="./product_save.php" onsubmit="return confirm('정말 삭제할까요? 삭제 후 복구가 어렵습니다.');">
              <input type="hidden" name="mode" value="delete">
              <input type="hidden" name="id" value="<?=h($editing['id'])?>">
              <button class="btn btnDanger btnSm" type="submit">상품 삭제</button>
            </form>
          </section>
        <?php } ?>
      </div>
    </div>
  </div>

<script>
(function(){
  // 섹션 이동
  document.querySelectorAll('[data-to]').forEach(btn=>{
    btn.addEventListener('click', ()=>{
      const sel = btn.getAttribute('data-to');
      const el = document.querySelector(sel);
      if(!el) return;
      el.scrollIntoView({behavior:'smooth', block:'start'});
    });
  });

  // Ctrl+S 저장
  const form = document.getElementById('productForm');
  window.addEventListener('keydown', (e)=>{
    if((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S')){
      e.preventDefault();
      if(form) form.requestSubmit();
    }
  });

  // 썸네일 미리보기 즉시
  const fileInput = document.getElementById('thumb_file');
  const box = document.getElementById('thumb_preview_box');
  const empty = document.getElementById('thumb_empty_box');
  const img = document.getElementById('thumb_preview_img');

  if(fileInput && box && empty && img){
    fileInput.addEventListener('change', ()=>{
      const f = fileInput.files && fileInput.files[0];
      if(!f) return;
      const url = URL.createObjectURL(f);
      img.src = url;
      box.style.display = '';
      empty.style.display = 'none';
    });
  }

  // 상세 방식 토글 + 에디터 지연 초기화
  const detailSel = document.getElementById('detail_mode');
  const boxBasic = document.getElementById('box_basic');
  const boxLanding = document.getElementById('box_landing');

  let landingEditor = null;
  function initLandingEditor(){
    if(landingEditor) return landingEditor;
    const editorEl = document.getElementById('landing_editor');
    const hidden = document.getElementById('landing_html');
    const pidInput = document.querySelector('input[name="id"]');
    if(!editorEl || !hidden || !window.toastui) return null;

    landingEditor = new toastui.Editor({
      el: editorEl,
      height: '520px',
      initialEditType: 'wysiwyg',
      previewStyle: 'tab',
      language: 'ko-KR',
      initialValue: hidden.value || '',
      hooks: {
        addImageBlobHook: async (blob, callback) => {
          try{
            const pid = pidInput ? (pidInput.value || '') : '';
            if(!pid){
              alert('이미지 업로드는 상품 저장 후 가능합니다(상품 ID 필요).');
              return;
            }
            const fd = new FormData();
            fd.append('image', blob);
            fd.append('product_id', pid);

            const res = await fetch('./upload_image.php', { method:'POST', body: fd, credentials:'same-origin' });
            let json = null;
            try{ json = await res.json(); }catch(_e){ json = null; }
            if(!res.ok || !json || !json.ok) throw new Error((json && json.error) ? json.error : 'upload failed');
            callback(json.url, 'image');
          }catch(e){
            alert('이미지 업로드 실패: ' + (e.message || e));
          }
        }
      }
    });

    if(form){
      form.addEventListener('submit', ()=>{
        hidden.value = landingEditor ? landingEditor.getHTML() : hidden.value;
      });
    }
    return landingEditor;
  }

  if(detailSel && boxBasic && boxLanding){
    const applyDetail = ()=>{
      const v = detailSel.value;
      boxBasic.style.display = (v === 'basic') ? '' : 'none';
      boxLanding.style.display = (v === 'landing') ? '' : 'none';
      if(v === 'landing') initLandingEditor();
    };
    detailSel.addEventListener('change', applyDetail);
    if(detailSel.value === 'landing') initLandingEditor();
  }

  // 일자 방식 토글
  const dateSel = document.getElementById('date_mode');
  const dateSpecific = document.getElementById('date_specific_box');
  const dateRange = document.getElementById('date_range_box');
  if(dateSel && dateSpecific && dateRange){
    dateSel.addEventListener('change', ()=>{
      const v = dateSel.value;
      dateSpecific.style.display = (v === 'specific') ? '' : 'none';
      dateRange.style.display = (v === 'range') ? '' : 'none';
    });
  }

  // 주말 = 평일 (시간)
  const sameTimes = document.getElementById('same_times');
  const timesWeekend = document.getElementById('times_weekend');
  const timesWeekday = document.querySelector('input[name="times_weekday"]');
  if(sameTimes && timesWeekend && timesWeekday){
    sameTimes.addEventListener('change', ()=>{ if(sameTimes.checked) timesWeekend.value = timesWeekday.value; });
    timesWeekday.addEventListener('input', ()=>{ if(sameTimes.checked) timesWeekend.value = timesWeekday.value; });
  }

  // 주말 = 평일 (인원)
  const sameCaps = document.getElementById('same_caps');
  const capWeekend = document.getElementById('cap_weekend');
  const capWeekday = document.querySelector('input[name="cap_weekday"]');
  if(sameCaps && capWeekend && capWeekday){
    sameCaps.addEventListener('change', ()=>{ if(sameCaps.checked) capWeekend.value = capWeekday.value; });
    capWeekday.addEventListener('input', ()=>{ if(sameCaps.checked) capWeekend.value = capWeekday.value; });
  }

  // 통합 인원 → 인원칸 자동 생성
  const capAll = document.getElementById('cap_all');
  const capAllApply = document.getElementById('cap_all_apply');

  function buildCapsString(timesStr, cap){
    const arr = (timesStr || '').split(',').map(s => s.trim()).filter(s => /^\d{2}:\d{2}$/.test(s));
    return arr.map(t => `${t}=${cap}`).join(',');
  }
  function syncCapsFromAll(){
    if(!capAll || !capAllApply || !capAllApply.checked) return;
    const n = parseInt(capAll.value, 10);
    if(Number.isNaN(n) || n < 0) return;

    if(capWeekday && timesWeekday) capWeekday.value = buildCapsString(timesWeekday.value, n);

    if(capWeekend){
      if(sameCaps && sameCaps.checked){
        capWeekend.value = capWeekday ? capWeekday.value : capWeekend.value;
      }else{
        capWeekend.value = buildCapsString(timesWeekend ? timesWeekend.value : '', n);
      }
    }
  }
  if(capAll) capAll.addEventListener('input', syncCapsFromAll);
  if(timesWeekday) timesWeekday.addEventListener('input', syncCapsFromAll);
  if(timesWeekend) timesWeekend.addEventListener('input', syncCapsFromAll);
  if(sameCaps) sameCaps.addEventListener('change', syncCapsFromAll);
  if(capAllApply) capAllApply.addEventListener('change', syncCapsFromAll);
})();
</script>
</body>
</html>
