PRAGMA foreign_keys = ON;
CREATE TABLE roles(id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE);
CREATE TABLE users(id INTEGER PRIMARY KEY, role_id INTEGER NOT NULL REFERENCES roles, email TEXT NOT NULL UNIQUE, password TEXT NOT NULL);
CREATE TABLE customers(id INTEGER PRIMARY KEY, code TEXT UNIQUE NOT NULL, name TEXT NOT NULL);
CREATE TABLE categories(id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE);
CREATE TABLE suppliers(id INTEGER PRIMARY KEY, name TEXT NOT NULL, lead_days INTEGER NOT NULL CHECK(lead_days>=0));
CREATE TABLE products(
    id INTEGER PRIMARY KEY, sku TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
    category_id INTEGER NOT NULL REFERENCES categories, supplier_id INTEGER NOT NULL REFERENCES suppliers,
    cost INTEGER NOT NULL CHECK(cost>=0), price INTEGER NOT NULL CHECK(price>=0),
    reorder_point INTEGER NOT NULL CHECK(reorder_point>=0)
);
CREATE INDEX products_by_supplier ON products(supplier_id);
CREATE INDEX products_by_category ON products(category_id);
CREATE TABLE orders(
    id INTEGER PRIMARY KEY, customer_id INTEGER NOT NULL REFERENCES customers,
    user_id INTEGER NOT NULL REFERENCES users, placed_at TEXT NOT NULL, import_key TEXT NOT NULL UNIQUE
);
CREATE INDEX orders_by_date ON orders(placed_at);
CREATE INDEX customer_history ON orders(customer_id,placed_at);
CREATE TABLE order_items(
    id INTEGER PRIMARY KEY, order_id INTEGER NOT NULL REFERENCES orders,
    product_id INTEGER NOT NULL REFERENCES products, units INTEGER NOT NULL CHECK(units>0),
    unit_cost INTEGER NOT NULL CHECK(unit_cost>=0), list_price INTEGER NOT NULL CHECK(list_price>=0),
    discount_bps INTEGER NOT NULL CHECK(discount_bps BETWEEN 0 AND 10000),
    paid_unit_price INTEGER GENERATED ALWAYS AS ((list_price*(10000-discount_bps)+5000)/10000) STORED,
    UNIQUE(order_id,product_id)
);
CREATE TABLE payments(id INTEGER PRIMARY KEY, order_id INTEGER NOT NULL REFERENCES orders,
    amount INTEGER NOT NULL CHECK(amount<>0), reference TEXT NOT NULL UNIQUE, recorded_at TEXT NOT NULL);
CREATE TABLE sales_returns(
    id INTEGER PRIMARY KEY, item_id INTEGER NOT NULL REFERENCES order_items,
    units INTEGER NOT NULL CHECK(units>0), resalable INTEGER NOT NULL CHECK(resalable IN (0,1)),
    returned_at TEXT NOT NULL, reference TEXT UNIQUE NOT NULL
);
CREATE INDEX returns_by_item ON sales_returns(item_id);
CREATE TRIGGER limit_returns BEFORE INSERT ON sales_returns
WHEN NEW.units + coalesce((SELECT sum(units) FROM sales_returns WHERE item_id=NEW.item_id),0)
     > (SELECT units FROM order_items WHERE id=NEW.item_id)
BEGIN SELECT RAISE(ABORT,'Return exceeds sale'); END;
CREATE TABLE inventory_transactions(
    id INTEGER PRIMARY KEY, product_id INTEGER NOT NULL REFERENCES products, actor_id INTEGER NOT NULL REFERENCES users,
    delta INTEGER NOT NULL CHECK(delta<>0), reason TEXT NOT NULL CHECK(reason IN ('opening','sale','return','adjustment')),
    reference TEXT UNIQUE NOT NULL, recorded_at TEXT NOT NULL
);
CREATE INDEX stock_ledger ON inventory_transactions(product_id,recorded_at);
CREATE TRIGGER prevent_overdraft BEFORE INSERT ON inventory_transactions
WHEN NEW.delta + coalesce((SELECT sum(delta) FROM inventory_transactions WHERE product_id=NEW.product_id),0)<0
BEGIN SELECT RAISE(ABORT,'Insufficient stock'); END;
CREATE TABLE analytics_reports(
    id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users, generated_at TEXT NOT NULL,
    snapshot TEXT UNIQUE NOT NULL, result TEXT NOT NULL CHECK(json_valid(result))
);
CREATE VIEW stock AS SELECT p.sku, coalesce(sum(m.delta),0) AS available
FROM products p LEFT JOIN inventory_transactions m ON p.id=m.product_id GROUP BY p.id;
CREATE VIEW lines AS
WITH refunded AS (SELECT item_id, sum(units) qty, sum(units*resalable) reusable FROM sales_returns GROUP BY item_id)
SELECT i.order_id, i.product_id, i.units*i.paid_unit_price AS sales,
       coalesce(r.qty,0)*i.paid_unit_price AS refund,
       (i.units-coalesce(r.qty,0))*i.paid_unit_price AS net,
       (i.units-coalesce(r.reusable,0))*i.unit_cost AS cogs
FROM order_items i LEFT JOIN refunded r ON r.item_id=i.id;
