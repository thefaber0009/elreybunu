// Archivo: public/js/rate-limit-ui.js
// Interfaz mejorada para mostrar límites de pedidos

class RateLimitUI {
    constructor() {
        this.createStyles();
    }

    createStyles() {
        const styles = `
            .rate-limit-modal {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(0, 0, 0, 0.8);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10000;
                backdrop-filter: blur(5px);
                animation: fadeIn 0.3s ease-out;
            }

            .rate-limit-content {
                background: white;
                border-radius: 20px;
                padding: 40px;
                max-width: 500px;
                width: 90%;
                text-align: center;
                box-shadow: 0 20px 40px rgba(0,0,0,0.3);
                animation: slideUp 0.4s ease-out;
                position: relative;
                overflow: hidden;
            }

            .rate-limit-content::before {
                content: '';
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                height: 5px;
                background: linear-gradient(90deg, #ff6b6b, #ee5a24, #ff6b6b);
                background-size: 200% 100%;
                animation: gradientMove 2s linear infinite;
            }

            .rate-limit-icon {
                font-size: 4rem;
                margin-bottom: 20px;
                animation: bounce 2s infinite;
            }

            .rate-limit-title {
                font-size: 1.8rem;
                color: #2c3e50;
                margin-bottom: 15px;
                font-weight: 700;
            }

            .rate-limit-message {
                font-size: 1.1rem;
                color: #5a6c7d;
                margin-bottom: 25px;
                line-height: 1.6;
            }

            .rate-limit-countdown {
                background: linear-gradient(135deg, #74b9ff, #0984e3);
                color: white;
                padding: 20px;
                border-radius: 15px;
                margin: 25px 0;
            }

            .countdown-title {
                font-size: 1rem;
                margin-bottom: 10px;
                opacity: 0.9;
            }

            .countdown-timer {
                font-size: 2.5rem;
                font-weight: 700;
                font-family: 'Courier New', monospace;
                margin-bottom: 5px;
            }

            .countdown-subtitle {
                font-size: 0.9rem;
                opacity: 0.8;
            }

            .rate-limit-buttons {
                display: flex;
                gap: 15px;
                justify-content: center;
                flex-wrap: wrap;
                margin-top: 25px;
            }

            .rate-limit-btn {
                padding: 12px 24px;
                border: none;
                border-radius: 8px;
                font-size: 1rem;
                font-weight: 600;
                cursor: pointer;
                text-decoration: none;
                transition: all 0.3s ease;
                display: inline-flex;
                align-items: center;
                gap: 8px;
            }

            .btn-primary {
                background: #007bff;
                color: white;
            }

            .btn-primary:hover {
                background: #0056b3;
                transform: translateY(-2px);
            }

            .btn-success {
                background: #28a745;
                color: white;
            }

            .btn-success:hover {
                background: #218838;
                transform: translateY(-2px);
            }

            .btn-secondary {
                background: #6c757d;
                color: white;
            }

            .btn-secondary:hover {
                background: #545b62;
                transform: translateY(-2px);
            }

            .rate-limit-info {
                background: #f8f9fa;
                border-radius: 12px;
                padding: 20px;
                margin: 20px 0;
                text-align: left;
                border-left: 4px solid #007bff;
            }

            .info-title {
                font-weight: 600;
                color: #2c3e50;
                margin-bottom: 10px;
                display: flex;
                align-items: center;
                gap: 8px;
            }

            .info-list {
                font-size: 0.95rem;
                color: #5a6c7d;
                line-height: 1.5;
            }

            .progress-bar {
                width: 100%;
                height: 8px;
                background: #e9ecef;
                border-radius: 4px;
                overflow: hidden;
                margin: 15px 0;
            }

            .progress-fill {
                height: 100%;
                background: linear-gradient(90deg, #28a745, #20c997);
                border-radius: 4px;
                transition: width 1s ease;
                animation: progressPulse 2s ease-in-out infinite;
            }

            @keyframes fadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }

            @keyframes slideUp {
                from { 
                    opacity: 0; 
                    transform: translateY(30px) scale(0.9); 
                }
                to { 
                    opacity: 1; 
                    transform: translateY(0) scale(1); 
                }
            }

            @keyframes bounce {
                0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
                40% { transform: translateY(-10px); }
                60% { transform: translateY(-5px); }
            }

            @keyframes gradientMove {
                0% { background-position: 0% 50%; }
                100% { background-position: 200% 50%; }
            }

            @keyframes progressPulse {
                0%, 100% { opacity: 1; }
                50% { opacity: 0.7; }
            }

            @media (max-width: 480px) {
                .rate-limit-content {
                    padding: 30px 20px;
                    margin: 20px;
                }

                .rate-limit-title {
                    font-size: 1.5rem;
                }

                .countdown-timer {
                    font-size: 2rem;
                }

                .rate-limit-buttons {
                    flex-direction: column;
                }

                .rate-limit-btn {
                    width: 100%;
                    justify-content: center;
                }
            }
        `;

        const styleSheet = document.createElement('style');
        styleSheet.textContent = styles;
        document.head.appendChild(styleSheet);
    }

