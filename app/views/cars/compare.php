<h1 class="fw-bold">
    So sánh xe
</h1>
<p>
    Chọn 2 đến 3 mẫu xe để so sánh.
</p>
<?php if(count($cars)<2): ?>
<div class="alert alert-info">
    Hãy thêm ít nhất hai xe từ danh sách sản phẩm.
</div>
<?php else: ?>
<div class="table-responsive">
    <table class="table table-bordered align-middle">
        <thead>
            <tr>
                <th>
                    Thông tin
                </th>
                <?php foreach($cars as $car): ?>
                <th>
                    <?= e($car['name']) ?>
                    <form method="post" action="<?= e(url('compare/remove')) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="car_id" value="<?= (int)$car['id'] ?>">
                        <button class="btn btn-sm btn-link">
                            Bỏ xe
                        </button>
                    </form>
                </th>
                <?php endforeach ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach(['model'=>'Model','year'=>'Năm','category'=>'Phân khúc','price'=>'Giá bán'] as $key=>$label): ?>
            <tr>
                <th>
                    <?= e($label) ?>
                </th>
                <?php foreach($cars as $car): ?>
                <td>
                    <?= $key==='price'?money($car[$key]):e($car[$key]??'—') ?>
                </td>
                <?php endforeach ?>
            </tr>
            <?php endforeach ?>
        </tbody>
    </table>
</div>
<?php endif ?>
