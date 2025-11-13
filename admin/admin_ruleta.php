<?php
require_once '../config/config.php';
session_start();

// Verificar si el usuario es administrador
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: login.php');
    exit;
}

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'agregar':
                $stmt = $pdo->prepare("INSERT INTO ruleta_premios (nombre, color, probabilidad, cantidad_sorteos, activo, orden) VALUES (?, ?, ?, ?, 1, ?)");
                $orden = $pdo->query("SELECT MAX(orden) as max_orden FROM ruleta_premios")->fetch()['max_orden'] + 1;
                $stmt->execute([
                    $_POST['nombre'],
                    $_POST['color'],
                    $_POST['probabilidad'],
                    $_POST['cantidad_sorteos'],
                    $orden
                ]);
                $mensaje = "Premio agregado exitosamente";
                break;
                
            case 'editar':
                $stmt = $pdo->prepare("UPDATE ruleta_premios SET nombre = ?, color = ?, probabilidad = ?, cantidad_sorteos = ? WHERE id = ?");
                $stmt->execute([
                    $_POST['nombre'],
                    $_POST['color'],
                    $_POST['probabilidad'],
                    $_POST['cantidad_sorteos'],
                    $_POST['id']
                ]);
                $mensaje = "Premio actualizado exitosamente";
                break;
                
            case 'eliminar':
                $stmt = $pdo->prepare("DELETE FROM ruleta_premios WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $mensaje = "Premio eliminado exitosamente";
                break;
                
            case 'toggle':
                $stmt = $pdo->prepare("UPDATE ruleta_premios SET activo = NOT activo WHERE id = ?");
                $stmt->execute([$_POST['id']]);
                $mensaje = "Estado del premio actualizado";
                break;
        }
    }
}

