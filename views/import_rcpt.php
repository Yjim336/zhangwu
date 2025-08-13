<?php $page_title='导入实收'; ob_start(); ?>
<div class="card">
  <h2>导入实收（金额明细原始表）</h2>
  <form method="post" action="./index.php?a=import_rcpt" enctype="multipart/form-data">
    <input type="file" name="file" accept=".csv,.txt">
    <button class="btn btn-primary">上传</button>
  </form>
  <div class="small">要求列名：店铺 / 回款日期 / 回款金额 / 手续费 / 总金额 / 末笔时间 / 末笔金额（UTF-8 编码）</div>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
