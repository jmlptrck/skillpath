CREATE TABLE posts(id INTEGER PRIMARY KEY,author TEXT REFERENCES users(account),kind TEXT,title TEXT,body TEXT,state TEXT,publish_at TEXT);
