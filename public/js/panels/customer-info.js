// Customer Info Panel JavaScript - VERSIÓN CORREGIDA Y OPTIMIZADA

class CustomerInfoPanel {
    constructor() {
        this.form = null;
        this.nameInput = null;
        this.validateAppState();
        this.init();
    }

    // Verificar que el sistema de estado centralizado esté disponible
    validateAppState() {
        if (typeof window.appState === 'undefined') {
            console.error('❌ Sistema de estado centralizado no disponible en CustomerInfoPanel');
            throw new Error('Sistema de estado no inicializado');
        }
        
        console.log('✅ CustomerInfoPanel conectado al sistema de estado centralizado');
    }

    init() {
        this.form = document.getElementById('customerForm');
        this.nameInput = document.getElementById('customerName');
        
        if (this.form && this.nameInput) {
            this.setupEventListeners();
            this.setupValidation();
            this.addAnimations();
            this.prefillData();
        }
    }

    setupEventListeners() {
        this.form.addEventListener('submit', (e) => this.handleSubmit(e));
        this.nameInput.addEventListener('input', (e) => this.handleInput(e));
        this.nameInput.addEventListener('focus', (e) => this.handleFocus(e));
        this.nameInput.addEventListener('blur', (e) => this.handleBlur(e));
    }

    setupValidation() {
        // Validación en tiempo real
        this.nameInput.addEventListener('input', (e) => {
            this.validateName(e.target.value);
        });
    }

    addAnimations() {
        // Animación de entrada cuando la vista se activa
        window.addEventListener('viewChanged', (e) => {
            if (e.detail.viewId === 'customerInfoView') {
                this.animateEntrance();
            }
        });
    }

    animateEntrance() {
        const view = document.getElementById('customerInfoView');
        if (!view) return;
        
        view.classList.add('active');
        
        // Animar elementos del formulario
        const elements = view.querySelectorAll('.info-card > *');
        elements.forEach((el, index) => {
            el.style.opacity = '0';
            el.style.transform = 'translateY(20px)';
            
            setTimeout(() => {
                el.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
                el.style.opacity = '1';
                el.style.transform = 'translateY(0)';
            }, index * 100);
        });

        // Focus en el input después de la animación
        setTimeout(() => {
            if (this.nameInput) {
                this.nameInput.focus();
            }
        }, 500);
    }

    prefillData() {
        // Pre-llenar con datos existentes si los hay
        if (window.appState.customerName && this.nameInput) {
            this.nameInput.value = window.appState.customerName;
            this.validateName(window.appState.customerName);
        }
    }

    validateName(name) {
        const trimmedName = name.trim();
        const isValid = trimmedName.length >= 2 && /^[a-zA-ZÀ-ÿ\s]+$/.test(trimmedName);
        
        this.nameInput.classList.remove('error', 'success');
        
        if (name.length > 0) {
            this.nameInput.classList.add(isValid ? 'success' : 'error');
        }
        
        return isValid;
    }

    handleInput(e) {
        // Capitalizar primera letra de cada palabra
        const value = e.target.value.replace(/\s+/g, ' ');
        const capitalized = value.replace(/\b\w/g, l => l.toUpperCase());
        
        if (capitalized !== value) {
            e.target.value = capitalized;
        }
    }

    handleFocus(e) {
        const formGroup = e.target.closest('.form-group');
        if (formGroup) {
            formGroup.style.transform = 'translateY(-2px)';
        }
    }

    handleBlur(e) {
        const formGroup = e.target.closest('.form-group');
        if (formGroup) {
            formGroup.style.transform = 'translateY(0)';
        }
    }

    async handleSubmit(e) {
        e.preventDefault();
        
        const formData = new FormData(e.target);
        const customerName = formData.get('customerName').trim();
        
        console.log('📝 Formulario de cliente enviado:', customerName);
        
        if (!this.validateName(customerName)) {
            this.showError('Por favor ingresa un nombre válido (mínimo 2 caracteres, solo letras)');
            this.nameInput.focus();
            return;
        }
        
        // Mostrar estado de carga
        this.setLoadingState(true);
        
        try {
            // Guardar nombre en sistema de estado centralizado
            window.appState.customerName = customerName;
            
            // Actualizar saludo para la siguiente vista
            const greetingElement = document.getElementById('customerGreeting');
            if (greetingElement) {
                greetingElement.textContent = `¡Hola ${customerName}!`;
            }
            
            console.log('✅ Nombre del cliente guardado:', customerName);
            
            // Animación de éxito
            await this.animateSuccess();
            
            // Navegar al menú
            window.appState.showView('menuView');
            
            // Actualizar el resumen del menú si está disponible
            if (window.menuPanel) {
                window.menuPanel.updateOrderSummary();
            }
            
        } catch (error) {
            console.error('❌ Error procesando información del cliente:', error);
            this.showError('Ocurrió un error. Por favor intenta nuevamente.');
        } finally {
            this.setLoadingState(false);
        }
    }

    setLoadingState(loading) {
        const form = this.form;
        const button = form.querySelector('button[type="submit"]');
        
        if (loading) {
            form.classList.add('loading');
            button.innerHTML = '<span>Procesando...</span>';
            button.disabled = true;
        } else {
            form.classList.remove('loading');
            button.innerHTML = '<span class="btn-text">Continuar al Menú</span><span class="btn-icon">🍽️</span>';
            button.disabled = false;
        }
    }

    async animateSuccess() {
        return new Promise(resolve => {
            const input = this.nameInput;
            input.style.borderColor = '#10b981';
            input.style.transform = 'scale(1.02)';
            
            setTimeout(() => {
                input.style.transform = 'scale(1)';
                resolve();
            }, 300);
        });
    }

    showError(message) {
        // Crear o actualizar mensaje de error
        let errorDiv = this.form.querySelector('.error-message');
        
        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.className = 'error-message';
            errorDiv.style.cssText = `
                color: #ef4444;
                font-size: 0.875rem;
                margin-top: 0.5rem;
                padding: 0.5rem;
                background: rgba(239, 68, 68, 0.1);
                border-radius: 6px;
                border-left: 3px solid #ef4444;
            `;
            this.nameInput.parentNode.appendChild(errorDiv);
        }
        
        errorDiv.textContent = message;
        
        // Remover error después de 5 segundos
        setTimeout(() => {
            if (errorDiv && errorDiv.parentNode) {
                errorDiv.parentNode.removeChild(errorDiv);
            }
        }, 5000);
    }

    reset() {
        if (this.form) {
            this.form.reset();
            this.nameInput.classList.remove('error', 'success');
            
            // Remover mensajes de error
            const errorDiv = this.form.querySelector('.error-message');
            if (errorDiv) {
                errorDiv.remove();
            }
        }
    }
}

// Función global para compatibilidad
function handleCustomerForm(e) {
    console.log('🌐 Función global handleCustomerForm llamada');
    if (window.customerInfoPanel) {
        window.customerInfoPanel.handleSubmit(e);
    }
}

// Inicializar cuando el DOM esté listo
document.addEventListener('DOMContentLoaded', function() {
    console.log('🚀 Inicializando CustomerInfoPanel...');
    
    try {
        window.customerInfoPanel = new CustomerInfoPanel();
        console.log('✅ CustomerInfoPanel inicializado correctamente');
    } catch (error) {
        console.error('❌ Error inicializando CustomerInfoPanel:', error);
    }
});