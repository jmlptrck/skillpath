CREATE TABLE cases(id INTEGER PRIMARY KEY,complainant TEXT,respondent TEXT,category TEXT,opened TEXT,mediator TEXT REFERENCES users,resolution TEXT);
CREATE TABLE hearings(id INTEGER PRIMARY KEY,case_id INTEGER REFERENCES cases,scheduled TEXT,notes TEXT,UNIQUE(case_id,scheduled));
