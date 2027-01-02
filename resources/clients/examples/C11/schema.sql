CREATE TABLE leases(id INTEGER PRIMARY KEY,room TEXT UNIQUE,tenant TEXT REFERENCES users,starts TEXT);
CREATE TABLE ledger(reference TEXT PRIMARY KEY,lease INTEGER REFERENCES leases,entry TEXT,centavos INTEGER,note TEXT,posted_by TEXT REFERENCES users);
