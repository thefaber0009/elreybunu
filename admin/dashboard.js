// Dashboard JavaScript - El Rey de los Buñuelos
// Version: 3.1 - Sistema de cola de impresión remota + Ocultar pedidos

class DashboardManager {
    constructor() {
        this.notificationsEnabled = localStorage.getItem('notificationsEnabled') !== 'false';
        this.audioContext = null;
        this.turnCounters = {
            tradicional: parseInt(localStorage.getItem("turnCounter_tradicional") || "4"),
            especiales: parseInt(localStorage.getItem("turnCounter_especiales") || "4")
        };
        this.autoRefreshInterval = null;
        this.csrfToken = this.getCSRFToken();
        
        // Sistema de pedidos ocultos
        this.hiddenOrders = new Set(JSON.parse(localStorage.getItem('hiddenOrders') || '[]'));
        
        // Sistema de cola de impresión
        this.printQueueStatus = {
            pending: 0,
            lastUpdate: null
        };
        
        this.init();
    }

    // Inicialización
    init() {
        this.initAudio();
        this.setupEventListeners();
        this.updateNotificationButton();
        this.updateQueueCounters();
        this.startAutoRefresh();
        this.startPrintQueueMonitoring();
        this.applyHiddenOrders();
        
        // Permitir audio en primera interacción
        document.addEventListener('click', () => {
            if (this.audioContext && this.audioContext.state === 'suspended') {
                this.audioContext.resume();
            }
        }, { once: true });
        
         /*
        // Mostrar notificación de bienvenida
        setTimeout(() => {
            this.showNotification('Dashboard cargado correctamente', 'success');
        }, 1000);
        */
    }

    // Obtener CSRF Token
    getCSRFToken() {
        const tokenElement = document.querySelector('meta[name="csrf-token"]');
        if (tokenElement) {
            return tokenElement.getAttribute('content');
        }
        return document.querySelector('[data-csrf]')?.dataset.csrf || '';
    }

