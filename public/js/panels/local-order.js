// Local Order Panel JavaScript - Sistema de Pedidos en Local con Impresión Automática

class LocalOrderPanel {
    constructor() {
        this.quantities = {};
        this.menuItems = [];
        this.currentCategory = 'all';
        this.init();
    }

    init() {
        // Obtener productos del menú global
        this.menuItems = window.menuItems || [];
        console.log('LocalOrderPanel initialized with', this.menuItems.length, 'items');
        
        // Cargar productos en el grid
        this.loadProducts();
        
        // Setup event listeners
        this.setupEventListeners();
    }

    setupEventListeners() {
        // Event delegation para botones de cantidad
        document.addEventListener('click', (e) => {
            if (e.target.closest('#localProductsGrid')) {
                const btn = e.target.closest('.local-qty-btn');
                if (btn) {
                    const productCard = btn.closest('.local-product-card');
                    const itemId = productCard.dataset.itemId;
                    const change = btn.classList.contains('plus') ? 1 : -1;
                    this.updateQuantity(itemId, change);
                }
            }
        });
    }

    loadProducts() {
        const grid = document.getElementById('localProductsGrid');
        if (!grid) return;

        grid.innerHTML = '';

        const filteredItems = this.menuItems.filter(item => {
            if (this.currentCategory === 'all') return true;
            return item.category === this.currentCategory;
        });

        filteredItems.forEach(item => {
            const productCard = this.createProductCard(item);
            grid.appendChild(productCard);
        });
    }

    createProductCard(item) {
        const card = document.createElement('div');
        card.className = 'local-product-card';
        card.dataset.itemId = item.id;
        card.dataset.category = item.category;

        const categoryEmoji = {
            'tradicional': '🧄',
            'especial': '⭐',
            'bebidas': '🥤',
            'traditional': '🧄',
            'special': '⭐'
        };

        card.innerHTML = `
            <div class="product-info">
                <div class="product-emoji">${categoryEmoji[item.category] || '🍽️'}</div>
                <div class="product-name">${item.name}</div>
                <div class="product-price">${this.formatCurrency(item.price)}</div>
            </div>
            <div class="product-controls">
                <button class="local-qty-btn minus">−</button>
                <span class="local-qty-display">${this.quantities[item.id] || 0}</span>
                <button class="local-qty-btn plus">+</button>
            </div>
        `;

        return card;
    }

    updateQuantity(itemId, change) {
        const currentQty = this.quantities[itemId] || 0;
        const newQty = Math.max(0, currentQty + change);
        
        this.quantities[itemId] = newQty;

        // Actualizar display en la tarjeta
        const card = document.querySelector(`[data-item-id="${itemId}"]`);
        if (card) {
            const qtyDisplay = card.querySelector('.local-qty-display');
            if (qtyDisplay) {
                qtyDisplay.textContent = newQty;
                
                // Animación
                card.style.transform = 'scale(1.05)';
                setTimeout(() => {
                    card.style.transform = 'scale(1)';
                }, 200);
            }
        }

        // Actualizar resumen
        this.updateSummary();
    }

    updateSummary() {
        const itemsList = document.getElementById('localOrderItems');
        const totalElement = document.getElementById('localTotalAmount');

        if (!itemsList || !totalElement) return;

        const selectedItems = this.getSelectedItems();

        if (selectedItems.length === 0) {
            itemsList.innerHTML = '<p class="empty-cart-message">No hay productos seleccionados</p>';
            totalElement.textContent = '$0';
            return;
        }

        let html = '';
        let total = 0;

        selectedItems.forEach(item => {
            const subtotal = item.price * item.quantity;
            total += subtotal;

            html += `
                <div class="local-summary-item">
                    <span class="item-qty">${item.quantity}x</span>
                    <span class="item-name">${item.name}</span>
                    <span class="item-price">${this.formatCurrency(subtotal)}</span>
                    <button class="remove-item" onclick="localOrderPanel.removeItem('${item.id}')">×</button>
                </div>
            `;
        });

        itemsList.innerHTML = html;
        totalElement.textContent = this.formatCurrency(total);
    }

    getSelectedItems() {
        return this.menuItems
            .filter(item => this.quantities[item.id] > 0)
            .map(item => ({
                ...item,
                quantity: this.quantities[item.id]
            }));
    }

    removeItem(itemId) {
        this.quantities[itemId] = 0;
        this.updateQuantity(itemId, 0);
    }

