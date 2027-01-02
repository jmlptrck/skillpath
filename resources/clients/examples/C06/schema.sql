CREATE TABLE shifts(id INTEGER PRIMARY KEY,worker TEXT REFERENCES users,clock_in TEXT,clock_out TEXT,break_minutes INTEGER,minutes INTEGER,UNIQUE(worker,clock_in));
CREATE UNIQUE INDEX unfinished ON shifts(worker) WHERE clock_out IS NULL;
