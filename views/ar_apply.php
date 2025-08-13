<?php $page_title='应收分配'; ob_start(); ?>
<div class="card">
  <h2>应收 #<?= (int)$inv['id'] ?> · <?= htmlspecialchars($inv['shop']) ?> · <?= htmlspecialchars($inv['pay_time']) ?></h2>
  <div class="grid">
    <div><div class="badge">应收：<?= number_format((float)$inv['amount_due'],2) ?></div></div>
    <div><div class="badge">已分配：<?= number_format((float)$allocated,2) ?></div></div>
  </div>
</div>

<div class="card">
  <div style="display:flex;justify-content:space-between;align-items:center">
    <h3>已分配记录</h3>
    <div>
      <a class="btn btn-danger" href="./index.php?a=ar_alloc_clear&id=<?= (int)$inv['id'] ?>" onclick="return confirm('清空该应收的全部分配？');">清空</a>
    </div>
  </div>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>实收ID</th><th>店铺</th><th>到账日期</th><th>末笔时间</th><th>金额</th><th></th></tr></thead>
    <tbody>
      <?php foreach($allocs as $a): ?>
      <tr>
        <td><?= (int)$a['id'] ?></td>
        <td><?= (int)$a['rcpt_id'] ?></td>
        <td><?= htmlspecialchars($a['shop']) ?></td>
        <td><?= htmlspecialchars($a['receipt_date']) ?></td>
        <td><?= htmlspecialchars($a['last_tx_time']) ?></td>
        <td><?= number_format((float)$a['amount'],2) ?></td>
        <td><a class="btn btn-danger" href="./index.php?a=ar_alloc_delete&id=<?= (int)$a['id'] ?>" onclick="return confirm('删除这条分配？');">删</a></td>
      </tr>
      <?php endforeach; if(!$allocs): ?>
      <tr><td colspan="7" class="small">暂无分配</td></tr>
      <?php endif; ?>
    </tbody>
  </table></div>
</div>

<div class="card">
  <h3>候选实收（同店，最近优先）</h3>
  <form method="post" action="./index.php?a=ar_apply_save">
    <input type="hidden" name="ar_id" value="<?= (int)$inv['id'] ?>">
    <div class="table-wrap"><table>
      <thead><tr><th>ID</th><th>收款日期</th><th>末笔时间</th><th>净额</th><th>剩余可分</th><th>本次分配</th></tr></thead>
      <tbody>
        <?php foreach($rcpts as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>
          <td><?= htmlspecialchars($r['receipt_date']) ?></td>
          <td><?= htmlspecialchars($r['last_tx_time']) ?></td>
          <td><?= number_format((float)$r['net_amount'],2) ?></td>
          <td><?= number_format((float)$r['left_amt'],2) ?></td>
          <td><input class="input" name="alloc[<?= (int)$r['id'] ?>]" placeholder="0.00"></td>
        </tr>
        <?php endforeach; if(!$rcpts): ?>
        <tr><td colspan="6" class="small">无候选实收</td></tr>
        <?php endif; ?>
      </tbody>
    </table></div>
    <div style="margin-top:10px"><button class="btn btn-primary">保存分配</button></div>
  </form>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
