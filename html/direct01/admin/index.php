<?php require_once __DIR__.'/../_inc.php'; require_admin((int)$company['id']); ?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>관리자</title>
  <link rel="stylesheet" href="/_assets/common.css">
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="h1"><?=h($company['name'])?> 관리자</div>
      <!-- <a class="btn" href="./products_list.php">상품 관리</a> -->
      <a class="btn" href="./reservations.php">예약자 관리</a>
      <a class="btn" href="./logout.php">로그아웃</a>
    </div>
  </div>
</body>
</html>
