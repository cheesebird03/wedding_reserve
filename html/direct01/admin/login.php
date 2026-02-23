<?php require_once __DIR__.'/../_inc.php'; auth_boot(); ?>
<!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>관리자 로그인</title>
  <link rel="stylesheet" href="/_assets/common.css">
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="h1">관리자 로그인</div>
      <form class="form" method="post" action="./login_process.php">
        <input type="hidden" name="company_id" value="<?=h($company['id'])?>">
        <input class="input" name="username" placeholder="아이디" required>
        <input class="input" type="password" name="password" placeholder="비밀번호" required>
        <button class="btn btnPrimary" type="submit">로그인</button>
      </form>
      <a class="btn" href="../index.php">업체 메인으로</a>
    </div>
  </div>
</body>
</html>
