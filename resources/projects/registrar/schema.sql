CREATE TABLE users (
    id INTEGER PRIMARY KEY, account TEXT NOT NULL UNIQUE, password TEXT NOT NULL,
    role TEXT NOT NULL CHECK(role IN ('student','lecturer','registrar'))
);
CREATE TABLE students (
    id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL UNIQUE REFERENCES users,
    name TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1 CHECK(active IN (0,1))
);
CREATE INDEX directory ON students(active,name);
CREATE TABLE courses (id INTEGER PRIMARY KEY, title TEXT COLLATE NOCASE NOT NULL UNIQUE);
CREATE TABLE subjects (
    id INTEGER PRIMARY KEY, course_id INTEGER NOT NULL REFERENCES courses,
    title TEXT COLLATE NOCASE NOT NULL, UNIQUE(course_id,title)
);
CREATE TABLE enrollments (
    student_id INTEGER NOT NULL REFERENCES students,
    subject_id INTEGER NOT NULL REFERENCES subjects, term TEXT NOT NULL,
    PRIMARY KEY(student_id,subject_id,term)
);
CREATE INDEX census ON enrollments(term,subject_id,student_id);
