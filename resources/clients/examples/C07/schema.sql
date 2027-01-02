CREATE TABLE copies(accession TEXT PRIMARY KEY,title TEXT);
CREATE TABLE loans(id INTEGER PRIMARY KEY,accession TEXT REFERENCES copies,member TEXT REFERENCES users,due TEXT,returned TEXT);
CREATE UNIQUE INDEX loan_open ON loans(accession) WHERE returned IS NULL;
