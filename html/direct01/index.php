<?php
require_once __DIR__.'/_inc.php';
$products = get_active_products((int)$company['id']);

$logoPath = '/'.$company['slug'].'/assets/logo2.png';
$hasLogo = @file_exists($_SERVER['DOCUMENT_ROOT'].$logoPath);

$page_title = $company['name'];

$page_head = <<<'HTML'
<link rel="stylesheet" href="/_assets/reset.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/reset-css@4.0.1/reset.min.css"/>
<style>
  .grid{display:flex;flex-direction:column;gap:14px;}
  .item{display:flex;flex-direction:column;gap:10px;}
  .itemTop{display:flex;flex-direction:column;gap:6px;padding:0 2px;}
  .itemTitle{font-weight:950;letter-spacing:-.9px;font-size:18px;line-height:1.25;display:flex;align-items:center;justify-content:space-between;}
  .cc{display:block;padding:15px 8px;border:1px solid #ccc; background:#183507;font-size:16px;width:100%;;font-weight:600;border-radius:12px;color:#fff;text-align:center;margin:5px auto}
  .itemSub{font-size:13px;color:var(--muted);font-weight:750;letter-spacing:-.3px;line-height:1.4;}
  .empty{padding:18px;border:1px solid var(--line);border-radius:18px;background:rgba(255,255,255,.7);color:var(--muted);font-weight:800;line-height:1.5;}
  .footerBox{display:flex;flex-direction:column;gap:10px;margin-top:6px;}
  .wrap{background: #183507;}
  .logo img{max-width:none;max-height:80px;}
  .card{gap:34px}
  .thumbImg{position:relative;display:block;overflow:hidden;border-radius:22px;}
  .thumbImg img{width:100%;height:auto;display:block;}
  .thumbVideo{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:none;}
  .thumbImg.is-playing .thumbVideo{display:block;}
  .thumbImg.is-playing .thumbImgTag{opacity:0;}

  .item{transition:transform .25s ease;}
  .thumbImg{position:relative;display:block;border-radius:22px;overflow:hidden;transform:translateZ(0);box-shadow:0 10px 28px rgba(15,23,42,.08);transition:transform .25s ease, box-shadow .25s ease;}
  .thumbImg::after{content:"";position:absolute;inset:-40%;background:linear-gradient(120deg,transparent 35%,rgba(255,255,255,.22) 50%,transparent 65%);transform:translateX(-30%) translateY(10%) rotate(0deg);opacity:0;transition:opacity .25s ease, transform .55s ease;}
  .itemTop{transition:transform .25s ease;}
  .item:hover .thumbImg{transform:translateY(-4px);box-shadow:0 18px 46px rgba(15,23,42,.14);}
  .item:hover .thumbImg::after{opacity:1;transform:translateX(30%) translateY(-10%) rotate(0deg);}
  .item:hover .itemTop{transform:translateY(-2px);}
  .site-footer__credit{font-size:12px;color:var(--muted);text-align:center;padding:12px 0;}
  @media (hover:none){.item:hover .thumbImg,.item:hover .itemTop{transform:none}.thumbImg::after{display:none}}


</style>
HTML;

include __DIR__.'/_parts/head.php';
?>

  <div class="wrap">
    <div class="card">

      <div class="logo">
        <?php if($hasLogo){ ?>
          <img src="<?=$logoPath?>" alt="<?=h($company['name'])?>">
        <?php } else { ?>
          <b><?=h($company['name'])?></b>
        <?php } ?>
      </div>

      <div class="cardBox">
        <div class="grid">
          <?php if(!$products){ ?>
            <div class="empty">
              현재 오픈된 이벤트(상품)가 없습니다.<br>
              관리자에서 상품을 등록하고 활성화해 주세요.
            </div>
          <?php } ?>

          <?php foreach($products as $p){
            $thumb = !empty($p['thumb_url']) ? $p['thumb_url'] : '/'.$company['slug'].'/assets/poster_1.jpg';
          ?>
            <div class="item">
              <?php
              $SPECIAL_ID = 1; 
              $thumb = !empty($p['thumb_url']) ? $p['thumb_url'] : '/'.$company['slug'].'/assets/poster_1.jpg';
              $video = '/'.$company['slug'].'/assets/poster_video3.mp4';
              $is_special = ((int)$p['id'] === (int)$SPECIAL_ID);
              ?>
              <a class="thumbImg <?= $is_special ? 'js-video-thumb' : '' ?>" href="./product.php?id=<?=h((int)$p['id'])?>" aria-label="<?=h($p['title'])?> 상세로 이동" data-video-src="<?=h($video)?>">
                <?php if($is_special){ ?>
                  <video class="thumbVideo" muted playsinline preload="auto"></video>
                <?php } ?>
                <img class="thumbImgTag" src="<?=h($thumb)?>" alt="<?=h($p['title'])?> 포스터">
              </a>
              <a href="./product.php?id=<?=h((int)$p['id'])?>" aria-label="<?=h($p['title'])?> 상세로 이동" data-video-src="<?=h($video)?>" >
              <div class="itemTop">
                <div class="itemTitle"><?=h($p['title'])?></div>
                <?php if(!empty($p['subtitle'])){ ?><div class="itemSub"><?=h($p['subtitle'])?></div><?php } ?>
              <p class="cc">쇼케이스 참가 신청하기</p>
              </div>
              
              </a>
            </div>
          <?php } ?>
        </div>

        <div class="hr" style="margin:110px 0 5px;"></div>

        <div class="footerBox">
          <a class="btn" href="./my.php">내 예약 정보 확인</a>
        </div>
      </div>
    </div>

    <div class="site-footer__credit">© 2026. Designed &amp; Developed by <a href="https://www.replay-c.com/" target="_blank" rel="noopener noreferrer">Replay Company</a></div>

  </div>

  <script>
(function(){
  const el = document.querySelector('.js-video-thumb');
  if(!el) return;

  const v = el.querySelector('video.thumbVideo');
  const img = el.querySelector('img.thumbImgTag');
  const src = el.getAttribute('data-video-src');
  if(!v || !src) return;

  // video 세팅
  v.src = src;
  v.autoplay = true;
  v.loop = false;
  v.muted = true;
  v.playsInline = true;

  const showImg = () => {
    el.classList.remove('is-playing');
    try{ v.pause(); }catch(e){}
  };
  const showVideo = () => {
    el.classList.add('is-playing');
  };

  // 영상 끝나면 이미지로
  v.addEventListener('ended', showImg);
  v.addEventListener('error', showImg);

  // 로드되면 재생 시도 (모바일 정책 때문에 실패 가능)
  v.addEventListener('canplay', () => {
    showVideo();
    const p = v.play();
    if(p && typeof p.catch === 'function'){
      p.catch(() => { showImg(); }); // 자동재생 막히면 이미지로
    }
  });

  // 안전장치: 2초 내 canplay 안 오면 이미지
  setTimeout(() => {
    if(!el.classList.contains('is-playing')) return;
  }, 2000);
})();
</script>


<?php include __DIR__.'/_parts/footer.php'; ?>
