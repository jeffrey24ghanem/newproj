/**
 * Export Success Handler
 * Shows visual feedback when exports complete and provides navigation
 */

// Show success notification after export
function showExportSuccess(type) {
    const notification = document.createElement('div');
    notification.className = 'export-notification';
    notification.innerHTML = `
        <div class="export-notification-content">
            <div class="export-icon">✅</div>
            <div class="export-message">
                <h3>${type} Export Complete!</h3>
                <p>Your file has been downloaded successfully</p>
            </div>
            <button class="export-close" onclick="closeExportNotification()">×</button>
        </div>
    `;

    document.body.appendChild(notification);

    // Auto-remove after 5 seconds
    setTimeout(() => {
        closeExportNotification();
    }, 5000);
}

function closeExportNotification() {
    const notification = document.querySelector('.export-notification');
    if (notification) {
        notification.style.animation = 'slideOutRight 0.3s ease-out';
        setTimeout(() => {
            notification.remove();
        }, 300);
    }
}

// Handle export button clicks
document.addEventListener('DOMContentLoaded', function () {
    // Add click handlers to export buttons
    const exportButtons = document.querySelectorAll('a[href*="export_"]');

    exportButtons.forEach(button => {
        button.addEventListener('click', function (e) {
            // Determine export type from href
            const href = this.getAttribute('href');
            let exportType = 'Data';

            if (href.includes('type=squad')) exportType = 'Squad';
            else if (href.includes('type=matches')) exportType = 'Matches';
            else if (href.includes('type=statistics')) exportType = 'Statistics';
            else if (href.includes('export_pdf')) exportType = 'Season Report';

            // Show notification after a short delay (time for download to start)
            setTimeout(() => {
                showExportSuccess(exportType);
            }, 500);
        });
    });
});

// Add CSS for export notifications
const style = document.createElement('style');
style.textContent = `
    .export-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 10000;
        animation: slideInRight 0.3s ease-out;
    }
    
    .export-notification-content {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.95), rgba(5, 150, 105, 0.95));
        backdrop-filter: blur(10px);
        border: 2px solid rgba(16, 185, 129, 0.5);
        border-radius: 15px;
        padding: 20px 25px;
        box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        display: flex;
        align-items: center;
        gap: 15px;
        min-width: 350px;
        color: white;
    }
    
    .export-icon {
        font-size: 40px;
        animation: bounceIn 0.5s ease-out;
    }
    
    .export-message h3 {
        margin: 0 0 5px 0;
        font-size: 18px;
        font-weight: 700;
    }
    
    .export-message p {
        margin: 0;
        font-size: 14px;
        opacity: 0.9;
    }
    
    .export-close {
        background: rgba(255, 255, 255, 0.2);
        border: none;
        color: white;
        width: 30px;
        height: 30px;
        border-radius: 50%;
        font-size: 24px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        margin-left: auto;
    }
    
    .export-close:hover {
        background: rgba(255, 255, 255, 0.3);
        transform: scale(1.1);
    }
    
    @keyframes slideInRight {
        from {
            transform: translateX(400px);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }
    
    @keyframes slideOutRight {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(400px);
            opacity: 0;
        }
    }
    
    @keyframes bounceIn {
        0% {
            transform: scale(0);
        }
        50% {
            transform: scale(1.2);
        }
        100% {
            transform: scale(1);
        }
    }
    
    @media (max-width: 768px) {
        .export-notification {
            top: 10px;
            right: 10px;
            left: 10px;
        }
        
        .export-notification-content {
            min-width: auto;
            width: 100%;
        }
    }
`;
document.head.appendChild(style);
