<?php $page_title='应收'; ob_start(); ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:10px;flex-wrap:wrap">
    <div class="small">
      <?php
        $total = (int)$pdo->query("SELECT COUNT(*) FROM ar_invoices")->fetchColumn();
        $maxid = (int)$pdo->query("SELECT COALESCE(MAX(id),0) FROM ar_invoices")->fetchColumn();
        $sort = $_GET['sort'] ?? 'date_desc';
        $sort_label = $sort==='id_desc' ? 'ID降序' : '日期降序';
      ?>
      共 <span class="badge"><?= $total ?></span> 条 · 最大ID <span class="badge"><?= $maxid ?></span> · 当前排序：<?= h($sort_label) ?>
    </div>
    <div>
      <a class="btn" href="./index.php?a=ar&sort=date_desc">按日期</a>
      <a class="btn" href="./index.php?a=ar&sort=id_desc">按ID</a>
      <a class="btn" href="./index.php?a=ar&status=open">只看未结</a>
    </div>
  </div>

  <div class="table-wrap">
  <table>
    <thead><tr>
      <th>ID</th><th>店铺</th><th>打款时间</th><th>应收</th><th>已分配</th><th>备注</th><th>状态</th><th>操作</th>
    </tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= h($r['shop']) ?></td>
        <td><?= h($r['pay_time']) ?></td>
        <td><?= number_format((float)$r['amount_due'],2) ?></td>
        <td><?= number_format((float)$r['collected'],2) ?></td>
        <td><?= h($r['note']) ?></td>
        <td><?= h($r['status']) ?></td>
        <td>
          <a class="btn" href="./index.php?a=ar_apply&id=<?= (int)$r['id'] ?>">分配</a>
          <?php if(can('edit_ar')): ?>
            <a class="btn" href="./index.php?a=ar_edit&id=<?= (int)$r['id'] ?>">编辑</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; if(!$rows): ?>
      <tr><td colspan="8" class="small">暂无数据</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
