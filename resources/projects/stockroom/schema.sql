CREATE TABLE categories(id INTEGER PRIMARY KEY, name TEXT UNIQUE COLLATE NOCASE NOT NULL);
CREATE TABLE suppliers(id INTEGER PRIMARY KEY, name TEXT UNIQUE COLLATE NOCASE NOT NULL);
CREATE TABLE products(
    id INTEGER PRIMARY KEY, sku TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
    category INTEGER NOT NULL REFERENCES categories, supplier INTEGER NOT NULL REFERENCES suppliers,
    cost INTEGER NOT NULL CHECK(cost>=0), threshold INTEGER NOT NULL CHECK(threshold>=0),
    balance INTEGER NOT NULL DEFAULT 0 CHECK(balance BETWEEN 0 AND 99999999)
);
CREATE TABLE movements(
    id INTEGER PRIMARY KEY, product INTEGER NOT NULL REFERENCES products,
    actor INTEGER NOT NULL REFERENCES users, reference TEXT NOT NULL UNIQUE,
    change INTEGER NOT NULL CHECK(change<>0), created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX movement_history ON movements(product,id);
CREATE VIEW valuation AS
SELECT p.*, c.name AS category_name, s.name AS supplier_name, coalesce(sum(m.change),0) AS ledger,
p.balance*p.cost AS value FROM products p JOIN categories c ON p.category=c.id
JOIN suppliers s ON p.supplier=s.id LEFT JOIN movements m ON m.product=p.id GROUP BY p.id;
