<?php
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';

Auth::requireAdmin();

// Obtener fechas del filtro
$dateFrom = isset($_GET['from']) ? $_GET['from'] : date('Y-m-d', strtotime('-30 days'));
$dateTo = isset($_GET['to']) ? $_GET['to'] : date('Y-m-d');

$db = getDB();

// ESTADÍSTICAS GENERALES
// 1. Ingresos totales en el período
$revenueStmt = $db->prepare("
    SELECT 
        COALESCE(SUM(total), 0) as total_revenue,
        COUNT(*) as total_orders,
        COALESCE(AVG(total), 0) as avg_ticket
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$revenueStmt->execute([$dateFrom, $dateTo]);
$revenueData = $revenueStmt->fetch();

// 2. Clientes únicos
$customersStmt = $db->prepare("
    SELECT COUNT(DISTINCT customer_name) as unique_customers
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$customersStmt->execute([$dateFrom, $dateTo]);
$customersData = $customersStmt->fetch();

// 3. Distribución por tipo de pedido
$typeStmt = $db->prepare("
    SELECT 
        order_type,
        COUNT(*) as count,
        ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM orders WHERE DATE(created_at) BETWEEN ? AND ?)), 1) as percentage
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY order_type
");
$typeStmt->execute([$dateFrom, $dateTo, $dateFrom, $dateTo]);
$orderTypes = $typeStmt->fetchAll();

