<?php
/**
 * Shared Right-Side Fozzy AI 3D Glassmorphism Chat Popup & Interaction Controller.
 */
?>
<!-- Fozzy 3D Glassmorphism Chat Popup (Right Side) -->
<div class="hr-fozzy-chat-popup" id="hrFozzyChatPopup" role="dialog" aria-label="Chat with Fozzy" aria-hidden="true">
    <svg class="hr-chat-rays" viewBox="0 0 60 60" aria-hidden="true">
        <defs>
            <linearGradient id="hrChatRayGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                <stop offset="0%" stop-color="#fde047"/>
                <stop offset="55%" stop-color="#fb923c"/>
                <stop offset="100%" stop-color="#ea580c"/>
            </linearGradient>
        </defs>
        <path d="M18,4 C22,2 27,4 27,8 L23,25 C22,29 17,29 16,25 L13,9 C12,6 15,4 18,4 Z" fill="url(#hrChatRayGrad)" stroke="#c2410c" stroke-width="1"/>
        <path d="M39,14 C42,13 46,16 44,20 L31,34 C29,36 26,33 27,30 L34,16 C35,14 37,14 39,14 Z" fill="url(#hrChatRayGrad)" stroke="#c2410c" stroke-width="1"/>
        <path d="M52,33 C54,36 53,40 49,41 L33,43 C30,43 29,40 32,37 L46,32 C48,31 50,31 52,33 Z" fill="url(#hrChatRayGrad)" stroke="#c2410c" stroke-width="1"/>
    </svg>
    <div class="hr-fozzy-chat-header">
        <div class="d-flex align-items-center gap-2">
            <div class="hr-fozzy-avatar">🤖</div>
            <div>
                <div class="hr-fozzy-name">Fozzy AI</div>
                <div class="hr-fozzy-status"><span class="hr-fozzy-dot"></span> Online • HR Buddy</div>
            </div>
        </div>
        <button type="button" class="hr-fozzy-close" onclick="closeFozzyChat()" aria-label="Close chat">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>
    <div class="hr-fozzy-messages" id="hrFozzyMessages">
        <div class="hr-fozzy-msg bot">
            <div class="hr-fozzy-bubble">Hey <?= e(auth()['name'] ?? 'Friend') ?>! 🌟 I'm Fozzy! Ask me anything or share a goal—let's make today awesome! 💪✨</div>
        </div>
    </div>
    <form class="hr-fozzy-input-bar" id="hrFozzyForm" onsubmit="return sendFozzyMessage(event)">
        <input type="text" id="hrFozzyInput" class="hr-fozzy-input" placeholder="Message Fozzy..." maxlength="400" autocomplete="off" required>
        <button type="submit" class="hr-fozzy-send" id="hrFozzySendBtn" aria-label="Send message">
            <i class="bi bi-send-fill"></i>
        </button>
    </form>
</div>

<script>
const fozzyIntroUserName = <?= json_encode((string) (auth()['name'] ?? 'Friend')) ?>;
const fozzyChatEndpoint = <?= json_encode(url('api/fozzy/chat')) ?>;
let fozzyClickStage = 0; // 0: idle/main, 1: think, 2: love+prompt, 3: 2 left, 4: 1 left -> next opens chat
let fozzyIntroTimers = [];
let fozzyChatHistory = [];
let fozzyIsBusy = false;

function clearFozzyTimers() {
    fozzyIntroTimers.forEach(function(id) { clearTimeout(id); });
    fozzyIntroTimers = [];
}

function setFozzyBubbleStep(stepId) {
    const bubble = document.getElementById('hrRobotGreetingBubble');
    if (!bubble) return;
    ['hrBubbleMsg1', 'hrBubbleMsg2', 'hrBubbleMsg3'].forEach(function(id) {
        const el = document.getElementById(id);
        if (el) el.classList.toggle('is-active', id === stepId);
    });
    if (stepId) {
        bubble.classList.add('is-visible');
    } else {
        bubble.classList.remove('is-visible');
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const hour = new Date().getHours();
    const greetingText = document.getElementById('timeGreetingText');
    const greetingIcon = document.getElementById('timeGreetingIcon');
    const robotGreetingText = document.getElementById('robotGreetingText');

    let greetPhrase = 'Good Morning';
    let greetEmoji = '☀️';
    if (hour >= 5 && hour < 12) {
        greetPhrase = 'Good Morning';
        greetEmoji = '☀️';
    } else if (hour >= 12 && hour < 17) {
        greetPhrase = 'Good Afternoon';
        greetEmoji = '🌤️';
    } else if (hour >= 17 && hour < 22) {
        greetPhrase = 'Good Evening';
        greetEmoji = '🌙';
    } else {
        greetPhrase = 'Good Night';
        greetEmoji = '✨';
    }

    if (greetingText && greetingIcon) {
        greetingText.textContent = greetPhrase;
        greetingIcon.textContent = greetEmoji;
    }
    if (robotGreetingText) {
        robotGreetingText.textContent = greetPhrase;
    }

    // Entry animation: wave + Msg 1 (3s) -> Msg 2 "I am Fozzy..." (5s) -> main state ('idle')
    if (typeof window.RobotMascot !== 'undefined') {
        window.RobotMascot.auto(false);
        window.RobotMascot.set('wave');
    }
    setFozzyBubbleStep('hrBubbleMsg1');

    fozzyIntroTimers.push(setTimeout(function() {
        setFozzyBubbleStep('hrBubbleMsg2');
    }, 3000));

    fozzyIntroTimers.push(setTimeout(function() {
        setFozzyBubbleStep(null);
        if (typeof window.RobotMascot !== 'undefined') {
            window.RobotMascot.set('idle');
        }
    }, 8000));

    // Close chat on Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeFozzyChat();
        }
    });
});

