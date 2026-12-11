<article class="form-shell">
    <span class="badge text-bg-primary">
        KHUYẾN MÃI
    </span>
    <h1 class="mt-2">
        <?= e($item['title']) ?>
    </h1>
    <p class="text-muted">
        <?= e($item['starts_at']) ?>
        —
        <?= e($item['ends_at']) ?>
    </p>
    <?php if($item['image_url']): ?>
    <img class="img-fluid rounded mb-3" src="<?= e(media_url($item['image_url'])) ?>" alt="">
    <?php endif ?>
    <p>
        <?= nl2br(e($item['description'])) ?>
    </p>
</article>