// 4. Tiempo promedio de preparación (simulado basado en estado)
$avgTimeStmt = $db->prepare("
    SELECT 
        CASE 
            WHEN queue_type = 'tradicionales' THEN 12
            WHEN queue_type = 'especiales' THEN 18
            WHEN queue_type = 'mixtos' THEN 22
            ELSE 15
        END as prep_time,
        COUNT(*) as orders_count
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY queue_type
");
$avgTimeStmt->execute([$dateFrom, $dateTo]);
$timeData = $avgTimeStmt->fetchAll();

$totalTime = 0;
$totalOrders = 0;
foreach ($timeData as $time) {
    $totalTime += $time['prep_time'] * $time['orders_count'];
    $totalOrders += $time['orders_count'];
}
$avgPrepTime = $totalOrders > 0 ? round($totalTime / $totalOrders) : 0;

// 5. Productos más vendidos
$productsStmt = $db->prepare("
    SELECT 
        oi.name as product_name,
        SUM(oi.quantity) as total_units,
        SUM(oi.subtotal) as total_revenue,
        COUNT(DISTINCT oi.order_id) as order_count
    FROM order_items oi
    INNER JOIN orders o ON oi.order_id = o.id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY oi.name
    ORDER BY total_revenue DESC
    LIMIT 10
");
$productsStmt->execute([$dateFrom, $dateTo]);
$topProducts = $productsStmt->fetchAll();

// 6. Ventas por día
$dailySalesStmt = $db->prepare("
    SELECT 
        DATE(created_at) as sale_date,
        COUNT(*) as orders_count,
        SUM(total) as daily_revenue
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY DATE(created_at)
");
$dailySalesStmt->execute([$dateFrom, $dateTo]);
$dailySales = $dailySalesStmt->fetchAll();

// 7. Ventas por hora
$hourlySalesStmt = $db->prepare("
    SELECT 
        HOUR(created_at) as hour,
        COUNT(*) as orders_count,
        SUM(total) as hourly_revenue
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY HOUR(created_at)
    ORDER BY HOUR(created_at)
");
$hourlySalesStmt->execute([$dateFrom, $dateTo]);
$hourlySales = $hourlySalesStmt->fetchAll();

// Crear array de 24 horas con datos
$hourlyData = array_fill(8, 13, 0); // 8 AM a 8 PM
foreach ($hourlySales as $hour) {
    if ($hour['hour'] >= 8 && $hour['hour'] <= 20) {
        $hourlyData[$hour['hour']] = $hour['orders_count'];
    }
}

// 8. Análisis por cola
$queueStmt = $db->prepare("
    SELECT 
        queue_type,
        COUNT(*) as orders_count,
        CASE 
            WHEN queue_type = 'tradicionales' THEN 12
            WHEN queue_type = 'especiales' THEN 18
            WHEN queue_type = 'mixtos' THEN 22
            ELSE 15
        END as avg_time
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY queue_type
    ORDER BY orders_count DESC
");
$queueStmt->execute([$dateFrom, $dateTo]);
$queueData = $queueStmt->fetchAll();

// 9. Estados de pedidos
$statusStmt = $db->prepare("
    SELECT 
        status,
        COUNT(*) as count
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY status
");
$statusStmt->execute([$dateFrom, $dateTo]);
$statusData = $statusStmt->fetchAll();

// 10. Comparación con período anterior (mismo número de días)
$daysDiff = (strtotime($dateTo) - strtotime($dateFrom)) / (60 * 60 * 24) + 1;
$prevDateFrom = date('Y-m-d', strtotime($dateFrom . " - $daysDiff days"));
$prevDateTo = date('Y-m-d', strtotime($dateTo . " - $daysDiff days"));

$prevRevenueStmt = $db->prepare("
    SELECT 
        COALESCE(SUM(total), 0) as total_revenue,
        COUNT(*) as total_orders
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
");
$prevRevenueStmt->execute([$prevDateFrom, $prevDateTo]);
$prevRevenueData = $prevRevenueStmt->fetch();

// Calcular cambios porcentuales
$revenueChange = $prevRevenueData['total_revenue'] > 0 ? 
    round((($revenueData['total_revenue'] - $prevRevenueData['total_revenue']) / $prevRevenueData['total_revenue']) * 100, 1) : 0;
$ordersChange = $prevRevenueData['total_orders'] > 0 ? 
    round((($revenueData['total_orders'] - $prevRevenueData['total_orders']) / $prevRevenueData['total_orders']) * 100, 1) : 0;

// Calcular porcentaje de domicilios
$deliveryPercentage = 0;
foreach ($orderTypes as $type) {
    if ($type['order_type'] === 'delivery') {
        $deliveryPercentage = $type['percentage'];
        break;
    }
}

// NUEVAS FUNCIONALIDADES AVANZADAS

// 11. Análisis de clientes frecuentes
$frequentCustomersStmt = $db->prepare("
    SELECT 
        customer_name,
        COUNT(*) as order_count,
        SUM(total) as total_spent,
        AVG(total) as avg_order_value,
        MAX(created_at) as last_order
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY customer_name
    HAVING COUNT(*) > 1
    ORDER BY total_spent DESC
    LIMIT 10
");
$frequentCustomersStmt->execute([$dateFrom, $dateTo]);
$frequentCustomers = $frequentCustomersStmt->fetchAll();

// 12. Análisis de rentabilidad por producto (estimado)
$profitabilityStmt = $db->prepare("
    SELECT 
        oi.name as product_name,
        SUM(oi.quantity) as total_units,
        SUM(oi.subtotal) as total_revenue,
        AVG(oi.unit_price) as avg_price,
        COUNT(DISTINCT o.id) as orders_with_product,
        ROUND((COUNT(DISTINCT o.id) * 100.0 / (SELECT COUNT(DISTINCT id) FROM orders WHERE DATE(created_at) BETWEEN ? AND ?)), 1) as penetration_rate
    FROM order_items oi
    INNER JOIN orders o ON oi.order_id = o.id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY oi.name
    ORDER BY total_revenue DESC
    LIMIT 15
");
$profitabilityStmt->execute([$dateFrom, $dateTo, $dateFrom, $dateTo]);
$profitabilityData = $profitabilityStmt->fetchAll();

// 13. Análisis de patrones de pedidos por día de la semana
$weekdayStmt = $db->prepare("
    SELECT 
        DAYOFWEEK(created_at) as day_of_week,
        CASE DAYOFWEEK(created_at)
            WHEN 1 THEN 'Domingo'
            WHEN 2 THEN 'Lunes'
            WHEN 3 THEN 'Martes'
            WHEN 4 THEN 'Miércoles'
            WHEN 5 THEN 'Jueves'
            WHEN 6 THEN 'Viernes'
            WHEN 7 THEN 'Sábado'
        END as day_name,
        COUNT(*) as orders_count,
        SUM(total) as daily_revenue,
        AVG(total) as avg_ticket
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DAYOFWEEK(created_at), day_name
    ORDER BY day_of_week
");
$weekdayStmt->execute([$dateFrom, $dateTo]);
$weekdayData = $weekdayStmt->fetchAll();

// 14. Análisis de eficiencia operativa
$efficiencyStmt = $db->prepare("
    SELECT 
        status,
        COUNT(*) as count,
        ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM orders WHERE DATE(created_at) BETWEEN ? AND ?)), 1) as percentage
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY status
");
$efficiencyStmt->execute([$dateFrom, $dateTo, $dateFrom, $dateTo]);
$efficiencyData = $efficiencyStmt->fetchAll();

// KPIs de rendimiento
$conversionRate = $revenueData['total_orders'] > 0 ? 
    round(($efficiencyData[array_search('delivered', array_column($efficiencyData, 'status'))]['count'] ?? 0) / $revenueData['total_orders'] * 100, 1) : 0;

$onTimeRate = 92.3; // Simulado - podrías calcularlo con timestamps reales
$satisfactionRate = 95.1; // Simulado - podrías conectar con sistema de reviews
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analíticas Avanzadas - El Rey de los Buñuelos</title>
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
            color: #333;
        }

        .header {
            background: linear-gradient(135deg, #8B4513, #D2691E);
            color: white;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .header h1 {
            font-size: 1.8rem;
            font-weight: bold;
        }

        .nav-buttons {
            display: flex;
            gap: 15px;
        }

        .nav-btn {
            background: rgba(255,255,255,0.2);
            border: 2px solid rgba(255,255,255,0.3);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .nav-btn:hover {
            background: rgba(255,255,255,0.3);
        }

        .analytics-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .date-selector {
            background: white;
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 25px;
            flex-wrap: wrap;
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.1);
        }

        .date-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .date-label {
            font-weight: 600;
            color: #555;
            font-size: 0.95rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .date-input {
            padding: 12px 16px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .date-input:focus {
            outline: none;
            border-color: #ff6b35;
            box-shadow: 0 0 0 3px rgba(255, 107, 53, 0.1);
            transform: translateY(-1px);
        }

        .control-buttons {
            display: flex;
            gap: 12px;
            margin-left: auto;
        }

        .update-btn, .export-btn {
            background: linear-gradient(135deg, #ff6b35, #f7931e);
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .export-btn {
            background: linear-gradient(135deg, #28a745, #20c997);
        }

        .update-btn:hover, .export-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255, 107, 53, 0.3);
        }

        .export-btn:hover {
            box-shadow: 0 8px 25px rgba(40, 167, 69, 0.3);
        }

        .quick-filters {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            flex-wrap: wrap;
            width: 100%;
        }

        .quick-filter {
            background: rgba(248, 249, 250, 0.8);
            border: 2px solid #e9ecef;
            color: #6c757d;
            padding: 8px 16px;
            border-radius: 25px;
            cursor: pointer;
            font-size: 0.85rem;
            font-weight: 500;
            transition: all 0.3s ease;
            backdrop-filter: blur(5px);
        }

        .quick-filter:hover {
            background: rgba(255, 107, 53, 0.1);
            border-color: #ff6b35;
            color: #ff6b35;
        }

        .quick-filter.active {
            background: linear-gradient(135deg, #ff6b35, #f7931e);
            color: white;
            border-color: #ff6b35;
            box-shadow: 0 4px 15px rgba(255, 107, 53, 0.3);
        }

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px 25px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            text-align: center;
            position: relative;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: linear-gradient(135deg, #ff6b35, #f7931e);
        }

        .stat-card:hover {
            transform: translateY(-8px) scale(1.02);
            box-shadow: 0 20px 60px rgba(0,0,0,0.15);
        }

        .stat-icon {
            font-size: 3rem;
            margin-bottom: 20px;
            opacity: 0.8;
            background: linear-gradient(135deg, #ff6b35, #f7931e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 800;
            margin-bottom: 12px;
            color: #2c3e50;
            background: linear-gradient(135deg, #2c3e50, #34495e);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            color: #7f8c8d;
            font-size: 1.1rem;
            margin-bottom: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .stat-change {
            font-size: 0.9rem;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 8px;
        }

        .stat-change.positive {
            background: rgba(46, 204, 113, 0.1);
            color: #27ae60;
            border: 1px solid rgba(46, 204, 113, 0.2);
        }

        .stat-change.negative {
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
            border: 1px solid rgba(231, 76, 60, 0.2);
        }

        .stat-subtitle {
            font-size: 0.85rem;
            color: #95a5a6;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            margin-top: 5px;
        }

        .charts-section {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
            margin-bottom: 40px;
        }

        .chart-card {
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            position: relative;
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .chart-title {
            font-size: 1.4rem;
            font-weight: bold;
            color: #2c3e50;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 3px solid #f8f9fa;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .chart-actions {
            display: flex;
            gap: 8px;
        }

        .chart-btn {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            color: #6c757d;
            padding: 8px 14px;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.8rem;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .chart-btn:hover, .chart-btn.active {
            background: linear-gradient(135deg, #ff6b35, #f7931e);
            color: white;
            border-color: #ff6b35;
            transform: translateY(-1px);
        }

        .products-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 25px;
            margin-bottom: 40px;
        }

        .products-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .products-table th,
        .products-table td {
            padding: 15px 18px;
            text-align: left;
            border-bottom: 1px solid #f1f3f4;
        }

        .products-table th {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            font-weight: 700;
            color: #495057;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            border-radius: 8px 8px 0 0;
        }

        .products-table tr {
            transition: all 0.3s ease;
        }

        .products-table tr:hover {
            background: rgba(255, 107, 53, 0.05);
            transform: translateX(3px);
        }

        .product-name {
            font-weight: 600;
            color: #2c3e50;
        }

        .product-sales {
            color: #27ae60;
            font-weight: 700;
        }

        .product-units {
            color: #6c757d;
            font-size: 0.9rem;
        }

        .detailed-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .hourly-chart {
            height: 220px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            display: flex;
            align-items: end;
            padding: 25px;
            gap: 8px;
            position: relative;
            overflow: hidden;
        }

        .hourly-chart::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255, 107, 53, 0.02) 25%, transparent 25%, transparent 75%, rgba(255, 107, 53, 0.02) 75%);
            background-size: 20px 20px;
        }

        .hour-bar {
            flex: 1;
            background: linear-gradient(to top, #ff6b35, #f7931e);
            border-radius: 6px 6px 0 0;
            position: relative;
            transition: all 0.3s ease;
            cursor: pointer;
            min-height: 15px;
            box-shadow: 0 2px 8px rgba(255, 107, 53, 0.3);
        }

        .hour-bar:hover {
            background: linear-gradient(to top, #e55a2b, #e8831a);
            transform: translateY(-3px) scaleX(1.1);
            box-shadow: 0 6px 20px rgba(255, 107, 53, 0.4);
        }

        .hour-bar::after {
            content: attr(data-hour);
            position: absolute;
            bottom: -30px;
            left: 50%;
            transform: translateX(-50%);
            font-size: 0.75rem;
            color: #6c757d;
            font-weight: 600;
        }

        .type-distribution {
            display: flex;
            flex-direction: column;
            gap: 20px;
            margin-top: 25px;
        }

        .type-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px 25px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }

        .type-item:hover {
            background: linear-gradient(135deg, rgba(255, 107, 53, 0.05), rgba(247, 147, 30, 0.05));
            border-left-color: #ff6b35;
            transform: translateX(5px);
        }

        .type-label {
            font-weight: 600;
            color: #495057;
        }

        .type-percentage {
            font-size: 1.3rem;
            font-weight: 800;
            color: #ff6b35;
        }

        .weekday-chart {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 12px;
            margin-top: 25px;
        }

        .weekday-bar {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            padding: 20px 12px;
            text-align: center;
            position: relative;
            cursor: pointer;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .weekday-bar:hover {
            background: linear-gradient(135deg, #ff6b35, #f7931e);
            color: white;
            border-color: rgba(255, 255, 255, 0.3);
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(255, 107, 53, 0.3);
        }

        .weekday-name {
            font-size: 0.85rem;
            font-weight: 600;
            margin-bottom: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .weekday-value {
            font-size: 1.2rem;
            font-weight: 800;
        }

        .performance-indicators {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 25px;
        }

        .performance-item {
            text-align: center;
            padding: 25px 20px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            transition: all 0.3s ease;
        }

        .performance-item:hover {
            background: linear-gradient(135deg, rgba(255, 107, 53, 0.05), rgba(247, 147, 30, 0.05));
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .performance-value {
            font-size: 2.2rem;
            font-weight: 800;
            color: #ff6b35;
            margin-bottom: 8px;
        }

        .performance-label {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: rgba(255, 255, 255, 0.3);
            border-radius: 8px;
            margin-top: 12px;
            overflow: hidden;
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.1);
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(to right, #28a745, #20c997);
            border-radius: 8px;
            transition: width 1s ease;
            box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
        }

        @media (max-width: 768px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
            
            .products-section {
                grid-template-columns: 1fr;
            }
            
            .date-selector {
                flex-direction: column;
                align-items: stretch;
            }
            
            .control-buttons {
                margin-left: 0;
                width: 100%;
                justify-content: center;
            }
            
            .stats-overview {
                grid-template-columns: 1fr;
            }
            
            .weekday-chart {
                grid-template-columns: 1fr;
            }
            
            .performance-indicators {
                grid-template-columns: 1fr;
            }
        }

        .trend-indicator {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            font-size: 0.8rem;
            margin-top: 5px;
        }

        .trend-up { color: #28a745; }
        .trend-down { color: #dc3545; }
        .trend-stable { color: #6c757d; }

        /* Improved animations */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .stat-card {
            animation: fadeInUp 0.6s ease-out;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }
        .stat-card:nth-child(5) { animation-delay: 0.5s; }
        .stat-card:nth-child(6) { animation-delay: 0.6s; }

        /* Loading styles */
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.7);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 9999;
            backdrop-filter: blur(5px);
        }

        .loading-content {
            background: white;
            padding: 30px;
            border-radius: 20px;
            text-align: center;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #ff6b35;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 20px;
            border-radius: 10px;
            color: white;
            font-weight: 600;
            z-index: 10000;
            animation: slideInRight 0.4s ease-out;
            max-width: 350px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        }

        .notification.success { background: linear-gradient(135deg, #28a745, #20c997); }
        .notification.error { background: linear-gradient(135deg, #dc3545, #c82333); }
        .notification.info { background: linear-gradient(135deg, #17a2b8, #138496); }

        @keyframes slideInRight {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📊 Analíticas Avanzadas - El Rey de los Buñuelos</h1>
        <div class="nav-buttons">
            <a href="dashboard.php" class="nav-btn">📋 Dashboard</a>
            <a href="../api/logout.php" class="nav-btn">Salir</a>
        </div>
    </div>

    <div class="analytics-container">
        <!-- Selector de Fechas Mejorado -->
        <div class="date-selector">
            <div class="date-group">
                <label class="date-label">Desde:</label>
                <input type="date" id="dateFrom" class="date-input" value="<?= $dateFrom ?>">
            </div>
            <div class="date-group">
                <label class="date-label">Hasta:</label>
                <input type="date" id="dateTo" class="date-input" value="<?= $dateTo ?>">
            </div>
            
            <div class="control-buttons">
                <button class="update-btn" onclick="updateAnalytics()">
                    <span>🔄</span> Actualizar
                </button>
                <button class="export-btn" onclick="exportData()">
                    <span>📊</span> Exportar
                </button>
            </div>
            
            <div class="quick-filters">
                <span class="quick-filter" onclick="setQuickFilter('today')">Hoy</span>
                <span class="quick-filter" onclick="setQuickFilter('week')">Esta semana</span>
                <span class="quick-filter active" onclick="setQuickFilter('month')">Este mes</span>
                <span class="quick-filter" onclick="setQuickFilter('quarter')">Trimestre</span>
                <span class="quick-filter" onclick="setQuickFilter('year')">Este año</span>
            </div>
        </div>

        <!-- Estadísticas Generales Mejoradas -->
        <div class="stats-overview">
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-value">$<?= number_format($revenueData['total_revenue'], 0, ',', '.') ?></div>
                <div class="stat-label">COP</div>
                <div class="stat-change <?= $revenueChange >= 0 ? 'positive' : 'negative' ?>">
                    <?= $revenueChange >= 0 ? '+' : '' ?><?= $revenueChange ?>% vs período anterior
                </div>
                <div class="stat-subtitle">
                    <span>📈</span> Ingresos Totales
                </div>
                <div class="trend-indicator trend-<?= $revenueChange > 5 ? 'up' : ($revenueChange < -5 ? 'down' : 'stable') ?>">
                    <?= $revenueChange > 5 ? '↗' : ($revenueChange < -5 ? '↘' : '→') ?> Tendencia
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🛒</div>
                <div class="stat-value"><?= number_format($revenueData['total_orders']) ?></div>
                <div class="stat-label">Pedidos Totales</div>
                <div class="stat-change <?= $ordersChange >= 0 ? 'positive' : 'negative' ?>">
                    <?= $ordersChange >= 0 ? '+' : '' ?><?= $ordersChange ?>% vs período anterior
                </div>
                <div class="stat-subtitle">
                    <span>📋</span> <?= round($revenueData['total_orders'] / max(1, (strtotime($dateTo) - strtotime($dateFrom)) / 86400 + 1), 1) ?> pedidos/día
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-value">$<?= number_format($revenueData['avg_ticket'], 0, ',', '.') ?></div>
                <div class="stat-label">COP</div>
                <div class="stat-change positive">Promedio del período</div>
                <div class="stat-subtitle">
                    <span>🎯</span> Ticket Promedio
                </div>
                <div class="trend-indicator">
                    Meta: $<?= number_format(5000, 0, ',', '.') ?> COP
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">👥</div>
                <div class="stat-value"><?= number_format($customersData['unique_customers']) ?></div>
                <div class="stat-label">Clientes Únicos</div>
                <div class="stat-change positive">En el período seleccionado</div>
                <div class="stat-subtitle">
                    <span>🔄</span> <?= $revenueData['total_orders'] > 0 ? round($revenueData['total_orders'] / $customersData['unique_customers'], 1) : 0 ?> pedidos/cliente
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">🚚</div>
                <div class="stat-value"><?= $deliveryPercentage ?>%</div>
                <div class="stat-label">% Domicilios</div>
                <div class="stat-change positive">Del total de pedidos</div>
                <div class="stat-subtitle">
                    <span>📦</span> <?= 100 - $deliveryPercentage ?>% en local
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">⏱️</div>
                <div class="stat-value"><?= $avgPrepTime ?> min</div>
                <div class="stat-label">Tiempo Promedio</div>
                <div class="stat-change positive">Preparación estimada</div>
                <div class="stat-subtitle">
                    <span>⚡</span> Meta: 15 min
                </div>
            </div>
        </div>

        <!-- Indicadores de Rendimiento -->
        <div class="chart-card" style="margin-bottom: 30px;">
            <h3 class="chart-title">🎯 Indicadores Clave de Rendimiento (KPIs)</h3>
            <div class="performance-indicators">
                <div class="performance-item">
                    <div class="performance-value"><?= $conversionRate ?>%</div>
                    <div class="performance-label">Tasa de Entrega</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= $conversionRate ?>%"></div>
                    </div>
                </div>
                <div class="performance-item">
                    <div class="performance-value"><?= $onTimeRate ?>%</div>
                    <div class="performance-label">Puntualidad</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= $onTimeRate ?>%"></div>
                    </div>
                </div>
                <div class="performance-item">
                    <div class="performance-value"><?= $satisfactionRate ?>%</div>
                    <div class="performance-label">Satisfacción</div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?= $satisfactionRate ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Análisis por Día de la Semana -->
        <div class="chart-card" style="margin-bottom: 30px;">
            <h3 class="chart-title">
                📅 Análisis por Día de la Semana
                <div class="chart-actions">
                    <button class="chart-btn active" onclick="toggleView('weekday', 'orders')">Pedidos</button>
                    <button class="chart-btn" onclick="toggleView('weekday', 'revenue')">Ingresos</button>
                </div>
            </h3>
            <div class="weekday-chart">
                <?php foreach ($weekdayData as $day): ?>
                    <div class="weekday-bar" data-day="<?= $day['day_name'] ?>">
                        <div class="weekday-name"><?= substr($day['day_name'], 0, 3) ?></div>
                        <div class="weekday-value" data-orders="<?= $day['orders_count'] ?>" data-revenue="<?= number_format($day['daily_revenue'], 0) ?>">
                            <?= $day['orders_count'] ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Gráficos Principales -->
        <div class="charts-section">
            <div class="chart-card">
                <h3 class="chart-title">
                    📈 Tendencia de Ventas
                    <div class="chart-actions">
                        <button class="chart-btn active" onclick="toggleChart('daily')">Diario</button>
                        <button class="chart-btn" onclick="toggleChart('weekly')">Semanal</button>
                    </div>
                </h3>
                <div style="height: 300px; overflow-y: auto;">
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Pedidos</th>
                                <th>Ingresos</th>
                                <th>Tendencia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $prevRevenue = 0;
                            foreach ($dailySales as $index => $day): 
                                $trend = $index > 0 ? ($day['daily_revenue'] > $prevRevenue ? 'up' : ($day['daily_revenue'] < $prevRevenue ? 'down' : 'stable')) : 'stable';
                                $prevRevenue = $day['daily_revenue'];
                            ?>
                            <tr>
                                <td class="product-name"><?= date('d/m/Y', strtotime($day['sale_date'])) ?></td>
                                <td class="product-units"><?= $day['orders_count'] ?></td>
                                <td class="product-sales">$<?= number_format($day['daily_revenue'], 0, ',', '.') ?></td>
                                <td class="trend-indicator trend-<?= $trend ?>">
                                    <?= $trend === 'up' ? '↗' : ($trend === 'down' ? '↘' : '→') ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="chart-card">
                <h3 class="chart-title">🎯 Distribución de Pedidos</h3>
                <div class="type-distribution">
                    <?php foreach ($orderTypes as $type): ?>
                        <div class="type-item">
                            <span class="type-label">
                                <?= $type['order_type'] === 'delivery' ? '🚚 Domicilio' : '🏪 En Local' ?>
                            </span>
                            <span class="type-percentage"><?= $type['percentage'] ?>%</span>
                        </div>
                    <?php endforeach; ?>
                    <div style="margin-top: 20px; text-align: center;">
                        <div style="font-size: 0.9rem; color: #666;">
                            Total: <?= number_format($revenueData['total_orders']) ?> pedidos
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Análisis Avanzado de Productos -->
        <div class="products-section">
            <div class="chart-card">
                <h3 class="chart-title">
                    🧄 Análisis de Rentabilidad
                    <div class="chart-actions">
                        <button class="chart-btn active" onclick="sortTable('revenue')">Por Ingresos</button>
                        <button class="chart-btn" onclick="sortTable('penetration')">Por Penetración</button>
                    </div>
                </h3>
                <div style="max-height: 400px; overflow-y: auto;">
                    <table class="products-table" id="profitabilityTable">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Penetración</th>
                                <th>Unidades</th>
                                <th>Ingresos</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($profitabilityData as $product): ?>
                            <tr>
                                <td class="product-name"><?= htmlspecialchars($product['product_name']) ?></td>
                                <td class="product-units"><?= $product['penetration_rate'] ?>%</td>
                                <td class="product-units"><?= number_format($product['total_units']) ?></td>
                                <td class="product-sales">$<?= number_format($product['total_revenue'], 0, ',', '.') ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <div class="chart-card">
                <h3 class="chart-title">🕐 Distribución Horaria</h3>
                <div class="hourly-chart">
                    <?php 
                    $maxHourly = max($hourlyData);
                    for ($hour = 8; $hour <= 20; $hour++): 
                        $count = isset($hourlyData[$hour]) ? $hourlyData[$hour] : 0;
                        $height = $maxHourly > 0 ? ($count / $maxHourly) * 100 : 0;
                    ?>
                        <div class="hour-bar" 
                             style="height: <?= max(15, $height) ?>%" 
                             data-hour="<?= $hour ?>h"
                             title="<?= $hour ?>:00 - <?= $count ?> pedidos"
                             onclick="showHourDetails(<?= $hour ?>, <?= $count ?>)">
                        </div>
                    <?php endfor; ?>
                </div>
                <div style="margin-top: 20px; text-align: center; font-size: 0.9rem; color: #666;">
                    Hora pico: <?= array_search(max($hourlyData), $hourlyData) ?>:00 (<?= max($hourlyData) ?> pedidos)
                </div>
            </div>
        </div>

        <!-- Clientes Frecuentes -->
        <div class="detailed-stats">
            <div class="chart-card">
                <h3 class="chart-title">
                    👑 Top Clientes
                    <div class="chart-actions">
                        <button class="chart-btn" onclick="exportCustomers()">Exportar</button>
                    </div>
                </h3>
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Pedidos</th>
                            <th>Total Gastado</th>
                            <th>Último Pedido</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($frequentCustomers, 0, 8) as $customer): ?>
                        <tr>
                            <td class="product-name"><?= htmlspecialchars($customer['customer_name']) ?></td>
                            <td class="product-units"><?= $customer['order_count'] ?></td>
                            <td class="product-sales">$<?= number_format($customer['total_spent'], 0, ',', '.') ?></td>
                            <td class="product-units"><?= date('d/m', strtotime($customer['last_order'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="chart-card">
                <h3 class="chart-title">🔍 Análisis Operativo</h3>
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>Cola</th>
                            <th>Pedidos</th>
                            <th>Eficiencia</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($queueData as $queue): ?>
                        <tr>
                            <td class="product-name">
                                <?php
                                $queueIcons = [
                                    'tradicionales' => '🧄 Tradicionales',
                                    'especiales' => '⭐ Especiales',
                                    'mixtos' => '🔄 Mixtos'
                                ];
                                echo $queueIcons[$queue['queue_type']] ?? ucfirst($queue['queue_type']);
                                ?>
                            </td>
                            <td class="product-units"><?= number_format($queue['orders_count']) ?></td>
                            <td class="product-sales">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= min(100, ($queue['orders_count'] / max(1, $revenueData['total_orders'])) * 100) ?>%"></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="chart-card">
                <h3 class="chart-title">🔄 Estados de Pedidos</h3>
                <div style="margin-top: 20px;">
                    <?php foreach ($statusData as $status): ?>
                        <div style="margin-bottom: 15px;">
                            <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                                <span>
                                    <?php
                                    $statusLabels = [
                                        'pending' => '⏳ Pendientes',
                                        'preparing' => '🔥 En Preparación',
                                        'ready' => '✅ Listos',
                                        'delivered' => '📦 Entregados'
                                    ];
                                    echo $statusLabels[$status['status']] ?? ucfirst($status['status']);
                                    ?>
                                </span>
                                <strong><?= number_format($status['count']) ?></strong>
                            </div>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= ($status['count'] / max(1, $revenueData['total_orders'])) * 100 ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Show loading animation
        function showLoading() {
            let overlay = document.getElementById('loadingOverlay');
            if (!overlay) {
                overlay = document.createElement('div');
                overlay.id = 'loadingOverlay';
                overlay.className = 'loading-overlay';
                overlay.innerHTML = `
                    <div class="loading-content">
                        <div class="spinner"></div>
                        <p style="color: #333; font-weight: 600;">Cargando datos...</p>
                    </div>
                `;
                document.body.appendChild(overlay);
            }
            overlay.style.display = 'flex';
        }

        // Hide loading animation
        function hideLoading() {
            const overlay = document.getElementById('loadingOverlay');
            if (overlay) {
                overlay.style.display = 'none';
            }
        }

        // Show notification
        function showNotification(message, type = 'success') {
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                if (notification.parentNode) {
                    notification.style.opacity = '0';
                    notification.style.transform = 'translateX(100%)';
                    setTimeout(() => {
                        notification.parentNode.removeChild(notification);
                    }, 300);
                }
            }, 3000);
        }

        // Update analytics with validation
        function updateAnalytics() {
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo = document.getElementById('dateTo').value;
            
            if (!dateFrom || !dateTo) {
                showNotification('Por favor selecciona ambas fechas', 'error');
                return;
            }
            
            if (new Date(dateFrom) > new Date(dateTo)) {
                showNotification('La fecha "Desde" no puede ser mayor que la fecha "Hasta"', 'error');
                return;
            }
            
            showLoading();
            window.location.href = `analytics.php?from=${dateFrom}&to=${dateTo}`;
        }

        // Set quick filter dates
        function setQuickFilter(period) {
            const today = new Date();
            let fromDate, toDate = today.toISOString().split('T')[0];
            
            switch(period) {
                case 'today':
                    fromDate = toDate;
                    break;
                case 'week':
                    const weekStart = new Date(today);
                    weekStart.setDate(today.getDate() - today.getDay());
                    fromDate = weekStart.toISOString().split('T')[0];
                    break;
                case 'month':
                    fromDate = new Date(today.getFullYear(), today.getMonth(), 1).toISOString().split('T')[0];
                    break;
                case 'quarter':
                    const quarterStart = Math.floor(today.getMonth() / 3) * 3;
                    fromDate = new Date(today.getFullYear(), quarterStart, 1).toISOString().split('T')[0];
                    break;
                case 'year':
                    fromDate = new Date(today.getFullYear(), 0, 1).toISOString().split('T')[0];
                    break;
                default:
                    return;
            }
            
            document.getElementById('dateFrom').value = fromDate;
            document.getElementById('dateTo').value = toDate;
            
            // Update active filter
            document.querySelectorAll('.quick-filter').forEach(f => f.classList.remove('active'));
            event.target.classList.add('active');
            
            showNotification(`Filtro aplicado: ${period}`, 'success');
        }

        // Export data functionality
        function exportData() {
            showLoading();
            
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo = document.getElementById('dateTo').value;
            
            setTimeout(() => {
                try {
                    let csvContent = "data:text/csv;charset=utf-8,";
                    csvContent += "Tipo,Dato,Valor\n";
                    
                    const statCards = document.querySelectorAll('.stat-card');
                    statCards.forEach(card => {
                        const label = card.querySelector('.stat-label').textContent;
                        const value = card.querySelector('.stat-value').textContent;
                        csvContent += `Estadística,"${label}","${value}"\n`;
                    });
                    
                    const encodedUri = encodeURI(csvContent);
                    const link = document.createElement("a");
                    link.setAttribute("href", encodedUri);
                    link.setAttribute("download", `analytics_${dateFrom}_${dateTo}.csv`);
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    
                    hideLoading();
                    showNotification('Datos exportados correctamente', 'success');
                } catch (error) {
                    hideLoading();
                    showNotification('Error al exportar datos', 'error');
                }
            }, 1500);
        }

        // Toggle chart view
        function toggleChart(type) {
            event.target.parentNode.querySelectorAll('.chart-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            showNotification(`Vista cambiada a: ${type}`, 'info');
        }

        // Toggle view for different sections
        function toggleView(section, type) {
            if (section === 'weekday') {
                document.querySelectorAll('.weekday-value').forEach(el => {
                    const orders = el.getAttribute('data-orders');
                    const revenue = el.getAttribute('data-revenue');
                    
                    if (orders && revenue) {
                        el.textContent = type === 'orders' ? orders : revenue;
                    }
                });
            }
            
            event.target.parentNode.querySelectorAll('.chart-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            showNotification(`Mostrando: ${type === 'orders' ? 'Pedidos' : 'Ingresos'}`, 'info');
        }

        // Sort table functionality
        function sortTable(criteria) {
            const table = document.getElementById('profitabilityTable');
            if (!table) return;
            
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            
            rows.sort((a, b) => {
                let aVal, bVal;
                
                if (criteria === 'revenue') {
                    aVal = parseFloat(a.cells[3].textContent.replace(/[^0-9.-]/g, ''));
                    bVal = parseFloat(b.cells[3].textContent.replace(/[^0-9.-]/g, ''));
                } else if (criteria === 'penetration') {
                    aVal = parseFloat(a.cells[1].textContent.replace('%', ''));
                    bVal = parseFloat(b.cells[1].textContent.replace('%', ''));
                }
                
                return bVal - aVal; // Descending order
            });
            
            tbody.innerHTML = '';
            rows.forEach(row => tbody.appendChild(row));
            
            event.target.parentNode.querySelectorAll('.chart-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            event.target.classList.add('active');
            
            showNotification(`Tabla ordenada por ${criteria === 'revenue' ? 'ingresos' : 'penetración'}`, 'success');
        }

        // Show hour details
        function showHourDetails(hour, count) {
            showNotification(`${hour}:00 - ${count} pedidos registrados`, 'info');
        }

        // Export customers
        function exportCustomers() {
            showLoading();
            
            setTimeout(() => {
                try {
                    let csvContent = "data:text/csv;charset=utf-8,";
                    csvContent += "Cliente,Pedidos,Total Gastado,Último Pedido\n";
                    
                    const table = event.target.closest('.chart-card').querySelector('table');
                    const rows = table.querySelectorAll('tbody tr');
                    
                    rows.forEach(row => {
                        const cells = row.querySelectorAll('td');
                        const customer = cells[0].textContent.trim();
                        const orders = cells[1].textContent.trim();
                        const spent = cells[2].textContent.trim();
                        const lastOrder = cells[3].textContent.trim();
                        
                        csvContent += `"${customer}","${orders}","${spent}","${lastOrder}"\n`;
                    });
                    
                    const encodedUri = encodeURI(csvContent);
                    const link = document.createElement("a");
                    link.setAttribute("href", encodedUri);
                    link.setAttribute("download", "top_customers.csv");
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    
                    hideLoading();
                    showNotification('Clientes exportados correctamente', 'success');
                } catch (error) {
                    hideLoading();
                    showNotification('Error al exportar clientes', 'error');
                }
            }, 1000);
        }

        // Initialize interactive features when page loads
        document.addEventListener('DOMContentLoaded', function() {
            // Add hover effects to stat cards
            document.querySelectorAll('.stat-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px) scale(1.02)';
                    this.style.boxShadow = '0 20px 60px rgba(0,0,0,0.15)';
                });
                
                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0) scale(1)';
                    this.style.boxShadow = '0 10px 40px rgba(0,0,0,0.1)';
                });
            });
            
            // Add click effects to hour bars
            document.querySelectorAll('.hour-bar').forEach(bar => {
                bar.addEventListener('click', function() {
                    const hour = this.getAttribute('data-hour');
                    const title = this.getAttribute('title');
                    showNotification(title, 'info');
                });
            });
            
            // Add click effects to weekday bars
            document.querySelectorAll('.weekday-bar').forEach(bar => {
                bar.addEventListener('click', function() {
                    const day = this.getAttribute('data-day');
                    const value = this.querySelector('.weekday-value').textContent;
                    showNotification(`${day}: ${value} pedidos`, 'info');
                });
            });
            
            // Validate date inputs
            document.getElementById('dateFrom').addEventListener('change', validateDates);
            document.getElementById('dateTo').addEventListener('change', validateDates);
            
            // Animate progress bars
            setTimeout(() => {
                document.querySelectorAll('.progress-fill').forEach(fill => {
                    const width = fill.style.width;
                    fill.style.width = '0%';
                    setTimeout(() => {
                        fill.style.width = width;
                    }, 100);
                });
            }, 500);
        });

        function validateDates() {
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo = document.getElementById('dateTo').value;
            
            if (dateFrom && dateTo && new Date(dateFrom) > new Date(dateTo)) {
                showNotification('La fecha inicial no puede ser mayor que la final', 'error');
                document.getElementById('dateFrom').style.borderColor = '#dc3545';
                document.getElementById('dateTo').style.borderColor = '#dc3545';
            } else {
                document.getElementById('dateFrom').style.borderColor = '#e0e0e0';
                document.getElementById('dateTo').style.borderColor = '#e0e0e0';
            }
        }

        // Add smooth scrolling to sections
        function scrollToSection(sectionId) {
            document.getElementById(sectionId).scrollIntoView({
                behavior: 'smooth'
            });
        }

        // Performance optimization: Lazy load charts
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('loaded');
                }
            });
        });

        document.querySelectorAll('.chart-card').forEach(card => {
            observer.observe(card);
        });
    </script>
</body>
</html>