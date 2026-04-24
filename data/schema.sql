--Tabel pt tipurile de droguri
CREATE TABLE IF NOT EXISTS drugs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE,
    category TEXT
);

--Tabel nou pt unitati de masura
CREATE TABLE IF NOT EXISTS units (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

--Tabel pt confiscari (+ tinem aici si "stocul" magazinului)
CREATE TABLE IF NOT EXISTS seizures (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    drug_id INTEGER,
    quantity REAL NOT NULL CHECK(quantity >= 0),
    unit_id INTEGER,
    county TEXT NOT NULL,
    year INTEGER NOT NULL,
    FOREIGN KEY (drug_id) REFERENCES drugs(id),
    FOREIGN KEY (unit_id) REFERENCES units(id)
);

--Tabel pt infractiuni (dosare penale, persoane cercetate)
CREATE TABLE IF NOT EXISTS offences (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    drug_id INTEGER,
    offence_count INTEGER NOT NULL, --nr de infractiuni
    arrested_persons INTEGER, --nr de persoane arestate
    county TEXT NOT NULL,
    year INTEGER NOT NULL,
    FOREIGN KEY (drug_id) REFERENCES drugs(id)
);

--Tabel pt urgente medicale
CREATE TABLE IF NOT EXISTS medical_emergencies (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    drug_id INTEGER,
    case_count INTEGER NOT NULL,
    county TEXT NOT NULL,
    year INTEGER NOT NULL,
    FOREIGN KEY (drug_id) REFERENCES drugs(id)
);

CREATE TABLE IF NOT EXISTS prevention_campaigns (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    target_audience TEXT, --ex: "elevi liceu"/"studenti"
    participants_count INTEGER,
    county TEXT NOT NULL,
    year INTEGER NOT NULL
);

--Tabel pt "achizitii"
CREATE TABLE IF NOT EXISTS purchases (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    drug_id INTEGER,
    customer_name TEXT,
    delivery_address TEXT,
    quantity_bought REAL NOT NULL,
    purchase_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (drug_id) REFERENCES drugs(id)
);

--Tabel pentru admin
CREATE TABLE IF NOT EXISTS admins (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL
);