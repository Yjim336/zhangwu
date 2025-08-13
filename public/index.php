<?php
declare(strict_types=1);
session_start();
date_default_timezone_set('Asia/Shanghai');

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function flash($msg=null){ if($msg!==null){ $_SESSION['_flash']=$msg; } else { $m=$_SESSION['_flash']??null; unset($_SESSION['_flash']); return $m; } }
function get_flash(){ return flash(); }

function db(){
  static $pdo=null;
  if($pdo) return $pdo;
  $root = dirname(__DIR__);
  $db = $root . '/storage/data.db';
  if(!is_dir($root.'/storage')) @mkdir($root.'/storage', 0777, true);
  $pdo = new PDO('sqlite:' . $db);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->exec("PRAGMA foreign_keys = ON");
  return $pdo;
}

function normalize_shop($s){
  $s = trim((string)$s);
  $s = str_replace(' ','',$s);
  $s = str_replace('号','店',$s);
  return $s;
}

function norm_date($s){
  $s = trim((string)$s);
  if($s==='') return null;
  $s = str_replace(['年','月','日','/','.'], ['-','-','', '-', '-'], $s);
  if(preg_match('/^(\d{4})[-](\d{1,2})[-](\d{1,2})/', $s, $m)){
    $y=(int)$m[1]; $mo=(int)$m[2]; $d=(int)$m[3];
    if($mo>=1 && $mo<=12 && $d>=1 && $d<=31) return sprintf('%04d-%02d-%02d',$y,$mo,$d);
  }
  if(preg_match('/^(\d{4})(\d{2})(\d{2})$/',$s,$m)){
    return sprintf('%04d-%02d-%02d',(int)$m[1],(int)$m[2],(int)$m[3]);
  }
  $ts = strtotime($s);
  if($ts!==false) return date('Y-m-d',$ts);
  return null;
}

function current_user(){ return $_SESSION['user'] ?? null; }
function require_login(){ if(!current_user()){ header('Location: ./index.php?a=login'); exit; } }
function role(){ return current_user()['role'] ?? 'viewer'; }
function can($perm){
  $u = current_user();
  $r = role();
  if($r==='admin') return true; if($perm==='edit_ar' && (($u['perm_edit_ar'] ?? 0)==1)) return true;
  $map = [
    'manager' => ['view','import','edit_rcpt','alloc','auto','tools','diagnostics','profile'],
    'viewer'  => ['view','diagnostics','profile'],
  ];
  return in_array($perm, $map[$r] ?? [], true);
}

// --- bootstrap: create tables if not exist
function bootstrap(){
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  $pdo = db();
  $pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'admin',
    created_at TEXT NOT NULL
  )");
  // ensure users extra cols
$cols_u = $pdo->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_ASSOC);
$names_u = array_map(function($r){ return $r['name']; }, $cols_u);
if(!in_array('real_name',$names_u,true)){ $pdo->exec("ALTER TABLE users ADD COLUMN real_name TEXT"); }
if(!in_array('perm_edit_ar',$names_u,true)){ $pdo->exec("ALTER TABLE users ADD COLUMN perm_edit_ar INTEGER NOT NULL DEFAULT 0"); }

// audit logs
$pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER, username TEXT,
  action TEXT NOT NULL, entity TEXT, entity_id INTEGER,
  details TEXT, ip TEXT, created_at TEXT NOT NULL
)");

$pdo->exec("CREATE TABLE IF NOT EXISTS ar_invoices (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    shop TEXT NOT NULL,
    pay_time TEXT NOT NULL,
    amount_due REAL NOT NULL,
    note TEXT,
    status TEXT NOT NULL DEFAULT 'open',
    created_by INTEGER,
    created_at TEXT NOT NULL
  )");
  $pdo->exec("CREATE TABLE IF NOT EXISTS ar_receipts (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    shop TEXT NOT NULL,
    receipt_date TEXT NOT NULL,
    last_tx_time TEXT,
    last_tx_amount REAL,
    gross_amount REAL,
    fee_amount REAL DEFAULT 0,
    net_amount REAL NOT NULL,
    pay_method TEXT,
    note TEXT,
    created_by INTEGER,
    created_at TEXT NOT NULL
  )");
  $pdo->exec("CREATE TABLE IF NOT EXISTS ar_allocations (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    ar_id INTEGER NOT NULL,
    rcpt_id INTEGER NOT NULL,
    amount REAL NOT NULL,
    created_by INTEGER,
    created_at TEXT NOT NULL
  )");
  // ensure pay_method column (older DB升级)
  $cols = $pdo->query("PRAGMA table_info(ar_receipts)")->fetchAll(PDO::FETCH_ASSOC);
  $names = array_map(function($r){ return $r['name']; }, $cols);
  if(!in_array('pay_method',$names,true)){
    $pdo->exec("ALTER TABLE ar_receipts ADD COLUMN pay_method TEXT");
  }
  // seed admin
  $st = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username=?");
  $st->execute(['admin']);
  if((int)$st->fetchColumn()===0){
    $hash = password_hash('changeme', PASSWORD_DEFAULT);
    $ins = $pdo->prepare("INSERT INTO users (username,password_hash,role,created_at) VALUES (?,?,?,?)");
    $ins->execute(['admin',$hash,'admin',date('Y-m-d H:i:s')]);
  }
}


function audit($action, $entity='', $entity_id=null, $details=[]){
  try{
    $pdo = db();
    $u = current_user();
    $uid = $u['id'] ?? null;
    $uname = $u['username'] ?? null;
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $pdo->prepare("INSERT INTO audit_logs (user_id,username,action,entity,entity_id,details,ip,created_at) VALUES (?,?,?,?,?,?,?,?)")
        ->execute([$uid,$uname,$action,$entity,$entity_id,json_encode($details, JSON_UNESCAPED_UNICODE),$ip,date('Y-m-d H:i:s')]);
  }catch(Throwable $e){/* ignore */}
}

