// Menu Panel JavaScript - VERSIÓN DINÁMICA CON BASE DE DATOS

class MenuPanel {
    constructor() {
        this.quantities = {};
        this.menuItems = [];
        this.initialized = false;
        this.eventListenersAdded = false;
        this.validateAppState();
        this.init();
    }

    // Verificar que el sistema de estado centralizado esté disponible
    validateAppState() {
        if (typeof window.appState === 'undefined') {
            console.error('❌ Sistema de estado centralizado no disponible en MenuPanel');
            throw new Error('Sistema de estado no inicializado');
        }
        
        console.log('✅ MenuPanel conectado al sistema de estado centralizado');
    }

    init() {
        // Usar productos desde PHP (pasados por menu-panel.php)
        const phpMenuItems = window.phpMenuItems || [];
        
        console.log('🍽️ MenuPanel cargando productos desde base de datos');
        console.log('📊 Total items activos:', phpMenuItems.length);
        
        // Transformar productos PHP al formato esperado
        this.menuItems = phpMenuItems.map(item => ({
            id: item.id,
            name: item.nombre,
            description: item.descripcion || '',
            price: parseFloat(item.precio),
            category: item.categoria
        }));
        
        // Hacer disponible globalmente para summary
        window.menuItems = this.menuItems;
        
        // Sincronizar con estado centralizado
        this.syncWithAppState();
        
        this.setupEventListeners();
        this.setupStateListeners();
        this.addAnimations();
        this.initialized = true;
        
        console.log('✅ MenuPanel inicializado con', this.menuItems.length, 'productos activos');
        console.log('📦 Productos por categoría:', this.getProductCountsByCategory());
    }

    getProductCountsByCategory() {
        const counts = {
            tradicional: 0,
            especial: 0,
            bebidas: 0
        };
        
        this.menuItems.forEach(item => {
            if (counts.hasOwnProperty(item.category)) {
                counts[item.category]++;
            }
        });
        
        return counts;
    }

    syncWithAppState() {
        // Sincronizar cantidades existentes desde appState
        if (window.appState.quantities) {
            this.quantities = { ...window.appState.quantities };
            console.log('🔄 Cantidades sincronizadas desde appState:', this.quantities);
        }
    }

    setupStateListeners() {
        // Escuchar cambios de vista
        window.addEventListener('viewChanged', (e) => {
            if (e.detail.viewId === 'menuView') {
                this.onMenuViewActivated();
            }
        });
    }

    onMenuViewActivated() {
        console.log('📱 Vista de menú activada');
        
        // Sincronizar cantidades desde appState
        if (window.appState.quantities) {
            this.quantities = { ...window.appState.quantities };
            this.updateAllQuantityDisplays();
        }
        
        // Actualizar resumen
        this.updateOrderSummary();
        
        // Animar entrada
        this.animateMenuItems();
    }

    setupEventListeners() {
        if (this.eventListenersAdded) {
            console.log('⚠️ Event listeners ya fueron agregados, saltando...');
            return;
        }

        // Event delegation para botones de cantidad
        document.addEventListener('click', (e) => {
            if (e.target.matches('.qty-btn')) {
                e.preventDefault();
                e.stopPropagation();
                
                const itemId = this.getItemIdFromButton(e.target);
                
                let change = 0;
                if (e.target.classList.contains('plus') || e.target.textContent.trim() === '+') {
                    change = 1;
                } else if (e.target.classList.contains('minus') || e.target.textContent.trim() === '-') {
                    change = -1;
                }
                
                if (change !== 0 && itemId) {
                    this.updateQuantity(itemId, change);
                }
            }

            // Botón continuar
            if (e.target.id === 'continueBtn') {
                e.preventDefault();
                e.stopPropagation();
                this.continueOrder();
            }
        });

        this.eventListenersAdded = true;
        console.log('✅ Event listeners agregados correctamente');
    }

    addAnimations() {
        // Las animaciones se ejecutan desde onMenuViewActivated
    }

    animateMenuItems() {
        // Animar secciones expandibles
        const sections = document.querySelectorAll('.menu-section-expandable');
        sections.forEach((section, index) => {
            section.style.opacity = '0';
            section.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                section.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                section.style.opacity = '1';
                section.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // Animar resumen del pedido
        const orderSummary = document.querySelector('.summary-card');
        if (orderSummary) {
            orderSummary.style.opacity = '0';
            orderSummary.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                orderSummary.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                orderSummary.style.opacity = '1';
                orderSummary.style.transform = 'translateY(0)';
            }, 300);
        }
    }

    getItemIdFromButton(button) {
        const menuItem = button.closest('.menu-item');
        return menuItem ? menuItem.dataset.itemId : null;
    }