    showRateLimitModal(errorData) {
        // Remover modal existente si lo hay
        this.hideRateLimitModal();

        const modal = document.createElement('div');
        modal.className = 'rate-limit-modal';
        modal.id = 'rateLimitModal';

        const expiresAt = errorData.expires_at ? new Date(errorData.expires_at).getTime() : 
                         Date.now() + (60 * 60 * 1000); // 1 hora por defecto

        modal.innerHTML = `
            <div class="rate-limit-content">
                <div class="rate-limit-icon">🛑</div>
                <h2 class="rate-limit-title">Límite de Pedidos Alcanzado</h2>
                <p class="rate-limit-message">
                    Has realizado el máximo de 5 pedidos permitidos por hora. 
                    Nuestro sistema automático ha activado una pausa temporal para garantizar un servicio equitativo.
                </p>

                <div class="rate-limit-countdown">
                    <div class="countdown-title">Podrás realizar nuevos pedidos en:</div>
                    <div class="countdown-timer" id="countdownTimer">Calculando...</div>
                    <div class="countdown-subtitle">El acceso se habilitará automáticamente</div>
                </div>

                <div class="progress-bar">
                    <div class="progress-fill" id="progressFill" style="width: 0%"></div>
                </div>

                <div class="rate-limit-info">
                    <div class="info-title">
                        <span>ℹ️</span>
                        <span>¿Por qué veo esto?</span>
                    </div>
                    <div class="info-list">
                        • Sistema automático de control de tráfico<br>
                        • Límite: máximo 5 pedidos por hora por dispositivo<br>
                        • Tiempo de espera: 1 hora desde el último pedido<br>
                        • Se resetea automáticamente cada hora
                    </div>
                </div>

                <div class="rate-limit-buttons">
                    <button onclick="rateLimitUI.checkAccess()" class="rate-limit-btn btn-primary" id="checkAccessBtn">
                        <span>🔄</span>
                        <span>Verificar Acceso</span>
                    </button>
                    <a href="tel:+573043307274" class="rate-limit-btn btn-success">
                        <span>📞</span>
                        <span>Llamar Directamente</span>
                    </a>
                    <button onclick="rateLimitUI.hideRateLimitModal()" class="rate-limit-btn btn-secondary">
                        <span>✖️</span>
                        <span>Cerrar</span>
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(modal);
        this.startCountdown(expiresAt);

        // Prevenir scroll del body
        document.body.style.overflow = 'hidden';
    }

    startCountdown(expiresAt) {
        const timer = document.getElementById('countdownTimer');
        const progressFill = document.getElementById('progressFill');
        const checkBtn = document.getElementById('checkAccessBtn');
        const totalDuration = expiresAt - Date.now();

        const updateCountdown = () => {
            const now = Date.now();
            const distance = expiresAt - now;

            if (distance <= 0) {
                timer.innerHTML = '¡Acceso habilitado!';
                progressFill.style.width = '100%';
                progressFill.style.background = '#28a745';
                checkBtn.innerHTML = '<span>✅</span><span>Acceso Disponible</span>';
                checkBtn.style.background = '#28a745';
                
                setTimeout(() => {
                    this.hideRateLimitModal();
                    // Recargar la página o redirigir
                    window.location.reload();
                }, 2000);
                return;
            }

            const hours = Math.floor(distance / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);

            timer.innerHTML = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;

            // Actualizar barra de progreso
            const progress = Math.max(0, (totalDuration - distance) / totalDuration * 100);
            progressFill.style.width = progress + '%';
        };

        updateCountdown();
        this.countdownInterval = setInterval(updateCountdown, 1000);
    }

    hideRateLimitModal() {
        const modal = document.getElementById('rateLimitModal');
        if (modal) {
            modal.remove();
        }
        
        if (this.countdownInterval) {
            clearInterval(this.countdownInterval);
        }

        // Restaurar scroll del body
        document.body.style.overflow = '';
    }

    async checkAccess() {
        const now = Date.now();
        const checkBtn = document.getElementById('checkAccessBtn');
        
        checkBtn.innerHTML = '<span>⏳</span><span>Verificando...</span>';
        checkBtn.disabled = true;

        try {
            const response = await fetch('check_rate_limit.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ action: 'check_access' })
            });

            const data = await response.json();

            if (data.allowed) {
                checkBtn.innerHTML = '<span>✅</span><span>¡Acceso Disponible!</span>';
                checkBtn.style.background = '#28a745';
                setTimeout(() => {
                    this.hideRateLimitModal();
                    window.location.reload();
                }, 1500);
            } else {
                checkBtn.innerHTML = '<span>⏱️</span><span>Aún debes esperar</span>';
                checkBtn.style.background = '#dc3545';
                setTimeout(() => {
                    checkBtn.innerHTML = '<span>🔄</span><span>Verificar Acceso</span>';
                    checkBtn.style.background = '#007bff';
                    checkBtn.disabled = false;
                }, 3000);
            }
        } catch (error) {
            checkBtn.innerHTML = '<span>❌</span><span>Error de conexión</span>';
            checkBtn.style.background = '#dc3545';
            setTimeout(() => {
                checkBtn.innerHTML = '<span>🔄</span><span>Verificar Acceso</span>';
                checkBtn.style.background = '#007bff';
                checkBtn.disabled = false;
            }, 3000);
        }
    }
}

// Inicializar la interfaz mejorada
const rateLimitUI = new RateLimitUI();

// Sobrescribir la función confirmOrder para mostrar la interfaz mejorada
if (typeof window.confirmOrder === 'function') {
    const originalConfirmOrder = window.confirmOrder;
    
    window.confirmOrder = async function() {
        try {
            await originalConfirmOrder();
        } catch (error) {
            if (error.message && error.message.includes('RATE_LIMIT_EXCEEDED')) {
                // Mostrar la interfaz mejorada en lugar del alert básico
                rateLimitUI.showRateLimitModal({
                    expires_at: new Date(Date.now() + 60 * 60 * 1000).toISOString()
                });
            } else {
                // Mostrar otros errores normalmente
                alert('Error: ' + error.message);
            }
        }
    };
}

// También interceptar respuestas de fetch para rate limiting
const originalFetch = window.fetch;
window.fetch = async function(...args) {
    const response = await originalFetch(...args);
    
    if (response.status === 429) {
        const data = await response.json();
        if (data.error === 'RATE_LIMIT_EXCEEDED') {
            rateLimitUI.showRateLimitModal(data);
            throw new Error('RATE_LIMIT_EXCEEDED');
        }
    }
    
    return response;
};

// Hacer disponible globalmente
window.rateLimitUI = rateLimitUI;