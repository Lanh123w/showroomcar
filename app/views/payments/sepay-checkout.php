<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đang chuyển đến SePay</title>
    <style>body{font:16px Arial,sans-serif;color:#102a3a;background:#f4f6f8;display:grid;place-items:center;min-height:100vh;margin:0}.card{background:white;padding:32px;border-radius:16px;box-shadow:0 12px 40px #102a3a18;text-align:center;max-width:460px}button{border:0;border-radius:999px;background:#b7192e;color:white;padding:14px 24px;font-weight:bold;cursor:pointer}</style>
</head>
<body>
    <main class="card">
        <h1>Đang chuyển đến SePay</h1>
        <p>Vui lòng đợi trong giây lát để tiếp tục thanh toán an toàn.</p>
        <form id="sepay-checkout-form" method="post" action="<?= e($checkoutUrl) ?>">
            <?php foreach ($fields as $name => $value): ?>
                <input type="hidden" name="<?= e((string)$name) ?>" value="<?= e(is_scalar($value) ? (string)$value : json_encode($value)) ?>">
            <?php endforeach ?>
            <noscript><button type="submit">Tiếp tục thanh toán</button></noscript>
        </form>
    </main>
    <script>document.getElementById('sepay-checkout-form').submit();</script>
</body>
</html>
