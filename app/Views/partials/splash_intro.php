<?php
/**
 * UFOSE First-Visit Splash / Loading Animation Partial
 * Displays the reveal animation on initial session start, smoothly transitions into the page.
 *
 * Seasonal Toggle:
 *   Set $useChristmasVideoReveal = true  -> plays assets/img/revealChristmas.mp4
 *   Set $useChristmasVideoReveal = false -> restores original SVG vector reveal (ufose-splash.js)
 */
$useChristmasVideoReveal = true;
?>
<script>
(function() {
    try {
        // Clear any old 1-year cookie from previous version
        if (document.cookie.indexOf('ufose_intro_shown=') !== -1) {
            document.cookie = "ufose_intro_shown=; path=/; max-age=0; SameSite=Lax";
        }
        // If this tab session already saw the animation, immediately hide splash before first paint
        if (sessionStorage.getItem('ufose_session_seen')) {
            document.documentElement.classList.add('ufose-intro-seen');
            var s = document.getElementById('ufose-splash-screen');
            if (s && s.parentNode) s.parentNode.removeChild(s);
        }
    } catch(e) {}
})();
</script>
<style>
html.ufose-intro-seen #ufose-splash-screen {
    display: none !important;
}
#ufose-splash-screen {
    position: fixed;
    inset: 0;
    width: 100vw;
    height: 100vh;
    background: #ffffff;
    z-index: 99999999;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: opacity 0.65s cubic-bezier(0.16, 1, 0.3, 1), transform 0.65s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.65s cubic-bezier(0.16, 1, 0.3, 1);
    overflow: hidden;
    cursor: pointer;
}
#ufose-splash-screen.splash-video-mode {
    background: #67878d;
}
#ufose-splash-screen.splash-fading {
    opacity: 0 !important;
    transform: scale(1.03) !important;
    pointer-events: none !important;
    visibility: hidden;
}
#ufoseSplashStage {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    display: block;
    user-select: none;
}
#ufoseSplashVideo {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    pointer-events: none;
    user-select: none;
}
@media (max-aspect-ratio: 4/3) {
    #ufoseSplashVideo {
        object-fit: contain;
    }
}
</style>

<div id="ufose-splash-screen" class="<?= $useChristmasVideoReveal ? 'splash-video-mode' : '' ?>" role="dialog" aria-label="UFOSE Loading Animation">
    <?php if ($useChristmasVideoReveal): ?>
        <video id="ufoseSplashVideo" autoplay muted playsinline preload="auto" aria-label="UFOSE Software Christmas Reveal">
            <source src="<?= asset('img/revealChristmas.mp4') ?>" type="video/mp4">
        </video>
    <?php else: ?>
        <svg id="ufoseSplashStage" viewBox="0 0 1280 720" preserveAspectRatio="xMidYMid meet" shape-rendering="geometricPrecision" role="img" aria-label="UFOSE Software">
            <defs>
                <clipPath id="ufoseSplashIconClip"><path id="ufoseSplashIconClipPath"/></clipPath>
                <clipPath id="ufoseSplashCu"><rect x="520" y="190" width="640" height="177"/></clipPath>
                <clipPath id="ufoseSplashCs"><rect x="520" y="375" width="640" height="132"/></clipPath>
                <linearGradient id="ufoseSplashShineG" x1="0" x2="1" y1="0" y2="0">
                    <stop offset="0" stop-color="#fff" stop-opacity="0"/>
                    <stop offset=".5" stop-color="#fff" stop-opacity=".55"/>
                    <stop offset="1" stop-color="#fff" stop-opacity="0"/>
                </linearGradient>
            </defs>
            <g id="ufoseSplashBars"></g>
            <g id="ufoseSplashIcon" opacity="0">
                <path id="ufoseSplashIconPath" fill="#00ac50" fill-rule="evenodd"/>
                <g clip-path="url(#ufoseSplashIconClip)">
                    <g id="ufoseSplashShine" opacity="0">
                        <rect x="-45" y="150" width="90" height="440" fill="url(#ufoseSplashShineG)"/>
                    </g>
                </g>
            </g>
            <g clip-path="url(#ufoseSplashCu)"><g id="ufoseSplashTextUfose" fill="#16982d" fill-rule="evenodd"></g></g>
            <g clip-path="url(#ufoseSplashCs)"><g id="ufoseSplashTextSoft" fill="#59585b" fill-rule="evenodd"></g></g>
        </svg>
    <?php endif; ?>
</div>

<?php if ($useChristmasVideoReveal): ?>
<script>
(function() {
    try {
        if (sessionStorage.getItem('ufose_session_seen')) {
            var existing = document.getElementById('ufose-splash-screen');
            if (existing && existing.parentNode) existing.parentNode.removeChild(existing);
            return;
        }
        sessionStorage.setItem('ufose_session_seen', '1');
    } catch(e) {}

    var splash = document.getElementById('ufose-splash-screen');
    var video = document.getElementById('ufoseSplashVideo');
    if (!splash) return;

    var dismissed = false;
    var fallbackTimer = null;
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

    function dismiss() {
        if (dismissed) return;
        dismissed = true;
        if (fallbackTimer) clearTimeout(fallbackTimer);
        if (video) {
            try { video.pause(); } catch(e) {}
        }
        splash.classList.add('splash-fading');
        setTimeout(function() {
            if (splash && splash.parentNode) {
                splash.parentNode.removeChild(splash);
            }
        }, 650);
    }

    splash.addEventListener('click', dismiss);

    if (reduce || !video) {
        dismiss();
        return;
    }

    video.muted = true;
    video.addEventListener('ended', dismiss);
    video.addEventListener('error', dismiss);

    var playPromise = video.play();
    if (playPromise && typeof playPromise.catch === 'function') {
        playPromise.catch(function() {
            // Autoplay blocked by browser policy; dismiss gracefully instead of hanging
            dismiss();
        });
    }

    // Safety fallback timeout matching the ~10s video length
    fallbackTimer = setTimeout(dismiss, 11500);
})();
</script>
<?php else: ?>
<script>
(function() {
    try {
        if (!sessionStorage.getItem('ufose_session_seen')) {
            var s = document.createElement('script');
            s.src = "<?= asset('js/ufose-splash.js') ?>";
            s.defer = true;
            document.body.appendChild(s);
        } else {
            var splash = document.getElementById('ufose-splash-screen');
            if (splash && splash.parentNode) splash.parentNode.removeChild(splash);
        }
    } catch(e) {}
})();
</script>
<?php endif; ?>
