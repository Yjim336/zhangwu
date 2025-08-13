<?php $page_title='操作日志'; ob_start(); ?>
<div class="card">
  <h2>操作日志</h2>
  <form method="get" action="./index.php" class="filters" style="display:flex;gap:8px;flex-wrap:wrap">
    <input type="hidden" name="a" value="logs">
    <input class="input" name="q" placeholder="搜索 用户/动作/实体" value="<?= h($q) ?>">
    <label>月份：<input class="input" type="month" name="month" id="monthpick"></label>
    <button class="btn">搜索</button>
    <a class="btn" onclick="if(getMonth()) location.href='./index.php?a=logs_export&month='+getMonth();">导出该月 CSV</a>
    <a class="btn btn-danger" onclick="if(getMonth() && confirm('删除该月所有日志？不可恢复')){ fetch('./index.php?a=logs_delete',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'month='+getMonth()}).then(()=>location.reload()); }">删除该月</a>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>时间</th><th>用户</th><th>动作</th><th>实体</th><th>记录ID</th><th>详情</th><th>IP</th></tr></thead>
    <tbody>
      <?php foreach($rows as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= h($r['created_at']) ?></td>
        <td><?= h(($r['username']??'').' #'.(int)($r['user_id']??0)) ?></td>
        <td><?= h($r['action']) ?></td>
        <td><?= h($r['entity']) ?></td>
        <td><?= (int)$r['entity_id'] ?></td>
        <td class="small"><pre style="white-space:pre-wrap"><?= h($r['details']) ?></pre></td>
        <td><?= h($r['ip']) ?></td>
      </tr>
      <?php endforeach; if(!$rows): ?>
      <tr><td colspan="8" class="small">暂无日志</td></tr>
      <?php endif; ?>
    </tbody>
  </table></div>
</div>
<script>
function getMonth(){ const m = document.getElementById('monthpick').value; return m && /^\d{4}-\d{2}$/.test(m) ? m : null; }
</script>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
