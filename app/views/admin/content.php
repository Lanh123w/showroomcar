<?php require __DIR__.'/_nav.php'; $types=['news'=>'Tin tức','promotions'=>'Khuyến mãi','services'=>'Dịch vụ']; $formId=(int)($item['id']??0); ?>
<div class="admin-title">
    <div>
        <span class="admin-kicker">
            NỘI DUNG WEBSITE
        </span>
        <h1>
            Quản lý nội dung
        </h1>
        <p class="text-secondary mb-0">
            Chỉnh sửa banner, tin tức, khuyến mãi và dịch vụ.
        </p>
    </div>
</div>
<nav class="admin-tabs mb-3">
    <?php foreach($types as $key=>$label): ?>
    <a class="<?= $type===$key?'active':'' ?>" href="<?= e(url('admin/content?type='.$key)) ?>">
        <?= e($label) ?>
    </a>
    <?php endforeach ?>
</nav>
<section class="admin-panel mb-4">
    <h2 class="h5 mb-3">
        <?= $formId?'Chỉnh sửa':'Thêm' ?>
        <?= e(mb_strtolower($config['title'])) ?>
    </h2>
    <form method="post" action="<?= e(url('admin/content/save')) ?>" class="row g-3">
        <?= csrf_field() ?>
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <input type="hidden" name="id" value="<?= $formId ?>">
        <?php foreach($config['fields'] as $field=>$label): $kind=$config['types'][$field]; ?>
        <div class="col-md-<?= $kind==='textarea'?'12':'6' ?>">
            <label class="form-label">
                <?= e($label) ?>
                <?= $kind==='check'?'':' *' ?>
            </label>
            <?php if($kind==='textarea'): ?>
            <textarea class="form-control" rows="5" name="<?= e($field) ?>" required>
                <?= e($item[$field]??'') ?>
            </textarea>
            <?php elseif($kind==='check'): ?>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="<?= e($field) ?>" value="1" <?= ($item[$field]??1)?'checked':'' ?>>
                <label class="form-check-label">
                    Đang bật
                </label>
            </div>
            <?php else: ?>
            <input class="form-control" type="<?= e($kind) ?>" name="<?= e($field) ?>" value="<?= e($item[$field]??'') ?>" required>
            <?php endif ?>
        </div>
        <?php endforeach ?>
        <div class="col-12 d-flex gap-2">
            <button class="btn btn-primary">
                Lưu
                <?= e(mb_strtolower($config['title'])) ?>
            </button>
            <?php if($formId): ?>
            <a class="btn btn-outline-dark" href="<?= e(url('admin/content?type='.$type)) ?>">
                Hủy sửa
            </a>
            <?php endif ?>
        </div>
    </form>
</section>
<section class="admin-panel">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>
                        Nội dung
                    </th>
                    <?php foreach(array_keys($config['fields']) as $field): if(in_array($field,['title','image_url','description','content','link_url','starts_at','ends_at','is_active','sort_order','icon'],true)): ?>
                    <th>
                        <?= e($config['fields'][$field]) ?>
                    </th>
                    <?php endif; endforeach ?>
                    <th>
                    </th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $row): ?>
                <tr>
                    <td>
                        <strong>
                            <?= e($row['title']) ?>
                        </strong>
                        <?php if(isset($row['slug'])): ?>
                        <div class="small text-secondary">
                            <?= e($row['slug']) ?>
                        </div>
                        <?php endif ?>
                    </td>
                    <?php foreach(array_keys($config['fields']) as $field): if(in_array($field,['title','image_url','description','content','link_url','starts_at','ends_at','is_active','sort_order','icon'],true)): ?>
                    <td>
                        <?php if($field==='image_url'&&$row[$field]): ?>
                        <img class="admin-thumb" src="<?= e(media_url($row[$field])) ?>" alt="">
                        <?php elseif($field==='is_active'): ?>
                        <span class="admin-badge <?= $row[$field]?'is-good':'is-muted' ?>">
                            <?= $row[$field]?'Đang bật':'Đã tắt' ?>
                        </span>
                        <?php elseif(in_array($field,['description','content'],true)): ?>
                        <span class="admin-clamp">
                            <?= e($row[$field]) ?>
                        </span>
                        <?php else: ?>
                        <?= e($row[$field]??'') ?>
                        <?php endif ?>
                    </td>
                    <?php endif; endforeach ?>
                    <td>
                        <div class="d-flex gap-2">
                            <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/content?type='.$type.'&id='.$row['id'])) ?>">
                                Sửa
                            </a>
                            <form method="post" action="<?= e(url('admin/content/delete')) ?>" onsubmit="return confirm('Xóa nội dung này?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="type" value="<?= e($type) ?>">
                                <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">
                                    Xóa
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php if(!$rows): ?>
    <p class="text-secondary mb-0">
        Chưa có nội dung.
    </p>
    <?php endif ?>
</section>
