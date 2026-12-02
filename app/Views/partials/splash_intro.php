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
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    z-index: 1;
    opacity: 1;
    visibility: visible;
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
        <video id="ufoseSplashVideo"
               src="<?= asset('img/revealChristmas.mp4') ?>"
               playsinline
               webkit-playsinline
               preload="auto"
               aria-label="UFOSE Software Christmas Reveal"></video>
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
    var hasStarted = false;
    var startWatchdog = null;
    var fallbackTimer = null;
    var playbackAttempted = false;
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;

    function dismiss() {
        if (dismissed) return;
        dismissed = true;
        if (startWatchdog) clearTimeout(startWatchdog);
        if (fallbackTimer) clearTimeout(fallbackTimer);
        window.removeEventListener('keydown', unmuteOnGesture);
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

    function unmuteOnGesture() {
        if (dismissed || !video || !video.muted) return;
        try {
            video.defaultMuted = false;
            video.muted = false;
            video.volume = 1.0;
            var p = video.play();
            if (p && typeof p.catch === 'function') {
                p.catch(function() {});
            }
        } catch(e) {}
    }

    splash.addEventListener('click', dismiss);
    window.addEventListener('keydown', unmuteOnGesture);

    if (reduce || !video) {
        dismiss();
        return;
    }

    video.defaultMuted = false;
    video.muted = false;
    video.volume = 1.0;
    video.playsInline = true;

    function tryPlay() {
        if (dismissed || (playbackAttempted && hasStarted)) return;
        playbackAttempted = true;
        try {
            video.muted = false;
            video.volume = 1.0;
            var p = video.play();
            if (p && typeof p.catch === 'function') {
                p.catch(function(err) {
                    if (err && err.name === 'AbortError') {
                        playbackAttempted = false;
                        return;
                    }
                    // If browser blocks unmuted autoplay on fresh load, fall back to muted autoplay so the video still plays
                    if (!video.muted) {
                        video.muted = true;
                        var p2 = video.play();
                        if (p2 && typeof p2.catch === 'function') {
                            p2.catch(function() { dismiss(); });
                        }
                    } else {
                        dismiss();
                    }
                });
            }
        } catch(e) {}
    }

    video.addEventListener('playing', function() {
        hasStarted = true;
        if (startWatchdog) clearTimeout(startWatchdog);
        if (fallbackTimer) clearTimeout(fallbackTimer);
        var ms = (video.duration && isFinite(video.duration)) ? Math.ceil(video.duration * 1000) + 800 : 11500;
        fallbackTimer = setTimeout(dismiss, ms);
    });

    video.addEventListener('canplay', function() {
        if (!hasStarted) tryPlay();
    });
    video.addEventListener('ended', dismiss);
    video.addEventListener('error', dismiss);

    if (video.readyState >= 2) {
        tryPlay();
    }

    // If video fails to start playing within 4s (e.g. unreachable file/codec), move to page without hanging
    startWatchdog = setTimeout(function() {
        if (!hasStarted && (video.readyState < 2 || video.paused)) {
            dismiss();
        }
    }, 4000);

    // Overall safety cap
    fallbackTimer = setTimeout(dismiss, 12000);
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
