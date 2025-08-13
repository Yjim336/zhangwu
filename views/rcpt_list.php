<?php $page_title='实收'; ob_start(); ?>
<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;gap:10px;flex-wrap:wrap">
    <div class="small">
      <?php
        $total = (int)$pdo->query("SELECT COUNT(*) FROM ar_receipts")->fetchColumn();
        $maxid = (int)$pdo->query("SELECT COALESCE(MAX(id),0) FROM ar_receipts")->fetchColumn();
        $sort = $_GET['sort'] ?? 'date_desc';
        $sort_label = $sort==='id_desc' ? 'ID降序' : '日期降序';
      ?>
      共 <span class="badge"><?= $total ?></span> 条 · 最大ID <span class="badge"><?= $maxid ?></span> · 当前排序：<?= h($sort_label) ?>
    </div>
    <div>
      <a class="btn" href="./index.php?a=rcpts&sort=date_desc">按日期</a>
      <a class="btn" href="./index.php?a=rcpts&sort=id_desc">按ID</a>
      <?php if(can('edit_rcpt')): ?><a class="btn btn-primary" href="./index.php?a=rcpt_new">新增实收</a><?php endif; ?>
    </div>
  </div>

  <div class="table-wrap">
  <table>
    <thead><tr>
      <th>ID</th><th>店铺</th><th>到账日期</th><th>末笔时间</th>
      <th>末笔金额</th><th>手续费</th><th>净额</th><th>回款方式</th><th>备注</th>
      <th>已分配</th><th>剩余</th><th>操作</th>
    </tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
      <tr>
        <td><?= (int)$r['id'] ?></td>
        <td><?= h($r['shop']) ?></td>
        <td><?= h($r['receipt_date']) ?></td>
        <td><?= h($r['last_tx_time']) ?></td>
        <td><?= number_format((float)$r['last_tx_amount'],2) ?></td>
        <td><?= number_format((float)$r['fee_amount'],2) ?></td>
        <td><?= number_format((float)$r['net_amount'],2) ?></td>
        <td><?= h($r['pay_method']) ?></td>
        <td><?= h($r['note']) ?></td>
        <td><?= number_format((float)$r['alloc_sum'],2) ?></td>
        <td><?= number_format((float)$r['left_amt'],2) ?></td>
        <td>
          <?php if(can('edit_rcpt')): ?>
            <a class="btn" href="./index.php?a=rcpt_edit&id=<?= (int)$r['id'] ?>">编辑</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; if(!$rows): ?>
      <tr><td colspan="12" class="small">暂无数据</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
