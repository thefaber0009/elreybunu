<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';

Auth::requireAdmin();

$menuItems = getMenuItems();

$bebidas = [
    ['id' => 'malta-1500ml', 'name' => 'Malta Litro y Medio', 'price' => 6000, 'category' => 'bebidas'],
    ['id' => 'malta-1000ml', 'name' => 'Malta Litro', 'price' => 4000, 'category' => 'bebidas'],
    ['id' => 'malta-personal', 'name' => 'Malta Personal', 'price' => 3000, 'category' => 'bebidas'],
    ['id' => 'malta-lata', 'name' => 'Malta Lata', 'price' => 3000, 'category' => 'bebidas'],
    ['id' => 'malta-mini', 'name' => 'Malta Mini', 'price' => 1500, 'category' => 'bebidas'],
    ['id' => 'valle-1500ml', 'name' => 'Valle 1.5 Litros', 'price' => 4000, 'category' => 'bebidas'],
    ['id' => 'valle-personal', 'name' => 'Valle Personal', 'price' => 2000, 'category' => 'bebidas'],
    ['id' => 'coca-cola-1500ml', 'name' => 'Coca Cola 1.5 Litros', 'price' => 6500, 'category' => 'bebidas'],
    ['id' => 'coca-cola-1000ml', 'name' => 'Coca Cola Litro', 'price' => 4500, 'category' => 'bebidas'],
    ['id' => 'coca-cola-personal', 'name' => 'Coca Cola Personal', 'price' => 3000, 'category' => 'bebidas'],
    ['id' => 'coca-cola-mega', 'name' => 'Coca Cola Mega', 'price' => 11000, 'category' => 'bebidas'],
    ['id' => 'cuatro-1500ml', 'name' => 'Cuatro 1.5 Litros', 'price' => 5000, 'category' => 'bebidas'],
    ['id' => 'cuatro-personal', 'name' => 'Cuatro Personal', 'price' => 2500, 'category' => 'bebidas'],
    ['id' => 'kola-roman-1500ml', 'name' => 'Kola Román 1.5 Litros', 'price' => 4500, 'category' => 'bebidas'],
    ['id' => 'kola-roman-personal', 'name' => 'Kola Román Personal', 'price' => 2500, 'category' => 'bebidas'],
    ['id' => 'jugo-hit-1500ml', 'name' => 'Jugo Hit 1.5 Litros', 'price' => 5000, 'category' => 'bebidas'],
    ['id' => 'jugo-hit-personal', 'name' => 'Jugo Hit Personal', 'price' => 3000, 'category' => 'bebidas'],
    ['id' => 'jugo-pul-1500ml', 'name' => 'Jugo Pul 1.5 Litros', 'price' => 6500, 'category' => 'bebidas'],
    ['id' => 'jugo-pul-1000ml', 'name' => 'Jugo Pul Litro', 'price' => 5500, 'category' => 'bebidas'],
    ['id' => 'jugo-pul-personal', 'name' => 'Jugo Pul Personal', 'price' => 3000, 'category' => 'bebidas'],
    ['id' => 'avenas-bolsa', 'name' => 'Avenas Bolsa', 'price' => 2000, 'category' => 'bebidas']
];

foreach ($menuItems as &$item) {
    if (in_array($item['id'], ['bunuelo-clasico', 'bunuelo-queso'])) {
        $item['category'] = 'tradicional';
    } elseif (in_array($item['id'], ['bunuelo-hawaiano', 'bunuelo-ranchero', 'bunuelo-mermelada', 'bunuelo-bocadillo', 'bunuelo-arequipe'])) {
        $item['category'] = 'especial';
    }
}
unset($item);

// Evitar duplicados usando el ID como clave
$allMenuItems = [];
foreach ($menuItems as $item) {
    $allMenuItems[$item['id']] = $item;
}
foreach ($bebidas as $item) {
    $allMenuItems[$item['id']] = $item;
}
$allMenuItems = array_values($allMenuItems); // Reindexar el array

