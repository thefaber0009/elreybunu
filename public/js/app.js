// app.js - VERSIÓN FINAL SIMPLIFICADA

document.addEventListener('DOMContentLoaded', function() {
    if (!window.appState) {
        console.error('AppState no encontrado!');
        return;
    }
    
    window.app = window.appState; // Compatibilidad
    console.log('App inicializada correctamente');
});

// FUNCIONES GLOBALES PARA PANELES
function updateQuantity(itemId, change) {
    if (window.menuPanel) window.menuPanel.updateQuantity(itemId, change);
    else setTimeout(() => window.menuPanel?.updateQuantity(itemId, change), 100);
}

function continueOrder() {
    if (window.menuPanel) window.menuPanel.continueOrder();
}

function selectOrderType(type) {
    if (window.orderTypePanel) {
        window.orderTypePanel.selectOrderType(type);
    } else {
        window.appState.orderType = type;
        const text = type === 'physical' ? 'Pedido en local' : 'Pedido a domicilio';
        const elem = document.getElementById('orderTypeText');
        if (elem) elem.textContent = text;
        window.appState.showView('customerInfoView');
    }
}

function handleCustomerForm(e) {
    if (window.customerInfoPanel) window.customerInfoPanel.handleSubmit(e);
}

function handleDeliveryForm(e) {
    if (window.deliveryPanel) window.deliveryPanel.handleSubmit(e);
}

function handlePaymentMethodChange(e) {
    if (window.deliveryPanel) window.deliveryPanel.handlePaymentMethodChange(e);
}

function confirmOrder() {
    if (window.summaryPanel) window.summaryPanel.confirmOrder();
}

function downloadTicket() {
    if (window.summaryPanel) window.summaryPanel.downloadTicket();
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('es-CO', {
        style: 'currency', currency: 'COP', minimumFractionDigits: 0
    }).format(amount);
}

function showGlobalAlert(message, type = 'info') {
    document.querySelectorAll('.global-alert').forEach(alert => alert.remove());
    
    const alertDiv = document.createElement('div');
    alertDiv.className = `global-alert alert-${type}`;
    alertDiv.style.cssText = `
        position: fixed; top: 1rem; left: 50%; transform: translateX(-50%);
        z-index: 9999; padding: 1rem 2rem; border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15); font-weight: 500;
        max-width: 90vw; text-align: center; transition: all 0.3s ease;
    `;
    
    const colors = {
        info: { bg: '#dbeafe', color: '#1e40af', border: '#3b82f6' },
        error: { bg: '#fee2e2', color: '#991b1b', border: '#ef4444' },
        success: { bg: '#d1fae5', color: '#065f46', border: '#10b981' },
        warning: { bg: '#fef3c7', color: '#92400e', border: '#f59e0b' }
    };
    
    const style = colors[type] || colors.info;
    alertDiv.style.backgroundColor = style.bg;
    alertDiv.style.color = style.color;
    alertDiv.style.border = `2px solid ${style.border}`;
    alertDiv.textContent = message;
    
    document.body.appendChild(alertDiv);
    setTimeout(() => {
        alertDiv.style.opacity = '0';
        setTimeout(() => alertDiv.remove(), 300);
    }, type === 'error' ? 6000 : 4000);
}