<?php
/**
 * admin/menu_management.php
 * Panel de Gestión del Menú - USANDO TABLA PRODUCTOS
 */
require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../includes/helpers.php';

Auth::requireAdmin();

$db = getDB();

// Obtener todos los productos del menú
$stmt = $db->prepare("
    SELECT * FROM productos 
    WHERE categoria IN ('tradicional', 'especial', 'bebidas')
    ORDER BY categoria, nombre
");
$stmt->execute();
$menuItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Agrupar por categoría
$categories = [
    'tradicional' => [],
    'especial' => [],
    'bebidas' => []
];

foreach ($menuItems as $item) {
    if (isset($categories[$item['categoria']])) {
        $categories[$item['categoria']][] = $item;
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Menú - Admin</title>
    <meta name="csrf-token" content="<?= Auth::getCSRFToken() ?>">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { background: #f7fafc; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .header h1 { font-size: 1.5rem; }
        
        .btn-back {
            background: rgba(255,255,255,0.2);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
        }
        
        .btn-back:hover {
            background: rgba(255,255,255,0.3);
            transform: translateY(-1px);
        }
        
        .container {
            max-width: 1400px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .actions-bar {
            background: white;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.3);
        }
        
        .category-section {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        
        .category-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .category-icon { font-size: 1.5rem; }
        .category-title { font-size: 1.25rem; font-weight: 700; color: #2d3748; }
        .category-count {
            background: #667eea;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .items-table th {
            background: #f7fafc;
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #4a5568;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .items-table td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .items-table tr:hover {
            background: #f7fafc;
        }
        
        .item-name {
            font-weight: 600;
            color: #2d3748;
        }
        
        .item-description {
            color: #718096;
            font-size: 0.9rem;
            margin-top: 0.25rem;
        }
        
        .price {
            color: #667eea;
            font-weight: 700;
            font-size: 1.1rem;
        }
        
        .status-badge {
            display: inline-block;
            padding: 0.4rem 0.75rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        
        .status-active {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-inactive {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
            background: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            font-size: 1.1rem;
        }
        
        .btn-edit:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .btn-toggle:hover {
            background: #10b981;
            color: white;
            border-color: #10b981;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .modal.show { display: flex; }
        
        .modal-content {
            background: white;
            border-radius: 16px;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
        }
        
        .modal-header {
            padding: 1.5rem;
            border-bottom: 2px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-title {
            font-size: 1.25rem;
            font-weight: 700;
            color: #2d3748;
        }
        
        .modal-close {
            width: 32px;
            height: 32px;
            border: none;
            background: #e2e8f0;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-body {
            padding: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.25rem;
        }
        
        .form-label {
            display: block;
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.5rem;
        }
        
        .form-input, .form-select, .form-textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-textarea {
            min-height: 80px;
            resize: vertical;
        }
        
        .form-input:focus, .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .modal-footer {
            padding: 1.5rem;
            border-top: 2px solid #e2e8f0;
            display: flex;
            justify-content: flex-end;
            gap: 0.75rem;
        }
        
        .btn-secondary {
            background: #e2e8f0;
            color: #2d3748;
        }
        
        .btn-secondary:hover {
            background: #cbd5e0;
        }
        
        .loading-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
        }
        
        .loading-overlay.show { display: flex; }
        
        .loading-spinner {
            width: 50px;
            height: 50px;
            border: 5px solid #f3f3f3;
            border-top: 5px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @media (max-width: 768px) {
            .container { padding: 0 1rem; }
            .actions-bar { flex-direction: column; gap: 1rem; }
            .items-table { font-size: 0.9rem; }
            .items-table th, .items-table td { padding: 0.75rem 0.5rem; }
            .action-buttons { flex-direction: column; }
        }
    </style>
</head>
<body>
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"></div>
    </div>

    <div class="header">
        <div class="header-content">
            <h1>🍽️ Gestión del Menú</h1>
            <a href="dashboard.php" class="btn-back">← Volver al Dashboard</a>
        </div>
    </div>

    <div class="container">
        <div class="actions-bar">
            <div>
                <h2 style="margin-bottom: 0.25rem;">Gestión de Productos</h2>
                <p style="color: #718096; font-size: 0.9rem;">Administra los productos del menú</p>
            </div>
            <button class="btn btn-primary" onclick="menuManager.showAddModal()">
                ➕ Agregar Producto
            </button>
        </div>

        <!-- Buñuelos Tradicionales -->
        <div class="category-section">
            <div class="category-header">
                <span class="category-icon">🧄</span>
                <h2 class="category-title">Buñuelos Tradicionales</h2>
                <span class="category-count"><?= count($categories['tradicional']) ?> productos</span>
            </div>
            
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 45%;">Producto</th>
                        <th style="width: 15%;">Precio</th>
                        <th style="width: 20%;">Estado</th>
                        <th style="width: 20%;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories['tradicional'] as $item): ?>
                    <tr data-item-id="<?= e($item['id']) ?>">
                        <td>
                            <div class="item-name"><?= e($item['nombre']) ?></div>
                            <?php if ($item['descripcion']): ?>
                            <div class="item-description"><?= e($item['descripcion']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="price"><?= formatCurrency($item['precio']) ?></span></td>
                        <td>
                            <span class="status-badge status-<?= $item['activo'] ? 'active' : 'inactive' ?>">
                                <?= $item['activo'] ? '✓ Activo' : '✕ Inactivo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon btn-edit" onclick="menuManager.editItem('<?= e($item['id']) ?>')" title="Editar">
                                    ✏️
                                </button>
                                <button class="btn-icon btn-toggle" onclick="menuManager.toggleItem('<?= e($item['id']) ?>', <?= $item['activo'] ? 'false' : 'true' ?>)" title="<?= $item['activo'] ? 'Desactivar' : 'Activar' ?>">
                                    <?= $item['activo'] ? '👁️' : '🚫' ?>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Buñuelos Especiales -->
        <div class="category-section">
            <div class="category-header">
                <span class="category-icon">⭐</span>
                <h2 class="category-title">Buñuelos Especiales</h2>
                <span class="category-count"><?= count($categories['especial']) ?> productos</span>
            </div>
            
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 45%;">Producto</th>
                        <th style="width: 15%;">Precio</th>
                        <th style="width: 20%;">Estado</th>
                        <th style="width: 20%;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories['especial'] as $item): ?>
                    <tr data-item-id="<?= e($item['id']) ?>">
                        <td>
                            <div class="item-name"><?= e($item['nombre']) ?></div>
                            <?php if ($item['descripcion']): ?>
                            <div class="item-description"><?= e($item['descripcion']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="price"><?= formatCurrency($item['precio']) ?></span></td>
                        <td>
                            <span class="status-badge status-<?= $item['activo'] ? 'active' : 'inactive' ?>">
                                <?= $item['activo'] ? '✓ Activo' : '✕ Inactivo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon btn-edit" onclick="menuManager.editItem('<?= e($item['id']) ?>')" title="Editar">
                                    ✏️
                                </button>
                                <button class="btn-icon btn-toggle" onclick="menuManager.toggleItem('<?= e($item['id']) ?>', <?= $item['activo'] ? 'false' : 'true' ?>)" title="<?= $item['activo'] ? 'Desactivar' : 'Activar' ?>">
                                    <?= $item['activo'] ? '👁️' : '🚫' ?>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Bebidas -->
        <div class="category-section">
            <div class="category-header">
                <span class="category-icon">🥤</span>
                <h2 class="category-title">Bebidas</h2>
                <span class="category-count"><?= count($categories['bebidas']) ?> productos</span>
            </div>
            
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 45%;">Producto</th>
                        <th style="width: 15%;">Precio</th>
                        <th style="width: 20%;">Estado</th>
                        <th style="width: 20%;">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($categories['bebidas'] as $item): ?>
                    <tr data-item-id="<?= e($item['id']) ?>">
                        <td>
                            <div class="item-name"><?= e($item['nombre']) ?></div>
                            <?php if ($item['descripcion']): ?>
                            <div class="item-description"><?= e($item['descripcion']) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><span class="price"><?= formatCurrency($item['precio']) ?></span></td>
                        <td>
                            <span class="status-badge status-<?= $item['activo'] ? 'active' : 'inactive' ?>">
                                <?= $item['activo'] ? '✓ Activo' : '✕ Inactivo' ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon btn-edit" onclick="menuManager.editItem('<?= e($item['id']) ?>')" title="Editar">
                                    ✏️
                                </button>
                                <button class="btn-icon btn-toggle" onclick="menuManager.toggleItem('<?= e($item['id']) ?>', <?= $item['activo'] ? 'false' : 'true' ?>)" title="<?= $item['activo'] ? 'Desactivar' : 'Activar' ?>">
                                    <?= $item['activo'] ? '👁️' : '🚫' ?>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Editar/Agregar -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">Editar Producto</h3>
                <button class="modal-close" onclick="menuManager.closeModal()">×</button>
            </div>
            <div class="modal-body">
                <form id="editForm">
                    <input type="hidden" id="itemId">
                    
                    <div class="form-group">
                        <label class="form-label">ID del Producto</label>
                        <input type="text" id="itemSlug" class="form-input" placeholder="Ej: bunuelo-clasico" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Nombre</label>
                        <input type="text" id="itemName" class="form-input" placeholder="Nombre del producto" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Descripción</label>
                        <textarea id="itemDescription" class="form-textarea" placeholder="Descripción del producto"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Precio (COP)</label>
                        <input type="number" id="itemPrice" class="form-input" step="100" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Categoría</label>
                        <select id="itemCategory" class="form-select" required>
                            <option value="tradicional">🧄 Tradicional</option>
                            <option value="especial">⭐ Especial</option>
                            <option value="bebidas">🥤 Bebidas</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" onclick="menuManager.closeModal()">Cancelar</button>
                <button class="btn btn-primary" onclick="menuManager.saveItem()">Guardar</button>
            </div>
        </div>
    </div>

    <script>
        const menuManager = {
            csrfToken: document.querySelector('meta[name="csrf-token"]').content,
            currentItemId: null,
            
            showLoading() {
                document.getElementById('loadingOverlay').classList.add('show');
            },
            
            hideLoading() {
                document.getElementById('loadingOverlay').classList.remove('show');
            },
            
            showNotification(message, type = 'success') {
                alert(message);
            },
            
            async toggleItem(itemId, activate) {
                if (!confirm(`¿Estás seguro de ${activate ? 'activar' : 'desactivar'} este producto?`)) {
                    return;
                }
                
                this.showLoading();
                
                try {
                    const response = await fetch('../api/menu_update.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            action: 'toggle',
                            item_id: itemId,
                            is_active: activate,
                            csrf_token: this.csrfToken
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        this.showNotification(`Producto ${activate ? 'activado' : 'desactivado'} correctamente`);
                        location.reload();
                    } else {
                        throw new Error(result.error || 'Error al actualizar');
                    }
                } catch (error) {
                    this.showNotification('Error: ' + error.message, 'error');
                } finally {
                    this.hideLoading();
                }
            },
            
            async editItem(itemId) {
                this.showLoading();
                
                try {
                    const response = await fetch('../api/menu_get.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify({
                            item_id: itemId,
                            csrf_token: this.csrfToken
                        })
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        this.currentItemId = itemId;
                        const item = result.data;
                        
                        document.getElementById('modalTitle').textContent = 'Editar Producto';
                        document.getElementById('itemId').value = item.id;
                        document.getElementById('itemSlug').value = item.id;
                        document.getElementById('itemName').value = item.nombre;
                        document.getElementById('itemDescription').value = item.descripcion || '';
                        document.getElementById('itemPrice').value = item.precio;
                        document.getElementById('itemCategory').value = item.categoria;
                        
                        document.getElementById('editModal').classList.add('show');
                    } else {
                        throw new Error(result.error || 'Error al cargar producto');
                    }
                } catch (error) {
                    this.showNotification('Error: ' + error.message, 'error');
                } finally {
                    this.hideLoading();
                }
            },
            
            showAddModal() {
                this.currentItemId = null;
                document.getElementById('modalTitle').textContent = 'Agregar Producto';
                document.getElementById('editForm').reset();
                document.getElementById('itemId').value = '';
                document.getElementById('editModal').classList.add('show');
            },
            
            closeModal() {
                document.getElementById('editModal').classList.remove('show');
                document.getElementById('editForm').reset();
                this.currentItemId = null;
            },
            
            async saveItem() {
                const itemData = {
                    action: this.currentItemId ? 'update' : 'create',
                    item_id: document.getElementById('itemSlug').value.trim(),
                    nombre: document.getElementById('itemName').value.trim(),
                    descripcion: document.getElementById('itemDescription').value.trim(),
                    precio: parseFloat(document.getElementById('itemPrice').value),
                    categoria: document.getElementById('itemCategory').value,
                    csrf_token: this.csrfToken
                };
                
                if (this.currentItemId) {
                    itemData.id = this.currentItemId;
                }
                
                // Validación
                if (!itemData.item_id || !itemData.nombre || !itemData.precio) {
                    this.showNotification('Por favor completa todos los campos requeridos', 'error');
                    return;
                }
                
                this.showLoading();
                
                try {
                    const response = await fetch('../api/menu_update.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json'
                        },
                        body: JSON.stringify(itemData)
                    });
                    
                    const result = await response.json();
                    
                    if (result.success) {
                        this.showNotification(this.currentItemId ? 'Producto actualizado correctamente' : 'Producto creado correctamente');
                        this.closeModal();
                        location.reload();
                    } else {
                        throw new Error(result.error || 'Error al guardar');
                    }
                } catch (error) {
                    this.showNotification('Error: ' + error.message, 'error');
                } finally {
                    this.hideLoading();
                }
            }
        };
    </script>
</body>
</html>