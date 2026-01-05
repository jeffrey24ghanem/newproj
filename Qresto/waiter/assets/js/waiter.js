/**
 * Qresto Waiter System JavaScript (Dev3)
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
        showAlert('Request failed. Please try again.', 'danger');
        return { success: false, message: 'Request failed' };
    });
}

// Alert Helper
function showAlert(message, type = 'success') {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type}`;
    alertDiv.textContent = message;
    
    const container = document.querySelector('.container');
    if (container) {
        container.insertBefore(alertDiv, container.firstChild.nextSibling);
        
        setTimeout(() => {
            alertDiv.remove();
        }, 5000);
    }
}

// Update Order Status
function updateOrderStatus(orderId, status) {
    makeRequest('/Qresto/api/update_order_status.php', 'POST', {
        order_id: orderId,
        status: status
    })
    .then(response => {
        if (response.success) {
            showAlert('Order status updated successfully');
            setTimeout(() => location.reload(), 1000);
        } else {
            showAlert(response.message || 'Failed to update order status', 'danger');
        }
    });
}

// Update Item Status
function updateItemStatus(orderItemId, status) {
    makeRequest('/Qresto/api/update_item_status.php', 'POST', {
        order_item_id: orderItemId,
        status: status
    })
    .then(response => {
        if (response.success) {
            showAlert('Item status updated successfully');
            setTimeout(() => location.reload(), 1000);
        } else {
            showAlert(response.message || 'Failed to update item status', 'danger');
        }
    });
}

// Cancel Item
function cancelItem(orderItemId) {
    if (confirm('Are you sure you want to cancel this item?')) {
        updateItemStatus(orderItemId, 'cancelled');
    }
}

// Mark Order as Served
function markOrderServed(orderId) {
    if (confirm('Mark this order as served?')) {
        updateOrderStatus(orderId, 'served');
    }
}

// Form Validation
function validateOrderForm() {
    const form = document.getElementById('orderForm');
    if (!form) return true;
    
    const checkedItems = form.querySelectorAll('input[name="items[]"]:checked');
    if (checkedItems.length === 0) {
        showAlert('Please select at least one item', 'danger');
        return false;
    }
    
    return true;
}

// Initialize
document.addEventListener('DOMContentLoaded', function() {
    // Add form validation
    const orderForm = document.getElementById('orderForm');
    if (orderForm) {
        orderForm.addEventListener('submit', function(e) {
            if (!validateOrderForm()) {
                e.preventDefault();
            }
        });
    }
    
    // Auto-dismiss alerts after 5 seconds
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        }, 5000);
    });
});

// Export for global use
window.waiterSystem = {
    updateOrderStatus,
    updateItemStatus,
    cancelItem,
    markOrderServed,
    showAlert,
    makeRequest
};