    // Setup Event Listeners
    setupEventListeners() {
        const notificationToggleBtn = document.getElementById('notificationToggle');
        if (notificationToggleBtn) {
            notificationToggleBtn.addEventListener('click', () => this.toggleNotifications());
        }

        const filtersForm = document.getElementById('filtersForm');
        if (filtersForm) {
            filtersForm.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
                    e.preventDefault();
                }
            });
        }
    }

    // Sistema de Audio
    initAudio() {
        try {
            this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
        } catch (e) {
            console.warn('Audio no soportado en este navegador');
        }
    }

    playNotificationSound() {
        if (!this.notificationsEnabled || !this.audioContext) return;

        try {
            const oscillator = this.audioContext.createOscillator();
            const gainNode = this.audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(this.audioContext.destination);
            
            oscillator.frequency.setValueAtTime(800, this.audioContext.currentTime);
            oscillator.frequency.setValueAtTime(600, this.audioContext.currentTime + 0.1);
            oscillator.frequency.setValueAtTime(800, this.audioContext.currentTime + 0.2);
            
            gainNode.gain.setValueAtTime(0.3, this.audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, this.audioContext.currentTime + 0.3);
            
            oscillator.start(this.audioContext.currentTime);
            oscillator.stop(this.audioContext.currentTime + 0.3);
        } catch (e) {
            console.warn('Error reproduciendo sonido:', e);
        }
    }

    playTestSound() {
        if (!this.audioContext) this.initAudio();
        this.playNotificationSound();
        this.showNotification('Sonido de prueba reproducido', 'success');
    }

    // Sistema de Notificaciones
    toggleNotifications() {
        this.notificationsEnabled = !this.notificationsEnabled;
        localStorage.setItem('notificationsEnabled', this.notificationsEnabled);
        this.updateNotificationButton();
        
        const status = this.notificationsEnabled ? 'activadas' : 'desactivadas';
        this.showNotification(`Notificaciones ${status}`, 'success');
    }

    updateNotificationButton() {
        const btn = document.getElementById('notificationToggle');
        if (btn) {
            btn.textContent = this.notificationsEnabled ? '🔔 Notificaciones: ON' : '🔕 Notificaciones: OFF';
            btn.classList.toggle('active', this.notificationsEnabled);
        }
    }

    showNotification(message, type = 'success', duration = 4000) {
        const notification = document.createElement('div');
        notification.className = `notification ${type}`;
        
        const icons = {
            success: '✅',
            error: '❌',
            warning: '⚠️',
            info: 'ℹ️'
        };
        
        notification.innerHTML = `
            <div class="notification-content">
                <span class="notification-icon">${icons[type] || icons.info}</span>
                <span>${message}</span>
                <button class="close-notification" onclick="this.parentElement.parentElement.remove()">×</button>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        setTimeout(() => notification.classList.add('show'), 100);
        
        setTimeout(() => {
            notification.classList.remove('show');
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.remove();
                }
            }, 300);
        }, duration);
        
        if (this.notificationsEnabled && (type === 'success' || type === 'info')) {
            this.playNotificationSound();
        }
    }

    // SISTEMA DE OCULTAR PEDIDOS
    hideOrderFromView(orderId) {
        if (!orderId) {
            this.showNotification('ID de pedido inválido', 'error');
            return;
        }

        // Agregar a la lista de ocultos
        this.hiddenOrders.add(orderId);
        localStorage.setItem('hiddenOrders', JSON.stringify([...this.hiddenOrders]));

        // Ocultar el elemento visualmente con animación
        const orderCard = document.querySelector(`.order-card[data-order-id="${orderId}"]`);
        if (orderCard) {
            orderCard.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
            orderCard.style.opacity = '0';
            orderCard.style.transform = 'scale(0.9)';
            
            setTimeout(() => {
                orderCard.style.display = 'none';
                this.showNotification('Pedido ocultado de la vista', 'success');
                
                // Verificar si quedan pedidos visibles
                const visibleOrders = document.querySelectorAll('.order-card:not([style*="display: none"])');
                if (visibleOrders.length === 0) {
                    this.showEmptyState();
                }
                
                // Actualizar badge
                this.updateHiddenOrdersBadge();
            }, 300);
        }
    }

    showHiddenOrders() {
        this.hiddenOrders.clear();
        localStorage.removeItem('hiddenOrders');
        this.showNotification('Mostrando todos los pedidos', 'success');
        this.updateHiddenOrdersBadge();
        this.refreshData();
    }

    showEmptyState() {
        const ordersGrid = document.getElementById('ordersGrid');
        if (ordersGrid && ordersGrid.querySelectorAll('.order-card:not([style*="display: none"])').length === 0) {
            const emptyState = document.createElement('div');
            emptyState.className = 'empty-state';
            emptyState.innerHTML = `
                <div class="icon">📋</div>
                <h3>Todos los pedidos están ocultos</h3>
                <p>Los pedidos ocultos no se muestran pero siguen en la base de datos</p>
                <button class="btn btn-primary" onclick="dashboard.showHiddenOrders()">
                    👁️ Mostrar todos los pedidos
                </button>
            `;
            ordersGrid.appendChild(emptyState);
        }
    }

    applyHiddenOrders() {
        this.hiddenOrders.forEach(orderId => {
            const orderCard = document.querySelector(`.order-card[data-order-id="${orderId}"]`);
            if (orderCard) {
                orderCard.style.display = 'none';
            }
        });
        
        // Verificar si todos están ocultos
        const visibleOrders = document.querySelectorAll('.order-card:not([style*="display: none"])');
        if (visibleOrders.length === 0 && this.hiddenOrders.size > 0) {
            this.showEmptyState();
        }
        
        this.updateHiddenOrdersBadge();
    }

    updateHiddenOrdersBadge() {
        const badge = document.getElementById('hiddenOrdersBadge');
        const count = document.getElementById('hiddenCount');
        
        if (badge && count) {
            if (this.hiddenOrders.size > 0) {
                count.textContent = this.hiddenOrders.size;
                badge.style.display = 'block';
            } else {
                badge.style.display = 'none';
            }
        }
    }

    // SISTEMA DE COLA DE IMPRESIÓN
   startPrintQueueMonitoring() {
    // Cargar cola inicial
    this.refreshPrintQueue();
    
    // Actualizar cada 10 segundos
    setInterval(() => {
        this.checkPrintQueueStatus();
        
        // Si estamos en la sección de impresora, actualizar la vista detallada
        const printerSection = document.getElementById('printer-section');
        if (printerSection && printerSection.classList.contains('active')) {
            this.refreshPrintQueue();
        }
    }, 10000);
   }

    async checkPrintQueueStatus() {
        try {
            const response = await fetch('../api/print_queue.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'get_queue_status',
                    csrf_token: this.csrfToken
                })
            });
            
            const data = await this.handleApiResponse(response, 'consulta de cola');
            
            this.printQueueStatus.pending = data.data.pending.total_pending || 0;
            this.printQueueStatus.lastUpdate = new Date();
            
            this.updatePrintQueueUI();
            
        } catch (error) {
            console.warn('Error verificando cola de impresión:', error);
        }
    }

    updatePrintQueueUI() {
        const statusEl = document.getElementById('printerStatus');
        if (statusEl) {
            if (this.printQueueStatus.pending > 0) {
                statusEl.textContent = `Cola: ${this.printQueueStatus.pending} trabajos pendientes`;
                statusEl.classList.remove('ready', 'error');
                statusEl.classList.add('busy');
            } else {
                statusEl.textContent = 'Estado: Cola vacía - Listo para usar';
                statusEl.classList.remove('busy', 'error');
                statusEl.classList.add('ready');
            }
        }

        const printerTab = document.querySelector('.nav-tab[onclick*="printer"]');
        if (printerTab) {
            let badge = printerTab.querySelector('.print-queue-badge');
            
            if (this.printQueueStatus.pending > 0) {
                if (!badge) {
                    badge = document.createElement('span');
                    badge.className = 'print-queue-badge';
                    printerTab.appendChild(badge);
                }
                badge.textContent = this.printQueueStatus.pending;
                badge.style.display = 'inline-block';
            } else if (badge) {
                badge.style.display = 'none';
            }
        }
    }

    // Navegación entre secciones
    showSection(sectionName) {
        const sections = document.querySelectorAll('.content-section');
        sections.forEach(section => section.classList.remove('active'));

        const tabs = document.querySelectorAll('.nav-tab');
        tabs.forEach(tab => tab.classList.remove('active'));

        const targetSection = document.getElementById(sectionName + '-section');
        if (targetSection) {
            targetSection.classList.add('active');
        }
        
        const clickedTab = Array.from(tabs).find(tab => {
            const text = tab.textContent.toLowerCase();
            return text.includes(sectionName.toLowerCase()) ||
                   (sectionName === 'orders' && text.includes('pedidos')) ||
                   (sectionName === 'printer' && text.includes('impresora')) ||
                   (sectionName === 'queues' && text.includes('turnos'));
        });
        
        if (clickedTab) {
            clickedTab.classList.add('active');
        }
    }

    // Loading indicator
    showLoading() {
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) {
            overlay.style.display = 'flex';
        }
    }

    hideLoading() {
        const overlay = document.getElementById('loadingOverlay');
        if (overlay) {
            overlay.style.display = 'none';
        }
    }

    // Manejo de errores HTTP mejorado
    async handleApiResponse(response, operation = 'operación') {
        if (!response.ok) {
            let errorMessage = `Error ${response.status}: ${response.statusText}`;
            
            try {
                const errorData = await response.json();
                errorMessage = errorData.error || errorData.message || errorMessage;
            } catch (e) {
                // Si no se puede parsear el JSON, usar el mensaje por defecto
            }
            
            throw new Error(errorMessage);
        }
        
        const data = await response.json();
        
        if (!data.success) {
            throw new Error(data.error || `Error en ${operation}`);
        }
        
        return data;
    }

    // Gestión de pedidos
    async updateOrderStatus(orderId, newStatus) {
        if (!orderId || !newStatus) {
            this.showNotification('Datos inválidos para actualizar pedido', 'error');
            return;
        }

        try {
            this.showLoading();
            
            const response = await fetch('../api/order_update_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: parseInt(orderId),
                    status: newStatus,
                    csrf_token: this.csrfToken
                })
            });
            
            await this.handleApiResponse(response, 'actualización de estado');
            
            const statusLabels = {
                pending: 'Pendiente',
                preparing: 'En Preparación',
                ready: 'Listo',
                delivered: 'Entregado'
            };
            
            this.showNotification(`Pedido actualizado a ${statusLabels[newStatus] || newStatus}`, 'success');
            
            await this.refreshData();
            
        } catch (error) {
            console.error('Error actualizando estado del pedido:', error);
            this.showNotification(`Error: ${error.message}`, 'error');
        } finally {
            this.hideLoading();
        }
    }

    async updatePaymentStatus(orderId, paymentStatus) {
        if (!orderId || !paymentStatus) {
            this.showNotification('Datos inválidos para actualizar pago', 'error');
            return;
        }

        try {
            this.showLoading();
            
            const response = await fetch('../api/update_payment_status.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: parseInt(orderId),
                    payment_status: paymentStatus,
                    csrf_token: this.csrfToken
                })
            });
            
            await this.handleApiResponse(response, 'actualización de pago');
            
            const statusLabels = {
                paid: 'Pagado',
                failed: 'Fallido',
                pending: 'Pendiente'
            };
            
            this.showNotification(`Estado de pago actualizado: ${statusLabels[paymentStatus] || paymentStatus}`, 'success');
            
            await this.refreshData();
            
        } catch (error) {
            console.error('Error actualizando estado de pago:', error);
            this.showNotification(`Error: ${error.message}`, 'error');
        } finally {
            this.hideLoading();
        }
    }

    // Ver comprobante de pedido
    async viewReceipt(orderId) {
        if (!orderId) {
            this.showNotification('ID de pedido inválido', 'error');
            return;
        }

        try {
            this.showLoading();
            
            const response = await fetch('../api/get_order_receipt.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: parseInt(orderId),
                    csrf_token: this.csrfToken
                })
            });
            
            if (!response.ok) {
                const errorText = await response.text();
                console.error('API Response Error:', response.status, errorText);
                throw new Error(`Error ${response.status}: ${response.statusText}`);
            }
            
            const responseText = await response.text();
            console.log('Raw API Response:', responseText);
            
            let data;
            try {
                data = JSON.parse(responseText);
            } catch (parseError) {
                console.error('JSON Parse Error:', parseError);
                console.error('Response was:', responseText.substring(0, 500));
                throw new Error('La API devolvió una respuesta inválida. Revise los logs del servidor.');
            }
            
            if (!data.success) {
                throw new Error(data.error || 'Error obteniendo comprobante');
            }
            
            this.showReceiptModal(data.order);
            
        } catch (error) {
            console.error('Error obteniendo comprobante:', error);
            this.showNotification(`Error: ${error.message}`, 'error');
        } finally {
            this.hideLoading();
        }
    }

    // Mostrar modal del comprobante
    showReceiptModal(order) {
        const modal = document.createElement('div');
        modal.className = 'receipt-modal';
        
        if (order.receipt_exists && order.receipt_url) {
            modal.innerHTML = `
                <div class="receipt-modal-content receipt-image-modal">
                    <div class="receipt-header">
                        <h2>🧾 Comprobante de Transferencia</h2>
                        <button class="close-receipt" onclick="this.closest('.receipt-modal').remove()">×</button>
                    </div>
                    <div class="receipt-body">
                        <div class="receipt-info">
                            <p><strong>Pedido:</strong> #${order.order_code}</p>
                            <p><strong>Cliente:</strong> ${order.customer_name}</p>
                            <p><strong>Total:</strong> ${parseFloat(order.total).toLocaleString('es-CO')} COP</p>
                        </div>
                        <div class="receipt-image-container">
                            <img src="${order.receipt_url}" alt="Comprobante de transferencia" class="receipt-image" onclick="this.classList.toggle('zoomed')">
                            <p class="image-hint">Haz clic en la imagen para ampliar</p>
                        </div>
                    </div>
                    <div class="receipt-footer">
                        <button class="btn btn-primary" onclick="window.open('${order.receipt_url}', '_blank')">🔍 Ver en tamaño completo</button>
                        <button class="btn btn-secondary" onclick="this.closest('.receipt-modal').remove()">Cerrar</button>
                    </div>
                </div>
            `;
        } else {
            modal.innerHTML = `
                <div class="receipt-modal-content">
                    <div class="receipt-header">
                        <h2>📄 Información del Pedido</h2>
                        <button class="close-receipt" onclick="this.closest('.receipt-modal').remove()">×</button>
                    </div>
                    <div class="receipt-body">
                        <div class="no-receipt-message">
                            <div class="icon">📋</div>
                            <h3>No hay comprobante de transferencia</h3>
                            <p>Este pedido no tiene un comprobante de transferencia adjunto.</p>
                        </div>
                        <div class="receipt-info">
                            <h3>El Rey de los Buñuelos</h3>
                            <p><strong>Pedido:</strong> #${order.order_code}</p>
                            <p><strong>Cliente:</strong> ${order.customer_name}</p>
                            <p><strong>Fecha:</strong> ${new Date(order.created_at).toLocaleString('es-CO')}</p>
                            <p><strong>Tipo:</strong> ${order.order_type === 'physical' ? 'En Local' : 'Domicilio'}</p>
                            ${order.address ? `<p><strong>Dirección:</strong> ${order.address}</p>` : ''}
                            <p><strong>Cola:</strong> ${order.queue_type}</p>
                        </div>
                        <div class="receipt-items">
                            <h4>Productos:</h4>
                            ${order.items.map(item => `
                                <div class="receipt-item">
                                    <span>${item.quantity}x ${item.name}</span>
                                    <span>${parseFloat(item.subtotal).toLocaleString('es-CO')}</span>
                                </div>
                            `).join('')}
                        </div>
                        <div class="receipt-total">
                            <strong>Total: ${parseFloat(order.total).toLocaleString('es-CO')} COP</strong>
                        </div>
                        <div class="receipt-status">
                            <p><strong>Estado:</strong> <span class="status-badge ${order.status}">${order.status.toUpperCase()}</span></p>
                            <p><strong>Pago:</strong> <span class="payment-badge payment-${order.payment_status || 'pending'}">${(order.payment_status || 'pending').toUpperCase()}</span></p>
                        </div>
                    </div>
                    <div class="receipt-footer">
                        <button class="btn btn-primary" onclick="printReceipt('${order.order_code}')">🖨️ Imprimir</button>
                        <button class="btn btn-secondary" onclick="this.closest('.receipt-modal').remove()">Cerrar</button>
                    </div>
                </div>
            `;
        }
        
        document.body.appendChild(modal);
        setTimeout(() => modal.classList.add('show'), 100);
    }

    // Eliminar pedido
    async deleteOrder(orderId) {
        if (!orderId) {
            this.showNotification('ID de pedido inválido', 'error');
            return;
        }

        if (!confirm('¿Estás seguro de que deseas eliminar este pedido? Esta acción no se puede deshacer.')) {
            return;
        }

        try {
            this.showLoading();
            
            const response = await fetch('../api/delete_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: parseInt(orderId),
                    csrf_token: this.csrfToken
                })
            });
            
            await this.handleApiResponse(response, 'eliminación de pedido');
            
            this.showNotification('Pedido eliminado correctamente', 'success');
            
            await this.refreshData();
            
        } catch (error) {
            console.error('Error eliminando pedido:', error);
            this.showNotification(`Error: ${error.message}`, 'error');
        } finally {
            this.hideLoading();
        }
    }

    // SISTEMA DE IMPRESIÓN CON COLA REMOTA
    async printTicket(orderId) {
        if (!orderId) {
            this.showNotification('ID de pedido inválido', 'error');
            return;
        }

        try {
            this.showLoading();
            
            const response = await fetch('../api/print_queue.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'add_to_queue',
                    order_id: parseInt(orderId),
                    print_type: 'order_ticket',
                    csrf_token: this.csrfToken
                })
            });
            
            await this.handleApiResponse(response, 'cola de impresión');
            
            this.showNotification('Ticket agregado a la cola de impresión', 'success');
            
            this.printQueueStatus.pending++;
            this.updatePrintQueueUI();
            
        } catch (error) {
            console.error('Error agregando a cola de impresión:', error);
            this.showNotification(`Error: ${error.message}`, 'error');
        } finally {
            this.hideLoading();
        }
    }

    async testPrinter() {
        try {
            this.showLoading();
            
            const response = await fetch('../api/print_queue.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'add_to_queue',
                    print_type: 'test_print',
                    csrf_token: this.csrfToken
                })
            });
            
            await this.handleApiResponse(response, 'prueba de impresora');
            
            this.showNotification('Prueba de impresora agregada a la cola', 'success');
            
            this.printQueueStatus.pending++;
            this.updatePrintQueueUI();
            
        } catch (error) {
            console.error('Error agregando prueba a cola:', error);
            this.showNotification(`Error: ${error.message}`, 'error');
        } finally {
            this.hideLoading();
        }
    }

    async printDailyReport() {
        try {
            this.showLoading();
            
            const response = await fetch('../api/print_queue.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'add_to_queue',
                    print_type: 'daily_report',
                    csrf_token: this.csrfToken
                })
            });
            
            await this.handleApiResponse(response, 'reporte diario');
            
            this.showNotification('Reporte diario agregado a la cola', 'success');
            
            this.printQueueStatus.pending++;
            this.updatePrintQueueUI();
            
        } catch (error) {
            console.error('Error agregando reporte a cola:', error);
            this.showNotification(`Error: ${error.message}`, 'error');
        } finally {
            this.hideLoading();
        }
    }

    // Gestión de filtros
    clearFilters() {
        const form = document.getElementById('filtersForm');
        if (form) {
            const selects = form.querySelectorAll('select');
            selects.forEach(select => {
                select.value = '';
            });
            
            form.submit();
        }
    }

    // Refrescar datos SIN recargar la página
  async refreshData() {
    try {
        // En lugar de recargar la página, solo actualizar la sección activa
        const activeSection = document.querySelector('.content-section.active');
        
        if (activeSection && activeSection.id === 'orders-section') {
            // Solo recargar si estamos en la sección de pedidos
            const params = new URLSearchParams(window.location.search);
            const currentUrl = `${window.location.pathname}${params.toString() ? '?' + params.toString() : ''}`;
            window.location.href = currentUrl;
        } else {
            // Si estamos en otra sección, solo actualizar estadísticas sin recargar
            await this.refreshStats();
            
            // Si estamos en la sección de impresora, actualizar la cola
            if (activeSection && activeSection.id === 'printer-section') {
                await this.refreshPrintQueue();
            }
        }
        
    } catch (error) {
        console.error('Error refrescando datos:', error);
        this.showNotification('Error al actualizar datos', 'error');
    }

    
}

// Nuevo método para actualizar solo las estadísticas
async refreshStats() {
    try {
        const response = await fetch('../api/get_stats.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                csrf_token: this.csrfToken
            })
        });
        
        const data = await this.handleApiResponse(response, 'actualización de estadísticas');
        
        // Actualizar los números en las tarjetas de estadísticas
        if (data.stats) {
            const statsMapping = {
                'total_orders': data.stats.total_orders,
                'ready_orders': data.stats.ready_orders,
                'preparing_orders': data.stats.preparing_orders,
                'today_revenue': data.stats.today_revenue
            };
            
            Object.keys(statsMapping).forEach(key => {
                const elements = document.querySelectorAll(`.stat-card .stat-number`);
                // Actualizar cada stat-card en orden
            });
        }
        
    } catch (error) {
        console.error('Error actualizando estadísticas:', error);
        // No mostrar notificación para no molestar al usuario
    }
}

// Auto-refresh inteligente MEJORADO
startAutoRefresh() {
    if (this.autoRefreshInterval) {
        clearInterval(this.autoRefreshInterval);
    }
    
    this.autoRefreshInterval = setInterval(() => {
        const loadingOverlay = document.getElementById('loadingOverlay');
        const isLoading = loadingOverlay && loadingOverlay.style.display !== 'none';
        const hasModal = document.querySelector('.receipt-modal');
        const hasEditModal = document.querySelector('.edit-modal'); // AGREGAR ESTA LÍNEA
        
        // NO refrescar si hay modal abierto o está cargando
        if (isLoading || hasModal || hasEditModal) { // AGREGAR hasEditModal
            return;
        }
        
        const activeSection = document.querySelector('.content-section.active');
        
        if (activeSection && activeSection.id === 'orders-section') {
            this.refreshData();
        } else if (activeSection && activeSection.id === 'printer-section') {
            this.refreshPrintQueue();
        } else {
            this.checkPrintQueueStatus();
        }
    }, 30000);
}

    // Gestión de turnos
    updateQueueCounters() {
        const tradicionalElement = document.getElementById("tradicionalCounter");
        const especialesElement = document.getElementById("especialesCounter");
        
        if (tradicionalElement) {
            tradicionalElement.textContent = this.turnCounters.tradicional;
        }
        if (especialesElement) {
            especialesElement.textContent = this.turnCounters.especiales;
        }
    }

    adjustQueue(queueType, change) {
        if (!this.turnCounters.hasOwnProperty(queueType)) {
            this.showNotification('Tipo de cola inválido', 'error');
            return;
        }
        
        this.turnCounters[queueType] = Math.max(0, this.turnCounters[queueType] + change);
        localStorage.setItem(
            `turnCounter_${queueType}`,
            this.turnCounters[queueType].toString()
        );
        this.updateQueueCounters();
        this.showNotification(
            `Contador ${queueType} actualizado: ${this.turnCounters[queueType]}`,
            "success"
        );
    }

    resetQueue(queueType) {
        if (!confirm(`¿Estás seguro de resetear la fila ${queueType}?`)) return;
        
        this.turnCounters[queueType] = 0;
        localStorage.setItem(`turnCounter_${queueType}`, "0");
        this.updateQueueCounters();
        this.showNotification(`Fila ${queueType} reseteada`, "success");
    }

    resetAllQueues() {
        if (!confirm("¿Estás seguro de resetear TODAS las filas de turnos?")) return;
        this.turnCounters.tradicional = 0;
        this.turnCounters.especiales = 0;
        localStorage.setItem("turnCounter_tradicional", "0");
        localStorage.setItem("turnCounter_especiales", "0");
        this.updateQueueCounters();
        this.showNotification("Todas las filas han sido reseteadas", "success");
    }

    async toggleSite(enabled) {
    if (!confirm(`¿Estás seguro de que deseas ${enabled ? 'habilitar' : 'deshabilitar'} el sitio?`)) {
        return;
    }

    try {
        this.showLoading();
        
        const response = await fetch('../api/toggle_site.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                enabled: enabled,
                csrf_token: this.csrfToken
            })
        });
        
        await this.handleApiResponse(response, 'toggle del sitio');
        
        this.showNotification(
            enabled ? 'Sitio habilitado correctamente' : 'Sitio deshabilitado correctamente',
            'success'
        );
        
        setTimeout(() => window.location.reload(), 1500);
        
    } catch (error) {
        console.error('Error toggle sitio:', error);
        this.showNotification(`Error: ${error.message}`, 'error');
    } finally {
        this.hideLoading();
    }
    }

    // Dentro de la clase DashboardManager, agregar estos métodos:

async refreshPrintQueue() {
    try {
        this.showLoading();
        
        const response = await fetch('../api/print_queue.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'get_detailed_queue',
                csrf_token: this.csrfToken
            })
        });
        
        const data = await this.handleApiResponse(response, 'consulta detallada de cola');
        
        this.displayPrintQueue(data.data);
        this.showNotification('Cola de impresión actualizada', 'success');
        
    } catch (error) {
        console.error('Error obteniendo cola de impresión:', error);
        this.showNotification(`Error: ${error.message}`, 'error');
    } finally {
        this.hideLoading();
    }
}

displayPrintQueue(queueData) {
    const container = document.getElementById('printQueueList');
    
    if (!queueData || !queueData.pending || queueData.pending.items.length === 0) {
        container.innerHTML = `
            <div class="empty-queue">
                <div class="icon">✅</div>
                <h4>Cola de impresión vacía</h4>
                <p>No hay trabajos pendientes</p>
            </div>
        `;
        return;
    }
    
    const items = queueData.pending.items;
    
    let html = `
        <div class="queue-summary">
            <strong>${items.length}</strong> trabajo(s) pendiente(s)
        </div>
        <div class="queue-items">
    `;
    
    items.forEach((item, index) => {
        const timeAgo = this.getTimeAgo(item.created_at);
        const typeLabel = this.getPrintTypeLabel(item.print_type);
        
        html += `
            <div class="queue-item ${item.status}">
                <div class="queue-item-header">
                    <span class="queue-number">#${index + 1}</span>
                    <span class="queue-type">${typeLabel}</span>
                    <span class="queue-status status-${item.status}">${item.status.toUpperCase()}</span>
                </div>
                <div class="queue-item-body">
                    ${item.order_id ? `<p><strong>Pedido:</strong> #${item.order_code || item.order_id}</p>` : ''}
                    <p><strong>Agregado:</strong> ${timeAgo}</p>
                    ${item.attempts > 0 ? `<p><strong>Intentos:</strong> ${item.attempts}</p>` : ''}
                    ${item.last_error ? `<p class="error-text"><strong>Error:</strong> ${item.last_error}</p>` : ''}
                </div>
                <div class="queue-item-actions">
                    ${item.status === 'failed' ? `
                        <button class="btn btn-warning btn-sm" onclick="dashboard.retryPrintJob(${item.id})">
                            🔄 Reintentar
                        </button>
                    ` : ''}
                    <button class="btn btn-danger btn-sm" onclick="dashboard.cancelPrintJob(${item.id})">
                        ❌ Cancelar
                    </button>
                </div>
            </div>
        `;
    });
    
    html += `</div>`;
    container.innerHTML = html;
}

getPrintTypeLabel(type) {
    const labels = {
        'order_ticket': '🎫 Ticket de Pedido',
        'test_print': '🧪 Prueba',
        'daily_report': '📊 Reporte Diario'
    };
    return labels[type] || type;
}

getTimeAgo(dateString) {
    const date = new Date(dateString);
    const now = new Date();
    const seconds = Math.floor((now - date) / 1000);
    
    if (seconds < 60) return `${seconds} segundo(s)`;
    if (seconds < 3600) return `${Math.floor(seconds / 60)} minuto(s)`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)} hora(s)`;
    return `${Math.floor(seconds / 86400)} día(s)`;
}

