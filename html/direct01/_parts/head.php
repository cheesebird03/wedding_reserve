<?php
// 공통 head (사용자 화면)
// 페이지에서 $page_title, $page_head(추가 <style> 등) 를 세팅하고 include 하세요.

if(!function_exists('h')){
  // direct01/_inc.php 로 정확히 연결
  require_once dirname(__DIR__)."/_inc.php";
}

$__title = $page_title ?? ($company['name'] ?? '예약');

// OG 기본값
$og_title = $page_og_title ?? '호텔오노마X라피네대전(다이렉트1지사) Secret Jardin';
$og_desc  = $page_desc ?? '2026년 단 하루, 호텔 프라이빗 웨딩 쇼케이스';

// ✅ HTTPS 감지 이슈(프록시/호스팅) 방지: 기본은 https로 고정
$host = $_SERVER['HTTP_HOST'] ?? '';
$scheme = 'https';
if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
  $scheme = $_SERVER['HTTP_X_FORWARDED_PROTO'];
} else if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
  $scheme = 'https';
}

$base   = $scheme.'://'.$host;
$og_url = $base.($_SERVER['REQUEST_URI'] ?? '/');

// ✅ og:image는 절대경로 https로 확정
$default_og_image = $base.'/direct01/assets/og.jpg';
$og_image = $page_og_image ?? $default_og_image;

// ✅ 실제 이미지 크기 자동 반영(있으면)
$og_w = 1200; $og_h = 600;
$local = $_SERVER['DOCUMENT_ROOT'].'/direct01/assets/og.jpg';
if (is_file($local)) {
  $sz = @getimagesize($local);
  if ($sz && !empty($sz[0]) && !empty($sz[1])) { $og_w = (int)$sz[0]; $og_h = (int)$sz[1]; }
}
?><!doctype html>
<html lang="ko">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <title><?=h($__title)?></title>
  <meta name="description" content="<?=h($og_desc)?>">

  <meta property="og:locale" content="ko_KR">
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?=h($company['name'] ?? '')?>">
  <meta property="og:title" content="<?=h($og_title)?>">
  <meta property="og:description" content="<?=h($og_desc)?>">
  <meta property="og:url" content="<?=h($og_url)?>">
  <meta property="og:image" content="<?=h($og_image)?>">
  <meta property="og:image:secure_url" content="<?=h($og_image)?>">
  <meta property="og:image:type" content="image/jpg">
  <meta property="og:image:width" content="<?=h($og_w)?>">
  <meta property="og:image:height" content="<?=h($og_h)?>">

  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:title" content="<?=h($og_title)?>">
  <meta name="twitter:description" content="<?=h($og_desc)?>">
  <meta name="twitter:image" content="<?=h($og_image)?>">

  <link rel="stylesheet" href="/_assets/common.css">
  <style>:root{--font-suit:"SUIT",system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;}body{font-family:var(--font-suit);}*{letter-spacing:-.4px;}</style>
  <script src="/_assets/common.js"></script>
  <?php if(!empty($page_head)){ echo $page_head; } ?>
</head>
<body>
