<?php
require_once 'config/config.php';
require_once 'includes/site_access.php';

$accessDisabled = isset($_GET['access']) && $_GET['access'] === 'disabled';
$siteStatus = SiteAccess::getSiteStatus();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Algo Grande Viene... 🔥</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial Black', sans-serif;
            overflow-x: hidden;
            background: #000;
            min-height: 100vh;
            position: relative;
        }

        /* Rate limit warning overlay */
        .rate-limit-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100vh;
            background: rgba(0, 0, 0, 0.95);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 10000;
        }

        .rate-limit-message {
            background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%);
            border: 3px solid #ff6600;
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            max-width: 500px;
            margin: 20px;
            animation: slideInMessage 0.5s ease-out;
            box-shadow: 0 0 40px rgba(255, 100, 0, 0.5);
        }

        .rate-limit-message h2 {
            color: #ff6600;
            margin-bottom: 20px;
            font-size: 1.8rem;
            text-shadow: 0 0 10px rgba(255, 100, 0, 0.5);
        }

        .rate-limit-message p {
            color: #FFA500;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .rate-limit-timer {
            font-size: 2rem;
            font-weight: bold;
            color: #FFD700;
            margin: 20px 0;
            font-family: 'Courier New', monospace;
            text-shadow: 0 0 10px rgba(255, 215, 0, 0.5);
        }

        @keyframes slideInMessage {
            from {
                opacity: 0;
                transform: translateY(-20px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Fondo animado con gradiente dorado */
        .animated-bg {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: radial-gradient(circle at center, 
                rgba(255, 215, 0, 0.3) 0%,
                rgba(255, 140, 0, 0.2) 25%,
                rgba(139, 69, 19, 0.3) 50%,
                #000 100%);
            animation: pulse-bg 3s ease-in-out infinite;
            z-index: 0;
        }

        @keyframes pulse-bg {
            0%, 100% { opacity: 0.8; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.05); }
        }

        /* Partículas doradas flotantes */
        .particle {
            position: fixed;
            width: 3px;
            height: 3px;
            background: gold;
            border-radius: 50%;
            pointer-events: none;
            animation: float-particle 4s infinite;
            box-shadow: 0 0 10px gold;
        }

        @keyframes float-particle {
            0% { transform: translateY(100vh) translateX(0) scale(0); opacity: 0; }
            10% { opacity: 1; }
            90% { opacity: 1; }
            100% { transform: translateY(-100px) translateX(100px) scale(1); opacity: 0; }
        }

        .container {
            position: relative;
            z-index: 1;
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        /* Botón de cerrar */
        .close-btn {
            position: fixed;
            top: 80px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #ff0000, #ff6600);
            color: white;
            border: 2px solid gold;
            border-radius: 50%;
            font-size: 28px;
            cursor: pointer;
            z-index: 100;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(255, 100, 0, 0.5);
            font-weight: bold;
        }

        .close-btn:hover {
            transform: rotate(90deg) scale(1.1);
            box-shadow: 0 8px 30px rgba(255, 100, 0, 0.8);
        }

        /* Alerta superior pulsante */
        .top-alert {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            background: linear-gradient(90deg, #ff0000, #ff6600, #ff0000);
            color: white;
            text-align: center;
            padding: 15px;
            font-size: 20px;
            font-weight: bold;
            z-index: 1000;
            animation: alert-pulse 1.5s infinite;
            box-shadow: 0 4px 20px rgba(255, 0, 0, 0.5);
        }

        @keyframes alert-pulse {
            0%, 100% { background-position: 0% 50%; opacity: 1; }
            50% { background-position: 100% 50%; opacity: 0.9; }
        }

        /* Silueta misteriosa del buñuelo */
        .mystery-box {
            position: relative;
            width: 400px;
            height: 400px;
            margin: 60px auto 40px;
            background: linear-gradient(135deg, rgba(255, 215, 0, 0.1), rgba(255, 140, 0, 0.1));
            border: 4px solid gold;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 
                0 0 40px rgba(255, 215, 0, 0.6),
                inset 0 0 60px rgba(255, 215, 0, 0.2);
            animation: rotate-glow 4s linear infinite;
        }

        @keyframes rotate-glow {
            0% { box-shadow: 0 0 40px rgba(255, 215, 0, 0.6), inset 0 0 60px rgba(255, 215, 0, 0.2); }
            50% { box-shadow: 0 0 60px rgba(255, 140, 0, 0.8), inset 0 0 80px rgba(255, 140, 0, 0.3); }
            100% { box-shadow: 0 0 40px rgba(255, 215, 0, 0.6), inset 0 0 60px rgba(255, 215, 0, 0.2); }
        }

        .mystery-silhouette {
            width: 280px;
            height: 280px;
            background: #000;
            border-radius: 50%;
            position: relative;
            filter: blur(8px);
            animation: mystery-pulse 2s ease-in-out infinite;
        }

        @keyframes mystery-pulse {
            0%, 100% { transform: scale(0.95); opacity: 0.8; }
            50% { transform: scale(1.05); opacity: 1; }
        }

        .question-mark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 120px;
            color: gold;
            text-shadow: 
                0 0 20px rgba(255, 215, 0, 0.8),
                0 0 40px rgba(255, 215, 0, 0.6);
            animation: question-float 3s ease-in-out infinite;
            filter: blur(0);
        }

        @keyframes question-float {
            0%, 100% { transform: translate(-50%, -50%) scale(1); }
            50% { transform: translate(-50%, -55%) scale(1.1); }
        }

        .crown {
            position: absolute;
            top: -12%;
            right: 20%;
            font-size: 120px;
            transform: rotate(25deg);
            animation: crown-shine 2s infinite;
            filter: drop-shadow(0 0 15px rgba(255, 215, 0, 0.9));
            z-index: 20;
        }

        @keyframes crown-shine {
            0%, 100% { 
                transform: rotate(25deg) scale(1); 
                filter: drop-shadow(0 0 15px rgba(255, 215, 0, 0.9));
            }
            50% { 
                transform: rotate(25deg) scale(1.15); 
                filter: drop-shadow(0 0 25px rgba(255, 215, 0, 1));
            }
        }

        /* Texto principal */
        .main-title {
            text-align: center;
            color: white;
            margin: 30px 0;
        }

        .title-line1 {
            font-size: clamp(30px, 6vw, 60px);
            font-weight: 900;
            color: #FFD700;
            text-shadow: 
                0 0 10px rgba(255, 215, 0, 0.8),
                3px 3px 0 #ff6600,
                6px 6px 0 rgba(0,0,0,0.3);
            animation: flicker 2s infinite;
            letter-spacing: 3px;
            margin-bottom: 15px;
        }

        @keyframes flicker {
            0%, 100% { opacity: 1; text-shadow: 0 0 10px rgba(255, 215, 0, 0.8), 3px 3px 0 #ff6600; }
            50% { opacity: 0.9; text-shadow: 0 0 30px rgba(255, 215, 0, 1), 3px 3px 0 #ff6600; }
        }

        .title-line2 {
            font-size: clamp(40px, 8vw, 80px);
            font-weight: 900;
            background: linear-gradient(90deg, #FFD700, #FFA500, #FFD700);
            background-size: 200% auto;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            animation: gradient-shift 3s ease infinite;
            text-shadow: 0 5px 15px rgba(255, 215, 0, 0.5);
            margin-bottom: 20px;
            filter: drop-shadow(0 0 20px rgba(255, 215, 0, 0.8));
        }

        @keyframes gradient-shift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .subtitle {
            font-size: clamp(20px, 4vw, 35px);
            color: #FFA500;
            font-weight: bold;
            margin-bottom: 10px;
            animation: pulse-text 2s infinite;
        }

        @keyframes pulse-text {
            0%, 100% { opacity: 0.8; transform: scale(1); }
            50% { opacity: 1; transform: scale(1.05); }
        }

        /* Características misteriosas */
        .teaser-hints {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 40px 0;
            max-width: 800px;
        }

        .hint-card {
            background: rgba(255, 215, 0, 0.1);
            border: 2px solid gold;
            border-radius: 15px;
            padding: 25px;
            text-align: center;
            backdrop-filter: blur(10px);
            animation: card-float 3s ease-in-out infinite;
            transition: all 0.3s;
        }

        .hint-card:nth-child(1) { animation-delay: 0s; }
        .hint-card:nth-child(2) { animation-delay: 0.5s; }
        .hint-card:nth-child(3) { animation-delay: 1s; }

        @keyframes card-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        .hint-card:hover {
            background: rgba(255, 215, 0, 0.2);
            transform: scale(1.05) translateY(-5px);
            box-shadow: 0 10px 30px rgba(255, 215, 0, 0.4);
        }

        .hint-icon {
            font-size: 50px;
            margin-bottom: 15px;
            filter: drop-shadow(0 0 10px rgba(255, 215, 0, 0.6));
        }

        .hint-title {
            font-size: 18px;
            font-weight: bold;
            color: #FFD700;
            margin-bottom: 10px;
        }

        .hint-text {
            font-size: 14px;
            color: #FFA500;
        }

        /* Countdown timer */
        .countdown-box {
            background: linear-gradient(135deg, rgba(255, 0, 0, 0.2), rgba(255, 140, 0, 0.2));
            border: 3px solid #ff6600;
            border-radius: 20px;
            padding: 30px;
            margin: 40px auto;
            max-width: 600px;
            text-align: center;
            box-shadow: 0 0 40px rgba(255, 100, 0, 0.5);
            animation: countdown-glow 2s infinite;
        }

        @keyframes countdown-glow {
            0%, 100% { box-shadow: 0 0 40px rgba(255, 100, 0, 0.5); }
            50% { box-shadow: 0 0 60px rgba(255, 100, 0, 0.8); }
        }

        .countdown-title {
            font-size: clamp(24px, 5vw, 36px);
            color: white;
            font-weight: bold;
            margin-bottom: 20px;
            text-shadow: 0 0 10px rgba(255, 100, 0, 0.8);
        }

        .countdown-timer {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .time-unit {
            background: rgba(0, 0, 0, 0.6);
            border: 2px solid gold;
            border-radius: 10px;
            padding: 15px 20px;
            min-width: 80px;
        }

        .time-number {
            font-size: clamp(30px, 6vw, 48px);
            font-weight: bold;
            color: #FFD700;
            text-shadow: 0 0 10px rgba(255, 215, 0, 0.8);
        }

        .time-label {
            font-size: 14px;
            color: #FFA500;
            margin-top: 5px;
        }

        /* CTA Button */
        .cta-button {
            background: linear-gradient(135deg, #ff0000, #ff6600);
            color: white;
            border: none;
            padding: 20px 50px;
            font-size: clamp(20px, 4vw, 28px);
            font-weight: bold;
            border-radius: 50px;
            cursor: pointer;
            margin: 30px auto;
            display: block;
            box-shadow: 
                0 10px 30px rgba(255, 100, 0, 0.6),
                0 0 40px rgba(255, 100, 0, 0.4);
            transition: all 0.3s;
            animation: button-pulse 2s infinite;
            position: relative;
            overflow: hidden;
        }

        @keyframes button-pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .cta-button:hover {
            transform: scale(1.1);
            box-shadow: 
                0 15px 40px rgba(255, 100, 0, 0.8),
                0 0 60px rgba(255, 100, 0, 0.6);
        }

        .cta-button::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            animation: shine 3s infinite;
        }

        @keyframes shine {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .footer-text {
            text-align: center;
            color: #FFA500;
            font-size: 16px;
            margin-top: 30px;
            padding: 20px;
            background: rgba(0, 0, 0, 0.5);
            border-radius: 10px;
            max-width: 600px;
            margin: 30px auto;
        }

        @media (max-width: 768px) {
            .mystery-box {
                width: 280px;
                height: 280px;
                margin: 50px auto 30px;
            }

            .mystery-silhouette {
                width: 180px;
                height: 180px;
            }

            .question-mark {
                font-size: 70px;
            }

            .crown {
                font-size: 85px;
                top: -8%;
                right: 18%;
            }

            .teaser-hints {
                grid-template-columns: 1fr;
                gap: 15px;
                margin: 30px 0;
                padding: 0 10px;
            }

            .hint-card {
                padding: 20px;
            }

            .hint-icon {
                font-size: 40px;
            }

            .hint-title {
                font-size: 16px;
            }

            .hint-text {
                font-size: 13px;
            }

            .countdown-box {
                padding: 25px 15px;
                margin: 30px 10px;
            }

            .countdown-timer {
                gap: 10px;
            }

            .time-unit {
                min-width: 70px;
                padding: 12px 15px;
            }

            .time-number {
                font-size: 32px;
            }

            .time-label {
                font-size: 12px;
            }

            .top-alert {
                font-size: 14px;
                padding: 12px 10px;
            }

            .close-btn {
                top: 65px;
                right: 15px;
                width: 45px;
                height: 45px;
                font-size: 24px;
            }

            .cta-button {
                padding: 18px 35px;
                font-size: 20px;
                margin: 25px 10px;
            }

            .footer-text {
                font-size: 14px;
                padding: 15px;
                margin: 25px 10px;
            }

            .rate-limit-message {
                margin: 15px;
                padding: 25px 20px;
            }

            .rate-limit-message h2 {
                font-size: 1.4rem;
            }

            .rate-limit-timer {
                font-size: 1.5rem;
            }

            .container {
                padding: 15px 10px;
            }

            .main-title {
                margin: 20px 0;
                padding: 0 10px;
            }

            .title-line1 {
                margin-bottom: 10px;
            }

            .title-line2 {
                margin-bottom: 15px;
            }
        }

        @media (max-width: 480px) {
            .mystery-box {
                width: 240px;
                height: 240px;
                margin: 40px auto 20px;
            }

            .mystery-silhouette {
                width: 150px;
                height: 150px;
            }

            .question-mark {
                font-size: 60px;
            }

            .crown {
                font-size: 70px;
                top: -6%;
                right: 15%;
            }

            .countdown-timer {
                gap: 8px;
            }

            .time-unit {
                min-width: 60px;
                padding: 10px 12px;
            }

            .time-number {
                font-size: 28px;
            }

            .time-label {
                font-size: 11px;
            }

            .countdown-title {
                font-size: 20px;
                margin-bottom: 15px;
            }

            .cta-button {
                padding: 15px 30px;
                font-size: 18px;
                white-space: normal;
                line-height: 1.3;
            }

            .top-alert {
                font-size: 12px;
                padding: 10px 8px;
            }

            .close-btn {
                top: 60px;
                right: 10px;
                width: 40px;
                height: 40px;
                font-size: 20px;
            }

            .hint-card {
                padding: 18px;
            }

            .hint-icon {
                font-size: 35px;
                margin-bottom: 12px;
            }

            .hint-title {
                font-size: 15px;
                margin-bottom: 8px;
            }

            .hint-text {
                font-size: 12px;
            }

            .countdown-box {
                padding: 20px 12px;
                margin: 25px 8px;
            }

            .footer-text {
                font-size: 13px;
                padding: 12px;
                margin: 20px 8px;
            }
        }

        @media (max-width: 360px) {
            .mystery-box {
                width: 200px;
                height: 200px;
                margin: 50px auto 20px;
            }

            .mystery-silhouette {
                width: 130px;
                height: 130px;
            }

            .question-mark {
                font-size: 50px;
            }

            .crown {
                font-size: 60px;
                top: -4%;
                right: 12%;
            }

            .time-unit {
                min-width: 55px;
                padding: 8px 10px;
            }

            .time-number {
                font-size: 24px;
            }

            .time-label {
                font-size: 10px;
            }

            .countdown-title {
                font-size: 18px;
            }

            .cta-button {
                padding: 14px 25px;
                font-size: 16px;
            }
        }
    </style>
</head>
<body>
    <!-- Rate Limit Overlay -->
    <div class="rate-limit-overlay" id="rateLimitOverlay">
        <div class="rate-limit-message">
            <h2>🛑 Acceso Restringido</h2>
            <p>Has alcanzado el límite de 3 pedidos por hora. El acceso se habilitará automáticamente en:</p>
            <div class="rate-limit-timer" id="rateLimitTimer">Verificando...</div>
            <p><small>Este es un sistema automático para garantizar un servicio equitativo.</small></p>
        </div>
    </div>

    <div class="animated-bg"></div>

    <div class="top-alert">
        🚨 ALERTA: ALGO ÉPICO ESTÁ POR LLEGAR 🚨
    </div>

    <button class="close-btn" id="closeBtn">✕</button>

    <div class="container">
        <div class="mystery-box">
            <div class="mystery-silhouette"></div>
            <div class="question-mark">?</div>
            <div class="crown">👑</div>
        </div>

        <div class="main-title">
            <div class="title-line1">ALGO NUNCA VISTO</div>
            <div class="title-line2">ESTÁ POR LLEGAR</div>
            <div class="subtitle">El Rey de los Buñuelos te prepara una SORPRESA 🔥</div>
        </div>

       <div class="teaser-hints">
            <div class="hint-card">
                <div class="hint-icon">🤫</div>
                <div class="hint-title">Ultra Secreto</div>
                <div class="hint-text">Premios sorpresas</div>
            </div>

            <div class="hint-card">
                <div class="hint-icon">💎</div>
                <div class="hint-title">Exclusivo</div>
                <div class="hint-text">Solo para Ganadores</div>
            </div>

            <div class="hint-card">
                <div class="hint-icon">🔥</div>
                <div class="hint-title">Épico</div>
                <div class="hint-text">Revolucionará todo lo que conoces</div>
            </div>
        </div>


        <div class="countdown-box">
            <div class="countdown-title">⏰ REVELACIÓN EN:</div>
            <div class="countdown-timer">
                <div class="time-unit">
                    <div class="time-number" id="days">01</div>
                    <div class="time-label">DÍAS</div>
                </div>
                <div class="time-unit">
                    <div class="time-number" id="hours">12</div>
                    <div class="time-label">HORAS</div>
                </div>
                <div class="time-unit">
                    <div class="time-number" id="minutes">45</div>
                    <div class="time-label">MIN</div>
                </div>
                <div class="time-unit">
                    <div class="time-number" id="seconds">30</div>
                    <div class="time-label">SEG</div>
                </div>
            </div>
        </div>

        <button class="cta-button" id="orderBtn">
            🔔 QUIERO SER EL PRIMERO EN SABERLO
        </button>

        <div class="footer-text">
            💫 Prepárate para probar algo que cambiará tu vida<br>
            <strong>El Rey de los Buñuelos</strong> 👑<br>
            <small>No te lo puedes perder...</small>
        </div>
    </div>

    <script>
        // Verificar rate limiting antes de permitir acceso
        async function checkRateLimit() {
            try {
                const response = await fetch('check_rate_limit.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ action: 'check_access' })
                });
                
                const data = await response.json();
                
                if (!data.allowed) {
                    // Mostrar overlay de bloqueo
                    showRateLimitBlock(data);
                    return false;
                }
                
                return true;
                
            } catch (error) {
                console.error('Error checking rate limit:', error);
                // En caso de error, permitir acceso
                return true;
            }
        }
        
        function showRateLimitBlock(blockInfo) {
            const overlay = document.getElementById('rateLimitOverlay');
            const timer = document.getElementById('rateLimitTimer');
            
            overlay.style.display = 'flex';
            
            if (blockInfo.expires_at) {
                const expiresAt = new Date(blockInfo.expires_at).getTime();
                
                function updateTimer() {
                    const now = new Date().getTime();
                    const distance = expiresAt - now;
                    
                    if (distance < 0) {
                        timer.innerHTML = '¡Acceso habilitado!';
                        setTimeout(() => {
                            window.location.reload();
                        }, 2000);
                        return;
                    }
                    
                    const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
                    const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                    const seconds = Math.floor((distance % (1000 * 60)) / 1000);
                    
                    timer.innerHTML = `${hours.toString().padStart(2, '0')}:${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                }
                
                setInterval(updateTimer, 1000);
                updateTimer();
            } else {
                timer.innerHTML = blockInfo.message || 'Acceso temporalmente restringido';
            }
        }

        // Función para redirigir a main.php
        function redirectToMain() {
            window.location.href = 'main.php';
        }

        // Crear partículas doradas
        function createParticles() {
            for (let i = 0; i < 30; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.animationDelay = Math.random() * 4 + 's';
                particle.style.animationDuration = (3 + Math.random() * 2) + 's';
                document.body.appendChild(particle);
            }
        }

        // Countdown timer
        // Countdown timer
function updateCountdown() {
    const targetDate = new Date();
    targetDate.setDate(targetDate.getDate() + 1);
    targetDate.setHours(9, 0, 0, 0);

    function update() {
        const now = new Date().getTime();
        const distance = targetDate - now;

        const days = Math.floor(distance / (1000 * 60 * 60 * 24));
        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

        document.getElementById('days').textContent = days.toString().padStart(2, '0');
        document.getElementById('hours').textContent = hours.toString().padStart(2, '0');
        document.getElementById('minutes').textContent = minutes.toString().padStart(2, '0');
        document.getElementById('seconds').textContent = seconds.toString().padStart(2, '0');
    }

    setInterval(update, 1000);
    update();
}

        // Verificar rate limiting al cargar la página
        document.addEventListener('DOMContentLoaded', async () => {
            const canAccess = await checkRateLimit();
            
            if (canAccess) {
                // Agregar eventos de clic para redirección
                document.getElementById('closeBtn').addEventListener('click', redirectToMain);
                
                document.getElementById('orderBtn').addEventListener('click', function(e) {
                    // Efecto de confeti y explosión de partículas
                    const emojis = ['✨', '🔥', '💎', '⭐', '💫', '🌟'];
                    
                    for(let i = 0; i < 30; i++) {
                        const particle = document.createElement('span');
                        particle.textContent = emojis[Math.floor(Math.random() * emojis.length)];
                        particle.style.position = 'fixed';
                        particle.style.left = e.clientX + 'px';
                        particle.style.top = e.clientY + 'px';
                        particle.style.fontSize = '30px';
                        particle.style.pointerEvents = 'none';
                        particle.style.zIndex = '10000';
                        document.body.appendChild(particle);
                        
                        const angle = Math.random() * Math.PI * 2;
                        const velocity = 3 + Math.random() * 8;
                        let x = 0, y = 0, frame = 0;
                        
                        const animation = setInterval(() => {
                            frame++;
                            x += Math.cos(angle) * velocity;
                            y += Math.sin(angle) * velocity + frame * 0.2;
                            particle.style.transform = `translate(${x}px, ${y}px) rotate(${frame * 10}deg)`;
                            particle.style.opacity = 1 - (frame / 60);
                            
                            if(frame > 60) {
                                clearInterval(animation);
                                particle.remove();
                            }
                        }, 20);
                    }
                    
                    // Redirigir después del efecto
                    setTimeout(redirectToMain, 1000);
                });

                // Inicializar efectos
                createParticles();
                updateCountdown();
            }
        });
    </script>
</body>
</html>