async retryPrintJob(jobId) {
    try {
        this.showLoading();
        
        const response = await fetch('../api/print_queue.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'retry_job',
                job_id: jobId,
                csrf_token: this.csrfToken
            })
        });
        
        await this.handleApiResponse(response, 'reintentar trabajo');
        
        this.showNotification('Trabajo agregado nuevamente a la cola', 'success');
        await this.refreshPrintQueue();
        
    } catch (error) {
        console.error('Error reintentando trabajo:', error);
        this.showNotification(`Error: ${error.message}`, 'error');
    } finally {
        this.hideLoading();
    }
}

async cancelPrintJob(jobId) {
    if (!confirm('¿Estás seguro de cancelar este trabajo de impresión?')) {
        return;
    }
    
    try {
        this.showLoading();
        
        const response = await fetch('../api/print_queue.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'cancel_job',
                job_id: jobId,
                csrf_token: this.csrfToken
            })
        });
        
        await this.handleApiResponse(response, 'cancelar trabajo');
        
        this.showNotification('Trabajo cancelado', 'success');
        await this.refreshPrintQueue();
        
    } catch (error) {
        console.error('Error cancelando trabajo:', error);
        this.showNotification(`Error: ${error.message}`, 'error');
    } finally {
        this.hideLoading();
    }
}
// Agregar estos métodos a la clase DashboardManager

