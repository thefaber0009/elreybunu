-- SQLite Schema for Buñuelos Ordering System
-- Adapted from MySQL schema for SQLite compatibility

PRAGMA foreign_keys = ON;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id TEXT PRIMARY KEY DEFAULT (hex(randomblob(16))),
    username TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    role TEXT CHECK(role IN ('admin', 'staff', 'customer')) DEFAULT 'customer',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_username ON users(username);

-- Orders table  
CREATE TABLE IF NOT EXISTS orders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_code TEXT UNIQUE NOT NULL,
    customer_name TEXT NOT NULL,
    order_type TEXT CHECK(order_type IN ('physical', 'delivery')) NOT NULL,
    queue_type TEXT CHECK(queue_type IN ('tradicionales', 'especiales', 'mixtos')) DEFAULT 'mixtos',
    status TEXT CHECK(status IN ('pending', 'preparing', 'ready', 'delivered')) DEFAULT 'pending',
    payment_status TEXT CHECK(payment_status IN ('pending', 'paid', 'failed')) DEFAULT 'pending',
    total INTEGER NOT NULL, -- Price in COP cents
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_status ON orders(status);
CREATE INDEX IF NOT EXISTS idx_order_type ON orders(order_type);  
CREATE INDEX IF NOT EXISTS idx_queue_type ON orders(queue_type);
CREATE INDEX IF NOT EXISTS idx_created_at ON orders(created_at);

-- Order items table
CREATE TABLE IF NOT EXISTS order_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    name TEXT NOT NULL,
    unit_price INTEGER NOT NULL, -- Price in COP cents
    quantity INTEGER NOT NULL,
    subtotal INTEGER NOT NULL, -- Price in COP cents
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_order_id ON order_items(order_id);

-- Deliveries table
CREATE TABLE IF NOT EXISTS deliveries (
    order_id INTEGER PRIMARY KEY,
    phone TEXT NOT NULL,
    receiver_name TEXT,
    receiver_phone TEXT,
    address TEXT NOT NULL,
    neighborhood TEXT NOT NULL,
    delivery_references TEXT,
    payment_method TEXT CHECK(payment_method IN ('transfer', 'cash', 'whatsapp')) NOT NULL,
    receipt_path TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
);

-- Order status history (optional for tracking)
CREATE TABLE IF NOT EXISTS order_status_history (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    order_id INTEGER NOT NULL,
    status TEXT CHECK(status IN ('pending', 'preparing', 'ready', 'delivered')) NOT NULL,
    changed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    changed_by TEXT,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users(id)
);

CREATE INDEX IF NOT EXISTS idx_order_status_history_order_id ON order_status_history(order_id);
CREATE INDEX IF NOT EXISTS idx_order_status_history_changed_at ON order_status_history(changed_at);

-- Insert default admin user (password: admin123)
INSERT OR IGNORE INTO users (id, username, password_hash, role) VALUES 
('admin-id-' || hex(randomblob(8)), 'admin', '$2y$10$Dw0Hlzv6at3.m3gm6HR2H.OXtqm.twWwfceBZ9kKr.QRDY97bR1j6', 'admin');