// Qresto Global JavaScript Functions

/**
 * QR Code Detection and Handling
 */
class QRHandler {
    static checkForQRParams() {
        const urlParams = new URLSearchParams(window.location.search);
        const qrParams = ['table', 'venue', 'qr', 't', 'v', 'code'];
        
        for (let param of qrParams) {
            if (urlParams.has(param)) {
                return true;
            }
        }
        return false;
    }
    
    static redirectToQREntry() {
        if (this.checkForQRParams()) {
            window.location.href = '/qr_entry.php' + window.location.search;
        }
    }
    
    static generateQRURL(tableId, venueId, baseUrl = '') {
        const qrData = `qresto_t${tableId}_v${venueId}`;
        return `${baseUrl}/qr_entry.php?qr=${encodeURIComponent(qrData)}`;
    }
}

/**
 * AJAX Form Handler
 */
class FormHandler {
    static async submitForm(formElement, options = {}) {
        const formData = new FormData(formElement);
        const url = options.url || formElement.action || window.location.href;
        
        try {
            const response = await fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const data = await response.json();
            
            if (options.onSuccess && data.success) {
                options.onSuccess(data);
            } else if (options.onError && !data.success) {
                options.onError(data);
            }
            
            return data;
        } catch (error) {
            console.error('Form submission error:', error);
            if (options.onError) {
                options.onError({ success: false, message: 'Network error occurred' });
            }
        }
    }
}

/**
 * Notification System
 */
class Notifications {
    static show(message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <span>${message}</span>
            <button onclick="this.parentElement.remove()">&times;</button>
        `;
        
        // Add styles if not already present
        if (!document.getElementById('notification-styles')) {
            const styles = document.createElement('style');
            styles.id = 'notification-styles';
            styles.textContent = `
                .notification {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 15px 20px;
                    border-radius: 10px;
                    color: white;
                    z-index: 10000;
                    display: flex;
                    align-items: center;
                    gap: 15px;
                    max-width: 400px;
                    animation: slideIn 0.3s ease;
                }
                .notification-success { background: #28a745; }
                .notification-error { background: #dc3545; }
                .notification-warning { background: #ffc107; color: #333; }
                .notification-info { background: #17a2b8; }
                .notification button {
                    background: none;
                    border: none;
                    color: inherit;
                    font-size: 20px;
                    cursor: pointer;
                    padding: 0;
                    width: 20px;
                    height: 20px;
                }
                @keyframes slideIn {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
            `;
            document.head.appendChild(styles);
        }
        
        document.body.appendChild(notification);
        
        if (duration > 0) {
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.remove();
                }
            }, duration);
        }
    }
    
    static success(message, duration) {
        this.show(message, 'success', duration);
    }
    
    static error(message, duration) {
        this.show(message, 'error', duration);
    }
    
    static warning(message, duration) {
        this.show(message, 'warning', duration);
    }
    
    static info(message, duration) {
        this.show(message, 'info', duration);
    }
}

/**
 * Loading Spinner
 */
class LoadingSpinner {
    static show(target = document.body) {
        const spinner = document.createElement('div');
        spinner.id = 'qresto-spinner';
        spinner.innerHTML = '<div class="spinner"></div>';
        spinner.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        `;
        
        target.appendChild(spinner);
    }
    
    static hide() {
        const spinner = document.getElementById('qresto-spinner');
        if (spinner) {
            spinner.remove();
        }
    }
}

/**
 * Utility Functions
 */
class Utils {
    static formatCurrency(amount, currency = 'USD') {
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: currency
        }).format(amount);
    }
    
    static formatDate(date, options = {}) {
        const defaultOptions = {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        };
        
        return new Intl.DateTimeFormat('en-US', { ...defaultOptions, ...options })
            .format(new Date(date));
    }
    
    static debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    static throttle(func, limit) {
        let inThrottle;
        return function() {
            const args = arguments;
            const context = this;
            if (!inThrottle) {
                func.apply(context, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
}

/**
 * Initialize Qresto App
 */
document.addEventListener('DOMContentLoaded', function() {
    // Auto-detect QR codes on page load
    QRHandler.redirectToQREntry();
    
    // Enhanced form submissions
    document.querySelectorAll('form[data-ajax="true"]').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            
            FormHandler.submitForm(this, {
                onSuccess: (data) => {
                    if (data.redirect) {
                        window.location.href = data.redirect;
                    } else if (data.message) {
                        Notifications.success(data.message);
                    }
                },
                onError: (data) => {
                    Notifications.error(data.message || 'An error occurred');
                }
            });
        });
    });
    
    // Auto-hide alerts after 5 seconds
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});

// Export for global use
window.Qresto = {
    QRHandler,
    FormHandler,
    Notifications,
    LoadingSpinner,
    Utils
};