CREATE TABLE categories(id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE COLLATE NOCASE);
CREATE TABLE products(id INTEGER PRIMARY KEY,name TEXT NOT NULL, category INTEGER NOT NULL REFERENCES categories,
    price INTEGER NOT NULL CHECK(price>0), stock INTEGER NOT NULL CHECK(stock>=0), UNIQUE(category,name));
CREATE TABLE profiles(customer INTEGER PRIMARY KEY REFERENCES users, display TEXT NOT NULL);
CREATE TABLE carts(customer INTEGER PRIMARY KEY REFERENCES users, token TEXT NOT NULL UNIQUE);
CREATE TABLE cart_lines(customer INTEGER NOT NULL REFERENCES carts(customer), product INTEGER NOT NULL REFERENCES products,
    units INTEGER NOT NULL CHECK(units>0), PRIMARY KEY(customer,product));
CREATE TABLE orders(id INTEGER PRIMARY KEY, customer INTEGER NOT NULL REFERENCES users, token TEXT UNIQUE NOT NULL,
    status TEXT NOT NULL DEFAULT 'Paid' CHECK(status IN ('Paid','Packed','Collected')), at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE INDEX customer_history ON orders(customer,id);
CREATE TABLE items(order_id INTEGER NOT NULL REFERENCES orders, product INTEGER NOT NULL REFERENCES products,
    title TEXT NOT NULL, price INTEGER NOT NULL CHECK(price>0), units INTEGER NOT NULL CHECK(units>0), PRIMARY KEY(order_id,product));
CREATE VIEW sales AS SELECT o.*,u.account,sum(i.price*i.units) AS amount FROM orders o JOIN users u ON o.customer=u.id
    JOIN items i ON i.order_id=o.id GROUP BY o.id;
