/**
 * Player Edit Modal
 * Allows editing player information including nationality, value, and wage
 */

function openPlayerEditModal(playerId) {
    // Fetch player data
    fetch(`../api/get_player.php?id=${playerId}`)
        .then(response => response.json())
        .then(player => {
            showEditModal(player);
        })
        .catch(error => {
            console.error('Error fetching player:', error);
            alert('Failed to load player data');
        });
}

function showEditModal(player) {
    const modal = document.createElement('div');
    modal.className = 'player-edit-modal';
    modal.innerHTML = `
        <div class="modal-overlay" onclick="closePlayerEditModal()"></div>
        <div class="modal-content">
            <div class="modal-header">
                <h2>✏️ Edit Player: ${escapeHtml(player.player_name)}</h2>
                <button class="modal-close" onclick="closePlayerEditModal()">×</button>
            </div>
            <form id="playerEditForm" onsubmit="savePlayerEdits(event, ${player.player_id})">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nationality">Nationality</label>
                        <input type="text" id="nationality" name="nationality" 
                               value="${escapeHtml(player.nationality || '')}" 
                               placeholder="e.g., Brazil, England">
                    </div>
                    
                    <div class="form-group">
                        <label for="value">Market Value ($M)</label>
                        <input type="number" id="value" name="value" step="0.1" min="0"
                               value="${player.value || 0}">
                    </div>
                    
                    <div class="form-group">
                        <label for="wage">Weekly Wage ($K)</label>
                        <input type="number" id="wage" name="wage" step="0.1" min="0"
                               value="${player.wage || 0}">
                    </div>
                    
                    <div class="form-group">
                        <label for="jersey_number">Jersey Number</label>
                        <input type="number" id="jersey_number" name="jersey_number" min="1" max="99"
                               value="${player.jersey_number || ''}">
                    </div>
                </div>
                
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closePlayerEditModal()">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        💾 Save Changes
                    </button>
                </div>
            </form>
        </div>
    `;

    document.body.appendChild(modal);
    setTimeout(() => modal.classList.add('active'), 10);
}

function closePlayerEditModal() {
    const modal = document.querySelector('.player-edit-modal');
    if (modal) {
        modal.classList.remove('active');
        setTimeout(() => modal.remove(), 300);
    }
}

function savePlayerEdits(event, playerId) {
    event.preventDefault();

    const formData = new FormData(event.target);
    formData.append('player_id', playerId);

    fetch('../api/update_player.php', {
        method: 'POST',
        body: formData
    })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closePlayerEditModal();
                showSuccessNotification('Player updated successfully!');
                // Reload page after short delay
                setTimeout(() => location.reload(), 1000);
            } else {
                alert('Error: ' + (data.message || 'Failed to update player'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to save changes');
        });
}

function showSuccessNotification(message) {
    const notification = document.createElement('div');
    notification.className = 'success-notification';
    notification.innerHTML = `
        <div class="success-content">
            <span class="success-icon">✅</span>
            <span>${message}</span>
        </div>
    `;

    document.body.appendChild(notification);
    setTimeout(() => notification.classList.add('show'), 10);

    setTimeout(() => {
        notification.classList.remove('show');
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Add CSS for player edit modal
const modalStyle = document.createElement('style');
modalStyle.textContent = `
    .player-edit-modal {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        z-index: 10000;
        display: flex;
        align-items: center;
        justify-content: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    
    .player-edit-modal.active {
        opacity: 1;
    }
    
    .modal-overlay {
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.8);
        backdrop-filter: blur(5px);
    }
    
    .modal-content {
        position: relative;
        background: linear-gradient(135deg, rgba(30, 30, 40, 0.98), rgba(20, 20, 30, 0.98));
        border: 2px solid rgba(124, 58, 237, 0.5);
        border-radius: 20px;
        padding: 0;
        max-width: 600px;
        width: 90%;
        max-height: 90vh;
        overflow-y: auto;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        animation: modalSlideIn 0.3s ease-out;
    }
    
    .modal-header {
        background: linear-gradient(135deg, rgba(124, 58, 237, 0.3), rgba(16, 185, 129, 0.3));
        padding: 25px 30px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .modal-header h2 {
        margin: 0;
        font-size: 24px;
        font-weight: 700;
        color: white;
    }
    
    .modal-close {
        background: rgba(255, 255, 255, 0.1);
        border: none;
        color: white;
        width: 35px;
        height: 35px;
        border-radius: 50%;
        font-size: 28px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
    }
    
    .modal-close:hover {
        background: rgba(239, 68, 68, 0.3);
        transform: rotate(90deg);
    }
    
    #playerEditForm {
        padding: 30px;
    }
    
    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 30px;
    }
    
    .form-group {
        display: flex;
        flex-direction: column;
    }
    
    .form-group label {
        font-size: 14px;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.8);
        margin-bottom: 8px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .form-group input {
        background: rgba(255, 255, 255, 0.05);
        border: 1px solid rgba(255, 255, 255, 0.1);
        border-radius: 10px;
        padding: 12px 15px;
        color: white;
        font-size: 16px;
        transition: all 0.3s ease;
    }
    
    .form-group input:focus {
        outline: none;
        border-color: #7c3aed;
        background: rgba(124, 58, 237, 0.1);
        box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.2);
    }
    
    .modal-actions {
        display: flex;
        gap: 15px;
        justify-content: flex-end;
    }
    
    .success-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 10001;
        transform: translateX(400px);
        transition: transform 0.3s ease;
    }
    
    .success-notification.show {
        transform: translateX(0);
    }
    
    .success-content {
        background: linear-gradient(135deg, rgba(16, 185, 129, 0.95), rgba(5, 150, 105, 0.95));
        border: 2px solid rgba(16, 185, 129, 0.5);
        border-radius: 12px;
        padding: 15px 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        color: white;
        font-weight: 600;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }
    
    .success-icon {
        font-size: 24px;
    }
    
    @keyframes modalSlideIn {
        from {
            transform: translateY(-50px);
            opacity: 0;
        }
        to {
            transform: translateY(0);
            opacity: 1;
        }
    }
    
    @media (max-width: 768px) {
        .form-grid {
            grid-template-columns: 1fr;
        }
        
        .modal-content {
            width: 95%;
        }
    }
`;
document.head.appendChild(modalStyle);
