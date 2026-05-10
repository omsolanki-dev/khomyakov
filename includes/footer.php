<!-- Footer -->
<style>

.site-footer {
    background: transparent;
    border: none;
    outline: none;
    box-shadow: none;
    padding: 18px 40px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-shrink: 0;
}

.site-footer .footer-nav {
    display: flex;
    align-items: center;
    gap: 28px;
    list-style: none;
    margin: 0;
    padding: 0;
}

.site-footer .footer-nav a {
    color: #0d1b4b;
    text-decoration: none;
    font-family: 'Cormorant Garamond', serif;
    font-size: 12px;
    font-weight: 300;
    letter-spacing: 0.03em;
    transition: opacity 0.2s;
}

.site-footer .footer-nav a:hover {
    opacity: 0.6;
}

.site-footer .footer-copy {
    color: #0d1b4b;
    font-family: 'Cormorant Garamond', serif;
    font-size: 12px;
    font-weight: 300;
    white-space: nowrap;
}

@media (max-width: 640px) {
    .site-footer {
        flex-direction: column;
        gap: 14px;
        padding: 16px 20px;
        text-align: center;
    }
    .site-footer .footer-nav {
        flex-wrap: wrap;
        justify-content: center;
        gap: 16px;
    }
}
</style>
<footer class="site-footer">
    <nav>
        <ul class="footer-nav">
            <li><a href="help.php#terms">Legal</a></li>
            <li><a href="help.php#shipping">Shipping</a></li>
            <li><a href="help.php#refund">Return Policy</a></li>
            <li><a href="help.php#faq">FAQ</a></li>
            <li><a href="contact.php">Contact</a></li>
            <li><a href="#">IG</a></li>
            <li><a href="#" id="footer-subscribe-link">Subscribe</a></li>
        </ul>
    </nav>
    <span class="footer-copy">&copy; khomyakov</span>
</footer>

<?php
// Include newsletter popup on all front-end pages
$is_admin = strpos($_SERVER['PHP_SELF'], '/admin/') !== false;
if (!$is_admin) {
    include __DIR__ . '/newsletter-popup.php';
    include __DIR__ . '/cookie-consent.php';
}
?>

<script>
    // Async Email Queue Processor
    // This fetches the background endpoint without blocking the page load
    window.addEventListener('load', function() {
        setTimeout(function() {
            // Use root-relative path if possible, or assume it's at root level. 
            // In XAMPP, it might be in a subfolder /clothing-brand-website/
            const queueUrl = window.location.pathname.substring(0, window.location.pathname.lastIndexOf('/')) + '/process-email-queue.php';
            // Better yet, just use absolute relative to domain if in subfolder
            const baseUrl = window.location.origin + '/clothing-brand-website/';
            
            fetch(baseUrl + 'process-email-queue.php', { method: 'GET', cache: 'no-cache' })
                .catch(err => console.log('Queue processed or error:', err));
        }, 500); // Small delay to let page render
    });

    // Global Form Submission Loader
    document.addEventListener('DOMContentLoaded', function() {
        // Create global loader DOM element if it doesn't exist
        if (!document.getElementById('global-loader')) {
            const loaderHtml = `
            <div id="global-loader" class="global-loader-overlay">
                <div class="global-loader-content">
                    <div class="global-spinner"></div>
                    <p class="global-loader-text">Processing</p>
                    <p class="global-loader-subtext">Please wait a moment</p>
                </div>
            </div>`;
            document.body.insertAdjacentHTML('beforeend', loaderHtml);
        }

        const globalLoader = document.getElementById('global-loader');
        let isSubmittingGlobal = false;

        document.addEventListener('submit', function(e) {
            const form = e.target;
            
            // Exclude specific forms if needed by adding class 'no-loader'
            if (form.classList.contains('no-loader')) return;

            // Wait a microtask to allow other submit handlers to call preventDefault
            setTimeout(() => {
                if (e.defaultPrevented) return;

                if (isSubmittingGlobal) {
                    e.preventDefault();
                    return;
                }

                // If form has HTML5 validation, check if it's valid before showing loader
                if (form.checkValidity && !form.checkValidity()) {
                    return; 
                }

                isSubmittingGlobal = true;

                // Show global loader for POST requests
                if (form.getAttribute('method') && form.getAttribute('method').toUpperCase() === 'POST') {
                    globalLoader.style.display = 'flex';
                }

                // Find submit button and add loading state
                const submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
                if (submitBtn) {
                    // Preserve width to avoid layout shift
                    const width = submitBtn.offsetWidth;
                    if (width > 0) submitBtn.style.minWidth = width + 'px';
                    
                    if (submitBtn.tagName === 'BUTTON') {
                        // Store original text
                        submitBtn.setAttribute('data-original-text', submitBtn.innerHTML);
                        submitBtn.classList.add('btn-loading');
                        submitBtn.innerHTML = '<span class="btn-loading-spinner"></span> Processing...';
                    } else if (submitBtn.tagName === 'INPUT') {
                        submitBtn.setAttribute('data-original-val', submitBtn.value);
                        submitBtn.classList.add('btn-loading');
                        submitBtn.value = 'Processing...';
                    }
                }
            }, 0);
        });

        // Handle page hide / back navigation (BFCache)
        window.addEventListener('pageshow', function(e) {
            if (e.persisted) {
                isSubmittingGlobal = false;
                if (globalLoader) globalLoader.style.display = 'none';
                
                document.querySelectorAll('.btn-loading').forEach(btn => {
                    btn.classList.remove('btn-loading');
                    if (btn.tagName === 'BUTTON' && btn.hasAttribute('data-original-text')) {
                         btn.innerHTML = btn.getAttribute('data-original-text');
                    } else if (btn.tagName === 'INPUT' && btn.hasAttribute('data-original-val')) {
                         btn.value = btn.getAttribute('data-original-val');
                    }
                });
            }
        });

        // Elegant Toast System
        window.showToast = function(message, type = 'error') {
            let container = document.querySelector('.rd-toast-container');
            if (!container) {
                container = document.createElement('div');
                container.className = 'rd-toast-container';
                document.body.appendChild(container);
            }
            
            const toast = document.createElement('div');
            toast.className = `rd-toast rd-toast-${type}`;
            toast.textContent = message;
            
            container.appendChild(toast);
            
            // Trigger reflow for animation
            setTimeout(() => toast.classList.add('show'), 10);
            
            // Remove after delay
            setTimeout(() => {
                toast.classList.remove('show');
                setTimeout(() => toast.remove(), 500);
            }, 4000);
        };
    });
</script>

