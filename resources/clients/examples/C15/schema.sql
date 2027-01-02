
CREATE TABLE batches(reference TEXT PRIMARY KEY,digest TEXT UNIQUE,approved_by TEXT);
CREATE TABLE facts(id INTEGER PRIMARY KEY,batch TEXT REFERENCES batches,day TEXT,branch TEXT,revenue_php INTEGER,profit_php INTEGER,UNIQUE(day,branch));
