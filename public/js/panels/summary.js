// Summary Panel JavaScript - El Rey de los Buñuelos - ENHANCED VERSION

class SummaryPanel {
    constructor() {
        this.orderData = null;
        this.isProcessing = false;
        this.init();
        this.ensureAppStateExists();
    }

    // Asegurar que appState existe
    ensureAppStateExists() {
        if (typeof window.appState === 'undefined') {
            console.log('Creating appState from SummaryPanel...');
            window.appState = {
                customerName: '',
                orderType: '',
                quantities: {},
                deliveryData: null,
                orderCode: '',
                queueType: '',
                turnNumber: 0,
                turnDisplay: '',
                currentView: 'summaryView',
                showView: function(viewId) {
                    console.log('Switching to view:', viewId);
                    document.querySelectorAll('.view').forEach(view => {
                        view.style.display = 'none';
                    });
                    const targetView = document.getElementById(viewId);
                    if (targetView) {
                        targetView.style.display = 'block';
                        this.currentView = viewId;
                        console.log('View switched successfully to:', viewId);
                    } else {
                        console.error('View not found:', viewId);
                    }
                }
            };
        }

        // Mantener compatibilidad
        if (!window.app || typeof window.app !== 'object' || window.app.tagName) {
            console.log('App object is DOM element or undefined, creating reference to appState');
            window.app = window.appState;
        }
    }

    init() {
        this.setupEventListeners();
        this.addAnimations();
        this.addStyles();
    }

    setupEventListeners() {
        // Listener para detectar cuando se muestra la vista
        const observer = new MutationObserver((mutations) => {
            mutations.forEach((mutation) => {
                if (mutation.target.id === 'summaryView' && 
                    mutation.target.style.display !== 'none') {
                    this.showSummary();
                }
            });
        });

        const summaryView = document.getElementById('summaryView');
        if (summaryView) {
            observer.observe(summaryView, { 
                attributes: true, 
                attributeFilter: ['style'] 
            });
        }

        // Usar event delegation para los botones que se crean dinámicamente
        document.addEventListener('click', (e) => {
            // Botón de confirmación
            if (e.target.id === 'confirmOrderBtn') {
                e.preventDefault();
                this.confirmOrder();
                return;
            }

            // Botones de eliminar productos - FIXED: usar event delegation
            if (e.target.classList.contains('remove-item-btn') || 
                e.target.closest('.remove-item-btn')) {
                e.preventDefault();
                e.stopPropagation();
                
                const removeBtn = e.target.classList.contains('remove-item-btn') ? 
                                 e.target : e.target.closest('.remove-item-btn');
                const itemId = removeBtn.getAttribute('data-item-id');
                
                console.log('Remove button clicked for item:', itemId);
                
                if (itemId) {
                    this.removeItem(itemId);
                } else {
                    console.error('No item ID found on remove button');
                    this.showAlert('Error: No se pudo identificar el producto', 'error');
                }
                return;
            }
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && e.target.classList.contains('btn')) {
                e.target.click();
            }
            
            if (e.key === 'Escape') {
                this.goBack();
            }
        });

