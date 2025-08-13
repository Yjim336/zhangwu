<?php $page_title='工具'; ob_start(); ?>
<div class="card">
  <h2>工具</h2>
  <div class="grid">
    <div>
      <h3>未分配的实收（按店铺）</h3>
      <table>
        <thead><tr><th>店铺</th><th>未分配净额</th></tr></thead>
        <tbody>
          <?php foreach($sum_unapplied as $r): ?>
          <tr><td><?= htmlspecialchars($r['shop']) ?></td><td><?= number_format((float)$r['left_sum'],2) ?></td></tr>
          <?php endforeach; if(!$sum_unapplied): ?>
          <tr><td colspan="2" class="small">无</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <div>
      <h3>未结应收（按店铺）</h3>
      <table>
        <thead><tr><th>店铺</th><th>未收</th></tr></thead>
        <tbody>
          <?php foreach($sum_open_ar as $r): ?>
          <tr><td><?= htmlspecialchars($r['shop']) ?></td><td><?= number_format((float)$r['left_sum'],2) ?></td></tr>
          <?php endforeach; if(!$sum_open_ar): ?>
          <tr><td colspan="2" class="small">无</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
