// Order Type Panel JavaScript - VERSIÓN CORREGIDA Y OPTIMIZADA

class OrderTypePanel {
    constructor() {
        this.validateAppState();
        this.init();
    }

    // Verificar que el sistema de estado centralizado esté disponible
    validateAppState() {
        if (typeof window.appState === 'undefined') {
            console.error('❌ Sistema de estado centralizado no disponible en OrderTypePanel');
            throw new Error('Sistema de estado no inicializado');
        }
        
        console.log('✅ OrderTypePanel conectado al sistema de estado centralizado');
    }

    init() {
        this.setupEventListeners();
        this.addAnimations();
    }

    setupEventListeners() {
        // Add click handlers for order type cards
        const orderTypeCards = document.querySelectorAll('#orderTypeView .order-card');
        orderTypeCards.forEach(card => {
            card.addEventListener('mouseenter', this.onCardHover.bind(this));
            card.addEventListener('mouseleave', this.onCardLeave.bind(this));
        });
    }

    addAnimations() {
        // Add entrance animation
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.style.opacity = '1';
                    entry.target.style.transform = 'translateY(0)';
                }
            });
        });

        const cards = document.querySelectorAll('#orderTypeView .order-card');
        cards.forEach((card, index) => {
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';
            card.style.transition = `opacity 0.6s ease ${index * 0.1}s, transform 0.6s ease ${index * 0.1}s`;
            observer.observe(card);
        });
    }

    onCardHover(e) {
        const button = e.currentTarget.querySelector('.selection-btn');
        if (button) {
            button.style.transform = 'scale(1.05)';
        }
    }

    onCardLeave(e) {
        const button = e.currentTarget.querySelector('.selection-btn');
        if (button) {
            button.style.transform = 'scale(1)';
        }
    }

    selectOrderType(type) {
        console.log('🛒 Tipo de pedido seleccionado:', type);
        
        // Validar tipo
        if (!['physical', 'delivery'].includes(type)) {
            console.error('❌ Tipo de pedido inválido:', type);
            return;
        }
        
        // Guardar en sistema de estado centralizado
        window.appState.orderType = type;
        console.log('📝 Tipo de pedido guardado:', type);
        
        // Actualizar UI
        const orderTypeText = type === 'physical' ? 'Pedido en local' : 'Pedido a domicilio';
        const orderTypeElement = document.getElementById('orderTypeText');
        if (orderTypeElement) {
            orderTypeElement.textContent = orderTypeText;
        }
        
        // Animación de selección
        const selectedCard = document.querySelector(`#orderTypeView .${type}-card`);
        if (selectedCard) {
            selectedCard.style.transform = 'scale(0.95)';
            selectedCard.style.borderColor = '#10b981';
            
            // Navegar después de la animación
            setTimeout(() => {
                selectedCard.style.transform = '';
                selectedCard.style.borderColor = '';
                window.appState.showView('customerInfoView');
            }, 200);
        } else {
            // Navegación directa si no hay animación
            window.appState.showView('customerInfoView');
        }
    }
}

// Función global para compatibilidad con onclick en HTML
function selectOrderType(type) {
    console.log('🌐 Función global selectOrderType llamada:', type);
    
    if (window.orderTypePanel) {
        window.orderTypePanel.selectOrderType(type);
    } else {
        console.error('❌ OrderTypePanel no inicializado, usando fallback');
        
        // Fallback directo
        if (window.appState) {
            window.appState.orderType = type;
            const orderTypeText = type === 'physical' ? 'Pedido en local' : 'Pedido a domicilio';
            const orderTypeElement = document.getElementById('orderTypeText');
            if (orderTypeElement) {
                orderTypeElement.textContent = orderTypeText;
            }
            window.appState.showView('customerInfoView');
        } else {
            console.error('❌ Ni orderTypePanel ni appState disponibles');
        }
    }
}



// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Inicializando OrderTypePanel...');
    
    try {
        window.orderTypePanel = new OrderTypePanel();
        console.log('✅ OrderTypePanel inicializado correctamente');
    } catch (error) {
        console.error('❌ Error inicializando OrderTypePanel:', error);
    }
});

selectOrderType(type) {
    console.log('Tipo de pedido seleccionado:', type);
    
    // NUEVO: Manejar pedido rápido en local
    if (type === 'local-quick') {
        window.appState.orderType = 'physical';
        window.appState.showView('localOrderView');
        return;
    }
    
    // Validar tipo (código existente)
    if (!['physical', 'delivery'].includes(type)) {
        console.error('Tipo de pedido inválido:', type);
        return;
    }
    
    // Resto del código existente...
    window.appState.orderType = type;
    console.log('Tipo de pedido guardado:', type);
    
    const orderTypeText = type === 'physical' ? 'Pedido en local' : 'Pedido a domicilio';
    const orderTypeElement = document.getElementById('orderTypeText');
    if (orderTypeElement) {
        orderTypeElement.textContent = orderTypeText;
    }
    
    const selectedCard = document.querySelector(`#orderTypeView .${type}-card`);
    if (selectedCard) {
        selectedCard.style.transform = 'scale(0.95)';
        selectedCard.style.borderColor = '#10b981';
        
        setTimeout(() => {
            selectedCard.style.transform = '';
            selectedCard.style.borderColor = '';
            window.appState.showView('customerInfoView');
        }, 200);
    } else {
        window.appState.showView('customerInfoView');
    }
}