        this.setupTouchFeedback();
    }

    setupTouchFeedback() {
        document.addEventListener('touchstart', (e) => {
            if (e.target.classList.contains('btn')) {
                e.target.style.transform = 'scale(0.95)';
            }
        });

        document.addEventListener('touchend', (e) => {
            if (e.target.classList.contains('btn')) {
                setTimeout(() => {
                    e.target.style.transform = '';
                }, 150);
            }
        });
    }

    addStyles() {
        const style = document.createElement('style');
        style.textContent = `
            /* Enhanced button styles */
            .btn-back {
                background: linear-gradient(135deg, #374151, #4b5563) !important;
                color: white !important;
                border: none !important;
                padding: 0.875rem 1.25rem !important;
                border-radius: 12px !important;
                cursor: pointer !important;
                transition: all 0.3s ease !important;
                box-shadow: 0 6px 20px rgba(55, 65, 81, 0.25) !important;
                display: flex !important;
                align-items: center !important;
                gap: 0.75rem !important;
                font-size: 0.95rem !important;
                font-weight: 600 !important;
                position: relative !important;
                overflow: hidden !important;
                min-width: 160px !important;
            }
            
            .btn-back::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
                transform: translateX(-100%);
                transition: transform 0.6s;
            }
            
            .btn-back:hover {
                background: linear-gradient(135deg, #1f2937, #374151) !important;
                transform: translateY(-2px) !important;
                box-shadow: 0 8px 30px rgba(31, 41, 55, 0.35) !important;
            }
            
            .btn-back:hover::before {
                transform: translateX(100%);
            }
            
            .back-icon {
                font-size: 1.25rem !important;
                font-weight: bold !important;
                transition: transform 0.3s ease !important;
            }
            
            .btn-back:hover .back-icon {
                transform: translateX(-3px) !important;
            }

            /* Enhanced secondary button (Volver a editar) */
            .btn-secondary {
                background: linear-gradient(135deg, #6b7280, #9ca3af) !important;
                color: white !important;
                border: none !important;
                padding: 0.875rem 1.5rem !important;
                border-radius: 12px !important;
                font-size: 1rem !important;
                font-weight: 600 !important;
                cursor: pointer !important;
                transition: all 0.3s ease !important;
                box-shadow: 0 6px 20px rgba(107, 114, 128, 0.25) !important;
                width: 100% !important;
                position: relative !important;
                overflow: hidden !important;
            }

            .btn-secondary::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.1), transparent);
                transform: translateX(-100%);
                transition: transform 0.6s;
            }

            .btn-secondary:hover {
                background: linear-gradient(135deg, #4b5563, #6b7280) !important;
                transform: translateY(-2px) !important;
                box-shadow: 0 8px 25px rgba(107, 114, 128, 0.35) !important;
            }

            .btn-secondary:hover::before {
                transform: translateX(100%);
            }

            .btn-secondary:active {
                transform: translateY(0) !important;
                box-shadow: 0 4px 15px rgba(107, 114, 128, 0.3) !important;
            }

            /* Enhanced primary button */
            .btn-primary {
                background: linear-gradient(135deg, #f59e0b, #d97706) !important;
                color: white !important;
                border: none !important;
                padding: 1rem 2rem !important;
                border-radius: 12px !important;
                font-size: 1.1rem !important;
                font-weight: 700 !important;
                cursor: pointer !important;
                transition: all 0.3s ease !important;
                box-shadow: 0 8px 25px rgba(245, 158, 11, 0.3) !important;
                position: relative !important;
                overflow: hidden !important;
                width: 100% !important;
            }

            .btn-primary::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.2), transparent);
                transform: translateX(-100%);
                transition: transform 0.6s;
            }

            .btn-primary:hover {
                background: linear-gradient(135deg, #d97706, #b45309) !important;
                transform: translateY(-3px) !important;
                box-shadow: 0 12px 35px rgba(245, 158, 11, 0.4) !important;
            }

            .btn-primary:hover::before {
                transform: translateX(100%);
            }

            .btn-primary:active {
                transform: translateY(-1px) !important;
                box-shadow: 0 6px 20px rgba(245, 158, 11, 0.4) !important;
            }

            .btn-primary.processing {
                background: linear-gradient(135deg, #6b7280, #9ca3af) !important;
                cursor: not-allowed !important;
                transform: none !important;
            }

            /* Compact totals section - ULTRA MINIMALIST */
            .totals-section {
                background: rgba(245, 158, 11, 0.08) !important;
                border: 1px solid rgba(245, 158, 11, 0.2) !important;
                border-radius: 8px !important;
                padding: 0.75rem !important;
                margin-top: 0.75rem !important;
            }

            .total-row {
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                padding: 0.25rem 0 !important;
                margin: 0 !important;
                font-size: 0.85rem !important;
            }

            .total-row:last-child {
                border-top: 1px solid rgba(245, 158, 11, 0.2) !important;
                padding-top: 0.5rem !important;
                margin-top: 0.25rem !important;
                font-size: 0.95rem !important;
            }

            .total-label {
                font-weight: 500 !important;
                color: #6b7280 !important;
            }

            .total-value {
                font-weight: 600 !important;
                color: #1f2937 !important;
            }

            .final-total .total-label {
                font-weight: 700 !important;
                color: #f59e0b !important;
            }

            .final-total .total-value {
                font-weight: 800 !important;
                color: #f59e0b !important;
            }

            /* Actions section - minimal spacing */
            .actions-section {
                padding: 1rem 0 0.5rem 0 !important;
                gap: 0.75rem !important;
                display: flex !important;
                flex-direction: column !important;
            }

            /* Compact sections spacing */
            .customer-info-section,
            .queue-info-section,
            .items-section,
            .delivery-section {
                margin-bottom: 0.75rem !important;
            }

            .customer-info-section h3,
            .queue-info-section h3,
            .items-section h3,
            .delivery-section h3 {
                font-size: 1rem !important;
                margin-bottom: 0.5rem !important;
                font-weight: 600 !important;
            }

            /* Enhanced delivery details layout */
            .delivery-details {
                background: rgba(16, 185, 129, 0.05) !important;
                border: 1px solid rgba(16, 185, 129, 0.15) !important;
                border-radius: 12px !important;
                padding: 1.25rem !important;
                margin-top: 0.5rem !important;
            }

            .detail-item {
                display: flex !important;
                justify-content: space-between !important;
                align-items: center !important;
                padding: 0.75rem 0 !important;
                border-bottom: 1px solid rgba(16, 185, 129, 0.1) !important;
                gap: 2rem !important;
                min-height: 2.5rem !important;
            }

            .detail-item:last-child {
                border-bottom: none !important;
            }

            .detail-label {
                font-weight: 600 !important;
                color: #059669 !important;
                font-size: 1rem !important;
                min-width: 140px !important;
                flex-shrink: 0 !important;
                text-align: left !important;
                line-height: 1.4 !important;
            }

            .detail-value {
                font-weight: 500 !important;
                color: #1f2937 !important;
                font-size: 1rem !important;
                text-align: right !important;
                flex: 1 !important;
                word-break: break-word !important;
                line-height: 1.4 !important;
            }

            /* Payment method special styling */
            .detail-item:last-child .detail-value {
                background: #059669 !important;
                color: white !important;
                padding: 0.5rem 1rem !important;
                border-radius: 25px !important;
                font-size: 0.9rem !important;
                font-weight: 600 !important;
                text-align: center !important;
                max-width: fit-content !important;
                margin-left: auto !important;
                line-height: 1.2 !important;
            }

            /* Ultra compact mobile */
            @media (max-width: 768px) {
                .container-sm {
                    padding: 0.5rem !important;
                }

                .summary-card {
                    padding: 0.75rem !important;
                }

                .totals-section {
                    padding: 0.5rem !important;
                    margin-top: 0.5rem !important;
                }

                .total-row {
                    padding: 0.15rem 0 !important;
                    font-size: 0.8rem !important;
                }

                .total-row:last-child {
                    padding-top: 0.3rem !important;
                    margin-top: 0.2rem !important;
                    font-size: 0.9rem !important;
                }

                .actions-section {
                    padding: 0.75rem 0 0.25rem 0 !important;
                    gap: 0.5rem !important;
                }

                .customer-info-section,
                .queue-info-section,
                .items-section,
                .delivery-section {
                    margin-bottom: 0.5rem !important;
                }

                .customer-info-section h3,
                .queue-info-section h3,
                .items-section h3,
                .delivery-section h3 {
                    font-size: 0.9rem !important;
                    margin-bottom: 0.3rem !important;
                }

                /* Compact queue badge */
                .queue-badge {
                    padding: 8px !important;
                    margin: 6px 0 !important;
                    border-radius: 10px !important;
                }

                .turn-display {
                    font-size: 24px !important;
                    margin-bottom: 2px !important;
                }

                .queue-icon-name {
                    font-size: 12px !important;
                }

                .queue-description {
                    font-size: 10px !important;
                    margin-top: 4px !important;
                }

                /* Compact order items */
                .order-item-row {
                    padding: 0.6rem !important;
                    margin-bottom: 0.4rem !important;
                    gap: 0.4rem !important;
                }

                .order-item-name {
                    font-size: 0.85rem !important;
                    margin-bottom: 0.1rem !important;
                }

                .item-category {
                    font-size: 0.75rem !important;
                    padding: 0.15rem 0.4rem !important;
                }

                .item-price {
                    font-size: 0.9rem !important;
                }

                .remove-item-btn {
                    width: 28px !important;
                    height: 28px !important;
                    font-size: 16px !important;
                }

                /* Compact delivery section for mobile */
                .delivery-details {
                    padding: 0.6rem !important;
                }

                .detail-item {
                    flex-direction: column !important;
                    align-items: flex-start !important;
                    gap: 0.2rem !important;
                    padding: 0.4rem 0 !important;
                    min-height: auto !important;
                }

                .detail-label {
                    min-width: auto !important;
                    font-size: 0.8rem !important;
                    margin-bottom: 0.1rem !important;
                }

                .detail-value {
                    text-align: left !important;
                    font-size: 0.85rem !important;
                    padding-left: 0.5rem !important;
                }

                .detail-item:last-child .detail-value {
                    padding: 0.3rem 0.6rem !important;
                    font-size: 0.75rem !important;
                    margin-left: 0 !important;
                    align-self: flex-start !important;
                }

                /* Compact customer info */
                .customer-details .detail-item {
                    padding: 0.3rem 0 !important;
                }

                .customer-details .detail-label {
                    font-size: 0.8rem !important;
                }

                .customer-details .detail-value {
                    font-size: 0.85rem !important;
                }

                .btn-primary {
                    padding: 0.75rem 1rem !important;
                    font-size: 0.95rem !important;
                }

                .btn-secondary {
                    padding: 0.75rem 1rem !important;
                    font-size: 0.95rem !important;
                }

                .btn-back {
                    padding: 0.6rem 1rem !important;
                    font-size: 0.85rem !important;
                    min-width: 120px !important;
                }
            }

            @media (max-width: 480px) {
                .totals-section {
                    padding: 0.5rem !important;
                }

                .total-row {
                    padding: 0.15rem 0 !important;
                    font-size: 0.75rem !important;
                }

                .total-row:last-child {
                    padding-top: 0.3rem !important;
                    font-size: 0.85rem !important;
                }

                .actions-section {
                    padding: 0.6rem 0 0.2rem 0 !important;
                    gap: 0.5rem !important;
                }

                .customer-info-section,
                .queue-info-section,
                .items-section,
                .delivery-section {
                    margin-bottom: 0.5rem !important;
                }

                .queue-badge {
                    padding: 8px !important;
                    margin: 6px 0 !important;
                }

                .turn-display {
                    font-size: 24px !important;
                    margin-bottom: 3px !important;
                }

                .container-sm {
                    padding: 0.5rem !important;
                }

                .summary-card {
                    padding: 0.75rem !important;
                }

                .delivery-details {
                    padding: 0.6rem !important;
                }

                .detail-item {
                    padding: 0.5rem 0 !important;
                }

                .detail-label {
                    font-size: 0.8rem !important;
                }

                .detail-value {
                    font-size: 0.85rem !important;
                    padding-left: 0.8rem !important;
                }

                .detail-item:last-child .detail-value {
                    font-size: 0.8rem !important;
                    padding: 0.3rem 0.6rem !important;
                }
            }

            /* Queue badge enhanced */
            .queue-badge {
                padding: 20px !important;
                border-radius: 16px !important;
                text-align: center !important;
                margin: 15px 0 !important;
                border: 3px solid !important;
                background: rgba(245, 158, 11, 0.1) !important;
                transition: all 0.3s ease !important;
                position: relative !important;
                overflow: hidden !important;
            }

            .queue-badge::before {
                content: '';
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
                animation: shimmer 3s ease-in-out infinite;
            }

            @keyframes shimmer {
                0%, 100% { transform: scale(0); opacity: 0; }
                50% { transform: scale(1); opacity: 1; }
            }

            .turn-display {
                font-size: 48px !important;
                font-weight: 900 !important;
                margin-bottom: 12px !important;
                text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.1) !important;
                position: relative !important;
                z-index: 2 !important;
            }

            .queue-icon-name {
                font-size: 18px !important;
                font-weight: 600 !important;
                position: relative !important;
                z-index: 2 !important;
            }

            .queue-icon {
                font-size: 24px !important;
                margin-right: 8px !important;
            }

            /* Enhanced order items */
            .order-item-row {
                display: flex !important;
                align-items: center !important;
                padding: 1rem !important;
                margin-bottom: 0.75rem !important;
                background: rgba(245, 158, 11, 0.03) !important;
                border: 1px solid rgba(245, 158, 11, 0.1) !important;
                border-radius: 12px !important;
                transition: all 0.3s ease !important;
                position: relative !important;
                gap: 0.75rem !important;
            }

            .order-item-row::before {
                content: '';
                position: absolute;
                left: 0;
                top: 0;
                width: 3px;
                height: 100%;
                background: #f59e0b;
                transform: scaleY(0);
                transition: transform 0.3s ease;
            }

            .order-item-row:hover {
                background: rgba(245, 158, 11, 0.08) !important;
                transform: translateX(4px) !important;
                box-shadow: 0 4px 15px rgba(245, 158, 11, 0.15) !important;
            }

            .order-item-row:hover::before {
                transform: scaleY(1);
            }

            .item-info {
                display: flex !important;
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 0.25rem !important;
                flex: 1 !important;
                min-width: 0 !important;
            }

            .order-item-name {
                font-weight: 600 !important;
                color: #1f2937 !important;
                margin-bottom: 0.25rem !important;
                font-size: 1rem !important;
                line-height: 1.2 !important;
            }

            .item-category {
                color: #6b7280 !important;
                font-size: 0.875rem !important;
                background: rgba(245, 158, 11, 0.1) !important;
                padding: 0.25rem 0.5rem !important;
                border-radius: 12px !important;
                text-transform: capitalize !important;
                font-weight: 500 !important;
            }

            .item-price {
                font-size: 1.1rem !important;
                font-weight: 700 !important;
                color: #f59e0b !important;
                white-space: nowrap !important;
                flex-shrink: 0 !important;
                margin-right: 8px !important;
            }

            .remove-item-btn {
                background: #ef4444 !important;
                color: white !important;
                border: none !important;
                border-radius: 50% !important;
                width: 32px !important;
                height: 32px !important;
                font-size: 18px !important;
                cursor: pointer !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                font-weight: bold !important;
                transition: all 0.2s ease !important;
                flex-shrink: 0 !important;
            }

            .remove-item-btn:hover {
                background: #dc2626 !important;
                transform: scale(1.1) !important;
                box-shadow: 0 2px 8px rgba(239, 68, 68, 0.4) !important;
            }

            /* Alert styles */
            .alert {
                position: fixed !important;
                top: 1rem !important;
                left: 50% !important;
                transform: translateX(-50%) !important;
                z-index: 9999 !important;
                padding: 1rem 2rem !important;
                border-radius: 12px !important;
                box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15) !important;
                font-weight: 600 !important;
                max-width: 90vw !important;
                text-align: center !important;
                transition: all 0.3s ease !important;
                backdrop-filter: blur(10px) !important;
            }

            .alert-success {
                background: rgba(16, 185, 129, 0.9) !important;
                color: white !important;
                border: 2px solid #10b981 !important;
            }

            .alert-error {
                background: rgba(239, 68, 68, 0.9) !important;
                color: white !important;
                border: 2px solid #ef4444 !important;
            }

            .alert-info {
                background: rgba(59, 130, 246, 0.9) !important;
                color: white !important;
                border: 2px solid #3b82f6 !important;
            }

            /* Success message styles */
            .success-message {
                text-align: center !important;
                padding: 2rem !important;
                background: linear-gradient(135deg, rgba(16, 185, 129, 0.1), rgba(34, 197, 94, 0.1)) !important;
                border-radius: 16px !important;
                border: 2px solid #10b981 !important;
                margin-bottom: 2rem !important;
            }

            .success-icon {
                font-size: 4rem !important;
                margin-bottom: 1rem !important;
            }

            .success-title {
                font-size: 2rem !important;
                font-weight: 800 !important;
                color: #065f46 !important;
                margin-bottom: 0.5rem !important;
            }

            .success-subtitle {
                color: #6b7280 !important;
                margin-bottom: 1.5rem !important;
            }

            .turn-display-success {
                margin: 20px 0 !important;
                padding: 25px !important;
                border-radius: 16px !important;
                border: 3px solid !important;
                position: relative !important;
                overflow: hidden !important;
            }

            .turn-display-success::before {
                content: '';
                position: absolute;
                top: -50%;
                left: -50%;
                width: 200%;
                height: 200%;
                background: radial-gradient(circle, rgba(255, 255, 255, 0.2) 0%, transparent 70%);
                animation: pulse 2s ease-in-out infinite;
            }

            @keyframes pulse {
                0%, 100% { transform: scale(0.8); opacity: 0; }
                50% { transform: scale(1.2); opacity: 1; }
            }

            .order-code {
                font-size: 1.2rem !important;
                font-weight: 600 !important;
                color: #4b5563 !important;
                margin: 1rem 0 !important;
            }
        `;
        document.head.appendChild(style);
    }

    addAnimations() {
        const summaryView = document.getElementById('summaryView');
        if (summaryView) {
            summaryView.style.opacity = '0';
            summaryView.style.transform = 'translateY(20px)';
        }
    }

    showSummary() {
        console.log('=== SHOWING SUMMARY ===');
        
        // Verificar que tenemos todos los datos necesarios
        if (!window.appState) {
            console.error('AppState not found!');
            this.showError('Error: No se encontraron los datos del pedido');
            return;
        }

        const { customerName, orderType, quantities, deliveryData } = window.appState;
        
        console.log('AppState data:', { customerName, orderType, quantities, deliveryData });

        if (!customerName) {
            console.error('Customer name missing');
            this.showError('Error: Falta el nombre del cliente');
            return;
        }

        if (!quantities || Object.keys(quantities).length === 0) {
            console.error('No items selected');
            this.showError('Error: No se han seleccionado productos');
            return;
        }

        if (orderType === 'delivery' && !deliveryData) {
            console.error('Delivery data missing for delivery order');
            this.showError('Error: Faltan los datos de entrega');
            return;
        }

        // Construir y mostrar el resumen
        this.buildSummary();
        this.animateEntrance();
    }

    buildSummary() {
        console.log('Building enhanced summary...');
        
        const summaryView = document.getElementById('summaryView');
        if (!summaryView) {
            console.error('Summary view not found');
            return;
        }

        const { customerName, orderType, quantities, deliveryData } = window.appState;
        
        // Obtener items del menú
        const menuItems = window.menuItems || [];
        const selectedItems = menuItems.filter(item => quantities[item.id] > 0)
                                      .map(item => ({
                                          ...item,
                                          quantity: quantities[item.id],
                                          subtotal: item.price * quantities[item.id]
                                      }));

        const subtotal = selectedItems.reduce((sum, item) => sum + item.subtotal, 0);
        const deliveryFee = orderType === 'delivery' ? 3000 : 0;
        const total = subtotal + deliveryFee;

        // Generar código de pedido
        const orderCode = this.generateOrderCode();
        window.appState.orderCode = orderCode;

        // Construir HTML del resumen mejorado
        const summaryHTML = `
            <div class="container-sm">
                <div class="back-navigation">
                    <button class="btn-back" onclick="goBack()">
                        <span class="back-icon">←</span>
                        <span class="back-text">Volver</span>
                    </button>
                </div>
                
                <div class="summary-card">
                    <div class="summary-header">
                        <div class="order-icon">📄</div>
                        <h1>Resumen del Pedido</h1>
                        <div class="order-code-display">
                            <span class="order-code-label">Código:</span>
                            <span class="order-code-value">${orderCode}</span>
                        </div>
                    </div>
                    
                    <div class="customer-info-section">
                        <h3>📋 Información del Cliente</h3>
                        <div class="customer-details">
                            <div class="detail-item">
                                <span class="detail-label">Nombre:</span>
                                <span class="detail-value">${customerName}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Tipo de pedido:</span>
                                <span class="detail-value">${orderType === 'physical' ? 'Pedido en local' : 'Pedido a domicilio'}</span>
                            </div>
                        </div>
                    </div>

                    ${this.buildQueueSection(selectedItems)}
                    
                    <div class="items-section">
                        <h3>🍽️ Productos Seleccionados</h3>
                        <div class="items-list">
                            ${selectedItems.map(item => `
                                <div class="order-item-row" data-item-id="${item.id}">
                                    <div class="item-info">
                                        <div class="order-item-name">${item.quantity}x ${item.name}</div>
                                        <div class="item-category">${this.getCategoryName(item.category)}</div>
                                    </div>
                                    <div class="item-price">${this.formatCurrency(item.subtotal)}</div>
                                    <button class="remove-item-btn" data-item-id="${item.id}" title="Eliminar producto">
                                        ×
                                    </button>
                                </div>
                            `).join('')}
                        </div>
                        
                        <div class="totals-section">
                            <div class="total-row">
                                <span class="total-label">Subtotal:</span>
                                <span class="total-value">${this.formatCurrency(subtotal)}</span>
                            </div>
                            ${deliveryFee > 0 ? `
                                <div class="total-row">
                                    <span class="total-label">Envío:</span>
                                    <span class="total-value">${this.formatCurrency(deliveryFee)}</span>
                                </div>
                            ` : ''}
                            <div class="total-row final-total">
                                <span class="total-label">Total:</span>
                                <span class="total-value">${this.formatCurrency(total)}</span>
                            </div>
                        </div>
                    </div>
                    
                    ${deliveryData ? this.buildDeliverySection(deliveryData) : ''}
                    
                    <div class="actions-section">
                        <button type="button" class="btn-secondary" onclick="goBack()">
                            Volver a Editar
                        </button>
                        <button type="button" id="confirmOrderBtn" class="btn-primary">
                            ✅ Confirmar Pedido
                        </button>
                    </div>
                </div>
            </div>
        `;

        summaryView.innerHTML = summaryHTML;
        console.log('Enhanced summary HTML built successfully');
        
        // Debug: verificar que los botones de eliminar se crearon correctamente
        setTimeout(() => {
            const removeButtons = summaryView.querySelectorAll('.remove-item-btn');
            console.log('Remove buttons created:', removeButtons.length);
            removeButtons.forEach((btn, index) => {
                console.log(`Button ${index}: ID = ${btn.getAttribute('data-item-id')}`);
            });
        }, 100);
    }

    buildQueueSection(items) {
    console.log('=== BUILDING QUEUE SECTION ===');
    
    // Determinar si es pedido de admin o cliente
    const isAdminOrder = window.appState?.adminOrder === true;
    
    let queueType = isAdminOrder ? 'local' : 'web';
    let queueColor = isAdminOrder ? '#3b82f6' : '#10b981'; // Azul para local, verde para digital
    let queueIcon = isAdminOrder ? '🏪' : '🌐';
    let turnPrefix = isAdminOrder ? 'L' : 'W';
    
    console.log('Queue type:', queueType);
    
    // Obtener número de turno real
    this.getNextTurnNumber(queueType).then(turnNumber => {
        const turnDisplay = `${turnPrefix}/${turnNumber}`;
        
        if (window.appState) {
            window.appState.queueType = queueType;
            window.appState.turnDisplay = turnDisplay;
            window.appState.turnNumber = turnNumber;
        }
        
        // Actualizar la vista con el turno real
        const turnDisplayElement = document.querySelector('.turn-display');
        if (turnDisplayElement) {
            turnDisplayElement.textContent = turnDisplay;
        }
    }).catch(error => {
        console.error('Error getting turn number:', error);
    });
    
    const tempTurnDisplay = `${turnPrefix}/...`;
    
    if (window.appState) {
        window.appState.queueType = queueType;
        window.appState.turnDisplay = tempTurnDisplay;
    }
    
    const queueNames = {
        'local': 'Pedido en Local',
        'web': 'Pedido Web'
    };
    
    const queueDescriptions = {
        'local': 'Realizado por el administrador',
        'web': 'Realizado por el cliente'
    };
    
    return `
        <div class="queue-info-section">
            <h3>🎯 Turno de Preparación</h3>
            <div class="queue-badge" style="background-color: ${queueColor}20; border-color: ${queueColor}; color: ${queueColor};">
                <div class="turn-display">${tempTurnDisplay}</div>
                <div class="queue-icon-name">
                    <span class="queue-icon">${queueIcon}</span>
                    <span class="queue-name">${queueNames[queueType]}</span>
                </div>
            </div>
            <div class="queue-description" style="text-align: center; color: #666; font-size: 14px; margin-top: 10px;">
                ${queueDescriptions[queueType]}
            </div>
        </div>
    `;
}

    async getNextTurnNumber(queueType) {
        try {
            const response = await fetch('api/get_next_turn.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ queue_type: queueType })
            });

            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }

            const result = await response.json();
            
            if (result.success) {
                return result.turn_number;
            } else {
                throw new Error(result.error || 'Error getting turn number');
            }
        } catch (error) {
            console.error('Error fetching turn number:', error);
            // Fallback: devolver un número simulado para la vista previa
            return Math.floor(Math.random() * 50) + 1;
        }
    }

    getCategoryName(category) {
        const names = {
            'bunuelos': 'Tradicional',
            'buñuelos': 'Tradicional', 
            'tradicionales': 'Tradicional',
            'tradicional': 'Tradicional',
            'especiales': 'Especial',
            'especial': 'Especial',
            'bebidas': 'Bebida',
            'mixtos': 'Mixto'
        };
        return names[category] || category || 'Producto';
    }

    buildDeliverySection(deliveryData) {
        console.log('Building delivery section with data:', deliveryData);
        
        // Determinar el nombre del receptor - verificar múltiples campos posibles
        const receiverName = deliveryData.fullName || 
                            deliveryData['nombre-completo'] ||  // Campo con guión
                            deliveryData.nombreCompleto ||     // Campo camelCase
                            deliveryData['full-name'] ||       // Campo en inglés con guión
                            deliveryData.receiverName || 
                            deliveryData.customerName || 
                            deliveryData.name || 
                            deliveryData.nombre ||             // Campo en español
                            window.appState?.customerName || 
                            'No especificado';
        
        console.log('Receiver name determined:', receiverName);
        console.log('Available deliveryData keys:', Object.keys(deliveryData));
        
        return `
            <div class="delivery-section">
                <h3>🚚 Información de Entrega</h3>
                <div class="delivery-details">
                    <div class="detail-item">
                        <span class="detail-label">Nombre:</span>
                        <span class="detail-value">${receiverName}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Dirección:</span>
                        <span class="detail-value">${deliveryData.address || deliveryData.direccion || 'No especificada'}, ${deliveryData.neighborhood || deliveryData.barrio || 'No especificado'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Teléfono:</span>
                        <span class="detail-value">${deliveryData.phone || deliveryData.telefono || 'No especificado'}</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Pago:</span>
                        <span class="detail-value">${this.getPaymentMethodText(deliveryData.paymentMethod || deliveryData.metodoPago)}</span>
                    </div>
                </div>
            </div>
        `;
    }

    getPaymentMethodText(method) {
        const methods = {
            'cash': 'Efectivo',
            'transfer': 'Transferencia',
            'whatsapp': 'WhatsApp'
        };
        return methods[method] || method || 'Efectivo';
    }

    animateEntrance() {
        const summaryView = document.getElementById('summaryView');
        if (summaryView) {
            summaryView.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            summaryView.style.opacity = '1';
            summaryView.style.transform = 'translateY(0)';

            // Animar elementos internos
            const sections = summaryView.querySelectorAll('.summary-card > *');
            sections.forEach((section, index) => {
                section.style.opacity = '0';
                section.style.transform = 'translateY(30px)';
                
                setTimeout(() => {
                    section.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                    section.style.opacity = '1';
                    section.style.transform = 'translateY(0)';
                }, index * 150);
            });

            // Animar elementos de productos
            setTimeout(() => {
                const orderItems = summaryView.querySelectorAll('.order-item-row');
                orderItems.forEach((item, index) => {
                    item.style.opacity = '0';
                    item.style.transform = 'translateX(-20px)';
                    
                    setTimeout(() => {
                        item.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
                        item.style.opacity = '1';
                        item.style.transform = 'translateX(0)';
                    }, index * 100);
                });
            }, 500);
        }
    }

    async confirmOrder() {
    if (this.isProcessing) {
        console.log('Order already being processed, please wait...');
        return;
    }

    console.log('=== CONFIRMING ORDER ===');
    this.isProcessing = true;
    
    try {
        // Mostrar loading
        this.setLoadingState(true);
        
        // Preparar datos del pedido
        const orderData = this.prepareOrderData();
        console.log('Order data prepared:', orderData);
        
        // Enviar pedido
        const response = await fetch('api/orders_create.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(orderData)
        });
        
        console.log('Response status:', response.status);
        console.log('Response headers:', [...response.headers.entries()]);
        
        // Siempre intentar obtener el texto de respuesta primero
        const responseText = await response.text();
        console.log('Response text:', responseText);
        
        if (!response.ok) {
            // Intentar parsear como JSON para obtener detalles del error
            let errorMessage = `HTTP error! status: ${response.status}`;
            let errorData = null;
            
            try {
                errorData = JSON.parse(responseText);
                if (errorData.error) {
                    errorMessage = errorData.error;
                    if (errorData.debug_info) {
                        console.error('Debug info:', errorData.debug_info);
                    }
                }
            } catch (parseError) {
                console.error('Could not parse error response as JSON:', parseError);
                console.error('Raw response:', responseText);
            }
            
            // MANEJO ESPECIAL PARA RATE LIMITING
            if (response.status === 429 && errorData && errorData.error === 'RATE_LIMIT_EXCEEDED') {
                console.log('Rate limit exceeded, showing improved UI');
                
                // Verificar si existe la interfaz mejorada
                if (window.rateLimitUI) {
                    window.rateLimitUI.showRateLimitModal({
                        expires_at: errorData.expires_at,
                        remaining_minutes: errorData.remaining_minutes,
                        message: errorData.message
                    });
                } else {
                    // Fallback si no está cargada la interfaz mejorada
                    alert('Has alcanzado el límite de 3 pedidos por hora. Intenta nuevamente en 1 hora.');
                }
                
                return; // Salir sin lanzar error
            }
            
            throw new Error(errorMessage);
        }
        
        // Parsear respuesta exitosa
        let result;
        try {
            result = JSON.parse(responseText);
        } catch (parseError) {
            console.error('Could not parse success response as JSON:', parseError);
            console.error('Raw response:', responseText);
            throw new Error('Invalid response format from server');
        }
        
        console.log('Order creation response:', result);
        
        if (!result.success) {
            // Verificar si es un error de rate limiting en respuesta exitosa
            if (result.error === 'RATE_LIMIT_EXCEEDED') {
                if (window.rateLimitUI) {
                    window.rateLimitUI.showRateLimitModal({
                        expires_at: result.expires_at,
                        remaining_minutes: result.remaining_minutes,
                        message: result.message
                    });
                } else {
                    alert('Has alcanzado el límite de 3 pedidos por hora. Intenta nuevamente en 1 hora.');
                }
                return;
            }
            
            throw new Error(result.error || 'Error al crear el pedido');
        }
        
        // Extraer información del resultado
        const responseData = result.data || result;
        const orderCode = responseData.order_code || window.appState.orderCode;
        const queueInfo = responseData.queue_info || {};
        const turnNumber = responseData.turn_number || 1;
        const turnDisplay = responseData.turn_display || 'T/1';
        
        // Actualizar appState con los datos del servidor
        if (window.appState) {
            window.appState.orderCode = orderCode;
            window.appState.queueType = responseData.queue_type || 'tradicionales';
            window.appState.turnNumber = turnNumber;
            window.appState.turnDisplay = turnDisplay;
            window.appState.queueInfo = queueInfo;
        }
        
        // Generar y descargar ticket automáticamente
        await this.generateImageTicket(responseData);
        
        // Mostrar confirmación exitosa
        await this.showOrderSuccess(result);
        
        // Reiniciar después de 5 segundos
        setTimeout(() => {
            this.resetAppImmediately();
        }, 5000);
        
    } catch (error) {
        console.error('Error confirming order:', error);
        
        // No mostrar error si ya se manejó el rate limiting
        if (!error.message.includes('RATE_LIMIT_EXCEEDED')) {
            this.showError(`Error al confirmar el pedido: ${error.message}`);
        }
    } finally {
        this.isProcessing = false;
        this.setLoadingState(false);
    }
}

    async printDeliveryTicket(orderId) {
    try {
        console.log('Sending print request for order:', orderId);
        
        // Obtener CSRF token si existe
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        
        const response = await fetch('api/print_ticket.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                action: 'print_order',
                order_id: orderId,
                csrf_token: csrfToken
            })
        });
        
        const result = await response.json();
        
        if (result.success) {
            console.log('Ticket sent to printer successfully');
            this.showAlert('Ticket enviado a impresora', 'success');
        } else {
            console.error('Print error:', result.error);
            this.showAlert('Advertencia: No se pudo imprimir el ticket', 'warning');
        }
        
    } catch (error) {
        console.error('Error printing delivery ticket:', error);
        // No bloquear el flujo si falla la impresión
        this.showAlert('Advertencia: Error al imprimir ticket', 'warning');
    }
}


   prepareOrderData() {
    const { customerName, orderType, quantities, deliveryData, orderCode } = window.appState;
    
    console.log('Preparing order data with:', { customerName, orderType, quantities, deliveryData, orderCode });
    
    // Verificar que tenemos los datos básicos
    if (!customerName || customerName.trim() === '') {
        throw new Error('El nombre del cliente es requerido');
    }
    
    if (!orderType || !['physical', 'delivery'].includes(orderType)) {
        throw new Error('Tipo de pedido inválido');
    }
    
    if (!quantities || Object.keys(quantities).length === 0) {
        throw new Error('No se han seleccionado productos');
    }
    
    // Obtener items seleccionados - MEJORADO con múltiples fuentes
    let menuItems = window.menuItems || window.appState?.menuItems || [];
    
    // Si no hay menuItems, intentar obtenerlos de menuPanel
    if (menuItems.length === 0 && window.menuPanel && window.menuPanel.menuItems) {
        console.log('⚠️ Obteniendo menuItems desde menuPanel');
        menuItems = window.menuPanel.menuItems;
    }
    
    // Si aún no hay menuItems, intentar obtenerlos de phpMenuItems
    if (menuItems.length === 0 && window.phpMenuItems) {
        console.log('⚠️ Obteniendo menuItems desde phpMenuItems');
        menuItems = window.phpMenuItems.map(item => ({
            id: item.id,
            name: item.nombre,
            description: item.descripcion || '',
            price: parseFloat(item.precio),
            category: item.categoria
        }));
    }
    
    console.log('📦 Available menu items:', menuItems);
    console.log('📦 Menu items count:', menuItems.length);
    console.log('📦 Menu items IDs:', menuItems.map(i => i.id));
    
    if (menuItems.length === 0) {
        throw new Error('No hay productos disponibles en el menú. Por favor recarga la página.');
    }
    
    // Verificar que todos los productos en quantities existen en menuItems
    const selectedItemIds = Object.keys(quantities).filter(id => quantities[id] > 0);
    console.log('🔍 Selected item IDs from quantities:', selectedItemIds);
    
    const missingItems = [];
    selectedItemIds.forEach(itemId => {
        const found = menuItems.find(item => item.id === itemId);
        if (!found) {
            console.error(`❌ Item not found in menuItems: ${itemId}`);
            missingItems.push(itemId);
        } else {
            console.log(`✅ Item found: ${itemId} = ${found.name}`);
        }
    });
    
    if (missingItems.length > 0) {
        throw new Error(`Los siguientes productos no están disponibles: ${missingItems.join(', ')}. Por favor recarga la página e intenta nuevamente.`);
    }
    
    // Construir items seleccionados
    const selectedItems = menuItems
        .filter(item => quantities[item.id] > 0)
        .map(item => {
            const quantity = quantities[item.id];
            const subtotal = item.price * quantity;
            
            console.log(`📝 Processing item: ${item.id} (${item.name})`);
            console.log(`   - Price: ${item.price}, Qty: ${quantity}, Subtotal: ${subtotal}`);
            
            return {
                id: item.id,
                name: item.name,
                price: item.price,
                quantity: quantity,
                subtotal: subtotal
            };
        });
    
    console.log('✅ Selected items for order:', selectedItems);
    
    if (selectedItems.length === 0) {
        throw new Error('No se han seleccionado productos válidos');
    }
    
    const subtotal = selectedItems.reduce((sum, item) => sum + item.subtotal, 0);
    const deliveryFee = orderType === 'delivery' ? 2000 : 0;
    const total = subtotal + deliveryFee;
    
    console.log('💰 Order totals:', { subtotal, deliveryFee, total });
    
    // Match the exact field names expected by PHP (orders_create.php)
    const orderData = {
        customerName: customerName,  // PHP expects 'customerName'
        orderType: orderType,        // PHP expects 'orderType'  
        items: selectedItems,        // PHP expects 'items'
        total: total
    };
    
    // Agregar datos de entrega si es necesario
    if (orderType === 'delivery' && deliveryData) {
        orderData.deliveryData = deliveryData;  // PHP expects 'deliveryData'
    }
    
    console.log('📤 Final order data to send:', orderData);
    return orderData;
}

    async generateImageTicket(orderData) {
        try {
            console.log('Generating image ticket...', orderData);
            
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d');
            
            canvas.width = 400;
            canvas.height = 750;
            
            // Fondo blanco
            ctx.fillStyle = '#ffffff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            
            let y = 40;
            const lineHeight = 25;
            const margin = 20;
            
            ctx.fillStyle = '#000000';
            ctx.textAlign = 'center';
            
            // Título
            ctx.font = 'bold 22px Arial';
            ctx.fillText('EL REY DE LOS BUÑUELOS', canvas.width / 2, y);
            y += lineHeight + 15;
            
            // Fecha y hora
            const date = new Date().toLocaleString('es-CO', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit'
            });
            
            ctx.font = '16px Arial';
            ctx.fillText(date, canvas.width / 2, y);
            y += lineHeight + 10;
            
            // Ticket de pedido
            ctx.font = 'bold 18px Arial';
            ctx.fillText('TICKET DE PEDIDO', canvas.width / 2, y);
            y += lineHeight + 15;
            
            // Línea separadora
            ctx.fillRect(margin, y, canvas.width - (margin * 2), 2);
            y += 25;
            
            ctx.font = '16px Arial';
            ctx.textAlign = 'left';
            
            const customerName = (window.appState && window.appState.customerName) || 'Cliente';
            const orderType = (window.appState && window.appState.orderType) || 'physical';
            const turnDisplay = orderData.turn_display || window.appState?.turnDisplay || 'T/1';
            
            // Información del pedido
            ctx.fillText(`Cliente: ${customerName}`, margin, y);
            y += lineHeight;
            ctx.fillText(`Tipo: ${orderType === 'physical' ? 'En local' : 'A domicilio'}`, margin, y);
            y += lineHeight;
            ctx.fillText(`Turno: ${turnDisplay}`, margin, y);
            y += lineHeight;
            ctx.fillText(`Código: ${orderData.order_code}`, margin, y);
            y += lineHeight + 20;
            
            // Línea separadora
            ctx.fillRect(margin, y, canvas.width - (margin * 2), 1);
            y += 20;
            
            // Título de productos
            ctx.font = 'bold 18px Arial';
            ctx.textAlign = 'center';
            ctx.fillText('PEDIDO', canvas.width / 2, y);
            y += lineHeight + 5;
            
            // Línea separadora
            ctx.fillRect(margin, y, canvas.width - (margin * 2), 1);
            y += 15;
            
            // Productos
            ctx.font = '14px Arial';
            ctx.textAlign = 'left';
            
            const items = this.getOrderItems();
            let total = 0;
            
            items.forEach(item => {
                const itemTotal = item.price * item.quantity;
                total += itemTotal;
                
                // Cantidad y nombre
                const itemText = `${item.quantity}x ${item.name}`;
                ctx.fillText(itemText, margin, y);
                
                // Precio alineado a la derecha
                ctx.textAlign = 'right';
                ctx.fillText(this.formatCurrency(itemTotal), canvas.width - margin, y);
                ctx.textAlign = 'left';
                
                y += lineHeight;
            });
            
            y += 10;
            
            // Línea separadora
            ctx.fillRect(margin, y, canvas.width - (margin * 2), 1);
            y += 20;
            
            // Total
            ctx.font = 'bold 18px Arial';
            ctx.fillText('TOTAL:', margin, y);
            ctx.textAlign = 'right';
            ctx.fillText(this.formatCurrency(total), canvas.width - margin, y);
            ctx.textAlign = 'left';
            y += lineHeight + 20;
            
            // Información de entrega si existe
            if (window.appState && window.appState.deliveryData) {
                const data = window.appState.deliveryData;
                
                // Determinar el nombre del receptor
                const receiverName = data.fullName || 
                                   data.receiverName || 
                                   data.customerName || 
                                   data.name || 
                                   window.appState?.customerName || 
                                   'No especificado';
                
                // Línea separadora
                ctx.fillRect(margin, y, canvas.width - (margin * 2), 1);
                y += 20;
                
                ctx.font = 'bold 16px Arial';
                ctx.textAlign = 'center';
                ctx.fillText('INFORMACIÓN DE ENTREGA', canvas.width / 2, y);
                y += lineHeight + 5;
                
                ctx.font = '14px Arial';
                ctx.textAlign = 'left';
                
                ctx.fillText(`Receptor: ${receiverName}`, margin, y);
                y += lineHeight;
                ctx.fillText(`Teléfono: ${data.phone || 'No especificado'}`, margin, y);
                y += lineHeight;
                ctx.fillText(`Dirección: ${data.address || 'No especificada'}`, margin, y);
                y += lineHeight;
                ctx.fillText(`Barrio: ${data.neighborhood || 'No especificado'}`, margin, y);
                y += lineHeight;
                
                if (data.references) {
                    ctx.fillText(`Referencias: ${data.references}`, margin, y);
                    y += lineHeight;
                }
                
                const paymentMethods = {
                    'transfer': 'Transferencia',
                    'cash': 'Efectivo',
                    'whatsapp': 'WhatsApp'
                };
                ctx.fillText(`Pago: ${paymentMethods[data.paymentMethod] || data.paymentMethod || 'No especificado'}`, margin, y);
                y += lineHeight + 10;
            }
            
            // Línea separadora final
            ctx.fillRect(margin, y, canvas.width - (margin * 2), 2);
            y += 20;
            
            // Mensaje final
            ctx.font = 'bold 16px Arial';
            ctx.textAlign = 'center';
            ctx.fillText('¡Gracias por tu pedido!', canvas.width / 2, y);
            
            // Convertir canvas a imagen y descargar
            const downloadPromise = new Promise((resolve, reject) => {
                try {
                    canvas.toBlob((blob) => {
                        if (!blob) {
                            reject(new Error('Error al generar la imagen'));
                            return;
                        }
                        
                        const url = URL.createObjectURL(blob);
                        const link = document.createElement('a');
                        link.href = url;
                        link.download = `ticket-${turnDisplay.replace('/', '-')}-${orderData.order_code}.png`;
                        
                        // Forzar descarga
                        document.body.appendChild(link);
                        link.click();
                        document.body.removeChild(link);
                        URL.revokeObjectURL(url);
                        
                        console.log('Image ticket downloaded successfully');
                        resolve();
                    }, 'image/png', 1.0);
                } catch (error) {
                    reject(error);
                }
            });
            
            await downloadPromise;
            this.showAlert('Ticket descargado automáticamente', 'success');
            
        } catch (error) {
            console.error('Error generating image ticket:', error);
            this.showAlert('Error al generar ticket en imagen: ' + error.message, 'error');
        }
    }

    getOrderItems() {
        let menuItems = window.menuItems;
        
        if (!menuItems && window.menuPanel && window.menuPanel.menuItems) {
            menuItems = window.menuPanel.menuItems;
        }
        
        if (!menuItems) {
            console.error('No menuItems found anywhere!');
            return [];
        }
        
        const quantities = (window.appState && window.appState.quantities) || {};
        
        const result = menuItems.filter(item => quantities[item.id] > 0)
                                .map(item => ({
                                    ...item,
                                    quantity: quantities[item.id]
                                }));
        
        return result;
    }

    async showOrderSuccess(result) {
        const summaryView = document.getElementById('summaryView');
        if (!summaryView) return;

        // Extraer datos de la respuesta
        const responseData = result.data || result;
        const orderCode = responseData.order_code || window.appState.orderCode;
        const total = responseData.total;
        const queueInfo = responseData.queue_info || {};
        const turnDisplay = responseData.turn_display || window.appState?.turnDisplay || 'T/1';
        const queueType = responseData.queue_type || window.appState?.queueType || 'tradicionales';

        const queueColors = {
            'tradicionales': '#10b981',
            'especiales': '#8b5cf6',
            'mixtos': '#f59e0b'
        };

        const queueNames = {
            'tradicionales': 'Turno Tradicionales',
            'especiales': 'Turno Especiales',
            'mixtos': 'Turno Mixtos'
        };

        const queueColor = queueColors[queueType] || '#10b981';
        const queueName = queueNames[queueType] || 'Turno Tradicionales';

        const successHTML = `
            <div class="container-sm">
                <div class="success-message">
                    <div class="success-icon">✅</div>
                    <h2 class="success-title">¡Pedido Confirmado!</h2>
                    <p class="success-subtitle">Tu pedido ha sido procesado exitosamente</p>
                    
                    <div class="turn-display-success" style="background-color: ${queueColor}20; border-color: ${queueColor}; color: ${queueColor};">
                        <div style="font-size: 48px; font-weight: bold; margin-bottom: 8px; position: relative; z-index: 2;">${turnDisplay}</div>
                        <div style="font-size: 18px; font-weight: bold; position: relative; z-index: 2;">${queueName}</div>
                    </div>
                    
                    <div class="order-code">Código: ${orderCode}</div>
                    <div class="order-code">Cliente: ${window.appState.customerName}</div>
                    ${total ? `<div class="order-code">Total: ${this.formatCurrency(total)}</div>` : ''}
                    
                    <div style="margin: 15px 0; color: #10b981; font-weight: 600;">
                        📱 Ticket descargado automáticamente
                    </div>
                    
                    <div style="margin-top: 20px;">
                        <button onclick="window.summaryPanel.resetAppImmediately()" class="btn-primary">
                            Hacer Nuevo Pedido
                        </button>
                    </div>
                </div>
            </div>
        `;

        summaryView.innerHTML = successHTML;
        
        // Animar entrada
        setTimeout(() => {
            const successMessage = summaryView.querySelector('.success-message');
            if (successMessage) {
                successMessage.style.opacity = '0';
                successMessage.style.transform = 'scale(0.8)';
                successMessage.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                
                setTimeout(() => {
                    successMessage.style.opacity = '1';
                    successMessage.style.transform = 'scale(1)';
                }, 100);
            }
        }, 100);
    }

    resetAppImmediately() {
        console.log('Resetting app immediately for new order');
        
        if (window.appState) {
            window.appState.orderType = '';
            window.appState.customerName = '';
            window.appState.quantities = {};
            window.appState.deliveryData = null;
            window.appState.orderCode = '';
            window.appState.queueType = '';
            window.appState.turnNumber = 0;
            window.appState.turnDisplay = '';
            window.appState.queueInfo = null;
        }
        
        // Reset forms
        const forms = ['customerForm', 'deliveryForm'];
        forms.forEach(formId => {
            const form = document.getElementById(formId);
            if (form) form.reset();
        });
        
        // Reset quantity displays
        document.querySelectorAll('.quantity-display').forEach(el => {
            el.textContent = '0';
        });
        
        // Reset panels
        if (window.menuPanel) {
            window.menuPanel.reset();
        }
        
        if (window.deliveryPanel) {
            window.deliveryPanel.reset();
        }
        
        if (window.customerInfoPanel) {
            window.customerInfoPanel.reset();
        }
        
        this.isProcessing = false;
        
        // Go back to order type selection
        if (window.appState && window.appState.showView) {
            window.appState.showView('orderTypeView');
        }
        
        this.showAlert('¡Listo para un nuevo pedido!', 'success');
    }

    removeItem(itemId) {
    console.log('=== REMOVING ITEM ===');
    console.log('Item ID to remove:', itemId);
    
    if (!window.appState || !window.appState.quantities) {
        console.error('appState or quantities not found');
        this.showAlert('Error: No se encontró el estado de la aplicación', 'error');
        return;
    }
    
    console.log('Current appState.quantities:', window.appState.quantities);
    
    // Verificar que el item existe
    if (!(itemId in window.appState.quantities)) {
        console.error('Item not found in quantities:', itemId);
        console.log('Available items:', Object.keys(window.appState.quantities));
        this.showAlert('Producto no encontrado en el pedido', 'error');
        return;
    }
    
    // Obtener el nombre del producto
    const menuItems = window.menuItems || [];
    const item = menuItems.find(menuItem => menuItem.id === itemId);
    const itemName = item ? item.name : 'este producto';
    
    // Confirmar eliminación
    if (!confirm(`¿Estás seguro de que quieres eliminar "${itemName}" del pedido?`)) {
        console.log('User cancelled removal');
        return;
    }
    
    // Eliminar del appState
    delete window.appState.quantities[itemId];
    console.log('Updated appState.quantities:', window.appState.quantities);
    
    // Sincronizar con menuPanel si existe
    if (window.menuPanel && typeof window.menuPanel.updateQuantity === 'function') {
        console.log('Syncing with menuPanel');
        try {
            // Resetear la cantidad a 0 en el menú
            window.menuPanel.quantities[itemId] = 0;
            window.menuPanel.updateQuantityDisplay(itemId, 0);
        } catch (error) {
            console.warn('Error syncing with menuPanel:', error);
        }
    }
    
    // Verificar si quedan productos
    const remainingItems = this.getOrderItems();
    console.log('Remaining items after removal:', remainingItems.length);
    
    if (remainingItems.length === 0) {
        this.showAlert('No hay productos en el pedido. Redirigiendo al menú...', 'info');
        setTimeout(() => {
            // Navegar al menú
            if (window.appState && window.appState.showView) {
                window.appState.showView('menuView');
            }
        }, 2000);
        return;
    }
    
    // Regenerar el resumen completo
    console.log('Regenerating complete summary');
    this.buildSummary();
    
    this.showAlert(`${itemName} eliminado del pedido`, 'success');
    console.log('=== ITEM REMOVAL COMPLETE ===');
   }

    setLoadingState(loading) {
        const confirmBtn = document.getElementById('confirmOrderBtn');
        
        if (loading) {
            if (confirmBtn) {
                confirmBtn.innerHTML = '⏳ Procesando...';
                confirmBtn.disabled = true;
                confirmBtn.classList.add('processing');
            }
        } else {
            if (confirmBtn) {
                confirmBtn.innerHTML = '✅ Confirmar Pedido';
                confirmBtn.disabled = false;
                confirmBtn.classList.remove('processing');
            }
        }
    }

    showError(message) {
        this.showAlert(message, 'error');
    }

    showAlert(message, type = 'info') {
        const existingAlerts = document.querySelectorAll('.alert');
        existingAlerts.forEach(alert => {
            if (alert.parentNode) {
                alert.parentNode.removeChild(alert);
            }
        });

        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type}`;
        
        const icons = {
            info: 'ℹ️',
            error: '❌',
            success: '✅',
            warning: '⚠️'
        };
        
        alertDiv.innerHTML = `
            <span style="margin-right: 8px;">${icons[type] || icons.info}</span>
            <span>${message}</span>
        `;
        
        document.body.appendChild(alertDiv);
        
        setTimeout(() => {
            alertDiv.style.opacity = '1';
        }, 10);
        
        setTimeout(() => {
            alertDiv.style.opacity = '0';
            setTimeout(() => {
                if (alertDiv.parentNode) {
                    alertDiv.parentNode.removeChild(alertDiv);
                }
            }, 300);
        }, type === 'error' ? 6000 : 4000);
    }

    async downloadTicket() {
        try {
            const orderCode = window.appState?.orderCode;
            if (!orderCode) {
                this.showError('No se encontró el código del pedido');
                return;
            }

            // Crear un ticket simple en texto
            const ticketContent = this.generateTicketContent();
            
            // Crear y descargar el archivo
            const blob = new Blob([ticketContent], { type: 'text/plain' });
            const url = URL.createObjectURL(blob);
            
            const link = document.createElement('a');
            link.href = url;
            link.download = `ticket-${orderCode}.txt`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            
            URL.revokeObjectURL(url);
            
        } catch (error) {
            console.error('Error downloading ticket:', error);
            this.showError('Error al descargar el ticket');
        }
    }

    generateTicketContent() {
        const { customerName, orderType, quantities, deliveryData, orderCode, turnDisplay } = window.appState;
        
        const menuItems = window.menuItems || [];
        const selectedItems = menuItems.filter(item => quantities[item.id] > 0)
                                      .map(item => ({
                                          ...item,
                                          quantity: quantities[item.id],
                                          subtotal: item.price * quantities[item.id]
                                      }));
        
        const subtotal = selectedItems.reduce((sum, item) => sum + item.subtotal, 0);
        const deliveryFee = orderType === 'delivery' ? 3000 : 0;
        const total = subtotal + deliveryFee;
        
        let ticket = `
