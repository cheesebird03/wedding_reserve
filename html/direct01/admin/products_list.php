<?php
require_once __DIR__.'/../_inc.php';
require_admin((int)$company['id']);

$pdo = db();

// 목록에서 삭제 처리 (POST)
if($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['mode'] ?? '') === 'delete'){
  $id = (int)($_POST['id'] ?? 0);
  if($id > 0){
    // 본인 회사 상품만 삭제
    $pdo->prepare("DELETE FROM products WHERE id=? AND company_id=?")->execute([$id, (int)$company['id']]);
    header('Location: ./products_list.php?msg='.urlencode('삭제되었습니다.'));
    exit;
  }
  header('Location: ./products_list.php?msg='.urlencode('삭제 실패(잘못된 요청)'));
  exit;
}

$st = $pdo->prepare("SELECT id,title,subtitle,thumb_url,is_active,detail_mode FROM products WHERE company_id=? ORDER BY id DESC");
$st->execute([(int)$company['id']]);
$list = $st->fetchAll();
$msg = $_GET['msg'] ?? '';
?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>상품 리스트</title>
  <link rel="stylesheet" href="/_assets/common.css">
  <style>
    .panel{background:var(--card);border:1px solid var(--line);border-radius:22px;box-shadow:0 14px 36px rgba(15,23,42,.08);padding:16px;}
    .panelTitle{font-size:16px;font-weight:950;letter-spacing:-.6px;margin-bottom:10px;}
    .msg{padding:10px 12px;border-radius:14px;border:1px solid var(--line);background:rgba(255,255,255,.75);font-size:13px;font-weight:900;}
    .list{display:flex;flex-direction:column;gap:10px;}
    .item{display:flex;gap:12px;align-items:center;padding:12px;border:1px solid var(--line);border-radius:18px;background:rgba(255,255,255,.75);}
    .thumb{width:56px;height:56px;border-radius:14px;overflow:hidden;background:#e9ecf4;border:1px solid var(--line);flex:0 0 auto;display:flex;align-items:center;justify-content:center;}
    .thumb img{width:100%;height:100%;object-fit:cover;}
    .main{min-width:0;flex:1;display:flex;flex-direction:column;gap:4px;}
    .title{font-weight:950;letter-spacing:-.6px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .sub{font-size:12px;color:var(--muted);font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
    .meta{font-size:12px;color:var(--muted);font-weight:800;}
    .btnSm{height:36px;padding:0 12px;border-radius:999px;}
    .btnDanger{border-color:rgba(220,38,38,.25);color:#dc2626;background:#fff;}
    .topRow{display:flex;gap:8px;align-items:center;justify-content:space-between;flex-wrap:wrap;}
    .actions{display:flex;gap:8px;align-items:center;}
    form{margin:0;}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card" style="width:min(980px,100%);">
      <div class="topbar">
        <a class="back" href="./index.php" aria-label="뒤로">←</a>
        <div class="h1">상품 리스트</div>
        <div style="margin-left:auto;"></div>
        <a class="btn btnSm" href="./logout.php" style="width:auto;">로그아웃</a>
      </div>

      <?php if($msg){ ?><div class="msg"><?=h($msg)?></div><?php } ?>

      <div class="panel">
        <div class="topRow">
          <div class="panelTitle" style="margin:0;">등록된 상품</div>
          <a class="btn btnPrimary btnSm" href="./product_edit.php" style="width:auto;">+ 상품 등록</a>
        </div>

        <div class="list" style="margin-top:10px;">
          <?php if(!$list){ ?>
            <div class="meta">아직 상품이 없습니다. “상품 등록”으로 추가하세요.</div>
          <?php } ?>

          <?php foreach($list as $p){
            $thumb = $p['thumb_url'] ?: '';
          ?>
            <div class="item">
              <div class="thumb">
                <?php if($thumb){ ?><img src="<?=h($thumb)?>" alt=""><?php } ?>
              </div>

              <div class="main">
                <div class="title"><?=h($p['title'])?></div>
                <div class="sub"><?=h($p['subtitle'])?></div>
                <div class="meta">ID: <?=h($p['id'])?> · <?=((int)$p['is_active']===1?'노출':'비노출')?> · <?=($p['detail_mode']==='landing'?'랜딩':'기본')?></div>
              </div>

              <div class="actions">
                <a class="btn btnSm" href="./product_edit.php?id=<?=h($p['id'])?>" style="width:auto;">편집</a>

                <form method="post" onsubmit="return confirm('정말 삭제할까요? 상품+규칙+갤러리+예약데이터(있다면)까지 영향 있을 수 있어요.');">
                  <input type="hidden" name="mode" value="delete">
                  <input type="hidden" name="id" value="<?=h($p['id'])?>">
                  <button class="btn btnSm btnDanger" type="submit" style="width:auto;">삭제</button>
                </form>
              </div>
            </div>
          <?php } ?>
        </div>
      </div>

    </div>
  </div>
</body>
</html>
