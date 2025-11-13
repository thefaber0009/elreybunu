// Enhanced Dashboard JavaScript - El Rey de los Buñuelos
// Version: 3.0 - Advanced Analytics and Modern UI

class EnhancedDashboardManager {
    constructor() {
        this.notificationsEnabled = localStorage.getItem('notificationsEnabled') !== 'false';
        this.audioContext = null;
        this.charts = {};
        this.turnCounters = {
            tradicional: parseInt(localStorage.getItem("turnCounter_tradicional") || "4"),
            especiales: parseInt(localStorage.getItem("turnCounter_especiales") || "4")
        };
        this.autoRefreshInterval = null;
        this.csrfToken = this.getCSRFToken();
        this.currentSection = 'orders';
        
        this.init();
    }

    // Inicialización
    init() {
        console.log('🚀 Inicializando Enhanced Dashboard...');
        
        this.initAudio();
        this.setupEventListeners();
        this.updateNotificationButton();
        this.updateQueueCounters();
        this.initCharts();
        this.startAutoRefresh();
        
        // Permitir audio en primera interacción
        document.addEventListener('click', () => {
            if (this.audioContext && this.audioContext.state === 'suspended') {
                this.audioContext.resume();
            }
        }, { once: true });
        
        // Mostrar notificación de bienvenida
        setTimeout(() => {
            this.showNotification('Dashboard Enhanced cargado correctamente', 'success');
        }, 1000);
        
        console.log('✅ Enhanced Dashboard inicializado');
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
        // Notification toggle
        const notificationToggleBtn = document.getElementById('notificationToggle');
        if (notificationToggleBtn) {
            notificationToggleBtn.addEventListener('click', () => this.toggleNotifications());
        }

        // Tab navigation with data attributes
        const tabButtons = document.querySelectorAll('.tab-btn');
        tabButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const section = button.dataset.section;
                if (section) {
                    this.showSection(section);
                }
            });
        });

        // Form handling
        const filtersForm = document.getElementById('filtersForm');
        if (filtersForm) {
            filtersForm.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && e.target.tagName !== 'BUTTON') {
                    e.preventDefault();
                }
            });
        }

        // Responsive chart handling
        window.addEventListener('resize', () => {
            this.debounce(() => {
                this.resizeCharts();
            }, 300)();
        });
    }

    // Navegación entre secciones mejorada
    showSection(sectionName) {
        console.log('🔄 Cambiando a sección:', sectionName);
        
        // Actualizar sección actual
        this.currentSection = sectionName;
        
        // Ocultar todas las secciones
        const sections = document.querySelectorAll('.content-section');
        sections.forEach(section => {
            section.classList.remove('active');
            section.style.display = 'none';
        });

        // Remover clase active de todos los tabs
        const tabs = document.querySelectorAll('.tab-btn');
        tabs.forEach(tab => tab.classList.remove('active'));

        // Mostrar sección objetivo
        const targetSection = document.getElementById(sectionName + '-section');
        if (targetSection) {
            targetSection.classList.add('active');
            targetSection.style.display = 'block';
            
            // Trigger animations if needed
            if (sectionName === 'analytics') {
                setTimeout(() => this.refreshCharts(), 100);
            }
        }
        
        // Activar tab correspondiente
        const activeTab = document.querySelector(`[data-section="${sectionName}"]`);
        if (activeTab) {
            activeTab.classList.add('active');
        }
        
        console.log('✅ Sección cambiada a:', sectionName);
    }

    // Sistema de Audio mejorado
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
            
            // Mejorar el sonido con una progresión más agradable
            oscillator.frequency.setValueAtTime(800, this.audioContext.currentTime);
            oscillator.frequency.setValueAtTime(600, this.audioContext.currentTime + 0.1);
            oscillator.frequency.setValueAtTime(800, this.audioContext.currentTime + 0.2);
            
            gainNode.gain.setValueAtTime(0.2, this.audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(0.01, this.audioContext.currentTime + 0.4);
            
            oscillator.start(this.audioContext.currentTime);
            oscillator.stop(this.audioContext.currentTime + 0.4);
        } catch (e) {
            console.warn('Error reproduciendo sonido:', e);
        }
    }

    playTestSound() {
        if (!this.audioContext) this.initAudio();
        this.playNotificationSound();
        this.showNotification('🔊 Sonido de prueba reproducido', 'success');
    }

    // Sistema de Notificaciones mejorado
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
            const icon = btn.querySelector('i');
            const text = btn.querySelector('span');
            
            if (this.notificationsEnabled) {
                icon.className = 'fas fa-bell';
                text.textContent = 'Notificaciones: ON';
                btn.classList.add('active');
            } else {
                icon.className = 'fas fa-bell-slash';
                text.textContent = 'Notificaciones: OFF';
                btn.classList.remove('active');
            }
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

    // Inicialización de gráficos con Chart.js
    initCharts() {
        console.log('📊 Inicializando gráficos...');
        
        if (typeof Chart === 'undefined') {
            console.error('Chart.js no está cargado');
            return;
        }

        try {
            this.initPopularItemsChart();
            this.initHourlyChart();
            this.initRevenueTrendChart();
            console.log('✅ Gráficos inicializados correctamente');
        } catch (error) {
            console.error('❌ Error inicializando gráficos:', error);
        }
    }

    initPopularItemsChart() {
        const ctx = document.getElementById('popularItemsChart');
        if (!ctx || !window.dashboardData?.popularItems) return;

        const data = window.dashboardData.popularItems.slice(0, 5); // Top 5
        
        this.charts.popularItems = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: data.map(item => item.name),
                datasets: [{
                    data: data.map(item => item.total_quantity),
                    backgroundColor: [
                        '#f59e0b',
                        '#3b82f6',
                        '#10b981',
                        '#ef4444',
                        '#8b5cf6'
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 20,
                            usePointStyle: true,
                            font: {
                                size: 12
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#f59e0b',
                        borderWidth: 1,
                        callbacks: {
                            label: (context) => {
                                const item = data[context.dataIndex];
                                return `${item.name}: ${item.total_quantity} unidades`;
                            }
                        }
                    }
                },
                animation: {
                    animateScale: true,
                    animateRotate: true
                }
            }
        });
    }

    initHourlyChart() {
        const ctx = document.getElementById('hourlyChart');
        if (!ctx || !window.dashboardData?.hourlyStats) return;

        const data = window.dashboardData.hourlyStats;
        
        this.charts.hourly = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.map(stat => stat.period),
                datasets: [{
                    label: 'Pedidos por Período',
                    data: data.map(stat => stat.order_count),
                    backgroundColor: 'rgba(245, 158, 11, 0.8)',
                    borderColor: '#f59e0b',
                    borderWidth: 2,
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#f59e0b',
                        borderWidth: 1,
                        callbacks: {
                            label: (context) => {
                                const stat = data[context.dataIndex];
                                return [
                                    `Pedidos: ${stat.order_count}`,
                                    `Ingresos: ${this.formatCurrency(stat.period_revenue)}`
                                ];
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 0, 0, 0.1)'
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                size: 12
                            }
                        }
                    }
                },
                animation: {
                    duration: 1000,
                    easing: 'easeOutQuart'
                }
            }
        });
    }

    initRevenueTrendChart() {
        const ctx = document.getElementById('revenueTrendChart');
        if (!ctx) return;

        // Simular datos de tendencia (en un caso real, estos vendrían del servidor)
        const last7Days = Array.from({length: 7}, (_, i) => {
            const date = new Date();
            date.setDate(date.getDate() - (6 - i));
            return {
                date: date.toLocaleDateString('es-ES', { weekday: 'short', day: 'numeric' }),
                revenue: Math.random() * 500000 + 200000,
                orders: Math.floor(Math.random() * 50) + 20
            };
        });
        
        this.charts.revenueTrend = new Chart(ctx, {
            type: 'line',
            data: {
                labels: last7Days.map(day => day.date),
                datasets: [
                    {
                        label: 'Ingresos',
                        data: last7Days.map(day => day.revenue),
                        borderColor: '#10b981',
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y'
                    },
                    {
                        label: 'Pedidos',
                        data: last7Days.map(day => day.orders),
                        borderColor: '#3b82f6',
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 20
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        titleColor: '#fff',
                        bodyColor: '#fff',
                        borderColor: '#f59e0b',
                        borderWidth: 1,
                        callbacks: {
                            label: (context) => {
                                if (context.dataset.label === 'Ingresos') {
                                    return `Ingresos: ${this.formatCurrency(context.parsed.y)}`;
                                } else {
                                    return `Pedidos: ${context.parsed.y}`;
                                }
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Ingresos (COP)'
                        },
                        ticks: {
                            callback: (value) => this.formatCurrency(value, false)
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Número de Pedidos'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                },
                animation: {
                    duration: 1500,
                    easing: 'easeOutQuart'
                }
            }
        });
    }

    refreshCharts() {
        console.log('🔄 Actualizando gráficos...');
        Object.values(this.charts).forEach(chart => {
            if (chart && chart.update) {
                chart.update();
            }
        });
    }

    resizeCharts() {
        Object.values(this.charts).forEach(chart => {
            if (chart && chart.resize) {
                chart.resize();
            }
        });
    }

    // Loading indicator mejorado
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

    // Gestión de pedidos mejorada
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
            
            this.showNotification(`✅ Pedido actualizado a ${statusLabels[newStatus] || newStatus}`, 'success');
            
            await this.refreshData();
            
        } catch (error) {
            console.error('Error actualizando estado del pedido:', error);
            this.showNotification(`❌ Error: ${error.message}`, 'error');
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
            
            this.showNotification(`💰 Estado de pago: ${statusLabels[paymentStatus] || paymentStatus}`, 'success');
            
            await this.refreshData();
            
        } catch (error) {
            console.error('Error actualizando estado de pago:', error);
            this.showNotification(`❌ Error: ${error.message}`, 'error');
        } finally {
            this.hideLoading();
        }
    }

    // Sistema de impresión mejorado
    updatePrinterStatus(message, type) {
        const statusEl = document.getElementById('printerStatus');
        if (statusEl) {
            const icon = statusEl.querySelector('i');
            const text = statusEl.querySelector('span');
            
            if (text) text.textContent = message;
            
            // Remover clases anteriores
            statusEl.classList.remove('ready', 'busy', 'error');
            
            switch(type) {
                case 'success':
                case 'ready':
                    statusEl.classList.add('ready');
                    if (icon) icon.className = 'fas fa-check-circle';
                    break;
                case 'error':
                    statusEl.classList.add('error');
                    if (icon) icon.className = 'fas fa-exclamation-circle';
                    break;
                case 'info':
                default:
                    statusEl.classList.add('busy');
                    if (icon) icon.className = 'fas fa-spinner fa-spin';
            }
        }
    }

    async printTicket(orderId) {
        if (!orderId) {
            this.showNotification('ID de pedido inválido', 'error');
            return;
        }

        try {
            this.updatePrinterStatus('Imprimiendo ticket...', 'info');
            
            const response = await fetch('../api/print_ticket.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'print_order',
                    order_id: parseInt(orderId),
                    csrf_token: this.csrfToken
                })
            });
            
            await this.handleApiResponse(response, 'impresión de ticket');
            
            this.updatePrinterStatus('Ticket impreso correctamente', 'success');
            setTimeout(() => this.updatePrinterStatus('Listo para usar', 'ready'), 3000);
            this.showNotification('🖨️ Ticket impreso correctamente', 'success');
            
        } catch (error) {
            console.error('Error imprimiendo ticket:', error);
            this.updatePrinterStatus(`Error: ${error.message}`, 'error');
            this.showNotification(`❌ Error de impresión: ${error.message}`, 'error');
        }
    }

    async testPrinter() {
        try {
            this.updatePrinterStatus('Probando conexión...', 'info');
            
            const response = await fetch('../api/print_ticket.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'test_printer',
                    csrf_token: this.csrfToken
                })
            });
            
            await this.handleApiResponse(response, 'prueba de impresora');
            
            this.updatePrinterStatus('Impresora funcionando correctamente', 'success');
            setTimeout(() => this.updatePrinterStatus('Listo para usar', 'ready'), 3000);
            this.showNotification('🖨️ Impresora funcionando correctamente', 'success');
            
        } catch (error) {
            console.error('Error probando impresora:', error);
            this.updatePrinterStatus(`Error: ${error.message}`, 'error');
            this.showNotification(`❌ Error en la impresora: ${error.message}`, 'error');
        }
    }

    async printDailyReport() {
        try {
            this.updatePrinterStatus('Generando reporte...', 'info');
            
            const response = await fetch('../api/print_ticket.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'daily_report',
                    csrf_token: this.csrfToken
                })
            });
            
            await this.handleApiResponse(response, 'generación de reporte');
            
            this.updatePrinterStatus('Reporte impreso correctamente', 'success');
            setTimeout(() => this.updatePrinterStatus('Listo para usar', 'ready'), 3000);
            this.showNotification('📊 Reporte del día impreso', 'success');
            
        } catch (error) {
            console.error('Error imprimiendo reporte:', error);
            this.updatePrinterStatus(`Error: ${error.message}`, 'error');
            this.showNotification(`❌ Error al imprimir reporte: ${error.message}`, 'error');
        }
    }

    // Gestión de filtros mejorada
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

    // Refrescar datos mejorado
    async refreshData() {
        try {
            this.showNotification('🔄 Actualizando datos...', 'info', 1500);
            
            const params = new URLSearchParams(window.location.search);
            const currentUrl = `${window.location.pathname}${params.toString() ? '?' + params.toString() : ''}`;
            
            window.location.href = currentUrl;
            
        } catch (error) {
            console.error('Error refrescando datos:', error);
            this.showNotification('❌ Error al actualizar datos', 'error');
        }
    }

    // Auto-refresh inteligente mejorado
    startAutoRefresh() {
        if (this.autoRefreshInterval) {
            clearInterval(this.autoRefreshInterval);
        }
        
        // Auto-refresh cada 45 segundos para reducir carga
        this.autoRefreshInterval = setInterval(() => {
            const loadingOverlay = document.getElementById('loadingOverlay');
            const isLoading = loadingOverlay && loadingOverlay.style.display !== 'none';
            
            // Solo refrescar en la sección de pedidos y si no hay operaciones en curso
            if (!isLoading && this.currentSection === 'orders') {
                console.log('🔄 Auto-refresh ejecutado');
                this.refreshData();
            }
        }, 45000);
    }

    stopAutoRefresh() {
        if (this.autoRefreshInterval) {
            clearInterval(this.autoRefreshInterval);
            this.autoRefreshInterval = null;
        }
    }

    // Gestión de turnos mejorada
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
        
        const oldValue = this.turnCounters[queueType];
        this.turnCounters[queueType] = Math.max(0, this.turnCounters[queueType] + change);
        
        localStorage.setItem(
            `turnCounter_${queueType}`,
            this.turnCounters[queueType].toString()
        );
        
        this.updateQueueCounters();
        
        const changeText = change > 0 ? 'incrementado' : 'decrementado';
        this.showNotification(
            `🎫 Contador ${queueType} ${changeText}: ${oldValue} → ${this.turnCounters[queueType]}`,
            "success"
        );
    }

    resetQueue(queueType) {
        if (!confirm(`¿Estás seguro de resetear la fila ${queueType}?`)) return;
        
        const oldValue = this.turnCounters[queueType];
        this.turnCounters[queueType] = 0;
        localStorage.setItem(`turnCounter_${queueType}`, "0");
        this.updateQueueCounters();
        this.showNotification(`🔄 Fila ${queueType} reseteada (era: ${oldValue})`, "success");
    }

    resetAllQueues() {
        if (!confirm("¿Estás seguro de resetear TODAS las filas de turnos?")) return;
        
        this.turnCounters.tradicional = 0;
        this.turnCounters.especiales = 0;
        localStorage.setItem("turnCounter_tradicional", "0");
        localStorage.setItem("turnCounter_especiales", "0");
        this.updateQueueCounters();
        this.showNotification("🔄 Todas las filas han sido reseteadas", "success");
    }

    // Nueva funcionalidad: Generación de reportes
    async generateReport(reportType) {
        console.log('📊 Generando reporte:', reportType);
        
        try {
            this.showLoading();
            this.showNotification(`📊 Generando reporte ${reportType}...`, 'info', 2000);
            
            const response = await fetch('../api/generate_report.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    report_type: reportType,
                    csrf_token: this.csrfToken
                })
            });
            
            if (response.ok) {
                const blob = await response.blob();
                const url = window.URL.createObjectURL(blob);
                const a = document.createElement('a');
                a.href = url;
                a.download = `reporte_${reportType}_${new Date().toISOString().split('T')[0]}.pdf`;
                document.body.appendChild(a);
                a.click();
                window.URL.revokeObjectURL(url);
                document.body.removeChild(a);
                
                this.showNotification(`✅ Reporte ${reportType} descargado`, 'success');
            } else {
                throw new Error(`Error ${response.status}: ${response.statusText}`);
            }
            
        } catch (error) {
            console.error('Error generando reporte:', error);
            this.showNotification(`❌ Error generando reporte: ${error.message}`, 'error');
        } finally {
            this.hideLoading();
        }
    }

    // Utilidades
    formatCurrency(amount, includeSymbol = true) {
        const formatted = new Intl.NumberFormat('es-CO', {
            style: includeSymbol ? 'currency' : 'decimal',
            currency: 'COP',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(amount || 0);
        
        return includeSymbol ? formatted : formatted.replace(/[^\d,.-]/g, '');
    }

    debounce(func, wait) {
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
}

// Instancia global del enhanced dashboard
let enhancedDashboard;

// Funciones globales para mantener compatibilidad con HTML
function showSection(sectionName) {
    enhancedDashboard.showSection(sectionName);
}

function updateOrderStatus(orderId, newStatus) {
    enhancedDashboard.updateOrderStatus(orderId, newStatus);
}

function updatePaymentStatus(orderId, paymentStatus) {
    enhancedDashboard.updatePaymentStatus(orderId, paymentStatus);
}

function printTicket(orderId) {
    enhancedDashboard.printTicket(orderId);
}

function testPrinter() {
    enhancedDashboard.testPrinter();
}

function printDailyReport() {
    enhancedDashboard.printDailyReport();
}

function playTestSound() {
    enhancedDashboard.playTestSound();
}

function clearFilters() {
    enhancedDashboard.clearFilters();
}

function refreshData() {
    enhancedDashboard.refreshData();
}

function adjustQueue(queueType, change) {
    enhancedDashboard.adjustQueue(queueType, change);
}

function resetQueue(queueType) {
    enhancedDashboard.resetQueue(queueType);
}

function resetAllQueues() {
    enhancedDashboard.resetAllQueues();
}

function generateReport(reportType) {
    enhancedDashboard.generateReport(reportType);
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Inicializando Enhanced Dashboard Manager...');
    
    enhancedDashboard = new EnhancedDashboardManager();
    
    // Hacer disponible globalmente para debugging
    window.enhancedDashboard = enhancedDashboard;
});

// Limpiar al salir de la página
window.addEventListener('beforeunload', function() {
    if (enhancedDashboard) {
        enhancedDashboard.stopAutoRefresh();
    }
});