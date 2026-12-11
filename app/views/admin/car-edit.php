<?php require __DIR__.'/_nav.php'; $editing=!empty($car); ?>
<div class="admin-title">
    <div>
        <span class="admin-kicker">
            DANH MỤC XE
        </span>
        <h1>
            <?= $editing?'Chỉnh sửa xe':'Thêm xe mới' ?>
        </h1>
        <p class="text-secondary mb-0">
            Quản lý thông tin, cấu hình, ảnh và màu xe.
        </p>
    </div>
    <a class="btn btn-outline-dark" href="<?= e(url('admin/cars')) ?>">
        ← Danh sách xe
    </a>
</div>
<form method="post" action="<?= e(url('admin/cars/save')) ?>" class="admin-panel mb-4">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)($car['id']??0) ?>">
    <div class="row g-3">
        <?php $fields=[['name','Tên xe','text',''],['brand','Hãng','text','Ford'],['model','Model','text',''],['trim_name','Phiên bản','text','']]; foreach($fields as [$key,$label,$type,$default]): ?>
        <div class="col-md-3">
            <label class="form-label">
                <?= e($label) ?>
                <?= in_array($key,['name','brand'],true)?' *':'' ?>
            </label>
            <input class="form-control" type="<?= e($type) ?>" name="<?= e($key) ?>" <?= in_array($key,['name','brand'],true)?'required':'' ?> value="<?= e($car[$key]??$default) ?>">
        </div>
        <?php endforeach ?>
        <div class="col-md-2">
            <label class="form-label">
                Phân khúc *
            </label>
            <select class="form-select" name="body_type" required>
                <?php foreach(['SUV','Sedan','Bán tải','Hatchback'] as $type): ?>
                <option value="<?= e($type) ?>" <?= ($car['body_type']??'SUV')===$type?'selected':'' ?>>
                    <?= e($type) ?>
                </option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">
                Năm sản xuất *
            </label>
            <input class="form-control" type="number" min="1900" max="<?= date('Y')+2 ?>" name="year" required value="<?= e($car['year']??date('Y')) ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label">
                Giá niêm yết (VND) *
            </label>
            <input class="form-control" type="number" min="1" name="price" required value="<?= e($car['price']??'') ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label">
                Tồn kho
            </label>
            <input class="form-control" type="number" min="0" name="stock" value="<?= e($car['stock']??0) ?>">
        </div>
        <?php foreach(['seat_count'=>'Số chỗ','fuel_type'=>'Nhiên liệu','engine'=>'Động cơ / công suất','transmission'=>'Hộp số','drivetrain'=>'Dẫn động'] as $key=>$label): ?>
        <div class="col-md-3">
            <label class="form-label">
                <?= e($label) ?>
            </label>
            <input class="form-control" <?= $key==='seat_count'?'type="number" min="1" max="20"':'' ?> name="<?= e($key) ?>" value="<?= e($car[$key]??($key==='seat_count'?5:'')) ?>">
        </div>
        <?php endforeach ?>
        <div class="col-md-6">
            <label class="form-label">
                Ảnh chính ngoại thất (URL/đường dẫn)
            </label>
            <input class="form-control" name="image_url" value="<?= e($car['image_url']??'') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">
                Ảnh chính nội thất (URL/đường dẫn)
            </label>
            <input class="form-control" name="interior_image_url" value="<?= e($car['interior_image_url']??'') ?>">
        </div>
        <?php foreach(['description'=>'Mô tả tổng quan','exterior_description'=>'Mô tả ngoại thất','interior_description'=>'Mô tả nội thất','safety_features'=>'Trang bị an toàn'] as $key=>$label): ?>
        <div class="col-md-6">
            <label class="form-label">
                <?= e($label) ?>
            </label>
            <textarea class="form-control" rows="3" name="<?= e($key) ?>">
                <?= e($car[$key]??'') ?>
            </textarea>
        </div>
        <?php endforeach ?>
        <div class="col-md-8">
            <label class="form-label">
                Trang thông tin chính hãng
            </label>
            <input class="form-control" name="official_url" value="<?= e($car['official_url']??'') ?>">
        </div>
        <?php if($editing): ?>
        <div class="col-md-4 d-flex align-items-end">
            <label class="form-check">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" <?= $car['is_active']?'checked':'' ?>>
                Đang hiển thị trên showroom
            </label>
        </div>
        <?php endif ?>
    </div>
    <button class="btn btn-primary mt-4">
        Lưu thông tin xe
    </button>
