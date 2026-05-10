<!-- Cookie Consent Banner -->
<style>
#cookie-consent-banner {
    display: none;
    position: fixed;
    bottom: 20px;
    left: 20px;
    right: 20px;
    max-width: 400px;
    background: #fff;
    border: 1px solid #002e7a;
    padding: 24px;
    z-index: 10000;
    box-shadow: 0 10px 30px rgba(0,0,0,0.1);
    font-family: 'Cormorant Garamond', serif;
}

#cookie-consent-banner.active {
    display: block;
    animation: cookieSlideUp 0.4s cubic-bezier(0.34,1.56,0.64,1);
}

@keyframes cookieSlideUp {
    from { transform: translateY(30px); opacity: 0; }
    to   { transform: translateY(0); opacity: 1; }
}

#cookie-consent-banner p {
    font-size: 13px;
    color: #333;
    line-height: 1.6;
    margin: 0 0 20px 0;
}

#cookie-consent-banner a {
    color: #002e7a;
    text-decoration: underline;
}

.cookie-buttons {
    display: flex;
    gap: 10px;
}

.cookie-btn {
    flex: 1;
    padding: 10px 0;
    font-family: 'Cormorant Garamond', serif;
    font-size: 11px;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    cursor: pointer;
    border: 1px solid #002e7a;
    transition: all 0.2s;
    text-align: center;
}

.cookie-btn-accept {
    background: #002e7a;
    color: #fff;
}

.cookie-btn-accept:hover {
    background: #001f52;
}

.cookie-btn-decline {
    background: #fff;
    color: #002e7a;
}

.cookie-btn-decline:hover {
    background: #f0f0f0;
}

@media (max-width: 480px) {
    #cookie-consent-banner {
        bottom: 0;
        left: 0;
        right: 0;
        max-width: none;
        border-bottom: none;
        border-left: none;
        border-right: none;
    }
}
</style>

<div id="cookie-consent-banner">
    <p>We use cookies to improve your experience on our website, analyze our traffic, and personalize content. By clicking "Accept", you consent to our use of cookies. Read our <a href="help.php#cookies">Cookies Policy</a> for more details.</p>
    <div class="cookie-buttons">
        <button class="cookie-btn cookie-btn-decline" onclick="handleCookieConsent('essentials')">Only Essentials</button>
        <button class="cookie-btn cookie-btn-accept" onclick="handleCookieConsent('all')">Accept All</button>
    </div>
</div>

<script>
function setCookie(name, value, days) {
    var expires = "";
    if (days) {
        var date = new Date();
        date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
        expires = "; expires=" + date.toUTCString();
    }
    document.cookie = name + "=" + (value || "")  + expires + "; path=/";
}

function getCookie(name) {
    var nameEQ = name + "=";
    var ca = document.cookie.split(';');
    for(var i=0;i < ca.length;i++) {
        var c = ca[i];
        while (c.charAt(0)==' ') c = c.substring(1,c.length);
        if (c.indexOf(nameEQ) == 0) return c.substring(nameEQ.length,c.length);
    }
    return null;
}

function handleCookieConsent(status) {
    setCookie('cookie_consent', status, 365);
    document.getElementById('cookie-consent-banner').classList.remove('active');
}

document.addEventListener('DOMContentLoaded', function() {
    if (!getCookie('cookie_consent')) {
        setTimeout(function() {
            document.getElementById('cookie-consent-banner').classList.add('active');
        }, 1000);
    }
});
</script>
