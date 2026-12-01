<?php
/**
 * Shared Fozzy Mascot & 3D Greeting Bubble for Dashboard Hero Banners.
 * Optional variable:
 *   - $fozzyWelcomeSub (string): Subheading shown inside bubble 1 (default: 'Welcome to HR Portal').
 */
$fozzyWelcomeSub = isset($fozzyWelcomeSub) && trim((string) $fozzyWelcomeSub) !== ''
    ? (string) $fozzyWelcomeSub
    : 'Welcome to HR Portal';
?>
<div class="hr-hero-robot-area">
    <div class="hr-robot-box" onclick="handleFozzyClick()" title="Click Fozzy to interact & open chat">
        <?php
        $robot = [
            'state' => 'wave',
            'auto'  => false,
            'width' => '230px',
            'label' => 'Animated robot mascot Fozzy',
        ];
        include __DIR__ . '/robot.php';
        ?>
    </div>
    <div class="hr-robot-greet-bubble is-visible" id="hrRobotGreetingBubble" aria-live="polite">
        <div class="hr-bubble-float">
            <svg class="hr-bubble-svg" viewBox="0 0 280 120" preserveAspectRatio="none" aria-hidden="true">
                <defs>
                    <linearGradient id="hrBubRim" x1="100%" y1="30%" x2="0%" y2="70%">
                        <stop offset="0%" stop-color="#0ea5e9"/>
                        <stop offset="52%" stop-color="#60a5fa"/>
                        <stop offset="100%" stop-color="#a855f7"/>
                    </linearGradient>
                    <linearGradient id="hrBubFill" x1="100%" y1="0%" x2="0%" y2="100%">
                        <stop offset="0%" stop-color="rgba(186, 230, 253, 0.80)"/>
                        <stop offset="50%" stop-color="rgba(240, 249, 255, 0.72)"/>
                        <stop offset="100%" stop-color="rgba(233, 213, 255, 0.76)"/>
                    </linearGradient>
                    <linearGradient id="hrBubSheen" x1="100%" y1="0%" x2="25%" y2="85%">
                        <stop offset="0%" stop-color="rgba(255, 255, 255, 0.88)"/>
                        <stop offset="48%" stop-color="rgba(255, 255, 255, 0.25)"/>
                        <stop offset="100%" stop-color="rgba(255, 255, 255, 0)"/>
                    </linearGradient>
                    <linearGradient id="hrRayGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                        <stop offset="0%" stop-color="#fde047"/>
                        <stop offset="55%" stop-color="#fb923c"/>
                        <stop offset="100%" stop-color="#ea580c"/>
                    </linearGradient>
                    <filter id="hrBubShadow" x="-12%" y="-15%" width="128%" height="145%">
                        <feDropShadow dx="0" dy="10" stdDeviation="8" flood-color="#0f172a" flood-opacity="0.18"/>
                    </filter>
                </defs>
                <!-- Mirrored 3D Glass Bubble Body + Curved Bottom-Right Tail pointing to Robot -->
                <g filter="url(#hrBubShadow)" transform="translate(280, 0) scale(-1, 1)">
                    <path d="M52,26 H216 C240,26 254,42 254,62 C254,82 240,98 216,98 H64 C52,98 44,98 37,103 C28,109 21,114 19,113 C17,111 22,102 25,95 C17,88 14,76 14,62 C14,42 28,26 52,26 Z"
                          fill="url(#hrBubFill)" stroke="url(#hrBubRim)" stroke-width="3.2" stroke-linejoin="round"/>
                    <!-- Inner 3D Glossy Bevel Rim -->
                    <path d="M53,30 H215 C236,30 249,44 249,62 C249,80 236,94 215,94 H62 C51,94 43,94 36,99 C30,103 26,106 24,106 C25,103 28,97 30,93 C22,86 19,75 19,62 C19,44 32,30 53,30 Z"
                          fill="none" stroke="rgba(255, 255, 255, 0.72)" stroke-width="1.6"/>
                    <!-- Diagonal Glass Sheen -->
                    <path d="M52,28 H155 L112,96 H64 C52,96 44,96 37,101 L23,110 L27,94 C19,87 16,75 16,62 C16,43 30,28 52,28 Z"
                          fill="url(#hrBubSheen)" opacity="0.65"/>
                    <!-- Specular Highlight Arc -->
                    <path d="M26,56 C27,41 37,33 54,32" fill="none" stroke="rgba(255, 255, 255, 0.94)" stroke-width="3.2" stroke-linecap="round"/>
                </g>
                <!-- 3 Glossy 3D Pop Rays at Top-Left -->
                <g class="hr-bub-rays" transform="translate(280, 0) scale(-1, 1)">
                    <path d="M236,6 C239,4 244,5 244,9 L241,24 C240,27 236,27 235,24 L232,10 C231,7 233,6 236,6 Z" fill="url(#hrRayGrad)" stroke="#c2410c" stroke-width="0.9"/>
                    <path d="M255,15 C258,14 261,17 259,20 L248,32 C246,34 243,32 244,29 L250,17 C251,15 253,15 255,15 Z" fill="url(#hrRayGrad)" stroke="#c2410c" stroke-width="0.9"/>
                    <path d="M266,32 C268,34 267,38 264,39 L250,41 C247,41 246,38 249,36 L261,31 C263,30 265,31 266,32 Z" fill="url(#hrRayGrad)" stroke="#c2410c" stroke-width="0.9"/>
                </g>
            </svg>
            <div class="hr-bubble-inner">
                <div class="hr-bubble-msg is-active" id="hrBubbleMsg1">
                    <div class="hr-greet-title"><span id="robotGreetingText">Good Morning</span>, <?= e(auth()['name'] ?? 'Friend') ?>! 👋</div>
                    <div class="hr-greet-sub"><?= e($fozzyWelcomeSub) ?></div>
                </div>
                <div class="hr-bubble-msg" id="hrBubbleMsg2">
                    <div class="hr-greet-title">I am Fozzy 🤖</div>
                    <div class="hr-greet-sub">What are we gonna do today?</div>
                </div>
                <div class="hr-bubble-msg" id="hrBubbleMsg3">
                    <div class="hr-greet-title" id="hrBubbleMsg3Title">Love your energy! 💖</div>
                    <div class="hr-greet-sub" id="hrBubbleMsg3Sub">Click another 3 times to open chat 💬</div>
                </div>
            </div>
        </div>
    </div>
</div>
