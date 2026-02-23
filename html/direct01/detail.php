<?php
require_once __DIR__.'/_inc.php';
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
if($id <= 0){ http_response_code(404); exit('Not found'); }

$st = $pdo->prepare("SELECT * FROM products WHERE id=? AND company_id=? LIMIT 1");
$st->execute([$id, (int)$company['id']]);
$p = $st->fetch();
if(!$p){ http_response_code(404); exit('Not found'); }

$stg = $pdo->prepare("SELECT * FROM product_gallery WHERE product_id=? ORDER BY sort_no ASC, id ASC");
$stg->execute([$id]);
$gallery = $stg->fetchAll();

$saved = isset($_GET['saved']) && $_GET['saved'] === '1';

$logoPath = '/'.$company['slug'].'/assets/logo.png';
$hasLogo = @file_exists($_SERVER['DOCUMENT_ROOT'].$logoPath);

$page_title = ($p['title'] ?? $company['name']);
$page_head = <<<'HTML'
<style>
    .wrap{padding:18px 14px;}
    .card{width:min(980px,100%);margin:0 auto;}
    .top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;}
    .logo img{height:34px;width:auto;display:block;}
    .head{padding:16px;border:1px solid var(--line);border-radius:18px;background:rgba(255,255,255,.82);}
    .title{font-weight:950;font-size:22px;letter-spacing:-.9px;line-height:1.2;}
    .sub{margin-top:6px;color:var(--muted);font-weight:800;letter-spacing:-.3px;line-height:1.45;}
    .thumb{margin-top:14px;border-radius:22px;overflow:hidden;border:1px solid var(--line);background:#eee;}
    .thumb img{width:100%;height:auto;display:block;}
    .meta{margin-top:14px;display:flex;flex-direction:column;gap:10px;}
    .box{border:1px solid var(--line);border-radius:18px;background:rgba(255,255,255,.86);padding:14px;}
    .box .k{font-size:12px;color:var(--muted);font-weight:900;margin-bottom:6px;}
    .box .v{font-weight:900;letter-spacing:-.4px;line-height:1.5;}
    .gal{margin-top:14px;}
    .galGrid{display:grid;grid-template-columns:repeat(2,1fr);gap:10px;}
    .galItem{border-radius:18px;overflow:hidden;border:1px solid var(--line);background:#eee;}
    .galItem img{width:100%;height:auto;display:block;}
    .cta{margin-top:18px;display:flex;gap:10px;flex-wrap:wrap;}
    .toast{position:fixed;left:50%;bottom:22px;transform:translateX(-50%);background:rgba(17,24,39,.92);color:#fff;padding:10px 14px;border-radius:999px;font-size:12px;font-weight:900;letter-spacing:-.2px;z-index:9999;}
</style>
HTML;
include __DIR__.'/_parts/head.php';
?>
  <div class="wrap">
    <div class="card">

      <div class="top">
        <div class="logo">
          <?php if($hasLogo){ ?><img src="<?=$logoPath?>" alt="<?=h($company['name'])?>"><?php } else { ?><b><?=h($company['name'])?></b><?php } ?>
        </div>
        <a class="btn" href="/<?=h($company['slug'])?>/">목록</a>
      </div>

      <div class="head">
        <div class="title"><?=h($p['title'])?></div>
        <?php if(!empty($p['subtitle'])){ ?><div class="sub"><?=h($p['subtitle'])?></div><?php } ?>
      </div>

      <div class="thumb">
        <?php if(!empty($p['thumbnail'])){ ?>
          <img src="<?=h($p['thumbnail'])?>" alt="<?=h($p['title'])?>">
        <?php } else { ?>
          <div style="padding:70px 0;text-align:center;font-weight:900;color:#6b7280;">썸네일</div>
        <?php } ?>
      </div>

      <div class="meta">
        <div class="box">
          <div class="k">한줄 소개</div>
          <div class="v"><?=h($p['subtitle'] ?? '')?></div>
        </div>

        <?php if(($p['detail_mode'] ?? '') === 'landing'){ ?>
          <div class="box">
            <div class="k">상세페이지</div>
            <div class="v">랜딩페이지형</div>
          </div>
        <?php } else { ?>
          <div class="box">
            <div class="k">상세페이지</div>
            <div class="v">기본형</div>
          </div>
        <?php } ?>
      </div>

      <?php if($gallery){ ?>
        <div class="gal">
          <div class="box" style="margin-bottom:10px;">
            <div class="k">갤러리</div>
            <div class="v">추가 이미지</div>
          </div>
          <div class="galGrid">
            <?php foreach($gallery as $g){ ?>
              <div class="galItem">
                <img src="<?=h($g['img_url'])?>" alt="<?=h($p['title'])?> 갤러리">
              </div>
            <?php } ?>
          </div>
        </div>
      <?php } ?>

      <div class="cta">
        <a class="btn btnPrimary" href="./reserve_submit.php?product_id=<?=h((int)$p['id'])?>">예약하기</a>
        <a class="btn" href="./my.php">내 예약 정보 확인</a>
      </div>

    </div>
  </div>

  <?php if($saved){ ?><div class="toast">저장 완료 · 완성 페이지 미리보기</div><?php } ?>
<?php include __DIR__.'/_parts/footer.php'; ?>
