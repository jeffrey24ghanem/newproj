// Premium Global Page Loader
(function () {
    function createLoader() {
        if (document.querySelector('.page-loader')) return;

        const loader = document.createElement('div');
        loader.className = 'page-loader';
        loader.innerHTML = `
            <div class="loader-glow"></div>
            <div class="loader-content">
                <div class="loader-rings">
                    <div class="ring"></div>
                    <div class="ring"></div>
                    <div class="ring"></div>
                </div>
                <div class="loader-text-container">
                    <div class="loader-text">FC25 MANAGER</div>
                    <div class="loader-subtext">INITIALIZING SYSTEMS...</div>
                </div>
                <div class="loader-progress-bar">
                    <div class="loader-progress-line"></div>
                </div>
            </div>
        `;
        document.body.appendChild(loader);
        return loader;
    }

    // Initialize loader as soon as body is available
    const initLoader = () => {
        const loader = createLoader();

        // Hide loader after page is fully loaded
        window.addEventListener('load', function () {
            setTimeout(() => {
                if (loader) loader.classList.add('hidden');
            }, 600);
        });
    };

    if (document.body) {
        initLoader();
    } else {
        document.addEventListener('DOMContentLoaded', initLoader);
    }

    // Show loader on navigation
    document.addEventListener('click', function (e) {
        const link = e.target.closest('a');
        if (link) {
            const href = link.getAttribute('href');
            const target = link.getAttribute('target');

            if (href &&
                !href.startsWith('#') &&
                !href.startsWith('javascript:') &&
                target !== '_blank' &&
                !e.ctrlKey && !e.shiftKey && !e.metaKey && e.button === 0) {

                const loader = document.querySelector('.page-loader');
                if (loader) {
                    loader.classList.remove('hidden');
                    // Update subtext for variety
                    const subtext = loader.querySelector('.loader-subtext');
                    if (subtext) {
                        const loadingmsgs = [
                            'SYNCING DATA...',
                            'OPTIMIZING TACTICS...',
                            'RECALIBRATING SQUAD...',
                            'FETCHING INTELLIGENCE...',
                            'ANALYZING PERFORMANCE...'
                        ];
                        subtext.textContent = loadingmsgs[Math.floor(Math.random() * loadingmsgs.length)];
                    }
                }
            }
        }
    });

    // Handle back/forward from cache
    window.addEventListener('pageshow', function (event) {
        if (event.persisted) {
            const loader = document.querySelector('.page-loader');
            if (loader) loader.classList.add('hidden');
        }
    });
})();