// Costo fijo de domicilio
$DELIVERY_COST = 3000;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos a Domicilio - Admin</title>
    <meta name="csrf-token" content="<?= Auth::getCSRFToken() ?>">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #f7fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .header { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 1rem 1.5rem; box-shadow: 0 4px 6px rgba(0,0,0,0.1); position: sticky; top: 0; z-index: 100; }
        .header-content { max-width: 1400px; margin: 0 auto; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }
        .header h1 { font-size: 1.25rem; }
        .header-actions { display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; }
        .btn-back-dashboard { background: rgba(255,255,255,0.2); color: white; padding: 0.5rem 1rem; border-radius: 8px; text-decoration: none; transition: all 0.3s ease; font-weight: 600; font-size: 0.9rem; }
        .btn-back-dashboard:hover { background: rgba(255,255,255,0.3); }
        .main-container { max-width: 1400px; margin: 1.5rem auto; padding: 0 1rem; }
        .main-layout { display: grid; grid-template-columns: 1fr; gap: 1.5rem; }
        .customer-section { background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); margin-bottom: 1.5rem; }
        .section-title { font-size: 1.1rem; font-weight: 600; color: #2d3748; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem; }
        .form-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .form-group { margin-bottom: 0; }
        .form-group.full-width { grid-column: 1 / -1; }
        .form-label { display: flex; align-items: center; gap: 0.5rem; font-weight: 600; color: #2d3748; margin-bottom: 0.5rem; font-size: 0.95rem; }
        .required { color: #ef4444; }
        .form-input, .form-textarea { width: 100%; padding: 0.75rem; border: 2px solid #e2e8f0; border-radius: 8px; font-size: 1rem; transition: all 0.3s ease; font-family: inherit; }
        .form-textarea { min-height: 80px; resize: vertical; }
        .form-input:focus, .form-textarea:focus { outline: none; border-color: #10b981; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1); }
        .menu-sections { background: white; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); overflow: hidden; }
        .menu-section-expandable { border-bottom: 1px solid #e2e8f0; }
        .menu-section-expandable:last-child { border-bottom: none; }
        .section-header-clickable { display: flex; justify-content: space-between; align-items: center; padding: 1.25rem 1.5rem; cursor: pointer; background: white; transition: background 0.2s ease; }
        .section-header-clickable:hover { background: #f7fafc; }
        .section-header-content { display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap; }
        .section-icon { font-size: 1.5rem; }
        .section-header-content h2 { font-size: 1.1rem; color: #2d3748; }
        .item-count { color: #718096; font-size: 0.85rem; }
        .expand-arrow { font-size: 1.25rem; color: #10b981; font-weight: bold; }
        .menu-items-container { padding: 0 1.5rem 1rem 1.5rem; }
        .menu-item { display: flex; justify-content: space-between; align-items: center; padding: 1rem; margin-bottom: 0.75rem; background: #f7fafc; border-radius: 8px; border: 2px solid transparent; transition: all 0.3s ease; gap: 1rem; }
        .menu-item:hover { border-color: #10b981; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.15); }
        .item-details { flex: 1; min-width: 0; }
        .item-name { font-weight: 600; color: #2d3748; font-size: 0.95rem; margin-bottom: 0.25rem; }
        .item-description { font-size: 0.8rem; color: #718096; }
        .item-right { display: flex; align-items: center; gap: 1rem; flex-shrink: 0; }
        .item-price { font-weight: 700; color: #10b981; font-size: 1rem; min-width: 70px; text-align: right; }
        .quantity-controls { display: flex; align-items: center; gap: 0.5rem; background: white; padding: 0.25rem; border-radius: 8px; }
        .qty-btn { width: 32px; height: 32px; border-radius: 6px; border: 2px solid #e2e8f0; background: white; font-size: 1.25rem; font-weight: bold; cursor: pointer; transition: all 0.2s ease; display: flex; align-items: center; justify-content: center; }
        .qty-btn:hover { background: #10b981; color: white; border-color: #10b981; }
        .qty-display { min-width: 35px; text-align: center; font-weight: 700; font-size: 1rem; color: #2d3748; }
        .order-summary { background: white; padding: 1.5rem; border-radius: 12px; box-shadow: 0 2px 8px rgba(0,0,0,0.1); position: sticky; top: 90px; }
        .summary-title { font-size: 1.25rem; margin-bottom: 1rem; color: #2d3748; }
        .summary-items { max-height: 300px; overflow-y: auto; margin-bottom: 1rem; }
        .summary-item { display: flex; align-items: center; gap: 0.75rem; padding: 0.75rem; background: #f7fafc; border-radius: 8px; margin-bottom: 0.5rem; font-size: 0.9rem; }
        .item-qty { font-weight: 700; color: #10b981; min-width: 40px; }
        .item-name-summary { flex: 1; color: #2d3748; }
        .item-price-summary { font-weight: 600; color: #2d3748; }
        .remove-btn { width: 28px; height: 28px; border-radius: 50%; background: #ef4444; color: white; border: none; font-size: 1.1rem; cursor: pointer; transition: all 0.2s ease; }
        .remove-btn:hover { background: #dc2626; transform: scale(1.1); }
        .empty-cart { text-align: center; color: #a0aec0; padding: 2rem; font-style: italic; }
        .summary-breakdown { padding: 1rem; background: #f7fafc; border-radius: 8px; margin-bottom: 1rem; }
        .summary-line { display: flex; justify-content: space-between; padding: 0.5rem 0; font-size: 0.95rem; }
        .summary-line.delivery { color: #10b981; font-weight: 600; }
        .summary-total { display: flex; justify-content: space-between; padding: 1rem; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 8px; font-size: 1.25rem; font-weight: 700; color: white; margin-bottom: 1rem; }
        .payment-section { margin-bottom: 1rem; }
        .payment-title { font-weight: 600; margin-bottom: 0.75rem; color: #2d3748; font-size: 0.95rem; }
        .payment-methods { display: grid; grid-template-columns: repeat(2, 1fr); gap: 0.5rem; }
        .payment-option input[type="radio"] { display: none; }
        .payment-label { display: flex; flex-direction: column; align-items: center; gap: 0.25rem; padding: 0.75rem 0.5rem; background: white; border: 2px solid #e2e8f0; border-radius: 8px; cursor: pointer; transition: all 0.3s ease; font-size: 0.85rem; }
        .payment-option input[type="radio"]:checked + .payment-label { background: #10b981; color: white; border-color: #10b981; }
        .payment-label:hover { border-color: #cbd5e0; }
        .payment-icon { font-size: 1.5rem; }
        .payment-status-section { margin-bottom: 1rem; }
        .action-buttons { display: flex; flex-direction: column; gap: 0.75rem; }
        .btn { padding: 0.875rem 1.5rem; border: none; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; width: 100%; }
        .btn-primary { background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 8px 16px rgba(16, 185, 129, 0.3); }
        .btn-secondary { background: #e2e8f0; color: #2d3748; }
        .btn-secondary:hover { background: #cbd5e0; }
        .btn:disabled { opacity: 0.5; cursor: not-allowed; }
        .btn-payment-status { padding: 0.875rem 1.5rem; border: none; border-radius: 8px; font-size: 0.95rem; font-weight: 600; cursor: pointer; transition: all 0.3s ease; width: 100%; display: flex; align-items: center; justify-content: center; gap: 0.75rem; }
        .btn-payment-status:hover { transform: translateY(-2px); box-shadow: 0 8px 16px rgba(0,0,0,0.15); }
        .btn-payment-status.pending { background: #fef3c7; border: 2px solid #f59e0b; color: #92400e; }
        .btn-payment-status.paid { background: #d1fae5; border: 2px solid #10b981; color: #065f46; }
        .toggle-icon { font-size: 1.5rem; }
        .success-modal { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.7); display: none; align-items: center; justify-content: center; z-index: 10000; padding: 1rem; }
        .success-modal.show { display: flex; }
        .success-content { background: white; padding: 2rem; border-radius: 20px; text-align: center; max-width: 500px; width: 100%; }
        .success-icon { font-size: 4rem; margin-bottom: 1rem; }
        .success-title { color: #10b981; margin-bottom: 1rem; font-size: 1.5rem; }
        .order-details { background: #f7fafc; padding: 1rem; border-radius: 12px; margin: 1rem 0; }
        .order-details p { margin: 0.5rem 0; font-size: 1rem; }
        .loading-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); display: none; align-items: center; justify-content: center; z-index: 9999; }
        .loading-overlay.show { display: flex; }
        .loading-spinner { width: 50px; height: 50px; border: 5px solid #f3f3f3; border-top: 5px solid #10b981; border-radius: 50%; animation: spin 1s linear infinite; }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
        @media (min-width: 768px) { .header h1 { font-size: 1.5rem; } .main-layout { grid-template-columns: 1fr 380px; } }
        @media (max-width: 767px) { .header-content { flex-direction: column; align-items: flex-start; } .main-container { padding: 0 0.75rem; } .customer-section, .menu-sections, .order-summary { padding: 1rem; } .section-header-clickable { padding: 1rem; } .menu-items-container { padding: 0 1rem 0.75rem 1rem; } .menu-item { flex-direction: column; align-items: flex-start; } .item-right { width: 100%; justify-content: space-between; } .payment-methods { grid-template-columns: 1fr; } .order-summary { position: static; } }
    </style>
</head>
<body>
    <div class="loading-overlay" id="loadingOverlay"><div class="loading-spinner"></div></div>
    <div class="success-modal" id="successModal">
        <div class="success-content">
            <div class="success-icon">✅</div>
            <h2 class="success-title">¡Pedido a Domicilio Confirmado!</h2>
            <div class="order-details" id="orderDetailsModal"></div>
            <p>🖨️ Ticket agregado a la cola de impresión</p>
            <button class="btn btn-primary" onclick="closeSuccessModal()">Hacer Nuevo Pedido</button>
        </div>
    </div>
    <div class="header">
        <div class="header-content">
            <h1>🏍️ Pedidos a Domicilio - Panel Administrador</h1>
            <div class="header-actions">
                <span>Admin: <?= e(Auth::getCurrentUser()['username']) ?></span>
                <a href="local-orders.php" class="btn-back-dashboard" style="background: rgba(102, 126, 234, 0.3);">
                    🪁 Pedidos en Local
                </a>
                <a href="dashboard.php" class="btn-back-dashboard">← Dashboard</a>
            </div>
        </div>
    </div>
    <div class="main-container">
        <div class="main-layout">
            <div>
                <div class="customer-section">
                    <div class="section-title">
                        <span>📍</span>
                        <span>Información de Entrega</span>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">
                                <span>👤</span>
                                <span>Nombre del Cliente</span>
                                <span class="required">*</span>
                            </label>
                            <input type="text" id="customerName" class="form-input" placeholder="Nombre completo" required>
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <span>📱</span>
                                <span>Teléfono</span>
                                <span class="required">*</span>
                            </label>
                            <input type="tel" id="phone" class="form-input" placeholder="Ej: 3001234567" required>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">
                                <span>🏘️</span>
                                <span>Barrio</span>                            
                            </label>
                            <input type="text" id="neighborhood" class="form-input" placeholder="Nombre del barrio">
                        </div>
                        <div class="form-group">
                            <label class="form-label">
                                <span>🏠</span>
                                <span>Dirección</span>                             
                            </label>
                            <input type="text" id="address" class="form-input" placeholder="Calle, carrera, número">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group full-width">
                            <label class="form-label">
                                <span>📝</span>
                                <span>Referencias (Opcional)</span>
                            </label>
                            <textarea id="references" class="form-textarea" placeholder="Casa de color verde, portón negro, cerca del colegio..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="menu-sections">
                    <div class="menu-section-expandable">
                        <div class="section-header-clickable" onclick="toggleSection('traditional')">
                            <div class="section-header-content">
                                <span class="section-icon">⭐</span>
                                <h2>Buñuelos Tradicionales</h2>
                                <span class="item-count">(2 opciones)</span>
                            </div>
                            <span class="expand-arrow" id="arrow-traditional">▼</span>
                        </div>
                        <div class="menu-items-container" id="section-traditional" style="display: block;">
                            <?php 
                            $tradicionales = array_filter($allMenuItems, function($item) {
                                return $item['category'] === 'tradicional' || $item['category'] === 'traditional';
                            });
                            foreach ($tradicionales as $item): 
                            ?>
                            <div class="menu-item">
                                <div class="item-details">
                                    <h3 class="item-name"><?= e($item['name']) ?></h3>
                                    <p class="item-description"><?= e($item['description'] ?? '') ?></p>
                                </div>
                                <div class="item-right">
                                    <div class="item-price"><?= formatCurrency($item['price']) ?></div>
                                    <div class="quantity-controls">
                                        <button class="qty-btn" onclick="updateQuantity('<?= $item['id'] ?>', -1)">−</button>
                                        <span class="qty-display" id="qty-<?= $item['id'] ?>">0</span>
                                        <button class="qty-btn" onclick="updateQuantity('<?= $item['id'] ?>', 1)">+</button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="menu-section-expandable">
                        <div class="section-header-clickable" onclick="toggleSection('special')">
                            <div class="section-header-content">
                                <span class="section-icon">⭐</span>
                                <h2>Buñuelos Especiales</h2>
                                <span class="item-count">(5 opciones)</span>
                            </div>
                            <span class="expand-arrow" id="arrow-special">▶</span>
                        </div>
                        <div class="menu-items-container" id="section-special" style="display: none;">
                            <?php 
                            $especiales = array_filter($allMenuItems, function($item) {
                                return $item['category'] === 'especial' || $item['category'] === 'special';
                            });
                            foreach ($especiales as $item): 
                            ?>
                            <div class="menu-item">
                                <div class="item-details">
                                    <h3 class="item-name"><?= e($item['name']) ?></h3>
                                    <p class="item-description"><?= e($item['description'] ?? '') ?></p>
                                </div>
                                <div class="item-right">
                                    <div class="item-price"><?= formatCurrency($item['price']) ?></div>
                                    <div class="quantity-controls">
                                        <button class="qty-btn" onclick="updateQuantity('<?= $item['id'] ?>', -1)">−</button>
                                        <span class="qty-display" id="qty-<?= $item['id'] ?>">0</span>
                                        <button class="qty-btn" onclick="updateQuantity('<?= $item['id'] ?>', 1)">+</button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="menu-section-expandable">
                        <div class="section-header-clickable" onclick="toggleSection('drinks')">
                            <div class="section-header-content">
                                <span class="section-icon">🥤</span>
                                <h2>Bebidas</h2>
                                <span class="item-count">(20 opciones)</span>
                            </div>
                            <span class="expand-arrow" id="arrow-drinks">▶</span>
                        </div>
                        <div class="menu-items-container" id="section-drinks" style="display: none;">
                            <?php 
                            $bebidas_items = array_filter($allMenuItems, fn($item) => $item['category'] === 'bebidas');
                            foreach ($bebidas_items as $item): 
                            ?>
                            <div class="menu-item">
                                <div class="item-details"><h3 class="item-name"><?= e($item['name']) ?></h3></div>
                                <div class="item-right">
                                    <div class="item-price"><?= formatCurrency($item['price']) ?></div>
                                    <div class="quantity-controls">
                                        <button class="qty-btn" onclick="updateQuantity('<?= $item['id'] ?>', -1)">−</button>
                                        <span class="qty-display" id="qty-<?= $item['id'] ?>">0</span>
                                        <button class="qty-btn" onclick="updateQuantity('<?= $item['id'] ?>', 1)">+</button>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div>
                <div class="order-summary">
                    <h3 class="summary-title">🛒 Resumen del Pedido</h3>
                    <div class="summary-items" id="summaryItems">
                        <div class="empty-cart">No hay productos seleccionados</div>
                    </div>
                    <div class="summary-breakdown" id="summaryBreakdown" style="display: none;">
                        <div class="summary-line">
                            <span>Subtotal Productos:</span>
                            <span id="subtotalAmount">$0</span>
                        </div>
                        <div class="summary-line delivery">
                            <span>🏍️ Envío a Domicilio:</span>
                            <span><?= formatCurrency($DELIVERY_COST) ?></span>
                        </div>
                    </div>
                    <div class="summary-total">
                        <span>Total a Pagar:</span>
                        <span id="totalAmount">$0</span>
                    </div>
                    <div class="payment-section">
                        <div class="payment-title">💳 Método de Pago</div>
                        <div class="payment-methods">
                            <label class="payment-option">
                                <input type="radio" name="paymentMethod" value="cash" checked>
                                <span class="payment-label"><span class="payment-icon">💵</span><span>Efectivo</span></span>
                            </label>
                            <label class="payment-option">
                                <input type="radio" name="paymentMethod" value="transfer">
                                <span class="payment-label"><span class="payment-icon">📱</span><span>Transferencia</span></span>
                            </label>
                        </div>
                    </div>
                    <div class="payment-status-section">
                        <button type="button" class="btn btn-payment-status pending" id="paymentToggle" onclick="togglePaymentStatus()">
                           <span class="toggle-text" id="toggleText">⏳ Pendiente de Pago</span>
                        </button>
                    </div>
                    <div class="action-buttons">
                        <button class="btn btn-primary" onclick="confirmOrder()" id="confirmBtn">✅ Confirmar Domicilio y Imprimir</button>
                        <button class="btn btn-secondary" onclick="clearOrder()">🗑️ Limpiar Pedido</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<script>
    const menuItems = <?= json_encode($allMenuItems) ?>;
    const CSRF_TOKEN = '<?= Auth::getCSRFToken() ?>';
    const DELIVERY_COST = <?= $DELIVERY_COST ?>;
    let quantities = {};
    let isPaid = false;

    document.addEventListener('DOMContentLoaded', () => {
        updateSummary();
    });

    function togglePaymentStatus() {
        isPaid = !isPaid;
        const btn = document.getElementById('paymentToggle');
        const text = document.getElementById('toggleText');
        
        if (isPaid) {
            btn.classList.remove('pending');
            btn.classList.add('paid');
            text.innerHTML = '<span class="toggle-icon">✅</span> PAGADO';
        } else {
            btn.classList.remove('paid');
            btn.classList.add('pending');
            text.innerHTML = '<span class="toggle-icon">⏳</span> Pendiente de Pago';
        }
    }

    function toggleSection(id) {
        const section = document.getElementById(`section-${id}`);
        const arrow = document.getElementById(`arrow-${id}`);
        if (!section || !arrow) return;
        section.style.display = section.style.display === 'none' ? 'block' : 'none';
        arrow.textContent = section.style.display === 'none' ? '▶' : '▼';
    }

    function updateQuantity(itemId, change) {
        quantities[itemId] = Math.max(0, (quantities[itemId] || 0) + change);
        const qtyDisplay = document.getElementById(`qty-${itemId}`);
        if (qtyDisplay) qtyDisplay.textContent = quantities[itemId];
        updateSummary();
    }

    function updateSummary() {
        const summaryItems = document.getElementById('summaryItems');
        const subtotalAmount = document.getElementById('subtotalAmount');
        const totalAmount = document.getElementById('totalAmount');
        const summaryBreakdown = document.getElementById('summaryBreakdown');
        
        const selectedItems = menuItems.filter(item => quantities[item.id] > 0)
            .map(item => ({ ...item, quantity: quantities[item.id] }));
        
        if (selectedItems.length === 0) {
            summaryItems.innerHTML = '<div class="empty-cart">No hay productos seleccionados</div>';
            subtotalAmount.textContent = '$0';
            totalAmount.textContent = '$0';
            summaryBreakdown.style.display = 'none';
            return;
        }
        
        let html = '', subtotal = 0;
        selectedItems.forEach(item => {
            const itemSubtotal = item.price * item.quantity;
            subtotal += itemSubtotal;
            html += `<div class="summary-item">
                <span class="item-qty">${item.quantity}x</span>
                <span class="item-name-summary">${item.name}</span>
                <span class="item-price-summary">${formatCurrency(itemSubtotal)}</span>
                <button class="remove-btn" onclick="removeItem('${item.id}')">×</button>
            </div>`;
        });
        
        summaryItems.innerHTML = html;
        subtotalAmount.textContent = formatCurrency(subtotal);
        
        const total = subtotal + DELIVERY_COST;
        totalAmount.textContent = formatCurrency(total);
        summaryBreakdown.style.display = 'block';
    }

    function removeItem(itemId) {
        quantities[itemId] = 0;
        updateQuantity(itemId, 0);
    }

    function clearOrder() {
        if (confirm('¿Estás seguro de limpiar el pedido actual?')) {
            quantities = {};
            isPaid = false;
            
            document.querySelectorAll('.qty-display').forEach(el => el.textContent = '0');
            updateSummary();
            clearAllFields();
            document.querySelector('input[name="paymentMethod"][value="cash"]').checked = true;
            
            const btn = document.getElementById('paymentToggle');
            const text = document.getElementById('toggleText');
            
            if (btn && text) {
                btn.classList.remove('paid');
                btn.classList.add('pending');
                text.innerHTML = '<span class="toggle-icon">⏳</span> Pendiente de Pago';
            }
        }
    }

    // 🔥 Función para limpiar TODOS los campos del formulario
    function clearAllFields() {
        document.getElementById('customerName').value = '';
        document.getElementById('phone').value = '';
        document.getElementById('neighborhood').value = '';
        document.getElementById('address').value = '';
        document.getElementById('references').value = '';
    }

    async function confirmOrder() {
        // Validar campos requeridos
        const customerName = document.getElementById('customerName').value.trim();
        const phone = document.getElementById('phone').value.trim();
        const neighborhood = document.getElementById('neighborhood').value.trim();
        const address = document.getElementById('address').value.trim();
        const references = document.getElementById('references').value.trim();

        if (!customerName) {
            alert('Por favor ingresa el nombre del cliente');
            document.getElementById('customerName').focus();
            return;
        }

        if (!phone) {
            alert('Por favor ingresa el teléfono');
            document.getElementById('phone').focus();
            return;
        }
        //
       // if (!neighborhood) {
        //    alert('Por favor ingresa el barrio');
        //    document.getElementById('neighborhood').focus();
        //    return;
      //  }

       // if (!address) {
       //     alert('Por favor ingresa la dirección');
       //     document.getElementById('address').focus();
       //     return;
       // }

        const selectedItems = menuItems.filter(item => quantities[item.id] > 0)
            .map(item => ({ 
                ...item, 
                quantity: quantities[item.id] 
            }));

        if (selectedItems.length === 0) {
            alert('Por favor selecciona al menos un producto');
            return;
        }

        const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
        const paymentStatus = isPaid ? 'paid' : 'pending';

        const confirmBtn = document.getElementById('confirmBtn');
        confirmBtn.disabled = true;
        confirmBtn.innerHTML = '⏳ Procesando...';
        showLoading();

        try {
            const orderData = {
                customerName: customerName,
                orderType: 'delivery',
                items: selectedItems.map(item => ({
                    id: item.id,
                    name: item.name,
                    price: item.price,
                    quantity: item.quantity,
                    subtotal: item.price * item.quantity
                })),
                paymentMethod: paymentMethod,
                paymentStatus: paymentStatus,
                deliveryData: {
                    phone: phone,
                    fullName: customerName,
                    address: address,
                    neighborhood: neighborhood,
                    references: references || null,
                    paymentMethod: paymentMethod
                },
                bypassRateLimit: true,
                adminOrder: true
            };

            console.log('Sending delivery order data:', orderData);

            const response = await fetch('../api/orders_create.php', {
                method: 'POST',
                headers: { 
                    'Content-Type': 'application/json', 
                    'X-Admin-Request': 'true' 
                },
                body: JSON.stringify(orderData)
            });
            
            if (!response.ok) throw new Error(`Error del servidor (${response.status})`);
            
            const result = await response.json();
            console.log('Server response:', result);

            if (!result.success) throw new Error(result.error || 'Error al crear el pedido');
            
            showSuccess(result.data);

            // 🔥 Limpiar TODO después de confirmar el pedido
            quantities = {};
            isPaid = false;
            clearAllFields(); // 👈 LIMPIAR TODOS LOS CAMPOS
            document.querySelectorAll('.qty-display').forEach(el => el.textContent = '0');
            updateSummary();
            document.querySelector('input[name="paymentMethod"][value="cash"]').checked = true;

            const btn = document.getElementById('paymentToggle');
            const text = document.getElementById('toggleText');
            
            if (btn && text) {
                btn.classList.remove('paid');
                btn.classList.add('pending');
                text.innerHTML = '<span class="toggle-icon">⏳</span> Pendiente de Pago';
            }

        } catch (error) {
            console.error('Error completo:', error);
            alert('Error: ' + error.message);
        } finally {
            hideLoading();
            confirmBtn.disabled = false;
            confirmBtn.innerHTML = '✅ Confirmar Domicilio y Imprimir';
        }
    }

    function showSuccess(orderData) {
        document.getElementById('orderDetailsModal').innerHTML = `
            <p><strong>Código:</strong> ${orderData.order_code}</p>
            <p><strong>Turno:</strong> ${orderData.turn_display}</p>
            <p><strong>Total:</strong> ${formatCurrency(orderData.total)}</p>
            <p><strong>Tipo:</strong> DOMICILIO</p>
        `;
        
        const modal = document.getElementById('successModal');
        modal.classList.add('show');
        
        setTimeout(() => {
            modal.classList.remove('show');
        }, 1000);
    }

    function closeSuccessModal() {
        document.getElementById('successModal').classList.remove('show');
    }

    function showLoading() {
        document.getElementById('loadingOverlay').classList.add('show');
    }

    function hideLoading() {
        document.getElementById('loadingOverlay').classList.remove('show');
    }

    function formatCurrency(amount) {
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            minimumFractionDigits: 0
        }).format(amount);
    }
</script>
</body>
</html>