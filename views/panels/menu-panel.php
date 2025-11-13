<?php
/**
 * Menu Panel - Generación Dinámica desde Base de Datos
 */

// Obtener productos activos de la base de datos
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/db.php';

$db = getDB();

// Obtener todos los productos activos agrupados por categoría
$stmt = $db->prepare("
    SELECT id, nombre, descripcion, precio, categoria 
    FROM productos 
    WHERE activo = 1 
    ORDER BY categoria, nombre
");
$stmt->execute();
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar productos por categoría
$categorias = [
    'tradicional' => [],
    'especial' => [],
    'bebidas' => []
];

foreach ($productos as $producto) {
    if (isset($categorias[$producto['categoria']])) {
        $categorias[$producto['categoria']][] = $producto;
    }
}

// Información de las categorías para el display
$categoriasInfo = [
    'tradicional' => [
        'titulo' => 'Buñuelos Tradicionales',
        'icono' => '<img src="./img/bunuelo.png" alt="Buñuelo" style="width: 22px; height: 26px; vertical-align: middle;">',
        'id' => 'traditional'
    ],
    'especial' => [
        'titulo' => 'Buñuelos Especiales',
        'icono' => '⭐',
        'id' => 'special'
    ],
    'bebidas' => [
        'titulo' => 'Bebidas',
        'icono' => '🥤',
        'id' => 'drinks'
    ]
];

// Función helper para formatear precio
function formatearPrecio($precio) {
    return '$' . number_format($precio, 0, ',', '.');
}
?>

<!-- Menu -->
<div id="menuView" class="view" style="display: none;">
    <div class="container">
        <div class="menu-header">
            <button class="btn-back">← Atrás</button>
            
            <div class="greeting-section">
                <h1 id="customerGreeting"></h1>
                <p class="greeting-subtitle">Elige tus buñuelos favoritos</p>
            </div>
        </div>
        
        <div class="menu-layout">
            <div class="menu-content">
                <?php foreach ($categorias as $categoria => $items): ?>
                    <?php if (!empty($items) && isset($categoriasInfo[$categoria])): ?>
                        <?php 
                            $info = $categoriasInfo[$categoria];
                            $totalItems = count($items);
                            // Determinar si la sección debe estar abierta por defecto
                            $isOpen = ($categoria === 'tradicional') ? 'block' : 'none';
                            $arrowDirection = ($categoria === 'tradicional') ? '▼' : '▶';
                        ?>
                        
                        <!-- Sección: <?= htmlspecialchars($info['titulo']) ?> -->
                        <div class="menu-section-expandable">
                            <div class="section-header-clickable" onclick="toggleMenuSection('<?= $info['id'] ?>')">
                                <div class="section-header-content">
                                    <?php if ($categoria === 'tradicional'): ?>
                                        <?= $info['icono'] ?>
                                    <?php else: ?>
                                        <span class="section-icon"><?= $info['icono'] ?></span>
                                    <?php endif; ?>
                                    <h2><?= htmlspecialchars($info['titulo']) ?></h2>
                                    <span class="item-count">(<?= $totalItems ?> opciones)</span>
                                </div>
                                <span class="expand-arrow" id="arrow-<?= $info['id'] ?>"><?= $arrowDirection ?></span>
                            </div>
                            
                            <div class="menu-items-container" id="section-<?= $info['id'] ?>" style="display: <?= $isOpen ?>;">
                                <?php foreach ($items as $item): ?>
                                    <!-- Item: <?= htmlspecialchars($item['nombre']) ?> -->
                                    <div class="menu-item" data-item-id="<?= htmlspecialchars($item['id']) ?>">
                                        <div class="item-details">
                                            <h3 class="item-name"><?= htmlspecialchars($item['nombre']) ?></h3>
                                            <?php if (!empty($item['descripcion'])): ?>
                                                <p class="item-description"><?= htmlspecialchars($item['descripcion']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <div class="item-right">
                                            <div class="item-price"><?= formatearPrecio($item['precio']) ?></div>
                                            <div class="quantity-controls">
                                                <button type="button" class="qty-btn minus">-</button>
                                                <span class="qty-display" id="qty-<?= htmlspecialchars($item['id']) ?>">0</span>
                                                <button type="button" class="qty-btn plus">+</button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
            
            <!-- Order Summary -->
            <div class="order-summary-sidebar">
                <div class="summary-card">
                    <h3 class="summary-title">Resumen del Pedido</h3>
                    
                    <div id="orderItems" class="order-items"></div>
                    
                    <div id="orderTotal" class="order-total" style="display: none;">
                        <div class="total-line">
                            <span class="total-label">Total:</span>
                            <span id="totalAmount" class="total-price"></span>
                        </div>
                        <button id="continueBtn" class="summary-btn">Ver Resumen</button>
                    </div>
                    
                    <div id="emptyCart" class="empty-state">
                        <p>Selecciona algunos buñuelos para continuar</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Pasar productos de PHP a JavaScript
window.phpMenuItems = <?= json_encode(array_values($productos)) ?>;

// Debug: Verificar que los productos se cargaron correctamente
console.log('🔍 Productos cargados desde PHP:', window.phpMenuItems);
console.log('📊 Total productos:', window.phpMenuItems.length);

// Función para toggle de secciones del menú
function toggleMenuSection(sectionId) {
    const section = document.getElementById(`section-${sectionId}`);
    const arrow = document.getElementById(`arrow-${sectionId}`);
    
    if (!section || !arrow) {
        console.error('Section or arrow not found:', sectionId);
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
</script>