function render($view, $vars=[]){

  extract($vars);
  $pdo = db(); // make PDO available to views
  include __DIR__ . '/../views/'.$view.'.php';
}

// Helpers
function ar_get($id){
  $st = db()->prepare("SELECT * FROM ar_invoices WHERE id=?");
  $st->execute([$id]); return $st->fetch(PDO::FETCH_ASSOC);
}
function ar_collected($ar_id){
  $st = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM ar_allocations WHERE ar_id=?");
  $st->execute([$ar_id]); return (float)$st->fetchColumn();
}
function rcpt_left_amt($rcpt_id){
  $pdo = db();
  $net = (float)$pdo->query("SELECT net_amount FROM ar_receipts WHERE id=".$rcpt_id)->fetchColumn();
  $al  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM ar_allocations WHERE rcpt_id=".$rcpt_id)->fetchColumn();
  return max(0.0, $net - $al);
}

bootstrap();
$pdo = db();
$a = $_GET['a'] ?? '';

// INIT
if($a==='init'){
  echo "<link rel='stylesheet' href='/assets/style.css'>";
  echo "<div class='container'><div class='card'><h2>数据库已初始化</h2><div class='small'>默认管理员：admin / changeme（请登录后尽快修改密码）</div></div></div>";
  exit;
}

// LOGIN & LOGOUT
if($a==='login'){
  if($_SERVER['REQUEST_METHOD']==='POST'){
    $u = trim($_POST['username']??'');
    $p = (string)($_POST['password']??'');
    $st = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $st->execute([$u]); $row = $st->fetch(PDO::FETCH_ASSOC);
    if($row && password_verify($p, $row['password_hash'])){
      $_SESSION['user']=['id'=>$row['id'],'username'=>$row['username'],'role'=>$row['role']];
      flash('登录成功'); header('Location: ./index.php'); exit;
    } else { flash('用户名或密码错误'); header('Location: ./index.php?a=login'); exit; }
  }
  render('login'); exit;
}
if($a==='logout'){ $_SESSION=[]; session_destroy(); header('Location: ./index.php?a=login'); exit; }

// PROFILE (change password)
if($a==='profile'){
  require_login();
  if($_SERVER['REQUEST_METHOD']==='POST'){
    $old = (string)($_POST['old']??'');
    $n1  = (string)($_POST['new1']??'');
    $n2  = (string)($_POST['new2']??'');
    if($n1==='' || $n1!==$n2){ flash('两次新密码不一致'); header('Location: ./index.php?a=profile'); exit; }
    $st=$pdo->prepare("SELECT * FROM users WHERE id=?"); $st->execute([current_user()['id']]); $u=$st->fetch(PDO::FETCH_ASSOC);
    if(!$u || !password_verify($old, $u['password_hash'])){ flash('当前密码不正确'); header('Location: ./index.php?a=profile'); exit; }
    $hash=password_hash($n1, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash, (int)$u['id']]);
    flash('密码已更新'); header('Location: ./index.php'); exit;
  }
  render('profile'); exit;
}

// HOME DASHBOARD
if($a==='' || $a==='home'){
  require_login();
  $sql = "SELECT i.shop, 
              SUM(i.amount_due) AS ar_sum,
              COALESCE((SELECT SUM(a.amount) FROM ar_allocations a JOIN ar_invoices i2 ON i2.id=a.ar_id WHERE i2.shop=i.shop),0) AS col_sum
          FROM ar_invoices i
          GROUP BY i.shop
          ORDER BY i.shop ASC";
  $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
  render('home', compact('rows')); exit;
}

