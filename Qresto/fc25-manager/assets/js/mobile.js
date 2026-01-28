/**
 * FC25 Manager - Mobile Menu Handler
 * Handles hamburger menu, slide-out sidebar, and mobile navigation
 */

class MobileMenu {
    constructor() {
        this.menuToggle = null;
        this.sidebar = null;
        this.overlay = null;
        this.isInitialized = false;
        
        this.init();
    }
    
    /**
     * Initialize mobile menu
     */
    init() {
        // Wait for DOM to be ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', () => this.setup());
        } else {
            this.setup();
        }
    }
    
    /**
     * Setup mobile menu elements and listeners
     */
    setup() {
        // Create mobile elements
        this.createMobileToggle();
        this.createOverlay();
        
        // Get sidebar
        this.sidebar = document.querySelector('.sidebar');
        
        if (!this.sidebar) {
            console.warn('Sidebar not found - mobile menu disabled');
            return;
        }
        
        // Event listeners
        this.attachEventListeners();
        
        this.isInitialized = true;
        console.log('Mobile menu initialized');
    }
    
    /**
     * Create hamburger menu toggle button
     */
    createMobileToggle() {
        this.menuToggle = document.createElement('button');
        this.menuToggle.className = 'mobile-menu-toggle';
        this.menuToggle.innerHTML = `
            <span></span>
            <span></span>
            <span></span>
        `;
        this.menuToggle.setAttribute('aria-label', 'Toggle navigation menu');
        this.menuToggle.setAttribute('aria-expanded', 'false');
        document.body.appendChild(this.menuToggle);
    }
    
    /**
     * Create mobile overlay
     */
    createOverlay() {
        this.overlay = document.createElement('div');
        this.overlay.className = 'mobile-overlay';
        this.overlay.setAttribute('aria-hidden', 'true');
        document.body.appendChild(this.overlay);
    }
    
    /**
     * Attach all event listeners
     */
    attachEventListeners() {
        // Toggle button click
        this.menuToggle.addEventListener('click', () => this.toggleMenu());
        
        // Overlay click
        this.overlay.addEventListener('click', () => this.closeMenu());
        
        // Close on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && this.isOpen()) {
                this.closeMenu();
            }
        });
        
        // Close menu when clicking nav links
        const navLinks = this.sidebar.querySelectorAll('.nav-link');
        navLinks.forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 1024) {
                    this.closeMenu();
                }
            });
        });
        
        // Handle window resize
        let resizeTimer;
        window.addEventListener('resize', () => {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                // Close menu if resized to desktop
                if (window.innerWidth > 1024 && this.isOpen()) {
                    this.closeMenu();
                }
            }, 250);
        });
    }
    
    /**
     * Toggle menu open/close
     */
    toggleMenu() {
        if (this.isOpen()) {
            this.closeMenu();
        } else {
            this.openMenu();
        }
    }
    
    /**
     * Open mobile menu
     */
    openMenu() {
        this.sidebar.classList.add('mobile-open');
        this.overlay.classList.add('active');
        this.menuToggle.classList.add('active');
        this.menuToggle.setAttribute('aria-expanded', 'true');
        this.overlay.setAttribute('aria-hidden', 'false');
        
        // Prevent body scroll
        document.body.style.overflow = 'hidden';
        
        // Announce to screen readers
        this.announceToScreenReader('Navigation menu opened');
    }
    
    /**
     * Close mobile menu
     */
    closeMenu() {
        this.sidebar.classList.remove('mobile-open');
        this.overlay.classList.remove('active');
        this.menuToggle.classList.remove('active');
        this.menuToggle.setAttribute('aria-expanded', 'false');
        this.overlay.setAttribute('aria-hidden', 'true');
        
        // Restore body scroll
        document.body.style.overflow = '';
        
        // Announce to screen readers
        this.announceToScreenReader('Navigation menu closed');
    }
    
    /**
     * Check if menu is open
     */
    isOpen() {
        return this.sidebar && this.sidebar.classList.contains('mobile-open');
    }
    
    /**
     * Announce message to screen readers
     */
    announceToScreenReader(message) {
        const announcement = document.createElement('div');
        announcement.setAttribute('role', 'status');
        announcement.setAttribute('aria-live', 'polite');
        announcement.className = 'sr-only';
        announcement.textContent = message;
        document.body.appendChild(announcement);
        
        setTimeout(() => {
            document.body.removeChild(announcement);
        }, 1000);
    }
}

// Initialize mobile menu
const mobileMenu = new MobileMenu();

// Export for potential external use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = MobileMenu;
}