async editOrder(orderId) {
    if (!orderId) {
        this.showNotification('ID de pedido inválido', 'error');
        return;
    }

    try {
        this.showLoading();
        
        // Obtener datos del pedido
        const response = await fetch('../api/get_order_receipt.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                order_id: parseInt(orderId),
                csrf_token: this.csrfToken
            })
        });
        
        const data = await this.handleApiResponse(response, 'obtener pedido');
        
        this.showEditModal(data.order);
        
    } catch (error) {
        console.error('Error obteniendo pedido:', error);
        this.showNotification(`Error: ${error.message}`, 'error');
    } finally {
        this.hideLoading();
    }
}

showEditModal(order) {
    const modal = document.createElement('div');
    modal.className = 'edit-modal';
    modal.id = 'editOrderModal';
    
    const isDelivery = order.order_type === 'delivery';
    
    // Generar HTML de items existentes
    let itemsHTML = '';
    order.items.forEach((item, index) => {
        itemsHTML += `
            <div class="edit-item" data-index="${index}">
                <div class="edit-item-row">
                    <input type="text" class="item-name" value="${this.escapeHtml(item.name)}" placeholder="Nombre del producto" readonly style="background: #f0f0f0;">
                    <input type="number" class="item-price" value="${item.price}" step="0.01" placeholder="Precio" min="0">
                    <input type="number" class="item-quantity" value="${item.quantity}" placeholder="Cant" min="1">
                    <input type="number" class="item-subtotal" value="${item.subtotal}" readonly>
                    <button type="button" class="remove-item-btn" onclick="dashboard.removeEditItem(${index})">×</button>
                </div>
            </div>
        `;
    });
    
    // Generar HTML de entrega si es domicilio
    let deliveryHTML = '';
    if (isDelivery) {
        deliveryHTML = `
            <div class="delivery-section">
                <h3>Información de Entrega</h3>
                <div class="edit-form-group">
                    <label>Dirección:</label>
                    <input type="text" id="edit-address" value="${this.escapeHtml(order.address || '')}">
                </div>
                <div class="edit-form-group">
                    <label>Barrio:</label>
                    <input type="text" id="edit-neighborhood" value="${this.escapeHtml(order.neighborhood || '')}">
                </div>
                <div class="edit-form-group">
                    <label>Teléfono:</label>
                    <input type="tel" id="edit-phone" value="${this.escapeHtml(order.delivery_phone || '')}">
                </div>
                <div class="edit-form-group">
                    <label>Referencias:</label>
                    <textarea id="edit-references" rows="2">${this.escapeHtml(order.delivery_references || '')}</textarea>
                </div>
            </div>
        `;
    }
    
    modal.innerHTML = `
        <div class="edit-modal-content">
            <div class="edit-modal-header">
                <h2>Editar Pedido #${order.order_code}</h2>
                <button class="close-edit" onclick="document.getElementById('editOrderModal').remove()">×</button>
            </div>
            <div class="edit-modal-body">
                <div class="edit-form-group">
                    <label>Cliente:</label>
                    <input type="text" id="edit-customer-name" value="${this.escapeHtml(order.customer_name)}">
                </div>
                
                <!-- CAMPOS DE PAGO -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-top: 15px;">
                    <div class="edit-form-group">
                        <label>Método de Pago:</label>
                        <select id="edit-payment-method">
                            <option value="cash" ${(order.payment_method || 'cash') === 'cash' ? 'selected' : ''}>Efectivo</option>
                            <option value="transfer" ${order.payment_method === 'transfer' ? 'selected' : ''}>Transferencia</option>
                            <option value="card" ${order.payment_method === 'card' ? 'selected' : ''}>Tarjeta</option>
                            <option value="whatsapp" ${order.payment_method === 'whatsapp' ? 'selected' : ''}>WhatsApp</option>
                        </select>
                    </div>
                    
                    <div class="edit-form-group">
                        <label>Estado de Pago:</label>
                        <select id="edit-payment-status">
                            <option value="pending" ${(order.payment_status || 'pending') === 'pending' ? 'selected' : ''}>Pendiente</option>
                            <option value="paid" ${order.payment_status === 'paid' ? 'selected' : ''}>Pagado</option>
                            <option value="failed" ${order.payment_status === 'failed' ? 'selected' : ''}>Fallido</option>
                        </select>
                    </div>
                </div>
                
                <div class="edit-items-section">
                    <h3>Productos</h3>
                    <div id="edit-items-container">
                        ${itemsHTML}
                    </div>
                    <button type="button" class="add-item-btn" onclick="dashboard.addEditItem()">+ Agregar Producto</button>
                </div>
                
                ${deliveryHTML}
                
                <div class="edit-total-section">
                    <h4>Total: <span id="edit-total">${this.formatCurrency(order.total)}</span></h4>
                </div>
            </div>
            <div class="edit-modal-footer">
                <button class="btn btn-secondary" onclick="document.getElementById('editOrderModal').remove()">Cancelar</button>
                <button class="btn btn-primary" onclick="dashboard.saveOrderChanges(${order.id})">Guardar Cambios</button>
            </div>
        </div>
    `;
    
    document.body.appendChild(modal);
    setTimeout(() => modal.classList.add('show'), 100);
    
    this.attachEditItemListeners();
}

