CREATE TABLE tblakk (
    akkID int(10) unsigned NOT NULL AUTO_INCREMENT,
    mitgliedsnummer int(10) unsigned DEFAULT NULL,
    refcode varchar(15) DEFAULT NULL,
    vorname varchar(60) DEFAULT NULL,
    nachname varchar(60) DEFAULT NULL,
    strasse varchar(64) DEFAULT NULL,
    plz varchar(10) DEFAULT NULL,
    ort varchar(40) DEFAULT NULL,
    nation varchar(2) DEFAULT NULL,
    lv varchar(10) DEFAULT NULL,
    kv varchar(50) DEFAULT NULL,
    geburtsdatum date DEFAULT NULL,
    offenerbeitrag int(10) unsigned DEFAULT NULL,
    eintrittsdatum date DEFAULT NULL,
    schwebend tinyint(3) DEFAULT NULL,
    suchname varchar(120) DEFAULT NULL,
    suchvname varchar(120) DEFAULT NULL,
    akkPT tinyint(3) unsigned NOT NULL DEFAULT '0',
    akkAV tinyint(3) unsigned NOT NULL DEFAULT '0',
    akkrediteurPT varchar(50) DEFAULT NULL,
    akkrediteurAV varchar(50) DEFAULT NULL,
    geaendert datetime DEFAULT NULL,
    kommentar varchar(255) NOT NULL,
    warnung varchar(1) DEFAULT NULL,
    offenerbeitragold int(10) unsigned DEFAULT NULL,
    PRIMARY KEY (akkID),
    KEY ix_mnr (mitgliedsnummer)
);

CREATE TABLE tbladress (
    adressID int(10) unsigned NOT NULL AUTO_INCREMENT,
    akkID int(10) unsigned NOT NULL,
    mitgliedsnummer int(10) unsigned DEFAULT NULL,
    vorname varchar(250) DEFAULT NULL,
    nachname varchar(60) DEFAULT NULL,
    strasse varchar(64) DEFAULT NULL,
    plz varchar(10) DEFAULT NULL,
    ort varchar(40) DEFAULT NULL,
    nation varchar(2) DEFAULT NULL,
    lv varchar(10) DEFAULT NULL,
    kv varchar(50) DEFAULT NULL,
    geburtsdatum date DEFAULT NULL,
    akkrediteur varchar(50) DEFAULT NULL,
    geaendert datetime DEFAULT NULL,
    kommentar varchar(255) DEFAULT NULL,
    edit tinyint(3) unsigned DEFAULT NULL,
    new tinyint(3) unsigned DEFAULT NULL,
    PRIMARY KEY (adressID),
    KEY tbladress_ibfk_1 (akkID),
    CONSTRAINT tbladress_ibfk_1 FOREIGN KEY (akkID) REFERENCES tblakk (akkID)
);

CREATE TABLE tblbeitrag (
    mnr varchar(20) NOT NULL,
    opjahr int(11) NOT NULL,
    beitragsoll int(11) NOT NULL,
    beitragist int(11) DEFAULT NULL,
    datumsoll date DEFAULT NULL,
    datumist date DEFAULT NULL,
    bemerkung varchar(255) DEFAULT NULL
);

CREATE TABLE tblpay (
    beitragID int(10) unsigned NOT NULL AUTO_INCREMENT,
    akkID int(10) unsigned DEFAULT NULL,
    mitgliedsnummer varchar(20) DEFAULT NULL,
    beitragoffen int(11) DEFAULT NULL,
    gezahlt int(11) DEFAULT NULL,
    akkrediteur varchar(50) DEFAULT NULL,
    geaendert datetime DEFAULT NULL,
    kommentar varchar(255) DEFAULT NULL,
    PRIMARY KEY (beitragID),
    KEY akkID (akkID),
    CONSTRAINT tblpay_ibfk_1 FOREIGN KEY (akkID) REFERENCES tblakk (akkID)
);

CREATE TABLE tbluser (
    login varchar(20),
    name varchar(60),
    rolle int
);
CREATE UNIQUE INDEX iuser01 ON tbluser (name);
INSERT INTO tbluser (login, name, rolle) VALUES ('admin', 'Administrator', 9);

CREATE TABLE tblschema (
    id tinyint unsigned NOT NULL PRIMARY KEY,
    version int unsigned NOT NULL
);
INSERT INTO tblschema (id, version) VALUES (1, 2);