// Obtener todos los premios
$premios = $pdo->query("SELECT * FROM ruleta_premios ORDER BY orden")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administración de Ruleta - El Rey de los Buñuelos</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header h1 {
            color: #764ba2;
            font-size: 2rem;
        }

        .header-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #f093fb, #f5576c);
            color: white;
        }

        .btn-success {
            background: linear-gradient(135deg, #4facfe, #00f2fe);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #fa709a, #fee140);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.7);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: white;
            padding: 40px;
            border-radius: 20px;
            max-width: 500px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 50px rgba(0, 0, 0, 0.3);
        }

        .modal-header {
            margin-bottom: 30px;
        }

        .modal-header h2 {
            color: #764ba2;
            font-size: 1.8rem;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: bold;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #764ba2;
        }

        .form-group input[type="color"] {
            height: 50px;
            cursor: pointer;
        }

        .form-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 30px;
        }

        /* Tabla de premios */
        .prizes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .prize-card {
            background: white;
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .prize-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        }

        .prize-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 15px;
        }

        .prize-color-indicator {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            border: 3px solid #fff;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        }

        .prize-status {
            padding: 5px 15px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: bold;
        }

        .prize-status.active {
            background: #4CAF50;
            color: white;
        }

        .prize-status.inactive {
            background: #f44336;
            color: white;
        }

        .prize-name {
            font-size: 1.3rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 15px;
        }

        .prize-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 20px;
        }

        .prize-info-item {
            background: #f5f5f5;
            padding: 10px;
            border-radius: 10px;
            text-align: center;
        }

        .prize-info-label {
            font-size: 0.8rem;
            color: #666;
            margin-bottom: 5px;
        }

        .prize-info-value {
            font-size: 1.2rem;
            font-weight: bold;
            color: #764ba2;
        }

        .prize-actions {
            display: flex;
            gap: 10px;
            justify-content: space-between;
        }

        .btn-small {
            padding: 8px 16px;
            font-size: 0.9rem;
        }

        /* Mensaje de éxito/error */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: bold;
            animation: slideDown 0.3s;
        }

        .alert-success {
            background: #4CAF50;
            color: white;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Estadísticas */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: bold;
            color: #764ba2;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #666;
            font-size: 1rem;
        }

        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                align-items: stretch;
            }

            .header-buttons {
                flex-direction: column;
            }

            .prizes-grid {
                grid-template-columns: 1fr;
            }

            .prize-actions {
                flex-direction: column;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🎰 Administración de Ruleta</h1>
            <div class="header-buttons">
                <a href="main.php" class="btn btn-secondary">← Volver al Panel</a>
                <a href="ruleta.php" class="btn btn-success" target="_blank">Ver Ruleta 🎯</a>
                <button class="btn btn-primary" onclick="openModal()">+ Agregar Premio</button>
            </div>
        </div>

        <?php if (isset($mensaje)): ?>
        <div class="alert alert-success"><?php echo $mensaje; ?></div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($premios); ?></div>
                <div class="stat-label">Total Premios</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($premios, fn($p) => $p['activo'])); ?></div>
                <div class="stat-label">Premios Activos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo array_sum(array_column($premios, 'cantidad_sorteos')); ?></div>
                <div class="stat-label">Total Sorteos</div>
            </div>
        </div>

        <!-- Grid de premios -->
        <div class="prizes-grid">
            <?php foreach ($premios as $premio): ?>
            <div class="prize-card">
                <div class="prize-card-header">
                    <div class="prize-color-indicator" style="background-color: <?php echo htmlspecialchars($premio['color']); ?>"></div>
                    <span class="prize-status <?php echo $premio['activo'] ? 'active' : 'inactive'; ?>">
                        <?php echo $premio['activo'] ? '✓ Activo' : '✗ Inactivo'; ?>
                    </span>
                </div>
                
                <div class="prize-name"><?php echo htmlspecialchars($premio['nombre']); ?></div>
                
                <div class="prize-info">
                    <div class="prize-info-item">
                        <div class="prize-info-label">Probabilidad</div>
                        <div class="prize-info-value"><?php echo $premio['probabilidad']; ?>%</div>
                    </div>
                    <div class="prize-info-item">
                        <div class="prize-info-label">Sorteos</div>
                        <div class="prize-info-value"><?php echo $premio['cantidad_sorteos']; ?></div>
                    </div>
                </div>
                
                <div class="prize-actions">
                    <form method="POST" style="flex: 1;">
                        <input type="hidden" name="action" value="toggle">
                        <input type="hidden" name="id" value="<?php echo $premio['id']; ?>">
                        <button type="submit" class="btn btn-secondary btn-small" style="width: 100%;">
                            <?php echo $premio['activo'] ? 'Desactivar' : 'Activar'; ?>
                        </button>
                    </form>
                    <button class="btn btn-primary btn-small" onclick='editPrize(<?php echo json_encode($premio); ?>)'>Editar</button>
                    <form method="POST" onsubmit="return confirm('¿Eliminar este premio?');">
                        <input type="hidden" name="action" value="eliminar">
                        <input type="hidden" name="id" value="<?php echo $premio['id']; ?>">
                        <button type="submit" class="btn btn-danger btn-small">Eliminar</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal para agregar/editar premio -->
    <div class="modal" id="prizeModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Agregar Premio</h2>
            </div>
            <form method="POST" id="prizeForm">
                <input type="hidden" name="action" id="formAction" value="agregar">
                <input type="hidden" name="id" id="prizeId">
                
                <div class="form-group">
                    <label for="nombre">Nombre del Premio *</label>
                    <input type="text" id="nombre" name="nombre" required placeholder="Ej: 🍩 Buñuelo Gratis">
                </div>
                
                <div class="form-group">
                    <label for="color">Color del Segmento *</label>
                    <input type="color" id="color" name="color" required value="#FFD700">
                </div>
                
                <div class="form-group">
                    <label for="probabilidad">Probabilidad (%) *</label>
                    <input type="number" id="probabilidad" name="probabilidad" required min="0" max="100" step="0.1" placeholder="Ej: 20">
                    <small style="color: #666;">La suma de todas las probabilidades debe ser 100%</small>
                </div>
                
                <div class="form-group">
                    <label for="cantidad_sorteos">Cantidad de Sorteos *</label>
                    <input type="number" id="cantidad_sorteos" name="cantidad_sorteos" required min="1" placeholder="Ej: 10">
                    <small style="color: #666;">Cantidad máxima de veces que se puede ganar este premio</small>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancelar</button>
                    <button type="submit" class="btn btn-primary">Guardar</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('modalTitle').textContent = 'Agregar Premio';
            document.getElementById('formAction').value = 'agregar';
            document.getElementById('prizeForm').reset();
            document.getElementById('prizeId').value = '';
            document.getElementById('prizeModal').classList.add('show');
        }

        function editPrize(prize) {
            document.getElementById('modalTitle').textContent = 'Editar Premio';
            document.getElementById('formAction').value = 'editar';
            document.getElementById('prizeId').value = prize.id;
            document.getElementById('nombre').value = prize.nombre;
            document.getElementById('color').value = prize.color;
            document.getElementById('probabilidad').value = prize.probabilidad;
            document.getElementById('cantidad_sorteos').value = prize.cantidad_sorteos;
            document.getElementById('prizeModal').classList.add('show');
        }

        function closeModal() {
            document.getElementById('prizeModal').classList.remove('show');
        }

        // Cerrar modal al hacer clic fuera
        document.getElementById('prizeModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>
</body>
</html>