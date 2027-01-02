CREATE TABLE schedule(id INTEGER PRIMARY KEY,patient TEXT REFERENCES users,dentist TEXT REFERENCES users,chair INTEGER CHECK(chair IN (1,2)),slot TEXT,cancelled INTEGER DEFAULT 0);
CREATE UNIQUE INDEX chair_time ON schedule(chair,slot) WHERE cancelled=0;
CREATE UNIQUE INDEX dentist_time ON schedule(dentist,slot) WHERE cancelled=0;
CREATE UNIQUE INDEX patient_time ON schedule(patient,slot) WHERE cancelled=0;