================================
      EL REY DE LOS BUÑUELOS
================================

Código del pedido: ${orderCode}
Cliente: ${customerName}
Tipo: ${orderType === 'physical' ? 'Pedido en local' : 'Pedido a domicilio'}
Turno: ${turnDisplay || 'T/1'}
Fecha: ${new Date().toLocaleString('es-CO')}

--------------------------------
           PRODUCTOS
--------------------------------
`;

        selectedItems.forEach(item => {
            ticket += `${item.name}\n`;
            ticket += `  ${item.quantity} x ${this.formatCurrency(item.price)} = ${this.formatCurrency(item.subtotal)}\n`;
        });

        ticket += `
--------------------------------
Subtotal: ${this.formatCurrency(subtotal)}`;

        if (deliveryFee > 0) {
            ticket += `\nEnvío: ${this.formatCurrency(deliveryFee)}`;
        }

        ticket += `\nTOTAL: ${this.formatCurrency(total)}

================================`;

        if (deliveryData) {
            // Determinar el nombre del receptor
            const receiverName = deliveryData.fullName || 
                               deliveryData.receiverName || 
                               deliveryData.customerName || 
                               deliveryData.name || 
                               window.appState?.customerName || 
                               'No especificado';
            
            ticket += `
INFORMACIÓN DE ENTREGA:
Receptor: ${receiverName}
Teléfono: ${deliveryData.phone || 'No especificado'}
Dirección: ${deliveryData.address || 'No especificada'}
Barrio: ${deliveryData.neighborhood || 'No especificado'}
${deliveryData.references ? `Referencias: ${deliveryData.references}` : ''}
Método de pago: ${this.getPaymentMethodText(deliveryData.paymentMethod)}
================================`;
        }

        return ticket;
    }

    generateOrderCode() {
        const timestamp = Date.now().toString().slice(-6);
        const random = Math.random().toString(36).substring(2, 4).toUpperCase();
        return `BUN${timestamp}${random}`;
    }

    formatCurrency(amount) {
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            minimumFractionDigits: 0
        }).format(amount);
    }



    reset() {
        this.orderData = null;
        this.isProcessing = false;
        const summaryView = document.getElementById('summaryView');
        if (summaryView) {
            summaryView.innerHTML = '';
        }
    }
}

// Funciones globales para compatibilidad
function confirmOrder() {
    console.log('Global confirmOrder called');
    if (window.summaryPanel) {
        window.summaryPanel.confirmOrder();
    }
}

function downloadTicket() {
    console.log('Global downloadTicket called');
    if (window.summaryPanel) {
        window.summaryPanel.downloadTicket();
    }
}



// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('Initializing Enhanced SummaryPanel...');
    window.summaryPanel = new SummaryPanel();
    console.log('Enhanced SummaryPanel initialized successfully');
});

// Error handling
window.addEventListener('error', function(e) {
    console.error('Summary Panel Error:', e.error);
    if (window.summaryPanel) {
        window.summaryPanel.showAlert('Ha ocurrido un error inesperado', 'error');
    }
});

window.addEventListener('unhandledrejection', function(e) {
    console.error('Summary Panel Promise Rejection:', e.reason);
    if (window.summaryPanel) {
        window.summaryPanel.showAlert('Error en la operación', 'error');
    }
});

// Export for module systems (if needed)
if (typeof module !== 'undefined' && module.exports) {
    module.exports = SummaryPanel;
}