// Actualizar también estos métodos:


addEditItem() {
    const container = document.getElementById('edit-items-container');
    const newIndex = container.querySelectorAll('.edit-item').length;
    
    const menuItems = this.getMenuItems();
    
    const newItem = document.createElement('div');
    newItem.className = 'edit-item';
    newItem.dataset.index = newIndex;
    newItem.innerHTML = `
        <div class="edit-item-row">
            <select class="item-name-select" onchange="dashboard.fillProductData(this, ${newIndex})">
                <option value="">Seleccionar producto...</option>
                ${menuItems.map(item => `<option value="${item.id}" data-price="${item.price}">${item.name}</option>`).join('')}
            </select>
            <input type="number" class="item-price" value="0" step="0.01" placeholder="Precio" min="0">
            <input type="number" class="item-quantity" value="1" placeholder="Cant" min="1">
            <input type="number" class="item-subtotal" value="0" readonly>
            <button type="button" class="remove-item-btn" onclick="dashboard.removeEditItem(${newIndex})">×</button>
        </div>
    `;
    
    container.appendChild(newItem);
    this.attachEditItemListeners();
}

getMenuItems() {
    return [
        {id: 'bunuelo-clasico', name: 'Buñuelo Clásico', price: 1500},
        {id: 'bunuelo-queso', name: 'Buñuelo de Queso Mozzarella', price: 2500},
        {id: 'bunuelo-mermelada', name: 'Buñuelo de Mermelada', price: 2000},
        {id: 'bunuelo-bocadillo', name: 'Buñuelo de Bocadillo', price: 2000},
        {id: 'bunuelo-arequipe', name: 'Buñuelo de Arequipe', price: 2000},
        {id: 'bunuelo-hawaiano', name: 'Buñuelo Hawaiano', price: 3000},
        {id: 'bunuelo-ranchero', name: 'Buñuelo Ranchero', price: 3000},
        {id: 'malta-1500ml', name: 'Malta Litro y Medio', price: 6000},
        {id: 'malta-1000ml', name: 'Malta Litro', price: 4000},
        {id: 'malta-personal', name: 'Malta Personal', price: 3000},
        {id: 'malta-lata', name: 'Malta Lata', price: 3000},
        {id: 'malta-mini', name: 'Malta Mini', price: 1500},
        {id: 'valle-1500ml', name: 'Valle 1.5 Litros', price: 4000},
        {id: 'valle-personal', name: 'Valle Personal', price: 2000},
        {id: 'coca-cola-1500ml', name: 'Coca Cola 1.5 Litros', price: 6500},
        {id: 'coca-cola-1000ml', name: 'Coca Cola Litro', price: 4500},
        {id: 'coca-cola-personal', name: 'Coca Cola Personal', price: 3000},
        {id: 'coca-cola-mega', name: 'Coca Cola Mega', price: 11000},
        {id: 'cuatro-1500ml', name: 'Cuatro 1.5 Litros', price: 5000},
        {id: 'cuatro-personal', name: 'Cuatro Personal', price: 2500},
        {id: 'kola-roman-1500ml', name: 'Kola Román 1.5 Litros', price: 4500},
        {id: 'kola-roman-personal', name: 'Kola Román Personal', price: 2500},
        {id: 'jugo-hit-1500ml', name: 'Jugo Hit 1.5 Litros', price: 5000},
        {id: 'jugo-hit-personal', name: 'Jugo Hit Personal', price: 3000},
        {id: 'jugo-pul-1500ml', name: 'Jugo Pul 1.5 Litros', price: 6500},
        {id: 'jugo-pul-1000ml', name: 'Jugo Pul Litro', price: 5500},
        {id: 'jugo-pul-personal', name: 'Jugo Pul Personal', price: 3000},
        {id: 'avenas-bolsa', name: 'Avenas Bolsa', price: 2000}
    ];
}

