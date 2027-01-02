CREATE TABLE visits(id INTEGER PRIMARY KEY, customer TEXT REFERENCES users(account), technician TEXT REFERENCES users(account), starts TEXT, ends TEXT, status TEXT DEFAULT 'confirmed');
CREATE INDEX schedule ON visits(technician,starts);
