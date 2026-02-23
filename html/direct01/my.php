<?php require_once __DIR__.'/_inc.php'; ?>
<?php
$page_title = ($company['name'].' 비회원 예약조회');
include __DIR__.'/_parts/head.php';
?>
  <div class="wrap">
    <div class="card">
      <div class="topbar">
        <a class="back" href="./index.php" aria-label="뒤로">←</a>
        <div class="h1">비회원 예약조회</div>
      </div>

      <div class="cardBox">
        <div class="notice">예약 정보 확인하려면 아래 정보를 입력해 주세요.<br>예약번호가 있으면 가장 빠르고 정확하게 조회할 수 있습니다.</div>

        <form class="form" method="post" action="./my_lookup.php">
          <input type="hidden" name="company_id" value="<?=h($company['id'])?>">

          <div class="label">예약번호</div>
          <input class="input" name="reserve_code" placeholder="예약번호(8자리)">

          <div class="sep">또는</div>

          <div class="label">이름 + 연락처</div>
          <input class="input" name="customer_name" placeholder="예약자 이름">
          <input class="input" name="customer_tel" placeholder="연락처">

          <button type="submit" class="btn btnPrimary">비회원 로그인!</button>
        </form>

      <?php if(isset($_GET['code']) && $_GET['code']!==''){ ?>
        <div class="okMsg">예약이 완료되었습니다. 예약번호: <?=h($_GET['code'])?></div>
      <?php } ?>
    </div>
  </div>
<?php include __DIR__.'/_parts/footer.php'; ?>