fillProductData(selectElement, index) {
    const selectedOption = selectElement.options[selectElement.selectedIndex];
    const price = selectedOption.getAttribute('data-price');
    
    if (price) {
        const item = selectElement.closest('.edit-item');
        const priceInput = item.querySelector('.item-price');
        const quantityInput = item.querySelector('.item-quantity');
        const subtotalInput = item.querySelector('.item-subtotal');
        
        priceInput.value = price;
        const quantity = parseInt(quantityInput.value) || 1;
        subtotalInput.value = (price * quantity).toFixed(2);
        
        this.updateEditTotal();
    }
}

async saveOrderChanges(orderId) {
    try {
        this.showLoading();
        
        const customerName = document.getElementById('edit-customer-name').value.trim();
        const paymentMethod = document.getElementById('edit-payment-method').value;
        const paymentStatus = document.getElementById('edit-payment-status').value;
        
        if (!customerName) {
            throw new Error('El nombre del cliente es requerido');
        }
        
        const items = [];
        document.querySelectorAll('.edit-item').forEach(item => {
            const selectEl = item.querySelector('.item-name-select');
            const inputEl = item.querySelector('.item-name');
            const name = selectEl ? selectEl.options[selectEl.selectedIndex].text : (inputEl ? inputEl.value.trim() : '');
            const price = parseFloat(item.querySelector('.item-price').value) || 0;
            const quantity = parseInt(item.querySelector('.item-quantity').value) || 0;
            const subtotal = parseFloat(item.querySelector('.item-subtotal').value) || 0;
            
            if (name && name !== 'Seleccionar producto...' && quantity > 0) {
                items.push({
                    name: name,
                    unit_price: price,
                    quantity: quantity,
                    subtotal: subtotal
                });
            }
        });
        
        if (items.length === 0) {
            throw new Error('Debe haber al menos un producto');
        }
        
        let deliveryData = null;
        const addressInput = document.getElementById('edit-address');
        if (addressInput) {
            deliveryData = {
                address: addressInput.value.trim(),
                neighborhood: document.getElementById('edit-neighborhood')?.value.trim() || '',
                phone: document.getElementById('edit-phone')?.value.trim() || '',
                references: document.getElementById('edit-references')?.value.trim() || ''
            };
        }
        
        const response = await fetch('../api/update_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                order_id: orderId,
                customer_name: customerName,
                payment_method: paymentMethod,
                payment_status: paymentStatus,
                items: items,
                delivery_data: deliveryData,
                csrf_token: this.csrfToken
            })
        });
        
        await this.handleApiResponse(response, 'actualizar pedido');
        
        this.showNotification('Pedido actualizado correctamente', 'success');
        
        document.getElementById('editOrderModal').remove();
        
        await this.refreshData();
        
    } catch (error) {
        console.error('Error guardando cambios:', error);
        this.showNotification(`Error: ${error.message}`, 'error');
    } finally {
        this.hideLoading();
    }
}


