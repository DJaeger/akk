Akkreditierungstool für Piraten Parteitage
==========================================

Quelle: https://github.com/Djaeger/akk

WICHTIGER HINWEIS:
------------------
Dieses Tool benötigt **als Server-System** entweder

* ein Linux System mit LAMP
* ein OSX/Apple System mit entsprechend MySQL, Apache2, PHP

Windows wird als Server-System nicht nativ unterstützt und ist ungetestet.
Raspberry Pis reichen vollkommen aus und wurden bereits auf meheren Parteitagen genutzt.

**Für die Clients** genügt ein Browser, Betriebsystem egal.
Aus Datenschutzgründen müssen die Clients sich in einem getrennten Netzwerk
befinden (kein Internet, keine Verbindung zum Rest des Parteitags)

Bitte setzt das System aus Datenschutzgründen in einer virtuelle Maschine auf 
einem Host mit verschlüsselten Festplatten auf und lösche die virtuelle 
Maschine nach dem erfolgreichen Parteitag bzw. sobald du die Daten nicht mehr 
benötigst  (mindestens also nachdem die Einspruchsfrist gegen den Parteitag bei 
Schiedgerichten abgelaufen ist).
Wenn Du einen Rasperry nutzt, achte darauf, dass er während der Veranstaltung nicht "greifbar" aufgestellt ist.
Nach dem Parteitag entferne die SD-Karte und hebe sie bis zur sicheren Löschung sicher auf.

Je nach Betriebsystem benötigt die virtuelle Machine ca. 3GB Plattenplatz, 
(bei einem genügsamen Linux ohne Grafik, OpenSSH und LAMP installieren z.B. 
Ubuntu Server 64-bit/amd64 von http://www.ubuntu.com/download/server, 
1GB Ram, 1 CPU, 2MB Videospeicher) mit Virtualisierungssoftware von
https://www.virtualbox.org


Zugangsdaten
============
Für die Anmeldung am Akk-Tool gelten diese Regeln, egal ob der Zugang bei der
Installation oder später in der Benutzerverwaltung angelegt wird:

| Feld | Länge | Erlaubte Zeichen |
|---|---|---|
| Benutzername | 1 bis 20 | Buchstaben (auch Umlaute und ß) und Ziffern |
| Passwort | mindestens 1 | Buchstaben (ohne Umlaute und ß), Ziffern und `-` `_` `.` `#` `+` |
| Angezeigter Name | 1 bis 60 | Buchstaben (auch Umlaute und ß), Ziffern, Leerzeichen und ASCII-Sonderzeichen außer `:` |

