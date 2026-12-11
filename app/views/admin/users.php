<?php require __DIR__.'/_nav.php'; ?>
<div class="admin-title">
    <div>
        <span class="admin-kicker">
            TÀI KHOẢN
        </span>
        <h1>
            Khách hàng
        </h1>
        <p class="text-secondary mb-0">
            Tra cứu tài khoản và tạm khóa hoặc mở lại quyền đăng nhập.
        </p>
    </div>
</div>
<form class="admin-toolbar admin-panel mb-3" method="get" action="<?= e(url('admin/users')) ?>">
    <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Tìm theo tên hoặc email">
    <button class="btn btn-primary">
        Tìm kiếm
    </button>
    <?php if($q!==''): ?>
    <a class="btn btn-outline-secondary" href="<?= e(url('admin/users')) ?>">
        Xóa lọc
    </a>
    <?php endif ?>
</form>
<section class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>
                        Khách hàng
                    </th>
                    <th>
                        Email
                    </th>
                    <th>
                        Ngày tạo
                    </th>
                    <th>
                        Trạng thái
                    </th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $user): ?>
                <tr>
                    <td>
                        <strong>
                            <?= e($user['name']) ?>
                        </strong>
                        <div class="small text-secondary">
                            #
                            <?= (int)$user['id'] ?>
                        </div>
                    </td>
                    <td>
                        <?= e($user['email']) ?>
                    </td>
                    <td>
                        <?= e($user['created_at']) ?>
                    </td>
                    <td>
                        <span class="admin-badge <?= $user['is_active']?'is-good':'is-muted' ?>">
                            <?= $user['is_active']?'Đang hoạt động':'Đã khóa' ?>
                        </span>
                    </td>
                    <td>
                        <form method="post" action="<?= e(url('admin/users/toggle')) ?>" onsubmit="return confirm('Thay đổi trạng thái tài khoản này?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$user['id'] ?>">
                            <button class="btn btn-sm <?= $user['is_active']?'btn-outline-danger':'btn-outline-success' ?>">
                                <?= $user['is_active']?'Khóa tài khoản':'Mở tài khoản' ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if(!$users): ?>
    <p class="text-secondary mb-0">
        Không tìm thấy khách hàng.
    </p>
    <?php endif ?>
</section>