attachEditItemListeners() {
    const container = document.getElementById('edit-items-container');
    if (!container) return;
    
    container.querySelectorAll('.edit-item').forEach(item => {
        const priceInput = item.querySelector('.item-price');
        const quantityInput = item.querySelector('.item-quantity');
        const subtotalInput = item.querySelector('.item-subtotal');
        
        const calculateSubtotal = () => {
            const price = parseFloat(priceInput.value) || 0;
            const quantity = parseInt(quantityInput.value) || 0;
            const subtotal = price * quantity;
            subtotalInput.value = subtotal.toFixed(2);
            this.updateEditTotal();
        };
        
        priceInput.addEventListener('input', calculateSubtotal);
        quantityInput.addEventListener('input', calculateSubtotal);
    });
}

updateEditTotal() {
    const items = document.querySelectorAll('.edit-item');
    let total = 0;
    
    items.forEach(item => {
        const subtotal = parseFloat(item.querySelector('.item-subtotal').value) || 0;
        total += subtotal;
    });
    
    document.getElementById('edit-total').textContent = this.formatCurrency(total);
}

// VERSIÓN CORRECTA ✅ - Debe estar DENTRO de la clase DashboardManager
addEditItem() {
    const container = document.getElementById('edit-items-container');
    const newIndex = container.querySelectorAll('.edit-item').length;
    
    const menuItems = this.getMenuItems();
    
    const newItem = document.createElement('div');
    newItem.className = 'edit-item';
    newItem.dataset.index = newIndex;
    newItem.innerHTML = `
        <div class="edit-item-row">
            <select class="item-name-select" onchange="dashboard.fillProductData(this, ${newIndex})">
                <option value="">Seleccionar producto...</option>
                ${menuItems.map(item => `<option value="${item.id}" data-price="${item.price}">${item.name}</option>`).join('')}
            </select>
            <input type="number" class="item-price" value="0" step="0.01" placeholder="Precio" min="0">
            <input type="number" class="item-quantity" value="1" placeholder="Cant" min="1">
            <input type="number" class="item-subtotal" value="0" readonly>
            <button type="button" class="remove-item-btn" onclick="dashboard.removeEditItem(${newIndex})">×</button>
        </div>
    `;
    
    container.appendChild(newItem);
    this.attachEditItemListeners();
}

