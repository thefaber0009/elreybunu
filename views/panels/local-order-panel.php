<!-- Local Order Panel - Pedidos Directos en el Local -->
<div id="localOrderView" class="view" style="display: none;">
    <div class="container">
        <div class="back-navigation">
            <button class="btn-back" onclick="goBack()">← Atrás</button>
        </div>
        
        <div class="local-order-wrapper">
            <div class="local-order-header">
                <div class="header-icon">🏪</div>
                <h1>Pedido en Local</h1>
                <p class="subtitle">Toma el pedido directamente desde aquí</p>
            </div>

            <!-- Información del Cliente -->
            <div class="customer-section">
                <div class="form-group">
                    <label class="form-label">
                        <span class="label-icon">👤</span>
                        <span class="label-text">Nombre del Cliente</span>
                    </label>
                    <input 
                        type="text" 
                        id="localCustomerName" 
                        class="form-input" 
                        placeholder="Ej: Juan Pérez"
                        required
                    >
                </div>
            </div>

            <!-- Selector de Productos Rápido -->
            <div class="quick-menu-section">
                <h3>📋 Selecciona los Productos</h3>
                
                <!-- Búsqueda rápida -->
                <div class="search-box">
                    <input 
                        type="text" 
                        id="productSearch" 
                        class="search-input" 
                        placeholder="🔍 Buscar producto..."
                        onkeyup="filterProducts(this.value)"
                    >
                </div>

                <!-- Categorías con tabs -->
                <div class="category-tabs">
                    <button class="category-tab active" onclick="showCategory('all')">Todos</button>
                    <button class="category-tab" onclick="showCategory('tradicional')">🧄 Tradicionales</button>
                    <button class="category-tab" onclick="showCategory('especial')">⭐ Especiales</button>
                    <button class="category-tab" onclick="showCategory('bebidas')">🥤 Bebidas</button>
                </div>

                <!-- Grid de Productos -->
                <div class="products-grid" id="localProductsGrid">
                    <!-- Los productos se cargarán dinámicamente -->
                </div>
            </div>

            <!-- Resumen del Pedido -->
            <div class="local-order-summary">
                <h3>🛒 Resumen del Pedido</h3>
                <div id="localOrderItems" class="local-items-list">
                    <p class="empty-cart-message">No hay productos seleccionados</p>
                </div>
                <div class="local-total">
                    <span>Total:</span>
                    <span id="localTotalAmount" class="total-price">$0</span>
                </div>
            </div>

            <!-- Opciones de Pago -->
            <div class="payment-options-local">
                <h3>💳 Método de Pago</h3>
                <div class="payment-methods">
                    <label class="payment-option">
                        <input type="radio" name="localPaymentMethod" value="cash" checked>
                        <span class="payment-label">
                            <span class="payment-icon">💵</span>
                            <span>Efectivo</span>
                        </span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="localPaymentMethod" value="transfer">
                        <span class="payment-label">
                            <span class="payment-icon">💳</span>
                            <span>Transferencia</span>
                        </span>
                    </label>
                    <label class="payment-option">
                        <input type="radio" name="localPaymentMethod" value="card">
                        <span class="payment-label">
                            <span class="payment-icon">💳</span>
                            <span>Tarjeta</span>
                        </span>
                    </label>
                </div>
            </div>

            <!-- Botones de Acción -->
            <div class="local-order-actions">
                <button class="btn btn-secondary" onclick="clearLocalOrder()">
                    🗑️ Limpiar
                </button>
                <button class="btn btn-primary" onclick="confirmLocalOrder()" id="confirmLocalBtn">
                    ✅ Confirmar y Imprimir
                </button>
            </div>
        </div>
    </div>
</div>