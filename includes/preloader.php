<?php
/**
 * Tesouraria Pro — Snippet do Preloader (tela de intro)
 * Incluído logo após <body> nas páginas que devem exibi-lo.
 * O JS (assets/js/preloader.js) remove o elemento do DOM ao final.
 */
?>
<div id="preloader" aria-hidden="true" role="presentation">
    <div class="preloader-inner">
        <svg class="preloader-logo" viewBox="0 0 120 120" width="96" height="96" aria-hidden="true">
            <defs>
                <linearGradient id="tpPreGrad" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="#2a9d8f"/>
                    <stop offset="0.5" stop-color="#4fb6c9"/>
                    <stop offset="1" stop-color="#e9c46a"/>
                </linearGradient>
            </defs>
            <circle class="preloader-ring" cx="60" cy="60" r="52" fill="none"
                    stroke="url(#tpPreGrad)" stroke-width="5"/>
            <circle class="preloader-coin" cx="60" cy="60" r="26" fill="none"
                    stroke="#ffffff" stroke-width="3"/>
            <path class="preloader-t" d="M44 54 H76 M60 54 V82" fill="none"
                  stroke="#ffffff" stroke-width="5" stroke-linecap="round"/>
        </svg>
        <div class="preloader-brand">Tesouraria Pro</div>
        <div class="preloader-sub">Carregando…</div>
    </div>
</div>