// AR LIST
if($a==='ar'){
  require_login();
  $order = (($_GET['sort']??'date_desc')==='id_desc') ? 'i.id DESC' : 'i.pay_time DESC, i.id DESC';
  $rows = $pdo->query("SELECT i.*, COALESCE((SELECT SUM(a.amount) FROM ar_allocations a WHERE a.ar_id=i.id),0) AS collected 
                       FROM ar_invoices i 
                       ORDER BY $order")->fetchAll(PDO::FETCH_ASSOC);
  render('ar_list', compact('rows')); exit;
}

// RCPTS LIST
if($a==='rcpts'){
  require_login();
  $order = (($_GET['sort']??'date_desc')==='id_desc') ? 'r.id DESC' : 'COALESCE(r.last_tx_time, r.receipt_date) DESC, r.id DESC';
  $rows = $pdo->query("SELECT r.*,
              COALESCE((SELECT SUM(a.amount) FROM ar_allocations a WHERE a.rcpt_id=r.id),0) AS alloc_sum,
              (r.net_amount - COALESCE((SELECT SUM(a.amount) FROM ar_allocations a WHERE a.rcpt_id=r.id),0)) AS left_amt
            FROM ar_receipts r
            ORDER BY $order")->fetchAll(PDO::FETCH_ASSOC);
  render('rcpt_list', compact('rows')); exit;
}

// AR APPLY
if($a==='ar_apply'){
  require_login();
  $id = (int)($_GET['id']??0); $inv = ar_get($id);
  if(!$inv){ flash('应收不存在'); header('Location: ./index.php?a=ar'); exit; }
  $allocated = ar_collected($id);
  $allocs = $pdo->query("SELECT a.id,a.rcpt_id,a.amount,r.shop,r.receipt_date,r.last_tx_time FROM ar_allocations a JOIN ar_receipts r ON r.id=a.rcpt_id WHERE a.ar_id=".$id." ORDER BY a.id DESC")->fetchAll(PDO::FETCH_ASSOC);
  $st = $pdo->prepare("SELECT r.*,
              (r.net_amount - COALESCE((SELECT SUM(a.amount) FROM ar_allocations a WHERE a.rcpt_id=r.id),0)) AS left_amt
            FROM ar_receipts r WHERE r.shop=? ORDER BY COALESCE(r.last_tx_time,r.receipt_date) DESC, r.id DESC");
  $st->execute([$inv['shop']]); $rcpts = $st->fetchAll(PDO::FETCH_ASSOC);
  render('ar_apply', compact('inv','allocated','allocs','rcpts')); exit;
}

// APPLY SAVE
if($a==='ar_apply_save' && $_SERVER['REQUEST_METHOD']==='POST'){
  require_login();
  $ar_id = (int)($_POST['ar_id']??0);
  $inv = ar_get($ar_id); if(!$inv){ flash('应收不存在'); header('Location: ./index.php?a=ar'); exit; }
  $alloc = $_POST['alloc'] ?? [];
  $pdo->beginTransaction();
  foreach($alloc as $rcpt_id=>$amt){
    $amt = (float)$amt; $rcpt_id=(int)$rcpt_id;
    if($amt<=0) continue;
    $left = rcpt_left_amt($rcpt_id); if($left<=0) continue;
    $need = max(0.0, (float)$inv['amount_due'] - ar_collected($ar_id));
    if($need<=0) break;
    $take = min($amt, $left, $need);
    $st = $pdo->prepare("INSERT INTO ar_allocations (ar_id,rcpt_id,amount,created_by,created_at) VALUES (?,?,?,?,?)");
    $st->execute([$ar_id,$rcpt_id,$take,current_user()['id']??null,date('Y-m-d H:i:s')]);
  }
  $pdo->commit();
  // update status
  $col = ar_collected($ar_id);
  $pdo->prepare("UPDATE ar_invoices SET status=? WHERE id=?")->execute([ ($col >= (float)$inv['amount_due']-1e-6 ? 'closed':'open'), $ar_id ]);
  flash('已保存分配'); header('Location: ./index.php?a=ar_apply&id='.$ar_id); exit;
}

// ALLOC delete / clear
if($a==='ar_alloc_delete'){
  require_login();
  $id=(int)($_GET['id']??0);
  $row = $pdo->query("SELECT ar_id FROM ar_allocations WHERE id=".$id)->fetch(PDO::FETCH_ASSOC);
  if($row){
    $pdo->exec("DELETE FROM ar_allocations WHERE id=".$id);
    $ar_id=(int)$row['ar_id']; $inv=ar_get($ar_id);
    if($inv){ $col=ar_collected($ar_id); $pdo->prepare("UPDATE ar_invoices SET status=? WHERE id=?")->execute([ ($col>=(float)$inv['amount_due']-1e-6?'closed':'open'), $ar_id ]); }
    flash('已删除一条分配');
    header('Location: ./index.php?a=ar_apply&id='.$ar_id); exit;
  }
  flash('记录不存在'); header('Location: ./index.php?a=ar'); exit;
}
if($a==='ar_alloc_clear'){
  require_login();
  $ar_id=(int)($_GET['id']??0);
  $pdo->exec("DELETE FROM ar_allocations WHERE ar_id=".$ar_id);
  $pdo->prepare("UPDATE ar_invoices SET status='open' WHERE id=?")->execute([$ar_id]);
  flash('已清空该应收的分配');
  header('Location: ./index.php?a=ar_apply&id='.$ar_id); exit;
}

// IMPORT AR
if($a==='import_ar'){
  require_login();
  if($_SERVER['REQUEST_METHOD']!=='POST'){ render('import_ar'); exit; }
  if(empty($_FILES['file']['tmp_name'])){ flash('未选择文件'); header('Location: ./index.php?a=import_ar'); exit; }
  $fp = fopen($_FILES['file']['tmp_name'],'r');
  if(!$fp){ flash('文件读取失败'); header('Location: ./index.php?a=import_ar'); exit; }
  $header = fgetcsv($fp);
  if($header){ $header[0] = ltrim((string)$header[0], "\xEF\xBB\xBF"); }
  $map = array_flip($header);
  $need = ['店铺','交易日期','交易类型','进帐|支出','金额'];
  foreach($need as $c){ if(!isset($map[$c])){ fclose($fp); flash('列缺失：'.$c); header('Location: ./index.php?a=import_ar'); exit; } }
  $ins = $pdo->prepare("INSERT INTO ar_invoices (shop,pay_time,amount_due,note,status,created_by,created_at) VALUES (?,?,?,?,?,?,?)");
  $n=0;
  while(($row=fgetcsv($fp))!==false){
    $shop = normalize_shop($row[$map['店铺']]);
    $tdate= trim((string)$row[$map['交易日期']]);
    $ttype= (string)$row[$map['交易类型']];
    $io= (string)$row[$map['进帐|支出']];
    $amt = (float)str_replace([',','¥'],['',''],$row[$map['金额']]);
    if($shop===''||$tdate==='') continue;
    // 只导入 提款 & 支出
    if(strpos($ttype,'提款')===false) continue;
    if(strpos($io,'支出')===false) continue;
    $amt = abs($amt);
    $ins->execute([$shop, norm_date($tdate) ?: substr($tdate,0,10), $amt, null, 'open', current_user()['id']??null, date('Y-m-d H:i:s')]);
    $n++;
  }
  fclose($fp);
  audit('import.ar','ar_invoices',null,['count'=>$n]); flash("导入应收完成，共 {$n} 条"); header('Location: ./index.php?a=ar'); exit;
}

// IMPORT RECEIPTS
if($a==='import_rcpt'){
  require_login();
  if($_SERVER['REQUEST_METHOD']!=='POST'){ render('import_rcpt'); exit; }
  if(empty($_FILES['file']['tmp_name'])){ flash('未选择文件'); header('Location: ./index.php?a=import_rcpt'); exit; }
  $fp = fopen($_FILES['file']['tmp_name'],'r'); if(!$fp){ flash('文件读取失败'); header('Location: ./index.php?a=import_rcpt'); exit; }
  $header = fgetcsv($fp); if($header){ $header[0]=ltrim((string)$header[0], "\xEF\xBB\xBF"); }
  $map = array_flip($header);
  $need = ['店铺','回款日期','回款金额','手续费','总金额','末笔时间','末笔金额'];
  foreach($need as $c){ if(!isset($map[$c])){ fclose($fp); flash('列缺失：'.$c); header('Location: ./index.php?a=import_rcpt'); exit; } }
  // Optional columns
  $col_note = $map['备注'] ?? ($map['备注信息'] ?? null);
  $col_method = $map['回款方式'] ?? ($map['付款方式'] ?? ($map['支付方式'] ?? null));
  $ins = $pdo->prepare("INSERT INTO ar_receipts (shop,receipt_date,last_tx_time,last_tx_amount,gross_amount,fee_amount,net_amount,pay_method,note,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
  $n=0;
  while(($row=fgetcsv($fp))!==false){
    $shop = normalize_shop($row[$map['店铺']]);
    $rdate= trim((string)$row[$map['回款日期']]); $rdate = norm_date($rdate) ?: substr($rdate,0,10);
    $gross = $row[$map['回款金额']]; if($gross===''||$gross===null) $gross = $row[$map['总金额']];
    $gross = (float)str_replace([',','¥'],['',''], (string)$gross);
    $fee = (float)str_replace([',','¥'],['',''], (string)$row[$map['手续费']]);
    $net = $gross - $fee;
    $last_time = norm_date($row[$map['末笔时间']]); if(!$last_time) $last_time = $rdate;
    $last_amt = (float)str_replace([',','¥'],['',''], (string)$row[$map['末笔金额']]);
    $note = ($col_note!==null)? (string)$row[$col_note] : null;
    $method = ($col_method!==null)? (string)$row[$col_method] : null;
    if($shop===''||$rdate==='') continue;
    $ins->execute([$shop,$rdate,$last_time,$last_amt,$gross,$fee,$net,$method,$note,current_user()['id']??null,date('Y-m-d H:i:s')]);
    $n++;
  }
  fclose($fp);
  audit('import.rcpt','ar_receipts',null,['count'=>$n]); flash("导入实收完成，共 {$n} 条"); header('Location: ./index.php?a=rcpts'); exit;
}

// AUTO MATCH (±3 days by closest)
if($a==='ar_auto_all'){
  require_login();
  $open = $pdo->query("SELECT * FROM ar_invoices WHERE status='open' ORDER BY pay_time ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
  $done=0; $made=0;
  foreach($open as $inv){
    $ar_id=(int)$inv['id'];
    $due=(float)$inv['amount_due']; $col=ar_collected($ar_id); $remain=$due-$col;
    if($remain<=1e-6) continue;
    $pt_str = norm_date($inv['pay_time']) ?: $inv['pay_time'];
    $pt=new DateTime($pt_str);
    $rows=$pdo->prepare("SELECT r.*,
              (r.net_amount - COALESCE((SELECT SUM(a.amount) FROM ar_allocations a WHERE a.rcpt_id=r.id),0)) AS left_amt
            FROM ar_receipts r WHERE r.shop=? ORDER BY COALESCE(r.last_tx_time,r.receipt_date) ASC, r.id ASC");
    $rows->execute([$inv['shop']]); $rows=$rows->fetchAll(PDO::FETCH_ASSOC);
    foreach($rows as $r){
      if($remain<=1e-6) break;
      $dt = $r['last_tx_time'] ? new DateTime($r['last_tx_time']) : new DateTime($r['receipt_date']);
      $diff = abs((int)$pt->diff($dt)->format('%a'));
      if($diff>3) continue;
      $left=(float)$r['left_amt']; if($left<=1e-6) continue;
      $take = min($left, $remain);
      $pdo->prepare("INSERT INTO ar_allocations (ar_id,rcpt_id,amount,created_by,created_at) VALUES (?,?,?,?,?)")
          ->execute([$ar_id,(int)$r['id'],$take,current_user()['id']??null,date('Y-m-d H:i:s')]);
      $remain -= $take; $made++;
    }
    $new=ar_collected($ar_id);
    $pdo->prepare("UPDATE ar_invoices SET status=? WHERE id=?")->execute([ ($new>=$due-1e-6?'closed':'open'), $ar_id ]);
    $done++;
  }
  flash("已自动匹配 {$done} 条未结应收，共生成 {$made} 条分配（同店±3天）");
  header('Location: ./index.php?a=ar'); exit;
}

// AUTO MATCH FIFO (receipt-driven with anchor)
if($a==='ar_auto_fifo'){
  require_login();
  $daysTol = isset($_GET['days']) ? max(0, (int)$_GET['days']) : 7;
  $amtTol  = isset($_GET['amt_tol']) ? max(0.0, (float)$_GET['amt_tol']) : 0.01;
  $pctTol  = isset($_GET['pct_tol']) ? max(0.0, (float)$_GET['pct_tol']) : 0.0;

  $rcpts = $pdo->query("SELECT r.*, (CASE WHEN r.last_tx_time IS NOT NULL AND r.last_tx_time!='' THEN r.last_tx_time ELSE r.receipt_date END) AS cutoff_dt
                        FROM ar_receipts r ORDER BY cutoff_dt ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

  $used=0; $made=0; $anchors_ok=0; $anchors_miss=0; $sum_bad=0;

  foreach($rcpts as $r){
    $rcpt_id=(int)$r['id'];
    // compute left for this receipt
    $net = (float)$r['net_amount'];
    $al  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM ar_allocations WHERE rcpt_id=".$rcpt_id)->fetchColumn();
    $left = max(0.0, $net - $al);
    if($left<=1e-6) continue;

    $shop = $r['shop']; $cutoff = new DateTime($r['cutoff_dt']);
    $maxDate = clone $cutoff; if($daysTol>0) $maxDate->modify("+{$daysTol} days");

    $st=$pdo->prepare("SELECT * FROM ar_invoices WHERE shop=? AND status='open' AND pay_time<=? ORDER BY pay_time ASC, id ASC");
    $st->execute([$shop, $maxDate->format('Y-m-d')]); $cands=$st->fetchAll(PDO::FETCH_ASSOC);
    if(!$cands) continue;

    $anchorAmt = isset($r['last_tx_amount']) && $r['last_tx_amount']!=='' ? abs((float)$r['last_tx_amount']) : 0.0;
    $anchorIdx = -1;
    $drift = 0;
    if($anchorAmt>0){
      foreach($cands as $idx=>$row){
        $amt=(float)$row['amount_due'];
        $dt = new DateTime($row['pay_time']);
        $diff = abs((int)$cutoff->diff($dt)->format('%a'));
        if(abs($amt - $anchorAmt) <= max($amtTol, $anchorAmt*$pctTol) && $diff <= max(14,$daysTol)){
          $anchorIdx = max($anchorIdx, $idx);
          $drift = $diff;
        }
      }
    }
    if($anchorAmt>0 && $anchorIdx<0){ $anchors_miss++; }

    $range = ($anchorIdx>=0) ? array_slice($cands, 0, $anchorIdx+1) : $cands;

    $alloc_sum=0.0;
    foreach($range as $row){
      if($left<=1e-6) break;
      $ar_id=(int)$row['id'];
      $due=(float)$row['amount_due'];
      $col=(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM ar_allocations WHERE ar_id=".$ar_id)->fetchColumn();
      $need = max(0.0, $due-$col);
      if($need<=1e-6) continue;
      $take = min($need, $left);
      $pdo->prepare("INSERT INTO ar_allocations (ar_id,rcpt_id,amount,created_by,created_at) VALUES (?,?,?,?,?)")
          ->execute([$ar_id,$rcpt_id,$take,current_user()['id']??null,date('Y-m-d H:i:s')]);
      $left -= $take; $alloc_sum += $take; $made++;
      // update status
      $newcol=(float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM ar_allocations WHERE ar_id=".$ar_id)->fetchColumn();
      $pdo->prepare("UPDATE ar_invoices SET status=? WHERE id=?")->execute([ ($newcol>=$due-1e-6?'closed':'open'), $ar_id ]);
    }

    if($anchorIdx>=0){
      $sum_due = 0.0; foreach($range as $row){ $sum_due += (float)$row['amount_due']; }
      $tol = max($amtTol, ((float)$r['net_amount']) * $pctTol);
      if(abs(((float)$r['net_amount']) - $sum_due) <= $tol){ $anchors_ok++; } else { $sum_bad++; }
    }

    if($alloc_sum>0) $used++;
  }

  flash("FIFO完成：收款参与{$used}笔，生成分配{$made}条；有锚OK{$anchors_ok}，找不到锚{$anchors_miss}，区间合计异常{$sum_bad}（请人工校正）");
  header('Location: ./index.php?a=ar'); exit;
}

// TOOLS
if($a==='tools'){
  require_login();
  $sum_unapplied = $pdo->query("SELECT shop, SUM(net_amount - COALESCE((SELECT SUM(amount) FROM ar_allocations a WHERE a.rcpt_id=r.id),0)) AS left_sum
                                FROM ar_receipts r GROUP BY shop ORDER BY left_sum DESC")->fetchAll(PDO::FETCH_ASSOC);
  $sum_open_ar = $pdo->query("SELECT shop, SUM(amount_due - COALESCE((SELECT SUM(amount) FROM ar_allocations a WHERE a.ar_id=i.id),0)) AS left_sum
                              FROM ar_invoices i GROUP BY shop ORDER BY left_sum DESC")->fetchAll(PDO::FETCH_ASSOC);
  render('tools', compact('sum_unapplied','sum_open_ar')); exit;
}

// DIAGNOSTICS — 对账诊断（直观显示问题段）
if($a==='diagnostics'){
  require_login();
  $days = isset($_GET['days']) ? max(0,(int)$_GET['days']) : 7;
  $amt_tol = isset($_GET['amt_tol']) ? (float)$_GET['amt_tol'] : 0.01;
  $pct_tol = isset($_GET['pct_tol']) ? (float)$_GET['pct_tol'] : 0.003; // 0.3%
  $shop_q = trim((string)($_GET['shop']??''));
  $show = ($_GET['show']??'bad')==='all' ? 'all' : 'bad';

  $where = ""; $args = [];
  if($shop_q!==''){ $where = "WHERE r.shop = ?"; $args[] = normalize_shop($shop_q); }

  $sql = "SELECT r.*,
            (CASE WHEN r.last_tx_time IS NOT NULL AND r.last_tx_time!='' THEN r.last_tx_time ELSE r.receipt_date END) AS cutoff_dt,
            COALESCE((SELECT SUM(a.amount) FROM ar_allocations a WHERE a.rcpt_id=r.id),0) AS alloc_sum,
            (r.net_amount - COALESCE((SELECT SUM(a.amount) FROM ar_allocations a WHERE a.rcpt_id=r.id),0)) AS left_amt
          FROM ar_receipts r {$where}
          ORDER BY cutoff_dt DESC, r.id DESC
          LIMIT 1000";
  $st = $pdo->prepare($sql); $st->execute($args);
  $rcpts = $st->fetchAll(PDO::FETCH_ASSOC);

  $rows = [];
  foreach($rcpts as $r){
    $cutoff = new DateTime($r['cutoff_dt']);
    $maxDate = clone $cutoff; if($days>0) $maxDate->modify("+{$days} days");

    // 候选应收（同店，pay_time<=cutoff+days）
    $st2=$pdo->prepare("SELECT * FROM ar_invoices WHERE shop=? AND pay_time<=? ORDER BY pay_time ASC, id ASC");
    $st2->execute([$r['shop'], $maxDate->format('Y-m-d')]);
    $cands=$st2->fetchAll(PDO::FETCH_ASSOC);

    $anchorAmt = isset($r['last_tx_amount']) && $r['last_tx_amount']!=='' ? abs((float)$r['last_tx_amount']) : 0.0;
    $anchorIdx=-1; $drift=0;
    if($anchorAmt>0){
      foreach($cands as $idx=>$row){
        $amt=(float)$row['amount_due'];
        $dt=new DateTime($row['pay_time']);
        $d=abs((int)$cutoff->diff($dt)->format('%a'));
        if(abs($amt-$anchorAmt)<=max($amt_tol,$anchorAmt*$pct_tol) && $d<=max(14,$days)){
          $anchorIdx=max($anchorIdx,$idx); $drift=$d;
        }
      }
    }
    $range = ($anchorIdx>=0) ? array_slice($cands,0,$anchorIdx+1) : $cands;
    $sum_due = 0.0; foreach($range as $row){ $sum_due += (float)$row['amount_due']; }
    $net = (float)$r['net_amount']; $diff = $net - $sum_due;
    $ok_sum = abs($diff) <= max($amt_tol, $net*$pct_tol);

    $anchor_hit = ($anchorAmt<=0) ? false : ($anchorIdx>=0);
    $anchor_label = $anchorAmt<=0 ? '未提供' : ($anchor_hit ? '命中' : '未命中');

    // 状态判定
    $status = 'OK';
    if(!$ok_sum || ($anchorAmt>0 && !$anchor_hit)){
      $status = '需核对';
    }
    if(!$ok_sum && ($anchorAmt>0 && !$anchor_hit)){
      $status = '异常';
    }
    // 显示策略
    if($show==='bad' && $status==='OK') continue;

    $rows[] = [
      'shop'=>$r['shop'],
      'cutoff_dt'=>$r['cutoff_dt'],
      'anchor_amt'=>$anchorAmt,
      'net_amount'=>$net,
      'sum_due'=>$sum_due,
      'diff'=>$diff,
      'anchor_hit'=>$anchor_hit,
      'anchor_label'=>$anchor_label,
      'drift_days'=>$drift,
      'left_amt'=>(float)$r['left_amt'],
      'status'=>$status,
    ];
  }

  // Aggregations
  $agg_shops = []; $agg_months = [];
  foreach($rows as $x){
    $s = $x['shop'];
    $ym = substr($x['cutoff_dt'],0,7);
    if(!isset($agg_shops[$s])) $agg_shops[$s] = ['shop'=>$s,'issues'=>0,'sum_abs_diff'=>0.0,'unapplied'=>0.0];
    if(!isset($agg_months[$ym])) $agg_months[$ym] = ['month'=>$ym,'issues'=>0,'sum_abs_diff'=>0.0,'unapplied'=>0.0];
    $is_issue = ($x['status']!=='OK');
    if($is_issue){ $agg_shops[$s]['issues']++; $agg_months[$ym]['issues']++; }
    $agg_shops[$s]['sum_abs_diff'] += abs((float)$x['diff']);
    $agg_months[$ym]['sum_abs_diff'] += abs((float)$x['diff']);
    $agg_shops[$s]['unapplied'] += max(0.0,(float)$x['left_amt']);
    $agg_months[$ym]['unapplied'] += max(0.0,(float)$x['left_amt']);
  }
  $agg_shops = array_values($agg_shops);
  usort($agg_shops, function($a,$b){ if($a['issues']!==$b['issues']) return $b['issues']-$a['issues']; return $b['sum_abs_diff']<=>$a['sum_abs_diff']; });
  $agg_months = array_values($agg_months);
  usort($agg_months, function($a,$b){ if($a['issues']!==$b['issues']) return $b['issues']-$a['issues']; return $b['sum_abs_diff']<=>$a['sum_abs_diff']; });
  $agg_shops = array_slice($agg_shops,0,10);
  $agg_months = array_slice($agg_months,0,10);

  render('diagnostics', compact('rows','days','amt_tol','pct_tol','show','agg_shops','agg_months')); exit;
}

// USERS MGMT (admin only)

if($a==='users'){
  require_login(); if(role()!=='admin'){ http_response_code(403); echo "Forbidden"; exit; }
  if($_SERVER['REQUEST_METHOD']==='POST'){
    if(isset($_POST['username']) && $_POST['username']!==''){
      $u = trim((string)$_POST['username']);
      $p = (string)($_POST['password'] ?? '123456');
      $r = (string)($_POST['role'] ?? 'viewer');
      $real = trim((string)($_POST['real_name'] ?? ''));
      $hash = password_hash($p, PASSWORD_DEFAULT);
      $pdo->prepare("INSERT INTO users (username,password_hash,role,real_name,created_at) VALUES (?,?,?,?,?)")->execute([$u,$hash,$r,$real,date('Y-m-d H:i:s')]);
      audit('user.add','users',null,['username'=>$u,'role'=>$r,'real_name'=>$real]);
      flash('已新增用户'); header('Location: ./index.php?a=users'); exit;
    }
    if(isset($_POST['set_role']) && $_POST['set_role']!==''){
      $id=(int)$_POST['id']; $r=(string)$_POST['set_role'];
      $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$r,$id]);
      audit('user.role','users',$id,['role'=>$r]);
      flash('角色已更新'); header('Location: ./index.php?a=users'); exit;
    }
    if(isset($_POST['toggle_perm_edit_ar'])){
      $id=(int)$_POST['id'];
      $cur = (int)$pdo->query("SELECT COALESCE(perm_edit_ar,0) FROM users WHERE id=".$id)->fetchColumn();
      $new = $cur?0:1;
      $pdo->prepare("UPDATE users SET perm_edit_ar=? WHERE id=?")->execute([$new,$id]);
      audit('user.perm_edit_ar','users',$id,['new'=>$new]);
      flash('已更新“允许改应收”'); header('Location: ./index.php?a=users'); exit;
    }
    if(isset($_POST['set_real_name'])){
      $id=(int)$_POST['id']; $rn=trim((string)$_POST['real_name']);
      $pdo->prepare("UPDATE users SET real_name=? WHERE id=?")->execute([$rn,$id]);
      audit('user.real_name','users',$id,['real_name'=>$rn]);
      flash('姓名已更新'); header('Location: ./index.php?a=users'); exit;
    }
    if(isset($_POST['reset'])){
      $id=(int)$_POST['id']; $hash=password_hash('123456', PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash,$id]);
      audit('user.resetpwd','users',$id,[]);
      flash('密码已重置为 123456'); header('Location: ./index.php?a=users'); exit;
    }
  }
  $users = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
  render('users', compact('users')); exit;
}

  require_login(); if(role()!=='admin'){ http_response_code(403); echo "Forbidden"; exit; }
  if($_SERVER['REQUEST_METHOD']==='POST'){
    if(isset($_POST['username']) && $_POST['username']!==''){
      $u = trim((string)$_POST['username']);
      $p = (string)($_POST['password'] ?? '123456');
      $r = (string)($_POST['role'] ?? 'viewer');
      $hash = password_hash($p, PASSWORD_DEFAULT);
      $pdo->prepare("INSERT INTO users (username,password_hash,role,created_at) VALUES (?,?,?,?)")->execute([$u,$hash,$r,date('Y-m-d H:i:s')]);
      flash('已新增用户'); header('Location: ./index.php?a=users'); exit;
    }
    if(isset($_POST['set_role']) && $_POST['set_role']!==''){
      $id=(int)$_POST['id']; $r=(string)$_POST['set_role'];
      $pdo->prepare("UPDATE users SET role=? WHERE id=?")->execute([$r,$id]);
      flash('角色已更新'); header('Location: ./index.php?a=users'); exit;
    }
    if(isset($_POST['reset'])){
      $id=(int)$_POST['id']; $hash=password_hash('123456', PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash,$id]);
      flash('密码已重置为 123456'); header('Location: ./index.php?a=users'); exit;
    }
  }
  $users = $pdo->query("SELECT * FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
  render('users', compact('users')); exit;
// ADMIN WIPE (admin only): clear business data
if($a==='admin_wipe'){
  require_login(); if(role()!=='admin'){ http_response_code(403); echo "Forbidden"; exit; }
  if($_SERVER['REQUEST_METHOD']==='POST'){
    if(($_POST['confirm'] ?? '') !== 'WIPE'){ flash('口令不正确'); header('Location: ./index.php?a=admin_wipe'); exit; }
    $pdo->exec("DELETE FROM ar_allocations");
    $pdo->exec("DELETE FROM ar_receipts");
    $pdo->exec("DELETE FROM ar_invoices");
    flash('已清空业务数据'); header('Location: ./index.php'); exit;
  }
  render('admin_wipe'); exit;
}


// NEW RECEIPT
if($a==='rcpt_new'){
  require_login(); if(!can('edit_rcpt')){ http_response_code(403); echo "Forbidden"; exit; }
  if($_SERVER['REQUEST_METHOD']==='POST'){
    $shop = normalize_shop($_POST['shop'] ?? '');
    $receipt_date = norm_date($_POST['receipt_date'] ?? '') ?: null;
    $last_tx_time = norm_date($_POST['last_tx_time'] ?? '') ?: $receipt_date;
    $last_tx_amount = (float)str_replace([',','¥'],['',''], (string)($_POST['last_tx_amount'] ?? '0'));
    $gross = (float)str_replace([',','¥'],['',''], (string)($_POST['gross_amount'] ?? '0'));
    $fee = (float)str_replace([',','¥'],['',''], (string)($_POST['fee_amount'] ?? '0'));
    $net_in = $_POST['net_amount'] ?? '';
    $net = ($net_in==='') ? ($gross - $fee) : (float)str_replace([',','¥'],['',''], (string)$net_in);
    $pay_method = trim((string)($_POST['pay_method'] ?? ''));
    $note = trim((string)($_POST['note'] ?? ''));
    if($shop==='' || !$receipt_date){ flash('店铺/日期必填'); header('Location: ./index.php?a=rcpt_new'); exit; }
    $st = $pdo->prepare("INSERT INTO ar_receipts (shop,receipt_date,last_tx_time,last_tx_amount,gross_amount,fee_amount,net_amount,pay_method,note,created_by,created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
    $st->execute([$shop,$receipt_date,$last_tx_time,$last_tx_amount,$gross,$fee,$net,$pay_method,$note,current_user()['id']??null,date('Y-m-d H:i:s')]);
    flash('新增实收已保存'); header('Location: ./index.php?a=rcpts'); exit;
  }
  $r = ['id'=>0,'shop'=>'','receipt_date'=>date('Y-m-d'),'last_tx_time'=>'','last_tx_amount'=>'','gross_amount'=>'','fee_amount'=>'','net_amount'=>'','pay_method'=>'','note'=>''];
  render('rcpt_new', compact('r')); exit;
}


// EDIT RECEIPT
if($a==='rcpt_edit'){
  require_login(); if(!can('edit_rcpt')){ http_response_code(403); echo "Forbidden"; exit; }
  $id = (int)($_GET['id'] ?? 0);
  if($_SERVER['REQUEST_METHOD']==='POST'){
    $shop = normalize_shop($_POST['shop'] ?? '');
    $receipt_date = norm_date($_POST['receipt_date'] ?? '') ?: null;
    $last_tx_time = norm_date($_POST['last_tx_time'] ?? '') ?: null;
    $last_tx_amount = (float)str_replace([',','¥'],['',''], (string)($_POST['last_tx_amount'] ?? ''));
    $gross = (float)str_replace([',','¥'],['',''], (string)($_POST['gross_amount'] ?? ''));
    $fee = (float)str_replace([',','¥'],['',''], (string)($_POST['fee_amount'] ?? ''));
    $net_in = $_POST['net_amount'] ?? '';
    $net = ($net_in==='') ? ($gross - $fee) : (float)str_replace([',','¥'],['',''], (string)$net_in);
    $pay_method = trim((string)($_POST['pay_method'] ?? ''));
    $note = trim((string)($_POST['note'] ?? ''));
    $st = $pdo->prepare("UPDATE ar_receipts SET shop=?,receipt_date=?,last_tx_time=?,last_tx_amount=?,gross_amount=?,fee_amount=?,net_amount=?,pay_method=?,note=? WHERE id=?");
    $st->execute([$shop,$receipt_date,$last_tx_time,$last_tx_amount,$gross,$fee,$net,$pay_method,$note,$id]);
    flash('已保存'); header('Location: ./index.php?a=rcpts'); exit;
  } else {
    $st = $pdo->prepare("SELECT * FROM ar_receipts WHERE id=?"); $st->execute([$id]); $r=$st->fetch(PDO::FETCH_ASSOC);
    if(!$r){ flash('记录不存在'); header('Location: ./index.php?a=rcpts'); exit; }
    render('rcpt_edit', compact('r')); exit;
  }
}

// EDIT AR (invoices)
if($a==='ar_edit'){
  require_login(); if(!can('edit_ar')){ http_response_code(403); echo "Forbidden"; exit; }
  $id = (int)($_GET['id'] ?? 0);
  if($_SERVER['REQUEST_METHOD']==='POST'){
    $shop = normalize_shop($_POST['shop'] ?? '');
    $pay_time = norm_date($_POST['pay_time'] ?? '') ?: null;
    $amount_due = (float)str_replace([',','¥'],['',''], (string)($_POST['amount_due'] ?? ''));
    $note = trim((string)($_POST['note'] ?? ''));
    $status = in_array($_POST['status'] ?? 'open', ['open','closed'], true) ? $_POST['status'] : 'open';
    $st = $pdo->prepare("UPDATE ar_invoices SET shop=?,pay_time=?,amount_due=?,note=?,status=? WHERE id=?");
    $st->execute([$shop,$pay_time,$amount_due,$note,$status,$id]);
    flash('应收已保存'); header('Location: ./index.php?a=ar'); exit;
  } else {
    $st = $pdo->prepare("SELECT * FROM ar_invoices WHERE id=?"); $st->execute([$id]); $r=$st->fetch(PDO::FETCH_ASSOC);
    if(!$r){ flash('记录不存在'); header('Location: ./index.php?a=ar'); exit; }
    render('ar_edit', compact('r')); exit;
  }
}

// default
header('Location: ./index.php');


// AUDIT LOGS (admin)
if($a==='logs'){
  require_login(); if(role()!=='admin'){ http_response_code(403); echo "Forbidden"; exit; }
  $q = trim((string)($_GET['q'] ?? ''));
  $where = ""; $args=[];
  if($q!==''){ $where="WHERE username LIKE ? OR action LIKE ? OR entity LIKE ? OR details LIKE ?"; $args=['%'.$q.'%','%'.$q.'%','%'.$q.'%','%'.$q.'%']; }
  $rows = $pdo->prepare("SELECT * FROM audit_logs $where ORDER BY id DESC LIMIT 500");
  $rows->execute($args); $rows=$rows->fetchAll(PDO::FETCH_ASSOC);
  render('logs', compact('rows','q')); exit;
}

// Export logs by month
if($a==='logs_export'){
  require_login(); if(role()!=='admin'){ http_response_code(403); echo "Forbidden"; exit; }
  $m = trim((string)($_GET['month'] ?? ''));
  if(!preg_match('/^\d{4}-\d{2}$/',$m)){ echo "bad month"; exit; }
  $st = $pdo->prepare("SELECT * FROM audit_logs WHERE substr(created_at,1,7)=? ORDER BY id ASC");
  $st->execute([$m]); $rows=$st->fetchAll(PDO::FETCH_ASSOC);
  header('Content-Type: text/csv; charset=utf-8');
  header('Content-Disposition: attachment; filename="audit_' . $m . '.csv"');
  $out = fopen('php://output','w');
  fputcsv($out, array_keys($rows? $rows[0]: ['id','user_id','username','action','entity','entity_id','details','ip','created_at']));
  foreach($rows as $r){ fputcsv($out, $r); }
  fclose($out); exit;
}

// Delete logs by month
if($a==='logs_delete'){
  require_login(); if(role()!=='admin'){ http_response_code(403); echo "Forbidden"; exit; }
  $m = trim((string)($_POST['month'] ?? ''));
  if(!preg_match('/^\d{4}-\d{2}$/',$m)){ flash('月份格式错误'); header('Location: ./index.php?a=logs'); exit; }
  $pdo->prepare("DELETE FROM audit_logs WHERE substr(created_at,1,7)=?")->execute([$m]);
  audit('logs.delete','audit_logs',null,['month'=>$m]);
  flash('已删除 '.$m.' 的日志'); header('Location: ./index.php?a=logs'); exit;
}