    formatCurrency(amount) {
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            minimumFractionDigits: 0
        }).format(amount);
    }

    reset() {
        this.quantities = {};
        this.loadProducts();
        this.updateSummary();
        document.getElementById('localCustomerName').value = '';
        document.querySelector('input[name="localPaymentMethod"][value="cash"]').checked = true;
    }
}

// Funciones globales
function showCategory(category) {
    if (!window.localOrderPanel) return;

    window.localOrderPanel.currentCategory = category;
    window.localOrderPanel.loadProducts();

    // Actualizar tabs activos
    document.querySelectorAll('.category-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    event.target.classList.add('active');
}

function filterProducts(searchTerm) {
    const cards = document.querySelectorAll('.local-product-card');
    const term = searchTerm.toLowerCase();

    cards.forEach(card => {
        const name = card.querySelector('.product-name').textContent.toLowerCase();
        card.style.display = name.includes(term) ? 'block' : 'none';
    });
}

function clearLocalOrder() {
    if (confirm('¿Estás seguro de limpiar el pedido actual?')) {
        window.localOrderPanel.reset();
    }
}

async function confirmLocalOrder() {
    const customerName = document.getElementById('localCustomerName').value.trim();
    
    if (!customerName) {
        alert('Por favor ingresa el nombre del cliente');
        document.getElementById('localCustomerName').focus();
        return;
    }

    const selectedItems = window.localOrderPanel.getSelectedItems();
    
    if (selectedItems.length === 0) {
        alert('Por favor selecciona al menos un producto');
        return;
    }

    const paymentMethod = document.querySelector('input[name="localPaymentMethod"]:checked').value;

    // Mostrar loading
    const confirmBtn = document.getElementById('confirmLocalBtn');
    confirmBtn.disabled = true;
    confirmBtn.innerHTML = '⏳ Procesando...';

    try {
        // Preparar datos del pedido
        const orderData = {
            customerName: customerName,
            orderType: 'physical',
            items: selectedItems.map(item => ({
                id: item.id,
                name: item.name,
                price: item.price,
                quantity: item.quantity,
                subtotal: item.price * item.quantity
            })),
            paymentMethod: paymentMethod,
            printImmediately: true // Flag para imprimir automáticamente
        };

        console.log('Enviando pedido local:', orderData);

        // Enviar pedido
        const response = await fetch('api/orders_create.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(orderData)
        });

        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.error || 'Error al crear el pedido');
        }

        console.log('Pedido creado exitosamente:', result);

        // Agregar a cola de impresión automáticamente
        await addToPrintQueue(result.data.order_id);

        // Mostrar confirmación
        showLocalOrderSuccess(result.data);

        // Limpiar formulario
        window.localOrderPanel.reset();

    } catch (error) {
        console.error('Error confirmando pedido local:', error);
        alert('Error: ' + error.message);
    } finally {
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = '✅ Confirmar y Imprimir';
    }
}

async function addToPrintQueue(orderId) {
    try {
        const response = await fetch('api/print_queue.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'add_to_queue',
                order_id: orderId,
                print_type: 'order_ticket',
                csrf_token: window.CSRF_TOKEN
            })
        });

        const result = await response.json();
        
        if (result.success) {
            console.log('✅ Pedido agregado a cola de impresión');
        } else {
            console.warn('⚠️ No se pudo agregar a cola de impresión:', result.error);
        }
    } catch (error) {
        console.error('Error agregando a cola de impresión:', error);
    }
}

function showLocalOrderSuccess(orderData) {
    const modal = document.createElement('div');
    modal.className = 'success-modal';
    modal.innerHTML = `
        <div class="success-modal-content">
            <div class="success-icon">✅</div>
            <h2>¡Pedido Confirmado!</h2>
            <div class="order-details">
                <p><strong>Código:</strong> ${orderData.order_code}</p>
                <p><strong>Turno:</strong> ${orderData.turn_display}</p>
                <p><strong>Total:</strong> ${window.localOrderPanel.formatCurrency(orderData.total)}</p>
            </div>
            <p class="print-status">🖨️ Ticket agregado a la cola de impresión</p>
            <button class="btn btn-primary" onclick="this.closest('.success-modal').remove()">
                Aceptar
            </button>
        </div>
    `;

    document.body.appendChild(modal);

    setTimeout(() => {
        modal.classList.add('show');
    }, 100);

    // Auto-cerrar después de 5 segundos
    setTimeout(() => {
        if (modal.parentNode) {
            modal.remove();
        }
    }, 5000);
}

// Inicializar
document.addEventListener('DOMContentLoaded', function() {
    window.localOrderPanel = new LocalOrderPanel();
    console.log('✅ LocalOrderPanel initialized');
});