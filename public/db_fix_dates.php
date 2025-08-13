<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Shanghai');
function norm_date(?string $s): ?string {
  $s = trim((string)$s);
  if ($s==='') return null;
  $s = str_replace(['年','月','日','/','.'], ['-','-','', '-', '-'], $s);
  if (preg_match('/^(\d{4})[-](\d{1,2})[-](\d{1,2})/', $s, $m)) {
    $y=(int)$m[1]; $mo=(int)$m[2]; $d=(int)$m[3];
    if ($mo>=1 && $mo<=12 && $d>=1 && $d<=31) return sprintf('%04d-%02d-%02d',$y,$mo,$d);
  }
  if (preg_match('/^(\d{4})(\d{2})(\d{2})$/',$s,$m)) {
    return sprintf('%04d-%02d-%02d',(int)$m[1],(int)$m[2],(int)$m[3]);
  }
  $ts = strtotime($s);
  if ($ts!==false) return date('Y-m-d',$ts);
  return null;
}
$DB = __DIR__ . '/../storage/data.db';
try { $pdo = new PDO('sqlite:' . $DB); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); }
catch (Throwable $e) { http_response_code(500); echo "DB error: ".htmlspecialchars($e->getMessage()); exit; }
$upd = ['ar_invoices'=>0,'ar_receipts.receipt_date'=>0,'ar_receipts.last_tx_time'=>0];
$rows = $pdo->query("SELECT id,pay_time FROM ar_invoices")->fetchAll(PDO::FETCH_ASSOC);
$st = $pdo->prepare("UPDATE ar_invoices SET pay_time=? WHERE id=?");
foreach ($rows as $r) { $n = norm_date($r['pay_time']); if ($n && $n !== $r['pay_time']) { $st->execute([$n,(int)$r['id']]); $upd['ar_invoices']++; } }
$rows = $pdo->query("SELECT id,receipt_date FROM ar_receipts")->fetchAll(PDO::FETCH_ASSOC);
$st = $pdo->prepare("UPDATE ar_receipts SET receipt_date=? WHERE id=?");
foreach ($rows as $r) { $n = norm_date($r['receipt_date']); if ($n && $n !== $r['receipt_date']) { $st->execute([$n,(int)$r['id']]); $upd['ar_receipts.receipt_date']++; } }
$rows = $pdo->query("SELECT id,last_tx_time,receipt_date FROM ar_receipts")->fetchAll(PDO::FETCH_ASSOC);
$st = $pdo->prepare("UPDATE ar_receipts SET last_tx_time=? WHERE id=?");
foreach ($rows as $r) { $src = $r['last_tx_time'] ?: $r['receipt_date']; $n = norm_date($src); if ($n && $n !== $r['last_tx_time']) { $st->execute([$n,(int)$r['id']]); $upd['ar_receipts.last_tx_time']++; } }
header('Content-Type: text/plain; charset=utf-8');
echo "OK: normalized dates\\n"; foreach ($upd as $k=>$v) echo "- {$k} updated: {$v}\\n";
