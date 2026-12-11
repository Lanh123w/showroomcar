<?php require __DIR__.'/_nav.php'; ?>
<div class="admin-title">
    <div>
        <span class="admin-kicker">
            CHẤT LƯỢNG DỊCH VỤ
        </span>
        <h1>
            Đánh giá và bình luận
        </h1>
        <p class="text-secondary mb-0">
            Duyệt nội dung khách gửi trước khi hiển thị công khai.
        </p>
    </div>
</div>
<section class="admin-panel mb-4">
    <h2 class="h5">
        Đánh giá xe
    </h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>
                        Khách hàng / xe
                    </th>
                    <th>
                        Điểm
                    </th>
                    <th>
                        Nội dung
                    </th>
                    <th>
                        Ngày gửi
                    </th>
                    <th>
                        Hiển thị
                    </th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($reviews as $row): ?>
                <tr>
                    <td>
                        <strong>
                            <?= e($row['customer']) ?>
                        </strong>
                        <div class="small text-secondary">
                            <?= e($row['car_name']) ?>
                        </div>
                    </td>
                    <td>
                        <?= (int)$row['rating'] ?>
                        /5
                    </td>
                    <td class="admin-clamp">
                        <?= e($row['content']??$row['review']??'') ?>
                    </td>
                    <td>
                        <?= e($row['created_at']) ?>
                    </td>
                    <td>
                        <span class="admin-badge <?= $row['approved']?'is-good':'is-muted' ?>">
                            <?= $row['approved']?'Đã duyệt':'Đang ẩn' ?>
                        </span>
                    </td>
                    <td>
                        <form method="post" action="<?= e(url('admin/feedback/save')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="kind" value="review">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <input type="hidden" name="status" value="<?= $row['approved']?'HIDDEN':'APPROVED' ?>">
                            <button class="btn btn-sm <?= $row['approved']?'btn-outline-secondary':'btn-outline-primary' ?>">
                                <?= $row['approved']?'Ẩn':'Duyệt' ?>
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if(!$reviews): ?>
    <p class="text-secondary mb-0">
        Chưa có đánh giá.
    </p>
    <?php endif ?>
</section>
<section class="admin-panel">
    <h2 class="h5">
        Bình luận
    </h2>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>
                        Khách hàng / xe
                    </th>
                    <th>
                        Nội dung
                    </th>
                    <th>
                        Ngày gửi
                    </th>
                    <th>
                        Trạng thái
                    </th>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($comments as $row): ?>
                <tr>
                    <td>
                        <strong>
                            <?= e($row['customer']) ?>
                        </strong>
                        <div class="small text-secondary">
                            <?= e($row['car_name']) ?>
                        </div>
                    </td>
                    <td class="admin-clamp">
                        <?= e($row['content']??$row['comment']??'') ?>
                    </td>
                    <td>
                        <?= e($row['created_at']) ?>
                    </td>
                    <td>
                        <span class="admin-badge <?= $row['status']==='APPROVED'?'is-good':'is-muted' ?>">
                            <?= e($row['status']) ?>
                        </span>
                    </td>
                    <td>
                        <form method="post" action="<?= e(url('admin/feedback/save')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="kind" value="comment">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <select class="form-select form-select-sm mb-1" name="status">
                                <option value="APPROVED" <?= $row['status']==='APPROVED'?'selected':'' ?>>
                                    Duyệt
                                </option>
                                <option value="PENDING" <?= $row['status']==='PENDING'?'selected':'' ?>>
                                    Chờ duyệt
                                </option>
                                <option value="HIDDEN" <?= $row['status']==='HIDDEN'?'selected':'' ?>>
                                    Ẩn
                                </option>
                            </select>
                            <button class="btn btn-sm btn-primary">
                                Lưu
                            </button>
                        </form>
                    </td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if(!$comments): ?>
    <p class="text-secondary mb-0">
        Chưa có bình luận.
    </p>
    <?php endif ?>
</section>
