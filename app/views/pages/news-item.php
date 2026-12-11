<article class="mx-auto" style="max-width:850px">
    <a href="<?= e(url('news')) ?>">
        ← Tin tức
    </a>
    <h1 class="fw-bold mt-3">
        <?= e($item['title']) ?>
    </h1>
    <p class="text-muted">
        <?= e($item['created_at']) ?>
    </p>
    <?php if($item['image_url']): ?>
    <img class="img-fluid rounded-4 mb-4" src="<?= e(media_url($item['image_url'])) ?>" alt="">
    <?php endif ?>
    <div class="fs-5">
        <?= nl2br(e($item['content'])) ?>
    </div>
</article>
