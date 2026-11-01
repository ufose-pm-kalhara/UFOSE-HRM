<?php
/**
 * UFOSE First-Visit Splash / Loading Animation Partial
 * Displays vector motion reveal on initial visit only, smoothly transitions into the page.
 */
use App\Core\Session;

// If already shown in this browser session or cookie, completely suppress HTML/CSS/JS output
if (!empty($_COOKIE['ufose_intro_shown']) || Session::get('ufose_intro_shown')) {
    return;
}

// Mark session as shown so subsequent requests in this session never render this partial
Session::set('ufose_intro_shown', true);
?>
<script>
(function() {
    try {
        if (sessionStorage.getItem('ufose_intro_shown') || document.cookie.indexOf('ufose_intro_shown=1') !== -1) {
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
</style>

<div id="ufose-splash-screen" role="dialog" aria-label="UFOSE Loading Animation">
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
</div>

<script>
(function() {
    try {
        if (!sessionStorage.getItem('ufose_intro_shown') && document.cookie.indexOf('ufose_intro_shown=1') === -1) {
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