// Click sequence: 1 -> think | 2 -> love + "Click 3 more times" | 3,4,5 -> open right-side 3D chat popup
function handleFozzyClick() {
    if (typeof window.RobotMascot === 'undefined') return;
    clearFozzyTimers();
    window.RobotMascot.auto(false);

    const msg3Title = document.getElementById('hrBubbleMsg3Title');
    const msg3Sub = document.getElementById('hrBubbleMsg3Sub');

    fozzyClickStage += 1;

    if (fozzyClickStage === 1) {
        setFozzyBubbleStep(null);
        window.RobotMascot.set('think');
    } else if (fozzyClickStage === 2) {
        window.RobotMascot.set('love');
        if (msg3Title && msg3Sub) {
            msg3Title.textContent = 'Love your vibe! 💖';
            msg3Sub.textContent = 'Click another 3 times to open chat 💬';
        }
        fozzyIntroTimers.push(setTimeout(function() {
            setFozzyBubbleStep('hrBubbleMsg3');
        }, 650));
    } else if (fozzyClickStage === 3) {
        window.RobotMascot.set('idle');
        if (msg3Title && msg3Sub) {
            msg3Title.textContent = '2 more clicks! ✨';
            msg3Sub.textContent = 'Unlocking Fozzy AI chat...';
        }
        setFozzyBubbleStep('hrBubbleMsg3');
    } else if (fozzyClickStage === 4) {
        window.RobotMascot.set('idle');
        if (msg3Title && msg3Sub) {
            msg3Title.textContent = '1 last click! 🚀';
            msg3Sub.textContent = 'Ready to chat with you!';
        }
        setFozzyBubbleStep('hrBubbleMsg3');
    } else {
        fozzyClickStage = 0;
        setFozzyBubbleStep(null);
        window.RobotMascot.set('wave');
        openFozzyChat();
        fozzyIntroTimers.push(setTimeout(function() {
            window.RobotMascot.set('idle');
        }, 2000));
    }
}

function openFozzyChat() {
    const popup = document.getElementById('hrFozzyChatPopup');
    const input = document.getElementById('hrFozzyInput');
    if (!popup) return;
    popup.classList.add('is-open');
    popup.setAttribute('aria-hidden', 'false');
    if (input) {
        setTimeout(function() { input.focus(); }, 250);
    }
}

function closeFozzyChat() {
    const popup = document.getElementById('hrFozzyChatPopup');
    if (!popup) return;
    popup.classList.remove('is-open');
    popup.setAttribute('aria-hidden', 'true');
    fozzyClickStage = 0;
}

function appendFozzyMessage(sender, text, isTyping) {
    const container = document.getElementById('hrFozzyMessages');
    if (!container) return null;

    const wrap = document.createElement('div');
    wrap.className = 'hr-fozzy-msg ' + sender;

    const bubble = document.createElement('div');
    bubble.className = 'hr-fozzy-bubble' + (isTyping ? ' is-typing' : '');
    if (isTyping) {
        bubble.innerHTML = '<span></span><span></span><span></span>';
    } else {
        bubble.textContent = text;
    }

    wrap.appendChild(bubble);
    container.appendChild(wrap);
    container.scrollTop = container.scrollHeight;
    if (sender === 'bot' && !isTyping && window.UfoseThemeSound) {
        window.UfoseThemeSound.play('fozzy');
    }
    return wrap;
}

async function sendFozzyMessage(e) {
    if (e) e.preventDefault();
    if (fozzyIsBusy) return false;

    const input = document.getElementById('hrFozzyInput');
    const sendBtn = document.getElementById('hrFozzySendBtn');
    const text = input ? input.value.trim() : '';
    if (!text) return false;

    fozzyIsBusy = true;
    input.value = '';
    if (sendBtn) sendBtn.disabled = true;

    appendFozzyMessage('user', text, false);
    const typingEl = appendFozzyMessage('bot', '', true);

    if (typeof window.RobotMascot !== 'undefined') {
        window.RobotMascot.set('think');
    }

    try {
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';

        const res = await fetch(fozzyChatEndpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({
                message: text,
                history: fozzyChatHistory.slice(-6)
            })
        });

        const data = await res.json();
        if (typingEl && typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);

        if (res.ok && data.success && data.reply) {
            appendFozzyMessage('bot', data.reply, false);
            fozzyChatHistory.push({ role: 'user', text: text });
            fozzyChatHistory.push({ role: 'model', text: data.reply });
            if (typeof window.RobotMascot !== 'undefined') {
                window.RobotMascot.set('idle');
            }
        } else {
            appendFozzyMessage('bot', data.error || "I'm a little busy right now! ☕😅 Try again in a moment—you're doing great! 💪✨", false);
            if (typeof window.RobotMascot !== 'undefined') {
                window.RobotMascot.set('idle');
            }
        }
    } catch (err) {
        if (typingEl && typingEl.parentNode) typingEl.parentNode.removeChild(typingEl);
        const sleepyMessages = [
            "Shh... I'm catching a quick nap! 😴💤 Wake me up again shortly! 🌟✨",
            "I'm a bit busy right now! ☕😅 Message me again soon—you've got this! 💪✨",
            "Just grabbed a quick coffee break! ☕😄 Try again in a moment, partner! 💖✨"
        ];
        appendFozzyMessage('bot', sleepyMessages[Math.floor(Math.random() * sleepyMessages.length)], false);
        if (typeof window.RobotMascot !== 'undefined') {
            window.RobotMascot.set('idle');
        }
    } finally {
        fozzyIsBusy = false;
        if (sendBtn) sendBtn.disabled = false;
        if (input) input.focus();
    }

    return false;
}
</script>
