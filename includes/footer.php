<?php
/**
 * Tesouraria Pro — Rodapé
 *
 * Fecha a área de conteúdo, o corpo do layout e o <body>.
 * Carrega os scripts JS no final da página.
 *
 * Deve ser incluído ao final de cada página.
 */

$anoAtual = date('Y');
?>
    </div><!-- /.content-inner -->
</main><!-- /.content -->
</div><!-- /.app-body -->

<footer class="app-footer">
    <div class="container-fluid">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2">
            <span>
                &copy; <?php echo $anoAtual; ?>
                <?php echo htmlspecialchars(SITE_NAME, ENT_QUOTES, 'UTF-8'); ?>
                — Todos os direitos reservados.
            </span>
            <span class="small text-secondary">
                Ambiente: <?php echo strtoupper(htmlspecialchars(APP_ENV, ENT_QUOTES, 'UTF-8')); ?>
            </span>
        </div>
    </div>
</footer>

<!-- Bootstrap JS (bundle) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"
        integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<!-- Scripts customizados -->
<script src="<?php echo APP_BASE_URL; ?>/assets/js/script.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/filtros_avancados.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/ripple.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/magnetic.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/theme-transition.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/morph-icon.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/reveal.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/parallax.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/scroll-progress.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/snap.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/smart-header.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/counters.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/tilt.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/hover-reveal.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/typewriter.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/split-text.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/highlight.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/menu-toggle.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/mega-menu.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/nav-slider.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/modal-premium.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/tooltip.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/toast.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/confetti.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/particles.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/custom-cursor.js"></script>
<script src="<?php echo APP_BASE_URL; ?>/assets/js/validation.js"></script>
</body>
</html>
