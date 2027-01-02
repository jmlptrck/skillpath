CREATE TABLE products(sku TEXT PRIMARY KEY,supplier TEXT,stock INTEGER NOT NULL DEFAULT 0 CHECK(stock>=0),minimum INTEGER);
CREATE TABLE movements(reference TEXT PRIMARY KEY,sku TEXT REFERENCES products,units INTEGER,reason TEXT,actor TEXT,approved_by TEXT);