    updateQuantity(itemId, change) {
        if (!itemId) {
            console.error('❌ No se proporcionó itemId a updateQuantity');
            return;
        }

        console.log('🔢 MenuPanel.updateQuantity llamado:', itemId, change);

        const currentQty = this.quantities[itemId] || 0;
        const newQty = Math.max(0, currentQty + change);
        
        this.quantities[itemId] = newQty;
        
        // Sincronizar inmediatamente con appState
        window.appState.quantities = { ...this.quantities };
        
        // Actualizar display
        this.updateQuantityDisplay(itemId, newQty);
        
        // Animación del item
        this.animateItemUpdate(itemId, change);

        console.log('✅ Cantidad actualizada exitosamente:', itemId, newQty);
        this.updateOrderSummary();
    }

    updateQuantityDisplay(itemId, newQty) {
        const qtyDisplay = document.getElementById(`qty-${itemId}`);
                          
        if (qtyDisplay) {
            qtyDisplay.textContent = newQty;
            
            // Agregar animación de actualización
            qtyDisplay.classList.add('updated');
            qtyDisplay.style.transform = 'scale(1.2)';
            qtyDisplay.style.background = newQty > 0 ? '#FEF3C7' : '#F3F4F6';
            
            setTimeout(() => {
                qtyDisplay.style.transform = 'scale(1)';
                qtyDisplay.classList.remove('updated');
            }, 200);
        } else {
            console.warn('⚠️ Display de cantidad no encontrado para item:', itemId);
        }
    }

    updateAllQuantityDisplays() {
        // Actualizar todos los displays de cantidad
        Object.keys(this.quantities).forEach(itemId => {
            this.updateQuantityDisplay(itemId, this.quantities[itemId]);
        });
    }

    animateItemUpdate(itemId, change) {
        const menuItem = document.querySelector(`[data-item-id="${itemId}"]`);
        if (menuItem && change > 0) {
            menuItem.style.transform = 'scale(1.02)';
            menuItem.style.boxShadow = '0 8px 20px rgba(245, 158, 11, 0.2)';
            
            setTimeout(() => {
                menuItem.style.transform = 'scale(1)';
                menuItem.style.boxShadow = '';
            }, 300);
        }
    }

    updateOrderSummary() {
        console.log('📊 Actualizando resumen del pedido...');
        
        const orderItems = document.getElementById('orderItems');
        const orderTotal = document.getElementById('orderTotal');
        const emptyCart = document.getElementById('emptyCart');
        const totalAmount = document.getElementById('totalAmount');
        const continueBtn = document.getElementById('continueBtn');
        
        if (!orderItems || !orderTotal || !emptyCart) {
            console.error('❌ Elementos del resumen del pedido no encontrados');
            return;
        }
        
        const items = this.getOrderItems();
        
        if (items.length === 0) {
            orderItems.innerHTML = '';
            orderTotal.style.display = 'none';
            emptyCart.style.display = 'block';
            console.log('🛒 Carrito vacío, mostrando estado vacío');
            return;
        }
        
        emptyCart.style.display = 'none';
        orderTotal.style.display = 'block';
        
        let html = '';
        let total = 0;
        
        items.forEach((item) => {
            const subtotal = item.price * item.quantity;
            total += subtotal;
            html += `
                <div class="order-item">
                    <span class="order-item-name">${item.quantity}x ${item.name}</span>
                    <span class="order-item-price">${this.formatCurrency(subtotal)}</span>
                </div>
            `;
        });
        
        orderItems.innerHTML = html;
        if (totalAmount) {
            totalAmount.textContent = this.formatCurrency(total);
        }
        
        // Actualizar texto del botón basado en el tipo de pedido
        const buttonText = window.appState?.orderType === 'delivery' ? 'Continuar con Entrega' : 'Ver Resumen';
        if (continueBtn) {
            continueBtn.textContent = buttonText;
        }

        console.log('✅ Resumen del pedido actualizado, total:', this.formatCurrency(total));
    }

    getOrderItems() {
        console.log('🔍 getOrderItems llamado');
        console.log('📦 menuItems disponibles:', this.menuItems.length);
        console.log('🔢 Cantidades actuales:', this.quantities);
        
        // Filtrar solo productos que tienen cantidad > 0
        const items = this.menuItems.filter(item => {
            const qty = this.quantities[item.id] || 0;
            console.log(`Producto ${item.id} (${item.name}): cantidad = ${qty}`);
            return qty > 0;
        }).map(item => ({
            ...item,
            quantity: this.quantities[item.id]
        }));
        
        console.log('✅ Items en el pedido:', items);
        return items;
    }

    continueOrder() {
        console.log('🚀 Continuar pedido clickeado');
        
        const items = this.getOrderItems();
        if (items.length === 0) {
            this.showAlert('Por favor selecciona al menos un producto', 'warning');
            return;
        }

        // Sincronizar cantidades en appState
        window.appState.quantities = { ...this.quantities };
        console.log('💾 Cantidades almacenadas en appState:', window.appState.quantities);
        
        // Agregar animación de transición
        const continueBtn = document.getElementById('continueBtn');
        if (continueBtn) {
            continueBtn.style.transform = 'scale(0.95)';
            continueBtn.textContent = 'Procesando...';
            
            setTimeout(() => {
                continueBtn.style.transform = 'scale(1)';
                
                if (window.appState?.orderType === 'delivery') {
                    window.appState.showView('deliveryView');
                } else {
                    window.appState.showView('summaryView');
                }
            }, 300);
        }
    }