</form>
<?php if($editing): ?>
<div class="row g-4">
    <div class="col-lg-7">
        <section class="admin-panel">
            <h2 class="h5">
                Thư viện ảnh
            </h2>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>
                                Ảnh
                            </th>
                            <th>
                                Loại
                            </th>
                            <th>
                                Mô tả
                            </th>
                            <th>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($car['images'] as $image): ?>
                        <tr>
                            <td>
                                <img class="admin-thumb" src="<?= e(media_url($image['image_url'])) ?>" alt="<?= e($image['alt_text']) ?>">
                            </td>
                            <td>
                                <?= e($image['image_type']) ?>
                            </td>
                            <td>
                                <?= e($image['alt_text']) ?>
                            </td>
                            <td>
                                <form method="post" action="<?= e(url('admin/cars/images/delete')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                                    <input type="hidden" name="image_id" value="<?= (int)$image['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger">
                                        Xóa
                                    </button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <form class="row g-2 border-top pt-3" method="post" action="<?= e(url('admin/cars/images/add')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                <div class="col-md-3">
                    <select class="form-select" name="image_type">
                        <option value="EXTERIOR">
                            Ngoại thất
                        </option>
                        <option value="INTERIOR">
                            Nội thất
                        </option>
                        <option value="DETAIL">
                            Chi tiết
                        </option>
                    </select>
                </div>
                <div class="col-md-6">
                    <input class="form-control" name="image_url" placeholder="URL ảnh" required>
                </div>
                <div class="col-md-3">
                    <input class="form-control" name="alt_text" placeholder="Mô tả ảnh">
                </div>
                <div class="col-md-3">
                    <input class="form-control" type="number" name="sort_order" value="10" placeholder="Thứ tự">
                </div>
                <div class="col-md-3">
                    <button class="btn btn-outline-primary">
                        Thêm ảnh
                    </button>
                </div>
            </form>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="admin-panel">
            <h2 class="h5">
                Màu xe và ảnh đúng màu
            </h2>
            <div class="d-grid gap-2 mb-3">
                <?php foreach($car['colors'] as $color): ?>
                <div class="admin-color-row">
                    <span class="dot" style="background:<?= e($color['hex_code']) ?>">
                    </span>
                    <span>
                        <?= e($color['color_name']) ?>
                    </span>
                    <small class="text-secondary ms-auto">
                        <?= money($color['price_delta']) ?>
                    </small>
                    <form method="post" action="<?= e(url('admin/cars/colors/delete')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                        <input type="hidden" name="color_id" value="<?= (int)$color['id'] ?>">
                        <button class="btn btn-sm btn-link text-danger">
                            Xóa
                        </button>
                    </form>
                </div>
                <?php endforeach ?>
            </div>
            <form method="post" action="<?= e(url('admin/cars/colors/add')) ?>" class="d-grid gap-2">
                <?= csrf_field() ?>
                <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                <input class="form-control" name="color_name" placeholder="Tên màu" required>
                <div class="row g-2">
                    <div class="col-5">
                        <input class="form-control form-control-color w-100" type="color" name="hex_code" value="#ffffff" title="Mã màu">
                    </div>
                    <div class="col-7">
                        <input class="form-control" type="number" name="price_delta" value="0" placeholder="Phụ thu (VND)">
                    </div>
                </div>
                <input class="form-control" name="image_url" placeholder="URL ảnh chính xác của màu này" required>
                <button class="btn btn-outline-primary">
                    Thêm màu
                </button>
            </form>
        </section>
    </div>
</div>
<?php endif ?>
