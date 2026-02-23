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

/* ✅ 누락 변수들(오류 원인) */
$today = date('Y-m-d');
$from_admin = (isset($_GET['from']) && $_GET['from'] === 'admin');

/* ✅ 썸네일(나중에 hero 켤 수도 있으니 안전하게) */
$thumb = !empty($p['thumb_url']) ? $p['thumb_url'] : ('/'.$company['slug'].'/assets/poster_1.jpg');

$logoPath = '/'.$company['slug'].'/assets/logo.png';
$hasLogo = @file_exists($_SERVER['DOCUMENT_ROOT'].$logoPath);

$page_title = ($p['title'] ?? $company['name']);

/* ✅ head.php가 <head> 안에 넣어줄 수 있게 page_head로 스타일 넘김 */
$page_head = <<<'HTML'
<style>
  .wrap{padding:18px 14px;}
  .body{padding-bottom:150px;}
  .card{margin:0 auto;}
  .top{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px;}
  .logo img{height:34px;width:auto;display:block;}
  .head{padding:16px;border:1px solid var(--line);border-radius:22px;background:rgba(255,255,255,.82);box-shadow:0 14px 36px rgba(15,23,42,.08);}
  .title{font-size:22px;font-weight:800;letter-spacing:-.8px;margin:0;}
  .sub{margin-top:6px;color:var(--muted);font-weight:400;}
  .hero{margin-top:12px;border:1px solid var(--line);border-radius:22px;overflow:hidden;background:#fff;}
  .hero img{width:100%;height:320px;object-fit:cover;display:block;}
  @media(max-width:640px){.hero img{height:220px;}}
  .desc{white-space:pre-line;line-height:1.8;color:var(--text);font-weight:800;}
  .g{margin-top:14px;display:grid;grid-template-columns:repeat(3,1fr);gap:10px;}
  @media(max-width:720px){.g{grid-template-columns:repeat(2,1fr);}}
  .g img{width:100%;aspect-ratio:1/1;object-fit:cover;border-radius:18px;border:1px solid var(--line);}
  .adminbar{position:sticky;top:10px;z-index:5;display:flex;gap:8px;justify-content:flex-end;margin-bottom:10px;}
  .toast{position:fixed;left:50%;transform:translateX(-50%);bottom:84px;z-index:10;background:rgba(17,24,39,.92);color:#fff;padding:10px 14px;border-radius:999px;font-weight:900;font-size:13px;}
  .cta{position:fixed;width:100%;bottom:0;left:0;z-index:8;margin-top:12px;border:1px solid var(--line);background:rgba(255,255,255,.92);backdrop-filter:blur(10px);box-shadow:0 16px 42px rgba(15,23,42,.12);padding:20px 8px;display:flex;gap:10px;}
  .cta a{flex:1;height:46px;max-width:min(var(--w),100%);margin:0 auto;}
  p{margin:0;}
</style>
HTML;

include __DIR__.'/_parts/head.php';
?>

  <div class="wrap">
    <div class="card">

      <div class="top">
        <div class="logo">
          <?php if($hasLogo){ ?>
            <img src="<?=$logoPath?>" alt="<?=h($company['name'])?>">
          <?php } else { ?>
            <b><?=h($company['name'])?></b>
          <?php } ?>
        </div>
        <a class="btn" href="/<?=h($company['slug'])?>/" style="width:auto;height:36px;padding:5px 20px;font-weight:500">목록</a>
      </div>

      <?php if($from_admin){ ?>
        <div class="adminbar">
          <a class="btn" href="/<?=h($company['slug'])?>/admin/product_edit.php?id=<?=$id?>" style="width:auto;height:36px;">편집으로 돌아가기</a>
          <a class="btn" href="/<?=h($company['slug'])?>/admin/products_list.php" style="width:auto;height:36px;">관리자 목록</a>
        </div>
      <?php } ?>

      <div class="head">
        <h1 class="title"><?=h($p['title'])?></h1>
        <?php if(!empty($p['subtitle'])){ ?><div class="sub"><?=h($p['subtitle'])?></div><?php } ?>
      </div>

      <?php /* 필요하면 다시 켜면 됨
      <div class="hero"><img src="<?=h($thumb)?>" alt=""></div>
      */ ?>

      <div class="body">
        <?php if(($p['detail_mode'] ?? 'basic') === 'landing'){ ?>
          <?= $p['landing_html'] ?? '' ?>
        <?php } else { ?>
          <?php if(!empty($p['basic_desc'])){ ?><div class="desc"><?=h($p['basic_desc'])?></div><?php } ?>
          <?php if($gallery){ ?>
            <div class="g">
              <?php foreach($gallery as $g){ ?>
                <img src="<?=h($g['img_url'])?>" alt="">
              <?php } ?>
            </div>
          <?php } ?>
        <?php } ?>
      </div>

      <div class="cta">
        <a class="btn btnPrimary" href="./reserve_submit.php?product_id=<?=h((int)$p['id'])?>&date=<?=h($today)?>">예약하기</a>
      </div>

    </div>
  </div>

  <?php if($saved){ ?><div class="toast">저장 완료 · 완성 페이지 미리보기</div><?php } ?>

<?php include __DIR__.'/_parts/footer.php'; ?>
