<?php $page_title='首页 · 每店未收'; ob_start(); ?>
<div class="card">
  <h2>每店未收（应收-已分配）</h2>
  <table>
    <thead><tr><th>店铺</th><th>应收合计</th><th>已收合计</th><th>未收</th></tr></thead>
    <tbody>
    <?php foreach($rows as $r): ?>
      <tr>
        <td><?= htmlspecialchars($r['shop']) ?></td>
        <td><?= number_format((float)$r['ar_sum'],2) ?></td>
        <td><?= number_format((float)$r['col_sum'],2) ?></td>
        <td><span class="badge"><?= number_format(max(0,$r['ar_sum'] - $r['col_sum']),2) ?></span></td>
      </tr>
    <?php endforeach; if(!$rows): ?>
      <tr><td colspan="4" class="small">暂无数据，请先导入应收/实收</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
