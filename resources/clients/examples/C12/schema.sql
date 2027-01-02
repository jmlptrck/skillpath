CREATE TABLE sessions(id INTEGER PRIMARY KEY,title TEXT,starts TEXT,capacity INTEGER);
CREATE TABLE seats(id INTEGER PRIMARY KEY,participant TEXT REFERENCES users,session INTEGER REFERENCES sessions,state TEXT,arrived INTEGER DEFAULT 0);
CREATE UNIQUE INDEX current_seat ON seats(session,participant) WHERE state!='cancelled';
