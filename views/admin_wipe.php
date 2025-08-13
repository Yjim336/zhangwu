<?php $page_title='清库(业务数据)'; ob_start(); ?>
<div class="card">
  <h2>清库（仅业务数据）</h2>
  <p class="small">此操作会删除 ar_allocations / ar_receipts / ar_invoices 三张表的全部记录，<b>不会</b>删除用户。</p>
  <form method="post" action="./index.php?a=admin_wipe">
    <label>确认口令（输入 WIPE）</label>
    <input class="input" name="confirm" placeholder="WIPE">
    <div style="margin-top:12px"><button class="btn btn-danger">删除全部业务数据</button></div>
  </form>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