Für das Datenbank-Passwort gelten diese Regeln nicht. Sonderzeichen in der
`akk.ini` beschreibt der Abschnitt [Manuelle Konfiguration](#manuelle-konfiguration).


Automatische Installation
=========================
Lade das aktuelle Installations-Script herunter:
```
wget http://scripts.piraten.tools/install-akk.sh
```
Für eine geführte volle Installation einfach mit Bash ausführen:
```
bash install-akk.sh
```
Für eine nicht interaktive Installation (Abschluss des Setups über die Web-Oberfläche):
```
bash install-akk.sh -q
```
Die Einrichtung des Akk-Tools kann jederzeit (neu) gestartet werden über:
http://127.0.0.1:1337/install.php

Docker-Deployment
-----------------
### Konfigurieren

Lege aus der Vorlage eine lokale `.env` an:

```
cp docker/.env.example .env
```

Ändere mindestens `AKK_DB_PASSWORD`, `AKK_DB_ROOT_PASSWORD` und
`AKK_AUTH_PASSWORD`. Erlaubte Zeichen stehen unter [Zugangsdaten](#zugangsdaten).
Eine neue Datenbank erhält `AKK_AUTH_USER` als Administrator. Bei einer
bestehenden Datenbank muss `AKK_AUTH_USER` einem Benutzer darin entsprechen. Die
`.env` enthält Zugangsdaten und wird nicht in Git gespeichert. Der Webport ist
standardmäßig nur lokal erreichbar (`127.0.0.1:8080`). Für einen anderen Port oder
eine andere Bind-Adresse setze `AKK_HTTP_PORT` beziehungsweise `AKK_BIND_ADDRESS`.

### Starten

```
docker compose up --build -d
```

Compose startet die Webanwendung und MariaDB. Ist die Datenbank leer, richtet der
Container sie vor dem Start mit `cli.php install` ein. Bestehende Datenbanken
bleiben unverändert.

### Zugreifen

Öffne http://localhost:8080 und melde dich mit `AKK_AUTH_USER` und
`AKK_AUTH_PASSWORD` an.

### Stoppen

`docker compose down` stoppt die Container und erhält Datenbank, Konfiguration
und Uploads. `docker compose down -v` löscht diese Volumes dauerhaft.

Dev-Container
-------------
Öffne das Repository in VS Code und wähle in der Befehlspalette **Dev
Containers: Reopen in Container**. Unter Windows mit Docker in WSL öffne das
Repository zuerst aus einer WSL-Shell mit `code .`.


Manuelles Deployment und Ausführung
===================================

Clone den aktuellen Stand:
```
git clone https://github.com/DJaeger/akk.git /srv/akk/web/
```
Erstelle ein Daten- und ein Upload-Verzeichnis:
```
mkdir /srv/akk/data
mkdir /srv/akk/upload
```

Apache Setup
------------
Das Akk-Tool geht davon aus das es unter dem http(s):/localhost Root
betrieben wird. URLs wie http://localhost/~benutzer/akk/index.html
funktionieren nicht!

Wenn du dieses Paket z.B. nach "/srv/akk/web" entpackt hast, dann 
richte nun einen virtuellen Host in Apache ein der auf einem Port
(z.B. 1337) hört und der exakt diesen Pfad als sein DocumentRoot
Pfad ansieht:
```
sudo nano /etc/apache2/sites-available/akk.conf
```

Trage folgendes ein, evtl. an deine Gegebenheiten angepasst:
```
<Directory "/srv/akk/web">
	Options Indexes FollowSymLinks Multiviews
	AllowOverride All
	Order allow,deny
	Allow from all
	Require all granted
</Directory>
Listen 1337
<VirtualHost *:1337>
	DocumentRoot "/srv/akk/web"
</VirtualHost>
```

Aktivieren der neuen Konfiguation: 
```
sudo a2ensite akk
sudo systemctl reload apache2
```
Noch besser wäre, wenn du SSL für diesen virtuellen host einrichtest.
   

Datenbank Setup
---------------

```
DROP DATABASE IF EXISTS akkdb;
CREATE DATABASE akkdb CHARSET='utf8' COLLATE='utf8_general_ci';
GRANT ALL ON akkdb.* TO akkuser@localhost IDENTIFIED BY 'akkuserpw';
GRANT ALL ON akkdb.* TO akkuser@127.0.0.1 IDENTIFIED BY 'akkuserpw';
FLUSH PRIVILEGES;
```

Bei einer Neuinstallation muss die Datenbank leer sein.

Schema-Upgrade und Admin-Wiederherstellung
-----------------------------------------
Bei älteren Schemas bietet das Tool ein Upgrade an. Vorher ein Datenbank-Backup
erstellen; der Datenbankbenutzer braucht Rechte zum Ändern und Anlegen von
Tabellen.

Schlägt das Upgrade fehl, können Administratoren die Mitglieder-, Adress-,
Beitrags- und Zahlungstabellen nach Bestätigung neu erstellen. Dabei gehen
deren Daten verloren; Benutzer und Passwortdatei bleiben erhalten.

Beides geht auch über die Kommandozeile, siehe
[Einrichtung per Kommandozeile](#einrichtung-per-kommandozeile).

Fehlt ein Administrator oder ist die Benutzertabelle beschädigt, lässt sich
über `/install.php` der aktuell über Apache angemeldete Benutzer als
Administrator wiederherstellen. Das Ersetzen einer beschädigten Benutzertabelle
erfordert eine Bestätigung. Die Wiederherstellung setzt eine vertrauenswürdige
Apache-Authentifizierung voraus.


Akk-Tool Setup
--------------
### Web-Installer

Nutze den Web-Installer:
http://127.0.0.1:1337/install.php

Nach der Einrichtung können nur Administratoren den Web-Installer öffnen. Das
gespeicherte Datenbank-Passwort zeigt er nicht an; bleibt das Feld leer, gilt es
weiter. Vor dem Speichern prüft er die Verbindung und übernimmt keine falschen
Zugangsdaten. Ist die Datenbank nicht erreichbar, lassen sich die Zugangsdaten nur
noch in `inc/akk.ini` auf dem Server ändern.

Der Web-Installer zeigt Werte in Textfeldern ohne aufgelöste Umgebungsvariablen
an. Verwende dort `${VARIABLENNAME}` für eine Umgebungsvariable des PHP-Prozesses
und `\${VARIABLENNAME}` für den wörtlichen Text (erst ab PHP 8.1, siehe Manuelle
Konfiguration).
Umgebungsvariablen in Datumsfeldern, Auswahllisten und Checkboxen werden beim
Speichern über den Web-Installer nicht erhalten.

### Einrichtung per Kommandozeile

`cli.php` richtet die Datenbank ohne Browser ein. Datenbank und
Datenbankbenutzer müssen bereits existieren, und `inc/akk.ini` muss vollständig
ausgefüllt sein (siehe Manuelle Konfiguration). Führe die Befehle in `/srv/akk/web`
als Benutzer des Webservers aus:

```
sudo -u www-data php cli.php install --admin=admin
sudo -u www-data php cli.php status
sudo -u www-data php cli.php upgrade
sudo -u www-data php cli.php recreate
```

* `install` legt in einer leeren Datenbank die Tabellen und den Administrator an
  und schreibt Passwortdatei und `.htaccess`; dafür sind Schreibrechte auf beide
  nötig. Das Passwort (siehe [Zugangsdaten](#zugangsdaten)) wird im Terminal
  abgefragt oder in Skripten über stdin übergeben:
  `php cli.php install < passwortdatei`. Mit `--if-empty` ist eine bereits
  gefüllte Datenbank kein Fehler, sie bleibt unverändert.
* `status` zeigt, ob eine Einrichtung oder ein Upgrade nötig ist.
* `upgrade` bringt das Schema auf den aktuellen Stand. Vorher ein
  Datenbank-Backup erstellen.
* `recreate` löscht alle Mitglieder, Akkreditierungen, Zahlungen und
  Adressänderungen und legt die Tabellen neu an. Benutzer bleiben erhalten. Zur
  Bestätigung wird der Name der Datenbank abgefragt; `--yes` überspringt das.

Exit-Codes: 0 bei Erfolg, 1 bei Fehlern, 2 bei falschem Aufruf. `status` liefert
3, wenn eine Einrichtung, ein Upgrade oder eine Admin-Wiederherstellung nötig ist.

### Datenbank-Passwort ändern

Das Passwort steht in der Datenbank und in `inc/akk.ini`. Der Web-Installer ändert
es nicht in der Datenbank. Bis beide Stellen geändert sind, ist das Akk-Tool nicht
nutzbar.

1. Öffne die Datenbank mit `sudo mysql` und setze das neue Passwort. Führe
   `ALTER USER` für jeden Host aus, der beim Datenbankbenutzer angezeigt wird:

   ```sql
   SELECT User, Host FROM mysql.user;
   ALTER USER 'akkuser'@'localhost' IDENTIFIED BY 'NEUES-PASSWORT';
   ```
2. Trage es in `inc/akk.ini` unter `[database]` bei `password` ein. Für
   Sonderzeichen siehe [Manuelle Konfiguration](#manuelle-konfiguration).
3. Prüfe die Verbindung mit `sudo -u www-data php cli.php status`.

### Manuelle Konfiguration

Trage alle Daten manuell in inc/akk.ini ein.

Setze Werte mit Sonderzeichen in doppelte Anführungszeichen. Schreibe darin ein
Anführungszeichen als `\"` und einen Backslash als `\\`.

Ein einzelnes `$` braucht keinen Backslash. Die Schreibweise `${VARIABLENNAME}`
hat dagegen eine besondere Bedeutung: PHP ersetzt sie beim Einlesen durch den
Wert der entsprechenden Umgebungsvariable des PHP-Prozesses. Soll der Text
stattdessen wörtlich erhalten bleiben, schreibe `\${VARIABLENNAME}`.

Das gilt ab PHP 8.1. Unter älteren Versionen bleibt der Text nur in einfachen
Anführungszeichen erhalten: `'${VARIABLENNAME}'`. Speichere die Konfiguration
danach nicht mehr über den Web-Installer, er würde den Wert verfälschen.

Beispiele:

```ini
Veranstaltung = "Treffen \"Nord\""
username = "Beispiel\\Name"
password = "Preis$123"
```

Eine vollständige Konfiguration sieht zum Beispiel so aus:

```
[database]
driver = mysql
host = localhost
;port = 3306
db = akkdb
username = akkuser
password = akkuserpw

[akk]
Veranstaltung = LPT NRW 2019.1
startdate = 26.10.2019
enddate = 27.10.2019
Ort = Herne
# Gliederungsebene: "BV" für einen BPT (Statistik über LVs),
#     "LV" für einen LPT (Statistik über KV) oder 
#     "KV" für eine Kreismitgliederversammlung (Statistik über Orte)
#     oder "EP" zur Wahl für's Europaparlament (Statistik über Nationen)
Ebene = LV
# Parteitag?
PT = 1
# Auftellungsversammlung?
AV = 1

[system]
# rootdir fuer den Upload und htpasswd
# falls nichts angegeben ist, ist /web/akk der default
# rootdir = /web/akk
rootdir = /srv/akk

# htpasswd kann man setzen - wenn nicht gesetzt wird
# wird der folgende Default genommen:
# htpasswd = $rootdir/data/passwd.users
htpasswd = /srv/akk/data/passwd.users
```

Benutzung
-------------
Verbinde dich auf http://localhost:1337/ oder https://localhost:1337/
Dort findest du über die Menüs in der oberen Leiste alle Funktionen.


Daten-Import
============
Logge dich wieder im Akk-Tool ein, wähle im Menü "Upload Mitgliedsdaten"
Wähle beide Dateien aus, klicke auf "Upload".

Falls der Upload fehlschlägt prüfe ob es Dateien in /web/akk/upload gibt.
Falls nicht: Irgendwas mit den Berechtigungen der Verzeichnisse ist nicht
             richtig.

Daten für Parteitage
--------------------
Besorge dir eine Akkreditierungsliste und eine Beitragsliste.

**Option 1:** Im PRM gibt es die Berichte
   
* 319 - AkkTool Parteitag Akk-Datei
* 320 - AkkTool Parteitag Beitrag-Datei
     
Beide Dateien musst du für deine Gliederung herunterladen.

Der LandesGenSek kann diese Dateien herunterladen, allerdings nur für seinen
kompletten LV. Für einen KV müssen die Dateien erst gefiltert werden.

**Option 2:** Frage die Bundesmitgliederverwaltung oder -schatzmeisterei.
   
Daten für Aufstellungsversammlungen
-----------------------------------
Besorge dir eine Akkreditierungsliste und eine Beitragsliste.

Im PRM gibt es die Berichte

* 323 - AkkTool AV(nur LV) Akk-Datei
* 324 - AkkTool AV(nur LV) Beitrag-Datei

Weiteres Vorgehen wie oben.

WICHTIG: AV Daten sind nur auf Landesverbands-Ebene verfügbar. Für AVs 
unterhalb des Bundeslandes muss vorher nach Postleitzahl/Straße auf den
entsprechende Bezirks-/Kreis-AV Bereicht eingeschränkt werden.

Daten für Parteitag plus AV
---------------------------
Musst du für eine Veranstaltung akkreditieren, bei der Parteitag und AV quasi
gleichzeitig stattfinden, dann kannst du entweder beides im Akk-Tool aktivieren
und über ein Akk-Tool für beides akkreditieren oder einen Server für den PT und
einen Server für die AV aufzusetzen.


Danke
=====
Hier steht ein Dank an Hendrik, Jörg und Wilm, die das erste Akk-Tool überhaupt 
für die Piratenpartei programmiert haben sowie an Hendrik und Sebastian, die 
die Akkreditierung immer reibungslos zum Laufen gebracht haben.

Das Akk-tool wurde zum ersten Mal auf dem BPT 11.2 in Offenbach eingesetzt.
Es steht unter beerware-lizenz (http://de.wikipedia.org/wiki/Beerware) - denkt 
daran, wenn ihr sie seht. Es wurde neu geschrieben, weil inzwischen neue Dinge 
dazugekommen sind, wie die Übersicht über die gezahlten Beiträge. Die gewohnte 
Oberfläche haben wir beibehalten.

Irmgard und Lothar, 2015

=====

Dieses README, die Anpassungen an MacOSX und kleinere Änderungen sind 
im September 2015 entstanden.

:smirk: @piratenschlumpf

=====

Die weitere Entwicklung wurde Mitte 2016 von Daniel aka DJaeger übernommen.
Seither hat das Akk-Tool ein neues Gewand bekommen, eine neue Druck-Liste, eine
Briefwahl-Adressliste und einen "Counter" mit dem man die aktuelle Zahl 
akkreditierter deutlich sichtbar auf einem Bildschirm anzeigen lassen kann.
Das Tool importiert die Mitgliedsdaten nun nativ mit PHP und benötigt dazu
keine Scripte mehr.

Ende 2019 wurden noch mal Änderungen von Lothar eingespielt, dazu gehörten u.A. 
die Möglichkeit für eine AV parralel zu einem BPT und für Wahlen für das 
Europaparlament zu akkreditieren.

Daniel, 2021


Lizenzen
========
Verwendete Werke Dritter:

* [Piraten.Tools-Logo](https://cdn.piraten.tools/img/Logo_Piraten-Tools.svg) von
  [Piraten.Tools](https://piraten.tools/lizenzinformationen/), unverändert unter
  [CC BY 3.0 DE](https://creativecommons.org/licenses/by/3.0/de/).
* [Bootstrap](https://getbootstrap.com/) 3.3.7 (`css/bootstrap.min.css`,
  `js/bootstrap.min.js`), © 2011–2016 Twitter, Inc., unter der
  [MIT-Lizenz](https://github.com/twbs/bootstrap/blob/v3.3.7/LICENSE); enthält
  [normalize.css](https://github.com/necolas/normalize.css) 3.0.3 unter der
  [MIT-Lizenz](https://github.com/necolas/normalize.css/blob/3.0.3/LICENSE.md).
* [jQuery](https://jquery.com/) 1.9.1 (`js/jquery.min.js`), © 2005, 2012 jQuery
  Foundation, Inc., unter der [MIT-Lizenz](https://jquery.org/license/).
* [Font Awesome](https://fontawesome.com/v4/) 4.7.0 von Dave Gandy: Schriften
  `fonts/fontawesome-webfont.*` und `fonts/FontAwesome.otf` unter der
  [SIL OFL 1.1](https://openfontlicense.org/),
  `css/font-awesome.min.css` unter der
  [MIT-Lizenz](https://opensource.org/license/mit).
* [Glyphicons Halflings](https://glyphicons.com/) von Jan Kovařík, als Teil von
  Bootstrap 3.3.7 (`fonts/glyphicons-halflings-regular.*`) unter der MIT-Lizenz.
