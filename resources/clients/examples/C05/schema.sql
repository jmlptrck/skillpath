CREATE TABLE sections(id INTEGER PRIMARY KEY,term TEXT,subject TEXT,code TEXT,prerequisite TEXT,capacity INTEGER,UNIQUE(term,code));
CREATE TABLE completions(student TEXT REFERENCES users,subject TEXT,PRIMARY KEY(student,subject));
CREATE TABLE registrations(id INTEGER PRIMARY KEY,student TEXT REFERENCES users,section INTEGER REFERENCES sections,state TEXT);
CREATE UNIQUE INDEX current_enrollment ON registrations(student,section) WHERE state!='dropped';