removeEditItem(index) {
    const item = document.querySelector(`.edit-item[data-index="${index}"]`);
    if (item) {
        item.remove();
        this.updateEditTotal();
    }
}

async saveOrderChanges(orderId) {
    try {
        this.showLoading();
        
        const customerName = document.getElementById('edit-customer-name').value.trim();
        
        // IMPORTANTE: Verificar que los elementos existan antes de leer su valor
        const paymentMethodEl = document.getElementById('edit-payment-method');
        const paymentStatusEl = document.getElementById('edit-payment-status');
        
        const paymentMethod = paymentMethodEl ? paymentMethodEl.value : 'cash';
        const paymentStatus = paymentStatusEl ? paymentStatusEl.value : 'pending';
        
        if (!customerName) {
            throw new Error('El nombre del cliente es requerido');
        }
        
        const items = [];
        document.querySelectorAll('.edit-item').forEach(item => {
            const selectEl = item.querySelector('.item-name-select');
            const inputEl = item.querySelector('.item-name');
            const name = selectEl ? selectEl.options[selectEl.selectedIndex].text : (inputEl ? inputEl.value.trim() : '');
            const price = parseFloat(item.querySelector('.item-price').value) || 0;
            const quantity = parseInt(item.querySelector('.item-quantity').value) || 0;
            const subtotal = parseFloat(item.querySelector('.item-subtotal').value) || 0;
            
            if (name && name !== 'Seleccionar producto...' && quantity > 0) {
                items.push({
                    name: name,
                    unit_price: price,
                    quantity: quantity,
                    subtotal: subtotal
                });
            }
        });
        
        if (items.length === 0) {
            throw new Error('Debe haber al menos un producto');
        }
        
        let deliveryData = null;
        const addressInput = document.getElementById('edit-address');
        if (addressInput) {
            deliveryData = {
                address: addressInput.value.trim(),
                neighborhood: document.getElementById('edit-neighborhood')?.value.trim() || '',
                phone: document.getElementById('edit-phone')?.value.trim() || '',
                references: document.getElementById('edit-references')?.value.trim() || ''
            };
        }
        
        const response = await fetch('../api/update_order.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                order_id: orderId,
                customer_name: customerName,
                payment_method: paymentMethod,
                payment_status: paymentStatus,
                items: items,
                delivery_data: deliveryData,
                csrf_token: this.csrfToken
            })
        });
        
        await this.handleApiResponse(response, 'actualizar pedido');
        
        this.showNotification('Pedido actualizado correctamente', 'success');
        
        document.getElementById('editOrderModal').remove();
        
        await this.refreshData();
        
    } catch (error) {
        console.error('Error guardando cambios:', error);
        this.showNotification(`Error: ${error.message}`, 'error');
    } finally {
        this.hideLoading();
    }
}


escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

formatCurrency(amount) {
    return parseFloat(amount || 0).toLocaleString('es-CO') + ' COP';
}

formatTime(datetime) {
    const date = new Date(datetime);
    return date.toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
}

capitalize(text) {
    if (!text) return '';
    return text.charAt(0).toUpperCase() + text.slice(1);
}

getTurnDisplayHTML(queueType, turnNumber) {
    const prefixes = {
        'local': 'L',
        'digital': 'D',
        // Compatibilidad con registros antiguos
        'tradicionales': 'T',
        'especiales': 'E',
        'mixtos': 'M'
    };
    const prefix = prefixes[queueType] || 'D';
    return `${prefix}/${turnNumber}`;
}

stopAutoRefresh() {
    if (this.autoRefreshInterval) {
        clearInterval(this.autoRefreshInterval);
        this.autoRefreshInterval = null;
    }
}

}


// Instancia global del dashboard
let dashboard;

// Funciones globales para mantener compatibilidad con HTML
function showSection(sectionName) {
    dashboard.showSection(sectionName);
}

function updateOrderStatus(orderId, newStatus) {
    dashboard.updateOrderStatus(orderId, newStatus);
}

function updatePaymentStatus(orderId, paymentStatus) {
    dashboard.updatePaymentStatus(orderId, paymentStatus);
}

function printTicket(orderId) {
    dashboard.printTicket(orderId);
}

function testPrinter() {
    dashboard.testPrinter();
}

function printDailyReport() {
    dashboard.printDailyReport();
}

function playTestSound() {
    dashboard.playTestSound();
}

function clearFilters() {
    dashboard.clearFilters();
}

function refreshData() {
    dashboard.refreshData();
}

function adjustQueue(queueType, change) {
    dashboard.adjustQueue(queueType, change);
}

function resetQueue(queueType) {
    dashboard.resetQueue(queueType);
}

function resetAllQueues() {
    dashboard.resetAllQueues();
}

function viewReceipt(orderId) {
    dashboard.viewReceipt(orderId);
}

function deleteOrder(orderId) {
    dashboard.deleteOrder(orderId);
}

function hideOrderFromView(orderId) {
    dashboard.hideOrderFromView(orderId);
}

function printReceipt(orderCode) {
    window.print();
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    dashboard = new DashboardManager();
});

// Limpiar al salir de la página
window.addEventListener('beforeunload', function() {
    if (dashboard) {
        dashboard.stopAutoRefresh();
    }
});

// CSS adicional para el badge de cola
const additionalCSS = `
.print-queue-badge {
    background: #dc3545;
    color: white;
    border-radius: 50%;
    width: 20px;
    height: 20px;
    font-size: 0.7rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-left: 8px;
    font-weight: bold;
    animation: pulse 2s infinite;
    position: relative;
    top: -2px;
}

@keyframes pulse {
    0% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.7; transform: scale(1.1); }
    100% { opacity: 1; transform: scale(1); }
}

.status-indicator.busy {
    background: #fff3cd;
    color: #856404;
    border: 1px solid #ffeaa7;
}

.status-indicator.ready {
    background: #d4edda;
    color: #155724;
    border: 1px solid #c3e6cb;
}

.status-indicator.error {
    background: #f8d7da;
    color: #721c24;
    border: 1px solid #f5c6cb;
}

.nav-tab {
    position: relative;
}

.print-queue-badge.hidden {
    display: none !important;
}
`;

// Agregar CSS al documento cuando se carga la página
document.addEventListener('DOMContentLoaded', function() {
    const style = document.createElement('style');
    style.textContent = additionalCSS;
    document.head.appendChild(style);
});

function printReceipt(orderCode) {
    window.print();
}

function toggleSite(enabled) {
    dashboard.toggleSite(enabled);
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    dashboard = new DashboardManager();
});

function editOrder(orderId) {
    dashboard.editOrder(orderId);
}