    showAlert(message, type = 'info') {
        const alertDiv = document.createElement('div');
        alertDiv.className = `menu-alert alert-${type}`;
        alertDiv.style.cssText = `
            position: fixed;
            top: 2rem;
            right: 2rem;
            z-index: 1000;
            padding: 1rem 1.5rem;
            border-radius: 12px;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            transform: translateX(100%);
            transition: transform 0.3s ease;
            max-width: 300px;
            font-size: 0.9rem;
            font-weight: 500;
        `;
        
        const colors = {
            info: { bg: '#DBEAFE', color: '#1E40AF', border: '#3B82F6' },
            warning: { bg: '#FEF3C7', color: '#92400E', border: '#F59E0B' },
            success: { bg: '#D1FAE5', color: '#065F46', border: '#10B981' },
            error: { bg: '#FEE2E2', color: '#991B1B', border: '#EF4444' }
        };
        
        const style = colors[type] || colors.info;
        alertDiv.style.backgroundColor = style.bg;
        alertDiv.style.color = style.color;
        alertDiv.style.border = `2px solid ${style.border}`;
        
        alertDiv.textContent = message;
        document.body.appendChild(alertDiv);
        
        // Animar entrada
        setTimeout(() => {
            alertDiv.style.transform = 'translateX(0)';
        }, 10);
        
        // Auto remover
        setTimeout(() => {
            alertDiv.style.transform = 'translateX(100%)';
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 300);
        }, 3000);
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
        
        // Resetear todos los displays de cantidad
        document.querySelectorAll('.qty-display, .quantity-display').forEach(el => {
            el.textContent = '0';
            el.style.background = '#F3F4F6';
        });
        
        // Resetear appState
        window.appState.quantities = {};
        
        // Resetear resumen del pedido
        this.updateOrderSummary();
        
        console.log('🔄 MenuPanel reseteado');
    }

    syncQuantities(quantities) {
        this.quantities = { ...quantities };
        
        // Actualizar displays
        this.updateAllQuantityDisplays();
        this.updateOrderSummary();
        
        console.log('🔄 Cantidades sincronizadas:', this.quantities);
    }

    isInitialized() {
        return this.initialized;
    }
}

// Función global para toggle de secciones
function toggleMenuSection(sectionId) {
    const section = document.getElementById(`section-${sectionId}`);
    const arrow = document.getElementById(`arrow-${sectionId}`);
    
    if (!section || !arrow) {
        console.error('❌ Sección o flecha no encontrada:', sectionId);
        return;
    }
    
    if (section.style.display === 'none') {
        // Abrir sección
        section.style.display = 'block';
        arrow.textContent = '▼';
        
        // Animación suave de apertura
        section.style.opacity = '0';
        section.style.transform = 'translateY(-10px)';
        
        setTimeout(() => {
            section.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            section.style.opacity = '1';
            section.style.transform = 'translateY(0)';
        }, 10);
    } else {
        // Cerrar sección
        arrow.textContent = '▶';
        section.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
        section.style.opacity = '0';
        section.style.transform = 'translateY(-10px)';
        
        setTimeout(() => {
            section.style.display = 'none';
        }, 300);
    }
}

// Funciones globales para compatibilidad
function updateQuantity(itemId, change) {
    console.log('🌐 Función global updateQuantity llamada:', itemId, change);
    if (window.menuPanel) {
        window.menuPanel.updateQuantity(itemId, change);
    } else {
        console.error('❌ MenuPanel no inicializado aún');
        setTimeout(() => {
            if (window.menuPanel) {
                window.menuPanel.updateQuantity(itemId, change);
            }
        }, 100);
    }
}

function continueOrder() {
    console.log('🌐 Función global continueOrder llamada');
    if (window.menuPanel) {
        window.menuPanel.continueOrder();
    } else {
        console.error('❌ MenuPanel no inicializado aún');
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Inicializando MenuPanel...');
    
    setTimeout(() => {
        try {
            if (!window.menuPanel) {
                window.menuPanel = new MenuPanel();
            }
            
            setTimeout(() => {
                if (window.menuPanel && window.menuPanel.isInitialized()) {
                    console.log('✅ MenuPanel inicializado exitosamente');
                    console.log('📦 Productos cargados:', window.menuPanel.menuItems.length);
                } else {
                    console.error('❌ MenuPanel falló en inicializar');
                }
            }, 100);
        } catch (error) {
            console.error('❌ Error inicializando MenuPanel:', error);
        }
    }, 250);
});