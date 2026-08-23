<?php
/**
 * Tesouraria Pro — DEMO do Scroll Snap (página standalone, sem auth)
 * Apenas para demonstrar data-snap-container / data-snap-section + snap.js.
 * Pode ser removida em produção.
 */
require_once __DIR__ . '/config/config.php';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Demo Scroll Snap — <?php echo htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"
          integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="<?php echo APP_BASE_URL; ?>/assets/css/style.css">
</head>
<body>
    <div data-snap-container>
        <section data-snap-section style="background:linear-gradient(135deg,var(--tp-primary-dark),var(--tp-primary));color:#fff;">
            <div class="text-center px-3">
                <h1 class="display-4 fw-bold">Tesouraria Pro</h1>
                <p class="lead">Demo de Scroll Snap — seção 1/3. Use as setas do teclado ou os dots à direita.</p>
            </div>
        </section>

        <section data-snap-section style="background:var(--tp-accent);color:#fff;">
            <div class="text-center px-3">
                <h1 class="display-5 fw-bold">Seção 2</h1>
                <p class="lead">Snap nativo (scroll-snap-type: y mandatory). Role para a próxima.</p>
            </div>
        </section>

        <section data-snap-section style="background:#e9c46a;color:var(--tp-text);">
            <div class="text-center px-3">
                <h1 class="display-5 fw-bold">Seção 3</h1>
                <p class="lead">Fim da demonstração. <a href="<?php echo APP_BASE_URL; ?>/index.php">Voltar ao login</a>.</p>
            </div>
        </section>
    </div>

    <script src="<?php echo APP_BASE_URL; ?>/assets/js/snap.js"></script>
</body>
</html>
