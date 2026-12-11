<?php require __DIR__.'/_nav.php'; ?>
<div class="admin-title">
    <div>
        <span class="admin-kicker">
            DANH MỤC
        </span>
        <h1>
            Quản lý xe
        </h1>
        <p class="text-secondary mb-0">
            Cập nhật thông số, hình ảnh, màu sắc và trạng thái hiển thị.
        </p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('admin/cars/edit')) ?>">
        + Thêm xe mới
    </a>
</div>
<section class="admin-panel mb-4">
    <form class="row g-2">
        <div class="col-md-6">
            <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Tìm tên xe, hãng hoặc model">
        </div>
        <div class="col-md-3">
            <select class="form-select" name="state">
                <option value="active" <?= $state==='active'?'selected':'' ?>>
                    Đang hiển thị
                </option>
                <option value="hidden" <?= $state==='hidden'?'selected':'' ?>>
                    Đã ẩn
                </option>
                <option value="all" <?= $state==='all'?'selected':'' ?>>
                    Tất cả xe
                </option>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-dark">
                Lọc
            </button>
        </div>
    </form>
</section>
<section class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>
                        Xe
                    </th>
                    <th>
                        Hãng / phân khúc
                    </th>
                    <th>
                        Giá
                    </th>
                    <th>
                        Tồn kho
                    </th>
                    <th>
                        Hiển thị
                    </th>
                    <th class="text-end">
                        Thao tác
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($cars as $c): ?>
                <tr>
                    <td>
                        <div class="d-flex gap-3 align-items-center">
                            <img class="admin-thumb" src="<?= e(media_url($c['image_url'])) ?>" alt="">
                            <div>
                                <strong>
                                    <?= e($c['name']) ?>
                                </strong>
                                <div class="small text-secondary">
                                    <?= e($c['trim_name']) ?>
                                    ·
                                    <?= e($c['year']) ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <?= e($c['brand']) ?>
                        <div class="small text-secondary">
                            <?= e($c['body_type']) ?>
                        </div>
                    </td>
                    <td>
                        <?= money($c['price']) ?>
                    </td>
                    <td>
                        <?= (int)$c['stock'] ?>
                    </td>
                    <td>
                        <span class="admin-badge <?= $c['is_active']?'is-good':'is-muted' ?>">
                            <?= $c['is_active']?'Đang bán':'Đã ẩn' ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex gap-2 justify-content-end">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/cars/edit?id='.$c['id'])) ?>">
                                Sửa
                            </a>
                            <form method="post" action="<?= e(url('admin/cars/toggle')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <button class="btn btn-sm <?= $c['is_active']?'btn-outline-danger':'btn-outline-success' ?>">
                                    <?= $c['is_active']?'Ẩn':'Hiện' ?>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if(!$cars): ?>
    <p class="text-secondary mb-0">
        Không tìm thấy xe phù hợp.
    </p>
    <?php endif ?>
</section>
