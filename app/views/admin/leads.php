<?php require __DIR__.'/_nav.php'; $tabs=['bookings'=>'Lịch hẹn','test-drives'=>'Lái thử','contacts'=>'Liên hệ','installments'=>'Trả góp']; ?>
<div class="admin-title">
    <div>
        <span class="admin-kicker">
            CHĂM SÓC KHÁCH HÀNG
        </span>
        <h1>
            Yêu cầu khách hàng
        </h1>
        <p class="text-secondary mb-0">
            Theo dõi và cập nhật tiến độ xử lý từng yêu cầu.
        </p>
    </div>
</div>
<nav class="admin-tabs mb-3">
    <?php foreach($tabs as $key=>$label): ?>
    <a class="<?= $kind===$key?'active':'' ?>" href="<?= e(url('admin/leads?type='.$key)) ?>">
        <?= e($label) ?>
    </a>
    <?php endforeach ?>
</nav>
<section class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>
                        Khách hàng
                    </th>
                    <?php if($kind==='bookings'): ?>
                    <th>
                        Lịch hẹn
                    </th>
                    <th>
                        Dịch vụ / ghi chú
                    </th>
                    <?php elseif($kind==='test-drives'): ?>
                    <th>
                        Xe
                    </th>
                    <th>
                        Ghi chú
                    </th>
                    <?php elseif($kind==='contacts'): ?>
                    <th>
                        Nội dung
                    </th>
                    <?php else: ?>
                    <th>
                        Xe / hồ sơ
                    </th>
                    <th>
                        Ước tính trả góp
                    </th>
                    <?php endif ?>
                    <th>
                        Ngày gửi
                    </th>
                    <th>
                        Trạng thái xử lý
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $row): ?>
                <tr>
                    <td>
                        <strong>
                            <?= e($row['name']??$row['customer_name']??'') ?>
                        </strong>
                        <div class="small text-secondary">
                            <?= e($row['phone']??'') ?>
                        </div>
                        <?php if(!empty($row['email'])): ?>
                        <div class="small text-secondary">
                            <?= e($row['email']) ?>
                        </div>
                        <?php endif ?>
                    </td>
                    <?php if($kind==='bookings'): ?>
                    <td>
                        <?= e($row['booking_date']) ?>
                    </td>
                    <td>
                        <?= e($row['service_type']) ?>
                        <div class="small text-secondary">
                            <?= e($row['note']) ?>
                        </div>
                    </td>
                    <?php elseif($kind==='test-drives'): ?>
                    <td>
                        <?= e($row['car_name']??'Xe đã ẩn') ?>
                    </td>
                    <td>
                        <?= e($row['note']) ?>
                    </td>
                    <?php elseif($kind==='contacts'): ?>
                    <td class="admin-message">
                        <?= nl2br(e($row['message'])) ?>
                    </td>
                    <?php else: ?>
                    <td>
                        <?= e($row['car_name']??'Xe không còn trong danh mục') ?>
                        <div class="small text-secondary">
                            Trả trước
                            <?= money($row['down_payment']) ?>
                            ·
                            <?= (int)$row['months'] ?>
                            tháng · lãi
                            <?= e($row['annual_rate']) ?>
                            %
                        </div>
                    </td>
                    <td>
                        <?= money($row['monthly_payment']) ?>
                        /tháng
                    </td>
                    <?php endif ?>
                    <td>
                        <?= e(date('d/m/Y H:i', strtotime($row['created_at']))) ?>
                    </td>
                    <td>
                        <form class="d-flex gap-2" method="post" action="<?= e(url('admin/leads/status')) ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="type" value="<?= e($kind) ?>">
                            <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                            <select class="form-select form-select-sm" name="status">
                                <?php foreach($config['statuses'] as $status): ?>
                                <option value="<?= e($status) ?>" <?= $row['status']===$status?'selected':'' ?>>
                                    <?= e(admin_status_label($status)) ?>
                                </option>
                                <?php endforeach ?>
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
    <?php if(!$rows): ?>
    <p class="text-secondary mb-0">
        Chưa có yêu cầu nào.
    </p>
    <?php endif ?>
</section>
