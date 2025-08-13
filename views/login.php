<?php $page_title='登录'; ob_start(); ?>
<div class="card">
  <h2>登录</h2>
  <form method="post" action="./index.php?a=login">
    <div class="grid">
      <div><label>用户名</label><input class="input" name="username"></div>
      <div><label>密码</label><input class="input" type="password" name="password"></div>
    </div>
    <div style="margin-top:10px">
      <button class="btn btn-primary">登录</button>
    </div>
    <div class="small">默认账号：admin / changeme（初始化后请尽快修改密码）</div>
  </form>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
