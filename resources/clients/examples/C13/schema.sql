CREATE TABLE items(sku TEXT PRIMARY KEY,units INTEGER CHECK(units>=0),price_centavos INTEGER);
CREATE TABLE sales(id INTEGER PRIMARY KEY,receipt TEXT,sku TEXT REFERENCES items,units INTEGER,paid_unit INTEGER,cashier TEXT,UNIQUE(receipt,sku));
CREATE TABLE refunds(id INTEGER PRIMARY KEY,sale INTEGER REFERENCES sales,units INTEGER,resalable TEXT,refund INTEGER);
