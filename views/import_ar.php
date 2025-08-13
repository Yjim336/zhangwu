<?php $page_title='导入应收'; ob_start(); ?>
<div class="card">
  <h2>导入应收（后台提现原始表）</h2>
  <form method="post" action="./index.php?a=import_ar" enctype="multipart/form-data">
    <input type="file" name="file" accept=".csv,.txt">
    <button class="btn btn-primary">上传</button>
  </form>
  <div class="small">要求列名：店铺 / 交易日期 / 交易类型 / 进帐|支出 / 金额（UTF-8 编码）</div>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
