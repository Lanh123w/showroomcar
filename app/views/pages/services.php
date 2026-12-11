<h1 class="fw-bold mb-4">
    Dịch vụ showroom
</h1>
<div class="row g-3">
    <?php foreach($services as $service): ?>
    <div class="col-md-4">
        <article class="card h-100">
            <div class="card-body">
                <div class="text-primary fs-2">
                    ✦
                </div>
                <h2 class="h4">
                    <?= e($service['title']) ?>
                </h2>
                <p>
                    <?= e($service['description']) ?>
                </p>
            </div>
        </article>
    </div>
    <?php endforeach ?>
</div>
<a class="btn btn-primary mt-4" href="<?= e(url('booking')) ?>">
    Đặt lịch dịch vụ
</a>
