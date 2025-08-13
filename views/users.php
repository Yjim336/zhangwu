<?php $page_title='用户与权限'; ob_start(); ?>
<div class="card">
  <h2>用户与权限</h2>
  <form method="post" action="./index.php?a=users" class="grid">
    <div><label>用户名</label><input class="input" name="username" placeholder="新用户"></div>
    <div><label>姓名</label><input class="input" name="real_name" placeholder="显示用姓名"></div>
    <div><label>初始密码</label><input class="input" name="password" placeholder="默认 123456"></div>
    <div><label>角色</label>
      <select class="input" name="role">
        <option value="viewer">viewer（只读）</option>
        <option value="manager">manager（编辑实收/分配）</option>
        <option value="admin">admin（管理员）</option>
      </select>
    </div>
    <div><br><button class="btn btn-primary">新增用户</button></div>
  </form>
</div>

<div class="card">
  <h3>用户列表</h3>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>用户名</th><th>姓名</th><th>角色</th><th>允许改应收</th><th>创建时间</th><th>操作</th></tr></thead>
    <tbody>
      <?php foreach($users as $u): ?>
      <tr>
        <td><?= (int)$u['id'] ?></td>
        <td><?= h($u['username']) ?></td>
        <td><?= h($u['real_name']) ?></td>
        <td><?= h($u['role']) ?></td>
        <td><?= (int)($u['perm_edit_ar'] ?? 0) ? '是' : '否' ?></td>
        <td><?= h($u['created_at']) ?></td>
        <td>
          <form method="post" action="./index.php?a=users" style="display:inline">
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <select class="input" name="set_role">
              <option value="">设为...</option>
              <option value="viewer">viewer</option>
              <option value="manager">manager</option>
              <option value="admin">admin</option>
            </select>
            <button class="btn">更新角色</button>
          </form>
          <form method="post" action="./index.php?a=users" style="display:inline">
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <input type="hidden" name="toggle_perm_edit_ar" value="1">
            <button class="btn">切换“允许改应收”</button>
          </form>
          <form method="post" action="./index.php?a=users" style="display:inline">
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <input type="hidden" name="set_real_name" value="1">
            <input class="input" name="real_name" placeholder="姓名" value="<?= h($u['real_name']) ?>" style="width:120px">
            <button class="btn">保存姓名</button>
          </form>
          <form method="post" action="./index.php?a=users" style="display:inline">
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <input type="hidden" name="reset" value="1">
            <button class="btn">重置密码为 123456</button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
</div>
<?php $content=ob_get_clean(); include __DIR__.'/_layout.php'; ?>
