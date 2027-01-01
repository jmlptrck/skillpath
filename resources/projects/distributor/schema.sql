CREATE TABLE users(id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT NOT NULL COLLATE NOCASE UNIQUE,
password TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ('buyer','admin','auditor')), remember_token TEXT, created_at TEXT, updated_at TEXT);
CREATE TABLE suppliers(id INTEGER PRIMARY KEY,name TEXT NOT NULL UNIQUE,city TEXT NOT NULL,contact TEXT NOT NULL,
active INTEGER NOT NULL DEFAULT 1,created_at TEXT,updated_at TEXT);
CREATE TABLE categories(id INTEGER PRIMARY KEY,name TEXT NOT NULL UNIQUE,code TEXT NOT NULL UNIQUE,notes TEXT,created_at TEXT,updated_at TEXT);
CREATE TABLE products(id INTEGER PRIMARY KEY,sku TEXT NOT NULL UNIQUE,name TEXT NOT NULL,category_id INTEGER NOT NULL REFERENCES categories,
supplier_id INTEGER NOT NULL REFERENCES suppliers,cost INTEGER NOT NULL CHECK(cost>=0),created_at TEXT,updated_at TEXT);
CREATE TABLE receipts(id INTEGER PRIMARY KEY,number TEXT NOT NULL UNIQUE,product_id INTEGER NOT NULL REFERENCES products,
user_id INTEGER NOT NULL REFERENCES users,qty INTEGER NOT NULL CHECK(qty>0),received_on TEXT NOT NULL,created_at TEXT,updated_at TEXT);
CREATE INDEX receipts_by_product ON receipts(product_id,received_on);
INSERT INTO suppliers(name,city,contact) VALUES ('Sample North','Digos','Nina'),('Sample East','Tagum','Jun');
INSERT INTO categories(name,code,notes) VALUES ('Paper','P','Teaching materials');
INSERT INTO products(sku,name,category_id,supplier_id,cost) VALUES ('A','Pad',1,1,500),('B','Journal',1,2,2500);
