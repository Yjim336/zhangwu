<?php $page_title='账号设置'; ob_start(); ?>
<div class="card">
  <h2>修改密码</h2>
  <form method="post" action="./index.php?a=profile">
    <div class="grid">
      <div><label>当前密码</label><input class="input" type="password" name="old"></div>
      <div><label>新密码</label><input class="input" type="password" name="new1"></div>
      <div><label>确认新密码</label><input class="input" type="password" name="new2"></div>
    </div>
    <div style="margin-top:12px">
      <button class="btn btn-primary">保存</button>
    </div>
  </form>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
