/**
 * Qresto Kitchen Display System JavaScript (Dev3)
 */

// API Helper
function makeRequest(url, method = 'GET', data = null) {
    return fetch(url, {
        method: method,
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: data ? JSON.stringify(data) : null
    })
    .then(response => response.json())
    .catch(error => {
        console.error('Request failed:', error);
        return { success: false, message: 'Request failed' };
    });
}

// Update Ticket Status
function updateTicketStatus(ticketId, status) {
    const button = event.target;
    button.disabled = true;
    button.textContent = 'Updating...';
    
    makeRequest('/Qresto/api/update_ticket_status.php', 'POST', {
        ticket_id: ticketId,
        status: status
    })
    .then(response => {
        if (response.success) {
            location.reload();
        } else {
            alert(response.message || 'Failed to update ticket status');
            button.disabled = false;
            button.textContent = status === 'preparing' ? '🔥 Start Cooking' : '✅ Mark Ready';
        }
    });
}

// Update Ticket Priority
function updateTicketPriority(ticketId, priority) {
    const button = event.target;
    button.disabled = true;
    button.textContent = '...';
    
    makeRequest('/Qresto/api/update_ticket_priority.php', 'POST', {
        ticket_id: ticketId,
        priority: priority
    })
    .then(response => {
        if (response.success) {
            location.reload();
        } else {
            alert(response.message || 'Failed to update ticket priority');
            button.disabled = false;
            button.textContent = '🚨 Rush';
        }
    });
}

// Auto-refresh timer
let refreshTimer = 30;

function updateRefreshTimer() {
    const timerElement = document.getElementById('refreshTimer');
    if (timerElement) {
        timerElement.textContent = refreshTimer;
        refreshTimer--;
        
        if (refreshTimer < 0) {
            location.reload();
        }
    }
}

// Play notification sound for urgent orders (placeholder)
function checkForUrgentOrders() {
    const urgentTickets = document.querySelectorAll('.ticket-card.priority-urgent');
    if (urgentTickets.length > 0) {
        console.log('🚨 Urgent orders detected:', urgentTickets.length);
        // Could play notification sound here
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Start auto-refresh timer
    setInterval(updateRefreshTimer, 1000);
    
    // Check for urgent orders
    checkForUrgentOrders();
    
    // Add keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Press 'R' to refresh
        if (e.key === 'r' || e.key === 'R') {
            location.reload();
        }
    });
});

// Export for global use
window.kitchenSystem = {
    updateTicketStatus,
    updateTicketPriority,
    makeRequest
};