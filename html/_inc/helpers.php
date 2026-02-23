<?php
function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect($url){ header("Location: {$url}"); exit; }

function get_company_by_slug($slug){
  $st = db()->prepare("SELECT * FROM companies WHERE slug=? LIMIT 1");
  $st->execute([$slug]);
  return $st->fetch();
}
function get_active_products($company_id){
  $st = db()->prepare("SELECT * FROM products WHERE company_id=? AND is_active=1 ORDER BY id DESC");
  $st->execute([$company_id]);
  return $st->fetchAll();
}
function gen_reserve_code(){
  $alpha = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
  $num = '23456789';
  $a = $alpha[random_int(0, strlen($alpha)-1)];
  $b = $alpha[random_int(0, strlen($alpha)-1)];
  $n = '';
  for($i=0;$i<6;$i++){ $n .= $num[random_int(0, strlen($num)-1)]; }
  return $a.$b.$n;
}
