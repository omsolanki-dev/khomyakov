<!-- Newsletter Popup -->
<style>
#nl-overlay {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 9999;
    background: rgba(0, 0, 0, 0.4);
    align-items: center;
    justify-content: center;
}
#nl-overlay.active {
    display: flex;
    animation: nlFadeIn 0.35s ease;
}
@keyframes nlFadeIn {
    from { opacity: 0; }
    to   { opacity: 1; }
}

/* ── Simple White Card with Blue Border ── */
#nl-box {
    position: relative;
    width: 100%;
    max-width: 400px;
    padding: 52px 40px 38px;
    text-align: center;
    border-radius: 0;
    background: #fff;
    border: 1px solid #002e7a;
    box-sizing: border-box;
    animation: nlSlideUp 0.4s cubic-bezier(0.34,1.56,0.64,1);
}
@keyframes nlSlideUp {
    from { transform: translateY(30px) scale(0.96); opacity: 0; }
    to   { transform: translateY(0)    scale(1);    opacity: 1; }
}

/* close button */
#nl-close {
    position: absolute;
    top: 16px; right: 20px;
    font-size: 14px;
    letter-spacing: 1px;
    color: #333;
    cursor: pointer;
    background: none;
    border: none;
    font-family: 'Cormorant Garamond', serif;
    transition: color 0.2s, opacity 0.2s;
    z-index: 2;
}
#nl-close:hover { color: #000; }

/* inputs */
#nl-box input[type="text"],
#nl-box input[type="email"] {
    display: block;
    width: 100%;
    background: #fff;
    border: 1px solid #002e7a;
    border-radius: 0;
    padding: 13px 10px;
    margin-bottom: 20px;
    font-family: 'Cormorant Garamond', serif;
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    text-align: center;
    color: #333;
    outline: none;
    transition: border-color 0.2s;
    position: relative;
    z-index: 2;
    box-sizing: border-box;
}
#nl-box input[type="text"]:focus,
#nl-box input[type="email"]:focus {
    border-color: #002e7a;
}
#nl-box input::placeholder {
    color: #888;
}

/* subscribe button */
#nl-subscribe-btn {
    display: block;
    width: 100%;
    background: #002e7a;
    border: none;
    border-radius: 0;
    padding: 13px 0;
    margin-bottom: 26px;
    font-family: 'Cormorant Garamond', serif;
    font-size: 11px;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    color: #fff;
    cursor: pointer;
    text-align: center;
    transition: background 0.25s;
    position: relative;
    z-index: 2;
}
#nl-subscribe-btn:hover {
    background: #001f52;
}
#nl-subscribe-btn:disabled { opacity: 0.5; cursor: not-allowed; }

/* taglines */
#nl-tagline,
#nl-tagline2 {
    font-family: 'Cormorant Garamond', serif;
    font-size: 12px;
    color: #555;
    line-height: 1.7;
    margin: 0;
    position: relative;
    z-index: 2;
}

/* feedback message */
#nl-message {
    font-family: 'Cormorant Garamond', serif;
    font-size: 12px;
    margin-top: 10px;
    min-height: 18px;
    color: #333;
    position: relative;
    z-index: 2;
}
</style>

<div id="nl-overlay">
    <div id="nl-box">
        <button id="nl-close" onclick="nlClose()">X</button>
        <input type="text"  id="nl-name"  placeholder="YOUR NAME">
        <input type="email" id="nl-email" placeholder="YOUR EMAIL">
        <button id="nl-subscribe-btn" onclick="nlSubscribe()">SUBSCRIBE</button>
        <p id="nl-tagline">Join our newsletter to stay</p>
        <p id="nl-tagline2">updated on all our latest news and collections.</p>
        <p id="nl-message"></p>
    </div>
</div>

<script>
function nlOpen() {
    document.getElementById('nl-overlay').classList.add('active');
}
function nlClose() {
    document.getElementById('nl-overlay').classList.remove('active');
}
// Close on overlay click outside box
document.getElementById('nl-overlay').addEventListener('click', function(e) {
    if (e.target === this) nlClose();
});
// Wire footer Subscribe link
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.footer-nav a').forEach(function(a) {
        if (a.textContent.trim().toLowerCase() === 'subscribe') {
            a.addEventListener('click', function(e) {
                e.preventDefault();
                nlOpen();
            });
        }
    });
});
function nlSubscribe() {
    var name  = document.getElementById('nl-name').value.trim();
    var email = document.getElementById('nl-email').value.trim();
    var msg   = document.getElementById('nl-message');

    if (!email) { msg.textContent = 'Please enter your email.'; return; }

    var btn = document.getElementById('nl-subscribe-btn');
    btn.textContent = 'SUBSCRIBING...';
    btn.disabled = true;

    fetch('subscribe_newsletter.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'name=' + encodeURIComponent(name) + '&email=' + encodeURIComponent(email)
    })
    .then(r => r.json())
    .then(data => {
        msg.textContent = data.message;
        if (data.status === 'success') {
            document.getElementById('nl-name').value = '';
            document.getElementById('nl-email').value = '';
            setTimeout(nlClose, 2000);
        }
        btn.textContent = 'SUBSCRIBE';
        btn.disabled = false;
    })
    .catch(() => {
        msg.textContent = 'Something went wrong. Please try again.';
        btn.textContent = 'SUBSCRIBE';
        btn.disabled = false;
    });
}
</script>
