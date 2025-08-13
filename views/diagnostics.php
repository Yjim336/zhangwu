<?php $page_title='对账诊断'; ob_start(); ?>
<div class="card">
  <h2>对账诊断</h2>
  <?php if(isset($agg_shops) && isset($agg_months)): ?>
  <div class="grid">
    <div>
      <h3>Top 店铺（问题条数优先）</h3>
      <div class="table-wrap"><table>
        <thead><tr><th>店铺</th><th>问题数</th><th>|差额|合计</th><th>未分配净额合计</th></tr></thead>
        <tbody>
          <?php foreach($agg_shops as $s): ?>
          <tr><td><?= h($s['shop']) ?></td><td><?= (int)$s['issues'] ?></td><td><?= number_format((float)$s['sum_abs_diff'],2) ?></td><td><?= number_format((float)$s['unapplied'],2) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
    <div>
      <h3>Top 月份（跨店汇总）</h3>
      <div class="table-wrap"><table>
        <thead><tr><th>月份</th><th>问题数</th><th>|差额|合计</th><th>未分配净额合计</th></tr></thead>
        <tbody>
          <?php foreach($agg_months as $m): ?>
          <tr><td><?= h($m['month']) ?></td><td><?= (int)$m['issues'] ?></td><td><?= number_format((float)$m['sum_abs_diff'],2) ?></td><td><?= number_format((float)$m['unapplied'],2) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  </div>
  <?php endif; ?>
  <form class="filters" method="get" action="./index.php">
    <input type="hidden" name="a" value="diagnostics">
    <label>店铺 <input class="input" name="shop" value="<?= h((string)($_GET['shop']??'')) ?>"></label>
    <label>日期容差天数 <input class="input" name="days" type="number" value="<?= (int)$days ?>"></label>
    <label>金额容差(绝对) <input class="input" name="amt_tol" type="number" step="0.01" value="<?= h((string)$amt_tol) ?>"></label>
    <label>比例容差(0.003=0.3%) <input class="input" name="pct_tol" type="number" step="0.0001" value="<?= h((string)$pct_tol) ?>"></label>
    <label>仅显示问题
      <select class="input" name="show">
        <option value="bad" <?= $show==='bad'?'selected':'' ?>>是</option>
        <option value="all" <?= $show==='all'?'selected':'' ?>>否</option>
      </select>
    </label>
    <button class="btn">应用</button>
  </form>

  <div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>店铺</th>
        <th>截止日期</th>
        <th>末笔金额</th>
        <th>净额</th>
        <th>区间应收合计</th>
        <th>差额</th>
        <th>锚点</th>
        <th>日期漂移</th>
        <th>未分配</th>
        <th>状态</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach($rows as $r): 
        $cls = $r['status']==='OK' ? 'ok' : ($r['status']==='需关注' ? 'warn' : 'err');
      ?>
      <tr>
        <td><?= h($r['shop']) ?></td>
        <td><?= h($r['cutoff_dt']) ?></td>
        <td><?= number_format((float)$r['anchor_amt'],2) ?></td>
        <td><?= number_format((float)$r['net_amount'],2) ?></td>
        <td><?= number_format((float)$r['sum_due'],2) ?></td>
        <td><?= number_format((float)$r['diff'],2) ?></td>
        <td><span class="badge <?= $r['anchor_hit']?'ok':'err' ?>"><?= $r['anchor_label'] ?></span></td>
        <td><span class="badge <?= $r['drift_days']>3?'warn':'ok' ?>"><?= (int)$r['drift_days'] ?>天</span></td>
        <td><span class="badge <?= $r['left_amt']>0.0001?'warn':'ok' ?>"><?= number_format((float)$r['left_amt'],2) ?></span></td>
        <td><span class="badge <?= $cls ?>"><?= h($r['status']) ?></span></td>
      </tr>
      <?php endforeach; if(!$rows): ?>
      <tr><td colspan="10" class="small">没有发现问题项（或暂无数据）。</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
