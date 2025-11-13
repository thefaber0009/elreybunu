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
    <title>🎄 Navidad - Rey de los Buñuelos 🎅</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Arial', sans-serif;
            overflow-x: hidden;
            background: linear-gradient(to bottom, #1a3a52 0%, #2d5a7b 50%, #e8f4f8 100%);
            min-height: 100vh;
            position: relative;
        }

        /* Nieve cayendo */
        .snowflake {
            position: fixed;
            top: -10px;
            color: white;
            font-size: 1.5em;
            pointer-events: none;
            z-index: 1000;
            animation: fall linear infinite;
            opacity: 0.9;
            text-shadow: 0 0 5px rgba(255, 255, 255, 0.8);
        }

        @keyframes fall {
            to {
                transform: translateY(100vh) rotate(360deg);
                opacity: 0;
            }
        }

        /* Suelo nevado */
        .snow-ground {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 200px;
            background: linear-gradient(to bottom, rgba(255, 255, 255, 0.9), #ffffff);
            border-radius: 50% 50% 0 0 / 20% 20% 0 0;
            z-index: 1;
        }

        .snow-pile {
            position: absolute;
            bottom: 0;
            background: white;
            border-radius: 50%;
            opacity: 0.9;
        }

        .snow-pile:nth-child(1) {
            left: 10%;
            width: 150px;
            height: 80px;
        }

        .snow-pile:nth-child(2) {
            right: 15%;
            width: 200px;
            height: 100px;
        }

        .snow-pile:nth-child(3) {
            left: 40%;
            width: 120px;
            height: 60px;
        }

        /* Contenedor principal */
        .container {
            position: relative;
            z-index: 2;
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
        }

        /* Botón de cerrar */
        .close-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #c41e3a, #ff0000);
            color: white;
            border: 2px solid white;
            border-radius: 50%;
            font-size: 28px;
            cursor: pointer;
            z-index: 100;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(196, 30, 58, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .close-btn:hover {
            transform: rotate(90deg) scale(1.1);
            box-shadow: 0 8px 30px rgba(196, 30, 58, 0.8);
        }

        /* Título */
        .title {
            text-align: center;
            margin-bottom: 40px;
            animation: fadeIn 1s ease-in;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .title h1 {
            font-size: clamp(36px, 8vw, 72px);
            color: #c41e3a;
            text-shadow: 
                2px 2px 0 white,
                4px 4px 0 rgba(196, 30, 58, 0.3);
            margin-bottom: 10px;
            font-weight: 900;
        }

        .title p {
            font-size: clamp(18px, 4vw, 28px);
            color: #f1f5f4;
            font-weight: bold;
        }

        /* Santa con buñuelo */
        .santa-scene {
            position: relative;
            margin: 40px 0;
            animation: sceneFloat 3s ease-in-out infinite;
        }

        @keyframes sceneFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }

        /* Papá Noel */
        .santa {
            position: relative;
            width: 300px;
            height: 300px;
            margin: 0 auto;
        }

        .santa-image {
            width: 75%;
            height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 10px 30px rgba(0, 0, 0, 0.3));
        }

        /* Buñuelo gigante */
        .bunuelo {
            position: absolute;
            top: 80px;
            right: -120px;
            width: 100px;
            height: 100px;
            background: radial-gradient(circle, #d4a574 0%, #c49a6c 50%, #8b6f47 100%);
            border-radius: 50%;
            animation: bunueloFloat 2s ease-in-out infinite;
            box-shadow: 
                0 5px 15px rgba(0, 0, 0, 0.3),
                inset -5px -5px 10px rgba(0, 0, 0, 0.2);
        }

        @keyframes bunueloFloat {
            0%, 100% { transform: rotate(-5deg) translateY(0); }
            50% { transform: rotate(5deg) translateY(-5px); }
        }

        .bunuelo::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 25px;
            height: 25px;
            background: #6b4423;
            border-radius: 50%;
        }

        /* Textura del buñuelo */
        .bunuelo-texture {
            position: absolute;
            width: 8px;
            height: 8px;
            background: rgba(139, 111, 71, 0.4);
            border-radius: 50%;
        }

        .bunuelo-texture:nth-child(1) { top: 20%; left: 30%; }
        .bunuelo-texture:nth-child(2) { top: 40%; left: 70%; }
        .bunuelo-texture:nth-child(3) { top: 60%; left: 25%; }
        .bunuelo-texture:nth-child(4) { top: 70%; left: 65%; }
        .bunuelo-texture:nth-child(5) { top: 35%; left: 50%; }

        /* Brillo del buñuelo */
        .bunuelo-shine {
            position: absolute;
            top: 20%;
            left: 30%;
            width: 30px;
            height: 20px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            filter: blur(5px);
        }

        /* Mensaje */
        .message {
            text-align: center;
            margin-top: 40px;
            animation: fadeIn 1.5s ease-in;
        }

        .message h2 {
            font-size: clamp(24px, 5vw, 42px);
            color: #165b33;
            margin-bottom: 15px;
            text-shadow: 2px 2px 0 rgba(255, 255, 255, 0.8);
        }

        .message p {
            font-size: clamp(16px, 3vw, 22px);
            color: #c41e3a;
            font-weight: bold;
        }

        /* Botón */
        .cta-button {
            background: linear-gradient(135deg, #c41e3a, #ff0000);
            color: white;
            border: 3px solid white;
            padding: 20px 50px;
            font-size: clamp(18px, 3vw, 24px);
            font-weight: bold;
            border-radius: 50px;
            cursor: pointer;
            margin-top: 30px;
            box-shadow: 0 10px 30px rgba(196, 30, 58, 0.4);
            transition: all 0.3s;
            animation: buttonPulse 2s infinite;
        }

        @keyframes buttonPulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .cta-button:hover {
            transform: scale(1.1);
            box-shadow: 0 15px 40px rgba(196, 30, 58, 0.6);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .santa {
                width: 160px;
                height: 240px;
            }

            .santa-head {
                width: 80px;
                height: 80px;
            }

            .santa-hat {
                border-left-width: 50px;
                border-right-width: 50px;
                border-bottom-width: 60px;
            }

            .santa-body {
                width: 120px;
                height: 100px;
                top: 75px;
            }

            .bunuelo {
                width: 80px;
                height: 80px;
                right: -100px;
                top: 60px;
            }

            .close-btn {
                width: 45px;
                height: 45px;
                font-size: 24px;
            }

            .cta-button {
                padding: 18px 40px;
            }
        }

        @media (max-width: 480px) {
            .santa {
                width: 140px;
                height: 200px;
            }

            .santa-head {
                width: 70px;
                height: 70px;
            }

            .santa-body {
                width: 100px;
                height: 85px;
                top: 65px;
            }

            .bunuelo {
                width: 70px;
                height: 70px;
                right: -80px;
                top: 50px;
            }

            .santa-arm {
                width: 40px;
                height: 70px;
            }

            .santa-leg {
                width: 35px;
                height: 60px;
                top: 140px;
            }

            .close-btn {
                width: 40px;
                height: 40px;
                font-size: 20px;
                top: 15px;
                right: 15px;
            }

            .cta-button {
                padding: 15px 30px;
                margin-top: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="snow-ground">
        <div class="snow-pile"></div>
        <div class="snow-pile"></div>
        <div class="snow-pile"></div>
    </div>

    <button class="close-btn" id="closeBtn">✕</button>

    <div class="container">
        <div class="title">
            <h1>🎄 ¡Feliz Navidad! 🎅</h1>
            <p>El Rey de los Buñuelos</p>
        </div>

      <img src="img/papa-noel.png" alt="Papá Noel" class="santa-image">

        <div class="message">
            <h2>¡Disfruta esta Navidad!</h2>
            <p>Los mejores buñuelos para tu celebración 🎄</p>
        </div>

        <button class="cta-button" id="orderBtn">
            🎅 HAZ TU PEDIDO NAVIDEÑO
        </button>
    </div>

    <script>
        // Crear copos de nieve
        function createSnowflakes() {
            const snowflakes = ['❄', '❅', '❆'];
            for (let i = 0; i < 60; i++) {
                const snowflake = document.createElement('div');
                snowflake.className = 'snowflake';
                snowflake.textContent = snowflakes[Math.floor(Math.random() * snowflakes.length)];
                snowflake.style.left = Math.random() * 100 + '%';
                snowflake.style.animationDuration = (Math.random() * 3 + 2) + 's';
                snowflake.style.animationDelay = Math.random() * 5 + 's';
                snowflake.style.fontSize = (Math.random() * 1 + 0.5) + 'em';
                document.body.appendChild(snowflake);
            }
        }

        function redirectToMain() {
            window.location.href = 'main.php';
        }

        document.addEventListener('DOMContentLoaded', () => {
            createSnowflakes();
            
            document.getElementById('closeBtn').addEventListener('click', redirectToMain);
            document.getElementById('orderBtn').addEventListener('click', redirectToMain);
        });
    </script>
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