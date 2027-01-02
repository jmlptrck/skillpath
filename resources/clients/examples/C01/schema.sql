CREATE TABLE drinks(id INTEGER PRIMARY KEY, category TEXT, drink TEXT, size TEXT, price_php INTEGER, available TEXT DEFAULT 'yes', begins TEXT, expires TEXT, UNIQUE(drink,size));
CREATE TABLE hours(day TEXT PRIMARY KEY, hours TEXT);
INSERT INTO hours VALUES ('Monday to Saturday','07:00–18:00');
