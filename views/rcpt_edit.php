<?php $page_title='编辑实收'; ob_start(); ?>
<div class="card">
  <h2>编辑实收 #<?= (int)$r['id'] ?></h2>
  <form method="post" action="./index.php?a=rcpt_edit&id=<?= (int)$r['id'] ?>">
    <div class="grid">
      <div><label>店铺</label><input class="input" name="shop" value="<?= h($r['shop']) ?>"></div>
      <div><label>到账日期</label><input class="input" name="receipt_date" value="<?= h($r['receipt_date']) ?>"></div>
      <div><label>末笔时间</label><input class="input" name="last_tx_time" value="<?= h($r['last_tx_time']) ?>"></div>
      <div><label>末笔金额</label><input class="input" name="last_tx_amount" value="<?= h($r['last_tx_amount']) ?>"></div>
      <div><label>回款金额(总额)</label><input class="input" name="gross_amount" value="<?= h($r['gross_amount']) ?>"></div>
      <div><label>手续费</label><input class="input" name="fee_amount" value="<?= h($r['fee_amount']) ?>"></div>
      <div><label>净额(留空=总额-手续费)</label><input class="input" name="net_amount" value="<?= h($r['net_amount']) ?>"></div>
      <div><label>回款方式</label><input class="input" name="pay_method" value="<?= h($r['pay_method']) ?>"></div>
      <div><label>备注</label><input class="input" name="note" value="<?= h($r['note']) ?>"></div>
    </div>
    <div style="margin-top:12px"><button class="btn btn-primary">保存</button></div>
  </form>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
