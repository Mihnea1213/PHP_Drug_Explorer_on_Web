DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS purchases;
DROP TABLE IF EXISTS prevention_campaigns;
DROP TABLE IF EXISTS medical_emergencies;
DROP TABLE IF EXISTS offences;
DROP TABLE IF EXISTS seizures;
DROP TABLE IF EXISTS units;
DROP TABLE IF EXISTS genders;
DROP TABLE IF EXISTS drugs;
DROP TABLE IF EXISTS treatment_admissions;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS security_questions;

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

CREATE TABLE IF NOT EXISTS genders (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL UNIQUE
);

--Tabel pt confiscari (+ tinem aici si "stocul" magazinului)
CREATE TABLE IF NOT EXISTS seizures (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    drug_id INTEGER,
    quantity REAL NOT NULL CHECK(quantity >= 0),
    unit_id INTEGER,
    year INTEGER NOT NULL,
    FOREIGN KEY (drug_id) REFERENCES drugs(id),
    FOREIGN KEY (unit_id) REFERENCES units(id)
);

--Tabel pt infractiuni (dosare penale, persoane cercetate)
CREATE TABLE IF NOT EXISTS offences (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    category TEXT NOT NULL,
    count_value INTEGER NOT NULL,
    year INTEGER NOT NULL,
    drug_id INTEGER NULL,
    gender_id INTEGER NULL,
    is_minor INTEGER NULL,
    FOREIGN KEY (drug_id) REFERENCES drugs(id),
    FOREIGN KEY (gender_id) REFERENCES genders(id)
);

--Tabel pt urgente medicale
CREATE TABLE IF NOT EXISTS medical_emergencies (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    drug_id INTEGER,
    case_count INTEGER NOT NULL,
    year INTEGER NOT NULL,
    category_age TEXT,
    gender_id INTEGER,
    FOREIGN KEY (drug_id) REFERENCES drugs(id),
    FOREIGN KEY (gender_id) REFERENCES genders(id)
);

CREATE TABLE IF NOT EXISTS prevention_campaigns (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    type TEXT, -- 'Proiect National', 'Campanie', 'Activitate'
    target_audience TEXT, 
    activity_count INTEGER NULL,
    participants_count INTEGER DEFAULT 0,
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
    password_hash TEXT NOT NULL,
    needs_setup INTEGER DEFAULT 1,
    security_question_id INTEGER NULL,
    security_answer_hash TEXT NULL
);

-- Tabel pt consum (TDI - Admitere la tratament)
CREATE TABLE IF NOT EXISTS treatment_admissions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    drug_id INTEGER,
    admission_count INTEGER NOT NULL,
    year INTEGER NOT NULL,
    category_age TEXT DEFAULT 'Total',
    gender_id INTEGER NULL,
    treatment_type TEXT DEFAULT 'Total', -- ex: 'regim ambulatoriu', 'regim internare'
    FOREIGN KEY (drug_id) REFERENCES drugs(id),
    FOREIGN KEY (gender_id) REFERENCES genders(id)
);

-- Tabel pentru utilizatorii normali
CREATE TABLE IF NOT EXISTS clients (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    security_question_id INTEGER NOT NULL,
    security_answer_hash TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

--Tabel nomenclator pentru intrebari de securitate
CREATE TABLE IF NOT EXISTS security_questions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    question_text TEXT NOT NULL UNIQUE
);

--Populez automat tabelul
INSERT OR IGNORE INTO security_questions (id, question_text) VALUES 
(1, 'Cum se cheamă animalul tău de companie?'),
(2, 'Care este numele mamei tale înainte de căsătorie?'),
(3, 'Care este orașul în care te-ai născut?'),
(4, 'Care este cartea ta preferată?');