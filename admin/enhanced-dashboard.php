<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';

Auth::requireAdmin();

// Get orders with filters
$statusFilter = $_GET['status'] ?? '';
$typeFilter = $_GET['type'] ?? '';
$queueFilter = $_GET['queue'] ?? '';

$db = getDB();

// Build query with filters
$whereConditions = [];
$params = [];

if ($statusFilter) {
    $whereConditions[] = "o.status = ?";
    $params[] = $statusFilter;
}

if ($typeFilter) {
    $whereConditions[] = "o.order_type = ?";
    $params[] = $typeFilter;
}

if ($queueFilter) {
    $whereConditions[] = "o.queue_type = ?";
    $params[] = $queueFilter;
}

$whereClause = '';
if ($whereConditions) {
    $whereClause = 'WHERE ' . implode(' AND ', $whereConditions);
}

// Get orders with items
$stmt = $db->prepare("
    SELECT o.*, d.address, d.phone as delivery_phone, o.payment_status
    FROM orders o 
    LEFT JOIN deliveries d ON o.id = d.order_id 
    $whereClause 
    ORDER BY o.created_at DESC 
    LIMIT 50
");
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Get order items for each order
foreach ($orders as &$order) {
    $itemsStmt = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $itemsStmt->execute([$order['id']]);
    $order['items'] = $itemsStmt->fetchAll();
}

// Enhanced Statistics - Today, Yesterday, This Week, This Month
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$weekStart = date('Y-m-d', strtotime('monday this week'));
$monthStart = date('Y-m-01');

// Today's stats
$statsStmt = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
        SUM(CASE WHEN status = 'preparing' THEN 1 ELSE 0 END) as preparing_orders,
        SUM(CASE WHEN status = 'ready' THEN 1 ELSE 0 END) as ready_orders,
        SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders,
        SUM(CASE WHEN substr(created_at, 1, 10) = ? THEN total ELSE 0 END) as today_revenue,
        AVG(total) as avg_order_value
    FROM orders 
    WHERE substr(created_at, 1, 10) = ?
");
$statsStmt->execute([$today, $today]);
$todayStats = $statsStmt->fetch();

// Yesterday's stats for comparison
$yesterdayStmt = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(total) as total_revenue
    FROM orders 
    WHERE substr(created_at, 1, 10) = ?
");
$yesterdayStmt->execute([$yesterday]);
$yesterdayStats = $yesterdayStmt->fetch();

// This week's stats
$weekStmt = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(total) as total_revenue
    FROM orders 
    WHERE substr(created_at, 1, 10) >= ?
");
$weekStmt->execute([$weekStart]);
$weekStats = $weekStmt->fetch();

// This month's stats
$monthStmt = $db->prepare("
    SELECT 
        COUNT(*) as total_orders,
        SUM(total) as total_revenue,
        COUNT(DISTINCT customer_name) as unique_customers
    FROM orders 
    WHERE substr(created_at, 1, 7) = ?
");
$monthStmt->execute([date('Y-m')]);
$monthStats = $monthStmt->fetch();

// Popular items analysis
$popularItemsStmt = $db->prepare("
    SELECT 
        oi.name,
        SUM(oi.quantity) as total_quantity,
        COUNT(DISTINCT oi.order_id) as times_ordered,
        SUM(oi.subtotal) as total_revenue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    WHERE substr(o.created_at, 1, 10) = ?
    GROUP BY oi.name
    ORDER BY total_quantity DESC
    LIMIT 10
");
$popularItemsStmt->execute([$today]);
$popularItems = $popularItemsStmt->fetchAll();

// Peak hours analysis
$hourlyStmt = $db->prepare("
    SELECT 
        CASE 
            WHEN CAST(substr(created_at, 12, 2) AS INTEGER) BETWEEN 6 AND 11 THEN 'Mañana'
            WHEN CAST(substr(created_at, 12, 2) AS INTEGER) BETWEEN 12 AND 16 THEN 'Tarde'
            WHEN CAST(substr(created_at, 12, 2) AS INTEGER) BETWEEN 17 AND 20 THEN 'Noche'
            ELSE 'Madrugada'
        END as period,
        COUNT(*) as order_count,
        SUM(total) as period_revenue
    FROM orders 
    WHERE substr(created_at, 1, 10) = ?
    GROUP BY period
    ORDER BY order_count DESC
");
$hourlyStmt->execute([$today]);
$hourlyStats = $hourlyStmt->fetchAll();

// Calculate growth rates
$orderGrowth = $yesterdayStats['total_orders'] > 0 ? 
    round((($todayStats['total_orders'] - $yesterdayStats['total_orders']) / $yesterdayStats['total_orders']) * 100, 1) : 0;
$revenueGrowth = $yesterdayStats['total_revenue'] > 0 ? 
    round((($todayStats['today_revenue'] - $yesterdayStats['total_revenue']) / $yesterdayStats['total_revenue']) * 100, 1) : 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Avanzado - El Rey de los Buñuelos</title>
    <link rel="stylesheet" href="enhanced-styles.css">      
    <meta name="csrf-token" content="<?= Auth::getCSRFToken() ?>">
    <!-- Chart.js for analytics -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
        <div class="loading-text">Cargando...</div>
    </div>

    <!-- Modern Header -->
    <header class="modern-header">
        <div class="header-content">
            <div class="header-left">
                <div class="logo">
                    <i class="fas fa-crown"></i>
                    <span>El Rey de los Buñuelos</span>
                </div>
                <div class="subtitle">Panel Administrativo</div>
            </div>
            
            <div class="header-right">
                <div class="user-info">
                    <i class="fas fa-user-circle"></i>
                    <span>Bienvenido, <?= e(Auth::getCurrentUser()['username']) ?></span>
                </div>
                <button class="notification-toggle" id="notificationToggle">
                    <i class="fas fa-bell"></i>
                    <span>Notificaciones: ON</span>
                </button>
                <a href="../api/logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Cerrar Sesión</span>
                </a>
            </div>
        </div>
    </header>

    <div class="dashboard-container">
        <!-- Enhanced Stats Grid -->
        <section class="stats-section">
            <div class="stats-grid-enhanced">
                <!-- Primary KPIs -->
                <div class="stat-card primary">
                    <div class="stat-icon">
                        <i class="fas fa-receipt"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Pedidos Hoy</h3>
                        <div class="stat-number"><?= $todayStats['total_orders'] ?></div>
                        <div class="stat-trend <?= $orderGrowth >= 0 ? 'positive' : 'negative' ?>">
                            <i class="fas fa-arrow-<?= $orderGrowth >= 0 ? 'up' : 'down' ?>"></i>
                            <?= abs($orderGrowth) ?>% vs ayer
                        </div>
                    </div>
                </div>

                <div class="stat-card success">
                    <div class="stat-icon">
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Ingresos Hoy</h3>
                        <div class="stat-number"><?= formatCurrency($todayStats['today_revenue']) ?></div>
                        <div class="stat-trend <?= $revenueGrowth >= 0 ? 'positive' : 'negative' ?>">
                            <i class="fas fa-arrow-<?= $revenueGrowth >= 0 ? 'up' : 'down' ?>"></i>
                            <?= abs($revenueGrowth) ?>% vs ayer
                        </div>
                    </div>
                </div>

                <div class="stat-card info">
                    <div class="stat-icon">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Valor Promedio</h3>
                        <div class="stat-number"><?= formatCurrency($todayStats['avg_order_value']) ?></div>
                        <div class="stat-meta">Por pedido</div>
                    </div>
                </div>

                <div class="stat-card warning">
                    <div class="stat-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-content">
                        <h3>Pendientes</h3>
                        <div class="stat-number"><?= $todayStats['pending_orders'] + $todayStats['preparing_orders'] ?></div>
                        <div class="stat-meta">En proceso</div>
                    </div>
                </div>
            </div>

            <!-- Secondary Stats -->
            <div class="secondary-stats">
                <div class="mini-stat">
                    <i class="fas fa-calendar-week"></i>
                    <div>
                        <div class="mini-number"><?= $weekStats['total_orders'] ?></div>
                        <div class="mini-label">Esta Semana</div>
                    </div>
                </div>
                <div class="mini-stat">
                    <i class="fas fa-calendar-alt"></i>
                    <div>
                        <div class="mini-number"><?= $monthStats['total_orders'] ?></div>
                        <div class="mini-label">Este Mes</div>
                    </div>
                </div>
                <div class="mini-stat">
                    <i class="fas fa-users"></i>
                    <div>
                        <div class="mini-number"><?= $monthStats['unique_customers'] ?></div>
                        <div class="mini-label">Clientes Únicos</div>
                    </div>
                </div>
                <div class="mini-stat">
                    <i class="fas fa-fire"></i>
                    <div>
                        <div class="mini-number"><?= count($popularItems) ?></div>
                        <div class="mini-label">Items Activos</div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Navigation Tabs -->
        <nav class="modern-tabs">
            <button class="tab-btn active" data-section="orders">
                <i class="fas fa-clipboard-list"></i>
                <span>Pedidos</span>
            </button>
            <button class="tab-btn" data-section="analytics">
                <i class="fas fa-chart-bar"></i>
                <span>Análisis</span>
            </button>
            <button class="tab-btn" data-section="queues">
                <i class="fas fa-users-line"></i>
                <span>Gestión de Turnos</span>
            </button>
            <button class="tab-btn" data-section="printer">
                <i class="fas fa-print"></i>
                <span>Impresora</span>
            </button>
            <button class="tab-btn" data-section="reports">
                <i class="fas fa-file-alt"></i>
                <span>Reportes</span>
            </button>
        </nav>

        <!-- Orders Section (Enhanced) -->
        <section id="orders-section" class="content-section active">
            <div class="section-header">
                <h2><i class="fas fa-clipboard-list"></i> Gestión de Pedidos</h2>
                <div class="section-actions">
                    <button class="btn btn-success" onclick="refreshData()">
                        <i class="fas fa-sync-alt"></i> Actualizar
                    </button>
                </div>
            </div>

            <!-- Enhanced Filters -->
            <form method="GET" class="enhanced-filters" id="filtersForm">
                <div class="filter-row">
                    <div class="filter-group">
                        <label><i class="fas fa-tasks"></i> Estado</label>
                        <select name="status" class="filter-select">
                            <option value="">Todos los Estados</option>
                            <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>
                                <i class="fas fa-clock"></i> Pendiente
                            </option>
                            <option value="preparing" <?= $statusFilter === 'preparing' ? 'selected' : '' ?>>
                                <i class="fas fa-fire"></i> Preparando
                            </option>
                            <option value="ready" <?= $statusFilter === 'ready' ? 'selected' : '' ?>>
                                <i class="fas fa-check"></i> Listo
                            </option>
                            <option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>
                                <i class="fas fa-truck"></i> Entregado
                            </option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="fas fa-map-marker-alt"></i> Tipo</label>
                        <select name="type" class="filter-select">
                            <option value="">Todos los Tipos</option>
                            <option value="physical" <?= $typeFilter === 'physical' ? 'selected' : '' ?>>En Local</option>
                            <option value="delivery" <?= $typeFilter === 'delivery' ? 'selected' : '' ?>>Domicilio</option>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label><i class="fas fa-list"></i> Cola</label>
                        <select name="queue" class="filter-select">
                            <option value="">Todas las Filas</option>
                            <option value="tradicionales" <?= $queueFilter === 'tradicionales' ? 'selected' : '' ?>>Tradicionales</option>
                            <option value="especiales" <?= $queueFilter === 'especiales' ? 'selected' : '' ?>>Especiales</option>
                            <option value="mixtos" <?= $queueFilter === 'mixtos' ? 'selected' : '' ?>>Mixtos</option>
                        </select>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-search"></i> Filtrar
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="clearFilters()">
                            <i class="fas fa-times"></i> Limpiar
                        </button>
                        <button type="button" class="btn btn-info" onclick="playTestSound()">
                            <i class="fas fa-volume-up"></i> Probar Sonido
                        </button>
                    </div>
                </div>
            </form>

            <!-- Orders Grid -->
            <div class="orders-grid-enhanced" id="ordersGrid">
                <?php if (empty($orders)): ?>
                    <div class="empty-state">
                        <div class="empty-icon">
                            <i class="fas fa-inbox"></i>
                        </div>
                        <h3>No hay pedidos</h3>
                        <p>Los nuevos pedidos aparecerán aquí automáticamente</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                    <div class="order-card-enhanced <?= $order['status'] ?>" data-order-id="<?= $order['id'] ?>">
                        <div class="order-header">
                            <div class="order-code">
                                <i class="fas fa-hashtag"></i>
                                <?= e($order['order_code']) ?>
                            </div>
                            <div class="order-type">
                                <?php if ($order['order_type'] === 'physical'): ?>
                                    <i class="fas fa-store"></i> En Local
                                <?php else: ?>
                                    <i class="fas fa-truck"></i> Domicilio
                                <?php endif; ?>
                            </div>
                            <div class="order-time">
                                <i class="fas fa-clock"></i>
                                <?= date('H:i', strtotime($order['created_at'])) ?>
                            </div>
                        </div>
                        
                        <div class="customer-info">
                            <i class="fas fa-user"></i>
                            <span><?= e($order['customer_name']) ?></span>
                        </div>
                        
                        <?php if ($order['address']): ?>
                            <div class="delivery-info">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?= e($order['address']) ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="status-row">
                            <div class="status-badge <?= $order['status'] ?>">
                                <?php
                                $statusIcons = [
                                    'pending' => 'fas fa-clock',
                                    'preparing' => 'fas fa-fire', 
                                    'ready' => 'fas fa-check',
                                    'delivered' => 'fas fa-truck'
                                ];
                                $statusLabels = [
                                    'pending' => 'PENDIENTE',
                                    'preparing' => 'EN PREPARACIÓN', 
                                    'ready' => 'LISTO',
                                    'delivered' => 'ENTREGADO'
                                ];
                                ?>
                                <i class="<?= $statusIcons[$order['status']] ?? 'fas fa-question' ?>"></i>
                                <?= $statusLabels[$order['status']] ?? 'PENDIENTE' ?>
                            </div>
                            
                            <div class="queue-badge status-<?= $order['queue_type'] ?>">
                                <i class="fas fa-list"></i>
                                <?= ucfirst($order['queue_type']) ?>
                            </div>
                        </div>
                        
                        <!-- Order Items -->
                        <div class="order-items">
                            <?php foreach ($order['items'] as $item): ?>
                                <div class="order-item">
                                    <span class="item-qty"><?= $item['quantity'] ?>x</span>
                                    <span class="item-name"><?= e($item['name']) ?></span>
                                    <span class="item-price"><?= formatCurrency($item['subtotal']) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="order-footer">
                            <div class="total-section">
                                <span class="total-label">Total:</span>
                                <span class="total-amount"><?= formatCurrency($order['total']) ?></span>
                            </div>
                            
                            <div class="payment-status">
                                <div class="payment-badge payment-<?= $order['payment_status'] ?? 'pending' ?>">
                                    <?php 
                                    $paymentStatus = $order['payment_status'] ?? 'pending';
                                    echo getPaymentStatusEmoji($paymentStatus) . ' ' . getPaymentStatusText($paymentStatus);
                                    ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="order-actions">
                            <!-- Status Actions -->
                            <?php if ($order['status'] === 'pending'): ?>
                                <button class="action-btn primary" onclick="updateOrderStatus(<?= $order['id'] ?>, 'preparing')">
                                    <i class="fas fa-fire"></i> Preparar
                                </button>
                            <?php elseif ($order['status'] === 'preparing'): ?>
                                <button class="action-btn success" onclick="updateOrderStatus(<?= $order['id'] ?>, 'ready')">
                                    <i class="fas fa-check"></i> Listo
                                </button>
                            <?php elseif ($order['status'] === 'ready'): ?>
                                <button class="action-btn success" onclick="updateOrderStatus(<?= $order['id'] ?>, 'delivered')">
                                    <i class="fas fa-truck"></i> Entregar
                                </button>
                            <?php endif; ?>
                            
                            <!-- Other Actions -->
                            <button class="action-btn secondary" onclick="printTicket(<?= $order['id'] ?>)" title="Imprimir Ticket">
                                <i class="fas fa-print"></i>
                            </button>
                            
                            <!-- Payment Actions -->
                            <?php if (($order['payment_status'] ?? 'pending') !== 'paid'): ?>
                                <button class="action-btn success" onclick="updatePaymentStatus(<?= $order['id'] ?>, 'paid')" title="Marcar como Pagado">
                                    <i class="fas fa-dollar-sign"></i>
                                </button>
                            <?php endif; ?>
                            <?php if (($order['payment_status'] ?? 'pending') === 'pending'): ?>
                                <button class="action-btn danger" onclick="updatePaymentStatus(<?= $order['id'] ?>, 'failed')" title="Marcar Pago Fallido">
                                    <i class="fas fa-times"></i>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>

        <!-- NEW: Analytics Section -->
        <section id="analytics-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-chart-bar"></i> Análisis y Estadísticas</h2>
            </div>

            <div class="analytics-grid">
                <!-- Popular Items Chart -->
                <div class="chart-card">
                    <h3><i class="fas fa-fire"></i> Items Más Populares Hoy</h3>
                    <canvas id="popularItemsChart"></canvas>
                </div>

                <!-- Hourly Distribution -->
                <div class="chart-card">
                    <h3><i class="fas fa-clock"></i> Distribución por Horarios</h3>
                    <canvas id="hourlyChart"></canvas>
                </div>

                <!-- Revenue Trends -->
                <div class="chart-card full-width">
                    <h3><i class="fas fa-chart-line"></i> Tendencias de Ingresos</h3>
                    <canvas id="revenueTrendChart"></canvas>
                </div>
            </div>

            <!-- Data Tables -->
            <div class="analytics-tables">
                <div class="table-card">
                    <h3><i class="fas fa-trophy"></i> Top 10 Items del Día</h3>
                    <div class="table-responsive">
                        <table class="analytics-table">
                            <thead>
                                <tr>
                                    <th>Posición</th>
                                    <th>Item</th>
                                    <th>Cantidad</th>
                                    <th>Pedidos</th>
                                    <th>Ingresos</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($popularItems as $index => $item): ?>
                                <tr>
                                    <td>
                                        <span class="position-badge position-<?= $index + 1 ?>">
                                            #<?= $index + 1 ?>
                                        </span>
                                    </td>
                                    <td class="item-name"><?= e($item['name']) ?></td>
                                    <td class="quantity"><?= $item['total_quantity'] ?></td>
                                    <td><?= $item['times_ordered'] ?></td>
                                    <td class="revenue"><?= formatCurrency($item['total_revenue']) ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($popularItems)): ?>
                                <tr>
                                    <td colspan="5" class="text-center">No hay datos para mostrar hoy</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </section>

        <!-- Enhanced Queue Section -->
        <section id="queues-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-users-line"></i> Gestión de Turnos por Fila</h2>
            </div>
            
            <div class="queues-grid">
                <div class="queue-card tradicional">
                    <div class="queue-header">
                        <div class="queue-icon">
                            <i class="fas fa-cookie-bite"></i>
                        </div>
                        <h3>Fila Tradicional</h3>
                    </div>
                    <p>Buñuelos clásicos, con azúcar y mozzarella</p>
                    <div class="queue-counter">
                        <div class="counter-display" id="tradicionalCounter">4</div>
                        <div class="counter-label">Número Actual</div>
                    </div>
                    <div class="queue-actions">
                        <button class="counter-btn minus" onclick="adjustQueue('tradicional', -1)">
                            <i class="fas fa-minus"></i>
                        </button>
                        <button class="counter-btn plus" onclick="adjustQueue('tradicional', 1)">
                            <i class="fas fa-plus"></i>
                        </button>
                        <button class="counter-btn reset" onclick="resetQueue('tradicional')">
                            <i class="fas fa-redo"></i>
                        </button>
                    </div>
                </div>

                <div class="queue-card especiales">
                    <div class="queue-header">
                        <div class="queue-icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <h3>Fila Especiales</h3>
                    </div>
                    <p>Buñuelos hawaianos, rancheros, mermelada, bocadillo, arequipe</p>
                    <div class="queue-counter">
                        <div class="counter-display" id="especialesCounter">4</div>
                        <div class="counter-label">Número Actual</div>
                    </div>
                    <div class="queue-actions">
                        <button class="counter-btn minus" onclick="adjustQueue('especiales', -1)">
                            <i class="fas fa-minus"></i>
                        </button>
                        <button class="counter-btn plus" onclick="adjustQueue('especiales', 1)">
                            <i class="fas fa-plus"></i>
                        </button>
                        <button class="counter-btn reset" onclick="resetQueue('especiales')">
                            <i class="fas fa-redo"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="queue-global-actions">
                <button class="btn btn-danger btn-large" onclick="resetAllQueues()">
                    <i class="fas fa-exclamation-triangle"></i>
                    Resetear Todas las Filas
                </button>
            </div>
        </section>
        
        <!-- Enhanced Printer Section -->
        <section id="printer-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-print"></i> Control de Impresora JALPOS80U</h2>
            </div>
            
            <div class="printer-dashboard">
                <div class="printer-status-card">
                    <div class="status-indicator ready" id="printerStatus">
                        <i class="fas fa-check-circle"></i>
                        <span>Listo para usar</span>
                    </div>
                </div>
                
                <div class="printer-actions">
                    <button class="btn btn-primary" onclick="testPrinter()">
                        <i class="fas fa-cog"></i>
                        Probar Impresora
                    </button>
                    <button class="btn btn-success" onclick="printDailyReport()">
                        <i class="fas fa-chart-line"></i>
                        Reporte del Día
                    </button>
                </div>
            </div>
        </section>

        <!-- NEW: Reports Section -->
        <section id="reports-section" class="content-section">
            <div class="section-header">
                <h2><i class="fas fa-file-alt"></i> Reportes y Exportación</h2>
            </div>
            
            <div class="reports-grid">
                <div class="report-card">
                    <div class="report-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <h3>Reporte Diario</h3>
                    <p>Resumen completo de ventas, pedidos y estadísticas del día</p>
                    <button class="btn btn-primary" onclick="generateReport('daily')">
                        <i class="fas fa-download"></i> Generar
                    </button>
                </div>
                
                <div class="report-card">
                    <div class="report-icon">
                        <i class="fas fa-calendar-week"></i>
                    </div>
                    <h3>Reporte Semanal</h3>
                    <p>Análisis de tendencias y comparativas de la semana</p>
                    <button class="btn btn-success" onclick="generateReport('weekly')">
                        <i class="fas fa-download"></i> Generar
                    </button>
                </div>
                
                <div class="report-card">
                    <div class="report-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <h3>Análisis de Productos</h3>
                    <p>Productos más vendidos y análisis de rentabilidad</p>
                    <button class="btn btn-info" onclick="generateReport('products')">
                        <i class="fas fa-download"></i> Generar
                    </button>
                </div>
                
                <div class="report-card">
                    <div class="report-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <h3>Análisis de Clientes</h3>
                    <p>Comportamiento y preferencias de los clientes</p>
                    <button class="btn btn-warning" onclick="generateReport('customers')">
                        <i class="fas fa-download"></i> Generar
                    </button>
                </div>
            </div>
        </section>
    </div>

    <!-- Pass data to JavaScript -->
    <script>
        window.dashboardData = {
            popularItems: <?= json_encode($popularItems) ?>,
            hourlyStats: <?= json_encode($hourlyStats) ?>,
            todayStats: <?= json_encode($todayStats) ?>,
            weekStats: <?= json_encode($weekStats) ?>,
            monthStats: <?= json_encode($monthStats) ?>
        };
    </script>
    
    <script src="enhanced-dashboard.js"></script>
</body>
</html>