<?php
require_once __DIR__.'/../_inc.php';
require_admin((int)$company['id']);
$pdo = db();

$fmt = strtolower(trim($_GET['fmt'] ?? 'csv'));
if(!in_array($fmt,['csv','xls'],true)) $fmt='csv';

// 필요하면 filters도 그대로 확장 가능 (지금은 전체 다운로드)
$st = $pdo->prepare("
  SELECT r.id, r.reserve_code, r.status, r.customer_name, r.customer_tel, r.customer_email, r.wedding_date,
         p.title AS product_title, s.slot_date, s.slot_time, s.capacity,
         (SELECT COUNT(*) FROM reservations rr WHERE rr.slot_id=s.id AND rr.status='reserved') AS reserved_cnt
  FROM reservations r
  JOIN products p ON p.id=r.product_id
  JOIN slots s ON s.id=r.slot_id
  WHERE r.company_id=?
  ORDER BY r.id DESC
");
$st->execute([(int)$company['id']]);
$rows = $st->fetchAll();

$filename = 'reservations_'.date('Ymd_His');

$cols = ['ID','예약번호','상태','상품','예약일','예약시간','정원','예약수','예약자명','연락처','이메일','예식예정일'];

if($fmt==='csv'){
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="'.$filename.'.csv"');

  // Excel 한글 깨짐 방지 BOM
  echo "\xEF\xBB\xBF";

  $out = fopen('php://output','w');
  fputcsv($out, $cols);

  foreach($rows as $r){
    $time = substr((string)$r['slot_time'],0,5);
    fputcsv($out, [
      (int)$r['id'],
      (string)$r['reserve_code'],
      (string)$r['status'],
      (string)$r['product_title'],
      (string)$r['slot_date'],
      $time,
      (int)$r['capacity'],
      (int)$r['reserved_cnt'],
      (string)$r['customer_name'],
      (string)$r['customer_tel'],
      (string)($r['customer_email'] ?? ''),
      (string)($r['wedding_date'] ?? ''),
    ]);
  }
  fclose($out);
  exit;
}

// XLS(HTML table) 방식
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="'.$filename.'.xls"');
echo "<meta charset='utf-8'>";
echo "<table border='1'><thead><tr>";
foreach($cols as $c) echo "<th>".htmlspecialchars($c,ENT_QUOTES,'UTF-8')."</th>";
echo "</tr></thead><tbody>";
foreach($rows as $r){
  $time = substr((string)$r['slot_time'],0,5);
  echo "<tr>";
  $data = [
    (int)$r['id'],
    (string)$r['reserve_code'],
    (string)$r['status'],
    (string)$r['product_title'],
    (string)$r['slot_date'],
    $time,
    (int)$r['capacity'],
    (int)$r['reserved_cnt'],
    (string)$r['customer_name'],
    (string)$r['customer_tel'],
    (string)($r['customer_email'] ?? ''),
    (string)($r['wedding_date'] ?? ''),
  ];
  foreach($data as $v) echo "<td>".htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8')."</td>";
  echo "</tr>";
}
echo "</tbody></table>";
