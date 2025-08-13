<?php $page_title='编辑应收'; ob_start(); ?>
<div class="card">
  <h2>编辑应收 #<?= (int)$r['id'] ?></h2>
  <form method="post" action="./index.php?a=ar_edit&id=<?= (int)$r['id'] ?>">
    <div class="grid">
      <div><label>店铺</label><input class="input" name="shop" value="<?= h($r['shop']) ?>"></div>
      <div><label>打款时间</label><input class="input" name="pay_time" value="<?= h($r['pay_time']) ?>"></div>
      <div><label>应收金额</label><input class="input" name="amount_due" value="<?= h($r['amount_due']) ?>"></div>
      <div><label>备注</label><input class="input" name="note" value="<?= h($r['note']) ?>"></div>
      <div><label>状态</label>
        <select class="input" name="status">
          <option value="open" <?= $r['status']==='open'?'selected':'' ?>>open</option>
          <option value="closed" <?= $r['status']==='closed'?'selected':'' ?>>closed</option>
        </select>
      </div>
    </div>
    <div style="margin-top:12px"><button class="btn btn-primary">保存</button></div>
  </form>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
