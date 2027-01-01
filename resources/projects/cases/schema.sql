CREATE TABLE complaints(
    id INTEGER PRIMARY KEY, clerk INTEGER NOT NULL REFERENCES users,
    officer INTEGER NOT NULL REFERENCES users, category TEXT NOT NULL, summary TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'Open' CHECK(status IN ('Open','Scheduled','Resolved','Archived')),
    resolution TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX assigned ON complaints(officer,status);
CREATE INDEX received ON complaints(clerk,status);
CREATE TABLE parties(
    complaint INTEGER NOT NULL REFERENCES complaints, role TEXT NOT NULL CHECK(role IN ('Complainant','Respondent')),
    alias TEXT NOT NULL, PRIMARY KEY(complaint,role)
);
CREATE TABLE hearings(
    id INTEGER PRIMARY KEY, complaint INTEGER NOT NULL REFERENCES complaints, room TEXT NOT NULL,
    slot TEXT NOT NULL, officer INTEGER NOT NULL REFERENCES users,
    UNIQUE(room,slot), UNIQUE(officer,slot), UNIQUE(complaint,slot)
);
CREATE TABLE documents(
    id INTEGER PRIMARY KEY, complaint INTEGER NOT NULL REFERENCES complaints,
    actor INTEGER NOT NULL REFERENCES users, body TEXT NOT NULL, added_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE events(
    id INTEGER PRIMARY KEY, complaint INTEGER NOT NULL REFERENCES complaints,
    actor INTEGER NOT NULL REFERENCES users, event TEXT NOT NULL, logged_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
