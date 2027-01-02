# VEMA – Benutzerhandbuch

**Vereinsmanagement für Schützengilden und Vereine**

Version: Oktober 2026

---

## Inhalt

1. [Einführung](#1-einführung)
2. [Anmelden und Passwort](#2-anmelden-und-passwort)
3. [Die Oberfläche im Überblick](#3-die-oberfläche-im-überblick)
4. [Dashboard](#4-dashboard)
5. [Mitglieder](#5-mitglieder)
6. [Dienstplan](#6-dienstplan)
7. [Termine](#7-termine)
8. [Mitgliedsbeiträge](#8-mitgliedsbeiträge)
9. [Kommunikation: Rundschreiben, Gruppen, Kontakte, Templates](#9-kommunikation)
10. [Kassabuch](#10-kassabuch)
11. [Rechnungen](#11-rechnungen)
12. [Administration](#12-administration)
13. [Der Mitgliederbereich (Portal für Mitglieder)](#13-der-mitgliederbereich)
14. [Automatische Abläufe im Hintergrund](#14-automatische-abläufe-im-hintergrund)
15. [VEMA auf vemat.at: Registrierung, Pakete und Testphase](#15-vema-auf-vematat-registrierung-pakete-und-testphase)
16. [Vereinshomepage](#16-vereinshomepage)
17. [Häufige Fragen und Tipps](#17-häufige-fragen-und-tipps)

> **Hinweis zu den Abbildungen:** Alle Screenshots zeigen den fiktiven Verein „Schützengilde Musterdorf“ mit erfundenen Demodaten. Namen, Adressen und Beträge haben keinen Bezug zu echten Personen.

---

## 1. Einführung

VEMA ist die webbasierte Vereinsverwaltung. Sie bündelt alle wichtigen Aufgaben an einem Ort:

- **Mitgliederverwaltung** mit Stammdaten, Kontakten, Vorstandsfunktionen, Ein- und Austritten sowie einer Dateiablage je Mitglied (z. B. Beitrittserklärungen)
- **Dienstplan** mit automatischer, fairer Einteilung der Helfer
- **Termine** für Sitzungen, Feste und Ausrückungen – mit Zu- und Absagen der Mitglieder und Übernahme externer Kalender
- **Mitgliedsbeiträge** inklusive Vorschreibungen und Erinnerungen per E-Mail oder Post
- **Rundschreiben** an Mitglieder, Gruppen und externe Kontakte
- **Kassabuch** mit Belegen und Jahresabschluss
- **Rechnungen** für Sponsoren, Firmenschießen und andere Leistungen
- **Mitgliederbereich**, in dem sich Mitglieder selbst anmelden, ihre Daten pflegen, ihre Dienste, Termine und freigegebenen Dokumente sehen und alles als Kalender abonnieren

VEMA läuft im Browser – am PC genauso wie am Smartphone oder Tablet. Eine Installation ist nicht nötig.

> **VEMA auf vemat.at:** Vereine, die VEMA über die Plattform **vemat.at** nutzen, buchen ein Paket. Je nach Paket sind manche Funktionen ausgeblendet (Kapitel 15). Hat Ihr Verein eine eigene VEMA-Installation, stehen alle Funktionen ohne Einschränkung zur Verfügung.

### Benutzerrollen

Welche Menüpunkte Sie sehen, hängt von Ihrer Rolle ab:

| Rolle | Darf … |
|---|---|
| **Mitarbeiter** (ohne Zusatzrolle) | Dashboard, Mitglieder (inkl. Online-Anmeldungen freigeben), Termine, Dienstplan und Kommunikation nutzen |
| **Kassier** | zusätzlich **Mitgliedsbeiträge** (auch Beitragsschreiben beim Mitglied), **Kassabuch** und **Rechnungen** |
| **Homepage** | zusätzlich **Homepage** (Beiträge, Seiten, Gestaltung) |
| **Zeugwart** | zusätzlich **Material** (Inventar, Ausgabe an Mitglieder, Prüftermine) |
| **Anwesenheit** | zusätzlich **Anwesenheit** bei Terminen erfassen und auswerten (z. B. Kapellmeister oder Schriftführer) |
| **Admin** | alles, zusätzlich **Einstellungen**, **Benutzerverwaltung** und **Aktivitätsprotokoll** |

Versucht jemand eine Seite ohne Berechtigung aufzurufen, erscheint die Meldung „Diese Seite ist nur für Kassier und Administratoren zugänglich“ bzw. „… nur für Administratoren zugänglich“.

---

## 2. Anmelden und Passwort

### 2.1 Anmeldung für Vereinsfunktionäre

Rufen Sie die VEMA-Adresse Ihres Vereins im Browser auf. Es erscheint die Anmeldeseite.

![Anmeldeseite für Funktionäre](bilder/01-login.png)

1. **Benutzername oder E-Mail-Adresse** eingeben. Teilen sich mehrere Zugänge dieselbe E-Mail-Adresse, wird der Zugang angemeldet, zu dem das Passwort passt.
2. **Passwort** eingeben.
3. Auf Wunsch **Auf diesem Gerät angemeldet bleiben** ankreuzen.
4. Auf **Anmelden** klicken.

**Angemeldet bleiben:** Mit dem Häkchen bleiben Sie auf diesem Gerät angemeldet, bis Sie sich abmelden oder VEMA 30 Tage lang nicht nutzen – auch in der App am Home-Bildschirm. Ohne Häkchen endet die Anmeldung nach zwei Stunden ohne Nutzung. Verwenden Sie es nur auf eigenen Geräten mit Bildschirmsperre. **Abmelden** gilt nur für das Gerät, auf dem Sie gerade arbeiten. Handy verloren? Ändern Sie Ihr Passwort über **Passwort vergessen?**, dann müssen sich alle Geräte neu anmelden.

> **Sicherheit:** Nach 5 fehlgeschlagenen Versuchen wird die Anmeldung für diesen Benutzer für 5 Minuten gesperrt. Gesperrte Benutzer werden auch während einer laufenden Sitzung sofort abgemeldet.

Mitglieder, die keinen Funktionärszugang haben, gelangen über **Zum Mitglieder-Login** in den Mitgliederbereich (siehe Kapitel 13).

**Vereine auf vemat.at:** Jeder Verein hat eine eigene Adresse, z. B. `musikverein-musterdorf.vemat.at`. Wer die Adresse nicht mehr weiß, öffnet **app.vemat.at**, gibt unter **Zu deinem Verein** die Adresse (oder nur den ersten Teil, z. B. „musikverein-musterdorf“) ein und klickt **Zur Anmeldung**. Ist auch das vergessen, schickt **Adresse vergessen?** die Links aller Vereine an die hinterlegte Kontakt-E-Mail-Adresse. Der Benutzername des Admins, der den Verein registriert hat, ist seine **E-Mail-Adresse**.

### 2.2 Passwort vergessen

![Passwort vergessen](bilder/02-passwort-vergessen.png)

1. Auf der Anmeldeseite **Passwort vergessen?** anklicken.
2. Die hinterlegte **E-Mail-Adresse** eingeben und **Link anfordern** klicken.
3. Sie erhalten eine E-Mail mit einem Link. Dieser ist **60 Minuten** gültig.
4. Über den Link ein neues Passwort (mindestens 8 Zeichen) zweimal eingeben und **Passwort speichern**.

Aus Datenschutzgründen zeigt VEMA nie an, ob eine E-Mail-Adresse bekannt ist – die Bestätigungsmeldung erscheint immer.

### 2.3 Erstzugang

Neue Funktionäre werden vom Admin eingeladen (Kapitel 12.3). Sie erhalten eine **Willkommens-E-Mail** mit ihrem Benutzernamen, einem Link zum Festlegen des ersten Passworts (60 Minuten gültig) und einem Link zur Anmeldeseite. Ist der Link abgelaufen, hilft „Passwort vergessen?“ oder der Admin schickt mit **Link erneut senden** einen neuen.

### 2.4 Abmelden

Links unten in der Seitenleiste auf **Abmelden** klicken. An gemeinsam genutzten Computern sollten Sie sich immer abmelden.

### 2.5 Zwei-Faktor-Anmeldung

Jeder Verein entscheidet selbst, ob seine Funktionäre sich zusätzlich zum Passwort mit einem Code bestätigen müssen. Ein Admin schaltet das in der **Benutzerverwaltung** ein (Kapitel 12.3) – dann gilt es für alle Funktionäre. Der Mitgliederbereich ist davon nicht betroffen.

**Einrichten:** Wer die Zwei-Faktor-Anmeldung noch nicht eingerichtet hat, landet nach der nächsten Anmeldung auf der Seite **Zwei-Faktor-Anmeldung** und wählt eine Methode:

- **Authenticator-App** (empfohlen): QR-Code mit einer App wie Google Authenticator oder Microsoft Authenticator scannen (oder den Schlüssel abtippen) und den angezeigten sechsstelligen Code eingeben.
- **Code per E-Mail**: VEMA schickt einen Code an die Login-E-Mail, den Sie zur Bestätigung eingeben.

Danach zeigt VEMA einmalig acht **Wiederherstellungscodes**. Bewahren Sie diese sicher auf – damit melden Sie sich an, wenn Handy oder Postfach nicht greifbar sind. Jeder Code gilt nur einmal.

**Anmelden:** Nach Benutzername und Passwort fragt VEMA den Code aus der App bzw. aus der E-Mail ab (E-Mail-Codes gelten 10 Minuten, **Neuen Code senden** schickt einen neuen). Mit **Diesem Gerät 30 Tage vertrauen** entfällt die Abfrage auf diesem Gerät für 30 Tage. Nach fünf falschen Codes beginnt die Anmeldung von vorne.

Über **Zwei-Faktor-Anmeldung** in der Seitenleiste wechseln Sie später die Methode oder erzeugen neue Wiederherstellungscodes. Geht alles verloren, setzt ein Admin die Zwei-Faktor-Anmeldung in der Benutzerverwaltung zurück; bei der nächsten Anmeldung richten Sie sie neu ein.

---

## 3. Die Oberfläche im Überblick

![Aufbau der Oberfläche](bilder/04-dashboard.png)

- **Seitenleiste links:** Hauptmenü mit Dashboard, Mitglieder, Termine, Dienstplan, Mitgliedsbeiträge, Kassabuch, Rechnungen und der aufklappbaren Gruppe **Kommunikation** (Rundschreiben, Empfängergruppen, Fähigkeiten, Externe Kontakte, Templates). Der Punkt „Berichte“ ist ein Platzhalter für eine künftige Funktion.
- **Unten in der Seitenleiste:** Ihr Name und Benutzername, **📖 Anleitung** (dieses Handbuch), **Einstellungen** (nur Admin), ggf. **Testmodus starten** und **Abmelden**.
- **Kopfzeile:** Name der aktuellen Seite und das heutige Datum.
- **Meldungen:** Nach dem Speichern erscheinen grüne (Erfolg), gelbe (Warnung) oder rote (Fehler) Hinweise.
- **„Bitte warten …“:** Während VEMA Daten verarbeitet, wird kurz ein Ladehinweis eingeblendet.

> **Vereine auf vemat.at:** Menüpunkte für Funktionen, die nicht im gebuchten Paket enthalten sind, werden ausgeblendet. Während der Testphase sehen Admins oben auf jeder Seite einen Hinweis „Testphase mit allen Funktionen: noch … Tage“ (Kapitel 15.3).

### Am Smartphone

Auf kleinen Bildschirmen ist die Seitenleiste eingeklappt. Tippen Sie auf **☰** links oben, um das Menü zu öffnen. Tabellen werden am Handy als übersichtliche Karten dargestellt.

![Dashboard am Smartphone](bilder/37-mobil-dashboard.png)

### Diese Anleitung

Über **📖 Anleitung** unten in der Seitenleiste öffnen Sie dieses Handbuch jederzeit in einem neuen Tab.

- **Inhaltsverzeichnis** links: Ein Klick springt zum Kapitel, das aktuell gelesene Kapitel ist hervorgehoben. Am Smartphone wählen Sie das Kapitel aus einer Liste.
- **Suche** oben rechts: Zeigt nur die Abschnitte, die den Suchbegriff enthalten, und markiert die Fundstellen gelb.
- **Abbildungen** lassen sich per Klick vergrößern; ein weiterer Klick oder die Taste Esc schließt die Ansicht.

---

## 4. Dashboard

Das Dashboard ist die Startseite nach dem Anmelden und zeigt den aktuellen Vereinsstatus auf einen Blick (siehe Abbildung in Kapitel 3). Es besteht aus **Modulen**, die jeder Benutzer für sich ein- und ausblenden und anordnen kann.

### 4.1 Module

| Modul | Inhalt | Sichtbar für |
|---|---|---|
| **Mitglieder** | aktive Mitglieder sowie Eintritte und Austritte im laufenden Jahr | alle |
| **Nächste Termine** | die nächsten fünf Vereinstermine | alle (Paket mit Terminen) |
| **Nächste Dienste** | die nächsten Dienste mit Besetzung, z. B. „1/2 besetzt“ – unterbesetzte Dienste sind gelb markiert | alle (Paket mit Dienstplan) |
| **Geburtstage** | Geburtstage der nächsten 30 Tage, runde und halbrunde hervorgehoben | alle |
| **Mitgliedsbeiträge** | Stand des aktuellsten Beitragsjahres: *Offen*, *Bezahlt*, *Befreit*, *Erinnerung fällig*, *Bereits erinnert*, offener und bezahlter Betrag. Jede Kachel öffnet die Beitragsliste mit passendem Filter; darunter Links zu fälligen Erinnerungen und zu offenen Beiträgen ohne E-Mail-Adresse (Postversand) | alle |
| **Mitgliederentwicklung** | Balkendiagramm des Mitgliederstands zum Jahresende (laufendes Jahr: Stand heute), darunter je Jahr Eintritte (+) und Austritte (−). Oben rechts umschaltbar auf 5, 10 oder 20 Jahre | alle |
| **Kassastand** | Kassastand, Einnahmen und Ausgaben des laufenden Vereinsjahres | Admin, Kassier |
| **Offene Rechnungen** | Anzahl und Summe versendeter, unbezahlter Rechnungen, davon überfällig | Admin, Kassier (Paket mit Rechnungen) |
| **Letzte Aktivitäten** | die letzten Einträge im Aktivitätsprotokoll | Admin (Paket mit Aktivitätsprotokoll) |
| **Homepage-Beiträge** | Entwürfe und zuletzt veröffentlichte Beiträge | Admin, Homepage-Rolle (Paket mit Homepage) |

Module zu Bereichen, die Sie nicht öffnen dürfen, erscheinen nie – auch nicht, wenn sie im Vereinsstandard stehen.

> Der Mitgliederstand wird aus den Ein- und Austritten der Mitglieder berechnet (Kapitel 5.4). Er stimmt deshalb nur so weit, wie Eintritts- und Austrittsdaten gepflegt sind.

**Hinweise für Administratoren:** Funktioniert etwas nicht, das Sie selbst beheben können, steht oben am Dashboard ein gelber Hinweis mit Link zur passenden Einstellung, z. B. wenn die Empfängergruppe der Geburtstagsliste leer ist oder Ihr Mailserver die Zugangsdaten ablehnt. Er verschwindet, sobald es wieder funktioniert.

### 4.2 Dashboard anpassen

1. Oben rechts auf **Dashboard anpassen** klicken.
2. Module am Griff **⠿** neben dem Titel an die gewünschte Stelle ziehen.
3. Mit **Ausblenden** ein Modul entfernen; unter **Weitere Module** fügt **Hinzufügen** es wieder hinzu (am Ende).
4. **Fertig** klicken.

Jede Änderung wird sofort gespeichert und gilt nur für Sie. **Auf Standard zurücksetzen** verwirft Ihre Anordnung.

**Vereinsstandard (nur Admins):** **Als Vereinsstandard speichern** übernimmt die eigene Anordnung als Standard für alle Benutzer, die ihr Dashboard noch nicht angepasst haben (oder es zurücksetzen). Diese Änderung steht im Aktivitätsprotokoll.

---

## 5. Mitglieder

### 5.1 Mitgliederliste

Menü **Mitglieder** öffnet die Liste aller Mitglieder.

![Mitgliederliste](bilder/05-mitglieder-liste.png)

- **Suchfeld:** nach Vor- oder Nachname suchen – die Liste filtert beim Tippen.
- **Auswahlfeld rechts:** *Aktive Mitglieder* (Standard), *Inaktive Mitglieder* oder *Alle Mitglieder*.
- **Öffnen →** zeigt die Detailseite eines Mitglieds.
- **PDF Mitgliederliste** erstellt eine druckbare Übersicht.
- **Geburtstagsliste** öffnet die Geburtstagsübersicht (Kapitel 5.7).
- **Excel** lädt die aktuell gefilterte Liste mit allen Angaben herunter – auch Ehrungen, Vorstandsfunktionen und eigene Mitgliederfelder.
- **Spalten anpassen** blendet Spalten ein oder aus (z. B. Ort, E-Mail, Ehrungen, eigene Felder) und ändert mit ↑/↓ ihre Reihenfolge. Die Auswahl gilt nur für Sie; Admins können sie mit **Als Vereinsstandard speichern** für alle übernehmen, die keine eigene Auswahl haben. **Zurücksetzen** kehrt zum Vereinsstandard zurück.
- **Filter:** Neben dem Status lässt sich die Liste nach einer **Ehrung** oder nach einem **eigenen Mitgliederfeld** filtern (z. B. Register = Trompete).
- **+ Mitglied hinzufügen** legt ein neues Mitglied an.

### 5.2 Neues Mitglied anlegen

![Mitglied hinzufügen](bilder/07-mitglied-anlegen.png)

Das Formular ist in Abschnitte gegliedert:

| Abschnitt | Felder |
|---|---|
| **Stammdaten** | Anrede (Herr/Frau), Vorname, Nachname, Geburtsdatum, Eintrittsdatum |
| **Adresse** | Straße, PLZ, Ort und Land – mit **Adresssuche**: Straße und Hausnummer eintippen, Adresse anklicken, fertig |
| **Vereinsdaten** | Wettkampfmitglied, Unterstützendes Mitglied |
| **Fähigkeiten** | z. B. Standaufsicht, Erste Hilfe – wichtig für den Dienstplan |
| **E-Mail-Adressen** | beliebig viele über **+ E-Mail** |
| **Telefonnummern** | beliebig viele über **+ Telefonnummer**, mit Kategorie (Privat, Geschäftlich, Mutter, Vater, Oma, Opa, Sonstige) |

Pflichtfelder sind **Anrede, Vorname und Nachname**. Die **Adresse ist freiwillig** – Mitglieder ohne Adresse können ganz normal angelegt werden und erhalten Vorschreibungen und Erinnerungen trotzdem.

**Ort und Land:** Für Österreich und Deutschland kennt VEMA alle Postleitzahlen. Gehört eine Postleitzahl zu mehreren Orten (in Deutschland häufig), klicken Sie den richtigen an. Den Ort können Sie jederzeit selbst eintippen; einen selbst eingetippten Ort überschreibt VEMA nicht. Bei Adressen in Deutschland wählen Sie zuerst das **Land**, dann ist die Postleitzahl fünfstellig. Mit **Anderes Land …** tragen Sie jedes weitere Land selbst ein. Bei Adressen außerhalb Österreichs steht das Land auch auf Briefen.

**Adresssuche:** Tippen Sie bei österreichischen Adressen Straße und Hausnummer ein, z. B. „Dorfstraße 12“. VEMA zeigt passende Adressen, jene in der Nähe Ihres Vereins zuerst. Ein Klick füllt Straße, Postleitzahl und Ort aus. Gibt es die Straße in vielen Orten, schreiben Sie den Ort oder die Postleitzahl dazu, z. B. „Dorfstraße 12, Wörgl“. Kennt VEMA eine Adresse nicht (z. B. einen Neubau), tragen Sie sie einfach selbst ein. Für Adressen im Ausland gibt es keine Adresssuche.

> Quellen des Postleitzahlen-Verzeichnisses: Österreich: RTR-GmbH – data.rtr.at. Deutschland: [GeoNames](https://www.geonames.org), Lizenz [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/), Stadtteile zusammengefasst. Adresssuche: © Österreichisches Adressregister, Stichtagsdaten vom 01.10.2026, Lizenz [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Die Verzeichnisse sind in VEMA enthalten, es werden keine Adressen an andere Dienste gesendet.

Mit **Mitglied anlegen** speichern.

**Willkommens-E-Mail:** Hat das neue Mitglied eine E-Mail-Adresse, ist unter den E-Mail-Adressen das Häkchen **Willkommens-E-Mail senden** gesetzt. Das Mitglied erhält dann eine Begrüßung mit Link zum Mitgliederbereich und – falls in den Einstellungen hinterlegt – einem Button zur WhatsApp-Community des Vereins (Kapitel 12.1). Beim Nacherfassen langjähriger Mitglieder das Häkchen einfach entfernen. Den Text passen Sie unter **Kommunikation → Templates** an (Vorlage „Willkommen – neues Mitglied“).

> **Wichtig:** Die **Anrede** kann nur beim Anlegen festgelegt werden – beim späteren Bearbeiten ist sie nicht mehr änderbar.

> **Tipp – Doppelte Mitglieder vermeiden:** Sobald Sie Vor- und Nachname eingeben, prüft VEMA, ob es bereits ein **ausgetretenes** Mitglied mit gleichem Namen gibt. In diesem Fall erscheint ein Hinweis mit Link zum bestehenden Mitglied. Erfassen Sie dort besser einen **Wiedereintritt**, damit die Vereinsgeschichte erhalten bleibt.

> **Vereine auf vemat.at:** Ist die Mitgliederzahl des Pakets erreicht, erscheint „Euer Paket … umfasst bis zu … aktive Mitglieder“ und es können keine weiteren aktiven Mitglieder angelegt werden (auch kein Wiedereintritt). Der Abschnitt **Fähigkeiten** erscheint nur in Paketen mit Dienstplan.

**Was beim Speichern automatisch passiert:**

- Die erste Mitgliedschaftsperiode beginnt mit dem Eintrittsdatum.
- Für alle offenen Beitragsjahre ab dem Eintrittsjahr wird ein offener Beitrag angelegt.

### 5.3 Mitglied ansehen

Die Detailseite zeigt alle Informationen zu einem Mitglied.

**Profilbild:** Links neben dem Namen steht das Profilbild – oder, solange keines hinterlegt ist, die Initialen. Ein Klick auf das Bild (kleines Kamera-Symbol) öffnet die Dateiauswahl (JPG, PNG oder WEBP). Danach legen Sie den Ausschnitt selbst fest: Bild verschieben, mit Mausrad, zwei Fingern oder **+ / −** zoomen, mit **↻** drehen, dann **Übernehmen**. VEMA speichert das Bild quadratisch in 400 × 400 Pixel; Ortsangaben und andere Metadaten aus Handyfotos werden dabei entfernt. **Entfernen** unter dem Bild löscht es wieder. Das Profilbild erscheint auch unten in der Seitenleiste, wenn Ihr Benutzerzugang mit einem Mitglied verknüpft ist.

![Detailseite eines Mitglieds](bilder/06-mitglied-detail.png)

- **Stammdaten, Adresse, Kontakt** – E-Mail und Telefon sind direkt anklickbar.
- **Vereinszugehörigkeit** – alle Mitgliedschaftsperioden (z. B. „01.04.2010 – laufend“).
- **Vorstandsfunktionen** – aktuelle Funktionen mit Beginn, darunter **Frühere Funktionen** mit Zeitraum (siehe 5.5).
- **Dienste** – eingeteilte Dienste mit Kennzeichnung *Bevorstehend* / *Vergangen*.
- **Beitragsvorschreibungen** – alle versendeten Vorschreibungen und Erinnerungen mit Datum, Versandart und **PDF öffnen**.
- **Dateien** – Dokumente des Mitglieds sowie alle Beitragsschreiben und Rundschreiben wie in einem Dateiexplorer (siehe 5.8).
- **Rundschreiben** – was das Mitglied erhalten hat; **E-Mail anzeigen** zeigt die versendete Nachricht.

Oben rechts: **Zurück**, **Austritt erfassen** (bzw. **Wiedereintritt erfassen** bei inaktiven Mitgliedern), **Willkommens-E-Mail senden** (bei aktiven Mitgliedern mit E-Mail-Adresse – z. B. wenn die erste E-Mail nicht angekommen ist), **Als Mitglied anmelden** und **Bearbeiten**.

**Als Mitglied anmelden** (nur Admins, bei aktiven Mitgliedern mit E-Mail-Adresse und gebuchtem Mitgliederbereich) öffnet den Mitgliederbereich so, wie ihn das Mitglied sieht – praktisch für Rückfragen am Telefon oder um zu prüfen, was ein Mitglied an Diensten, Beiträgen und Dokumenten sieht. Ein gelber Balken zeigt, dass Sie in der Mitgliederansicht sind; Änderungen (z. B. am Profil) werden für das Mitglied gespeichert. **Zurück zur Verwaltung** beendet die Ansicht und führt zurück zur Mitgliederseite, Ihre eigene Anmeldung bleibt bestehen. Jeder Aufruf wird im Protokoll festgehalten.

### 5.4 Austritt und Wiedereintritt

![Austritt erfassen](bilder/08-austritt-erfassen.png)

**Austritt:** Auf **Austritt erfassen** klicken, das **Austrittsdatum** wählen, optional einen **Vermerk** (z. B. „Austritt auf eigenen Wunsch“) eintragen und **Austritt speichern**. Das Mitglied wird inaktiv, bleibt aber mit seiner gesamten Geschichte erhalten.

**Wiedereintritt:** Bei einem inaktiven Mitglied auf **Wiedereintritt erfassen** klicken, Datum und optional Vermerk eintragen und speichern. Es beginnt eine neue Mitgliedschaftsperiode; fehlende Beiträge offener Beitragsjahre werden automatisch angelegt.

> Das Austrittsdatum darf nicht vor dem Eintritt liegen, das Wiedereintrittsdatum nicht vor dem letzten Austritt.

### 5.5 Vorstandsfunktionen

![Funktion hinzufügen](bilder/09-funktion-hinzufuegen.png)

1. Auf der Detailseite im Kasten **Vorstandsfunktionen** auf **+ Funktion hinzufügen** klicken.
2. **Funktion** (z. B. Kassier) und **Beginn** wählen.
3. **Zuweisen** klicken.

Zum Beenden einer Funktion auf **Beenden** klicken, das Enddatum eintragen und **Bestätigen**. Die Funktion verschwindet nicht, sondern steht danach unter **Frühere Funktionen** mit Beginn und Ende – so bleibt nachvollziehbar, wer wann welche Funktion innehatte (z. B. für Ehrungen). Hat jemand mehrere Funktionen gleichzeitig, werden sie auf der Vereinshomepage in einer Zeile zusammengefasst (Kapitel 16).

> **Automatik Rats-Funktion:** Wer Schriftführer oder Kassier (inkl. Stellvertreter) wird, erhält zusätzlich automatisch die Rats-Funktion des Vereins (z. B. **Ausschussmitglied** oder **Schützenrat**) mit demselben Beginn – außer er hat bereits eine Spitzenfunktion (z. B. Obmann, Oberschützenmeister). Die Rats-Funktion ist danach ein eigener Eintrag und endet nicht automatisch mit der auslösenden Funktion.

Welche Funktionen es gibt, wie sie heißen und welche davon die Automatik auslösen, legt der Admin unter **Einstellungen → Vorstandsfunktionen** fest (Kapitel 12.6).

**Ehrungen:** Im Abschnitt **Ehrungen** auf der Mitgliederseite trägt **+ Ehrung hinzufügen** eine Ehrung mit Datum und Notiz ein. Die Bezeichnung tippen Sie einfach ein; einmal verwendete Ehrungen werden bei allen Mitgliedern als Vorschlag angeboten. **Bearbeiten** und **Entfernen** ändern einen Eintrag; jede Änderung steht im Aktivitätsprotokoll.

### 5.6 Mitglied bearbeiten

Über **Bearbeiten** öffnet sich dasselbe Formular wie beim Anlegen (ohne Anrede). Entfernte E-Mail-Adressen oder Telefonnummern werden beim **Speichern** gelöscht.

Hat der Verein eigene Mitgliederfelder angelegt (Kapitel 12.7), stehen sie im Abschnitt **Weitere Angaben**. Jede Änderung eines Felds erscheint im Aktivitätsprotokoll mit altem und neuem Wert.

### 5.7 Geburtstage

![Geburtstagsliste](bilder/10-geburtstage.png)

Über **Geburtstagsliste** sehen Sie alle Geburtstage aktiver Mitglieder im gewählten **Monat** mit dem Alter, das erreicht wird. Runde Geburtstage sind mit **🎉 rund**, halbrunde (25, 35, 45 …) mit **halbrund** markiert. **PDF drucken** erzeugt eine Liste zum Ausdrucken.

> Der Vorstand erhält runde und halbrunde Geburtstage zusätzlich automatisch per E-Mail (Kapitel 14). Welche Empfängergruppe diese E-Mails bekommt, stellt der Admin unter **Einstellungen → Briefpapier & E-Mail** ein (Standard: „Vorstand“). Die Empfänger stehen dabei im **BCC** – sie sehen die Adressen der anderen nicht.

### 5.8 Dateien zum Mitglied

*[Abbildung folgt: Dateien auf der Mitgliedsseite]*

Auf der Mitgliedsseite bündelt der Kasten **Dateien** alles, was zu einem Mitglied an Unterlagen gehört – wie in einem Dateiexplorer. Links stehen die Ordner, jeweils mit der Anzahl der enthaltenen Dateien; am Smartphone stehen sie als Leiste über der Liste:

| Ordner | Inhalt |
|---|---|
| **Alle** | alle Dateien der folgenden Ordner, neueste zuerst – diese Ansicht ist beim Öffnen gewählt; ein Etikett zeigt, aus welchem Ordner eine Datei stammt |
| **Dokumente** | selbst hochgeladene Unterlagen, z. B. Beitrittserklärung, Austrittserklärung, Vereinbarungen, Einverständnis- oder Datenschutzerklärungen |
| **Beitragsvorschreibungen** | alle versendeten Vorschreibungen und Erinnerungen (z. B. „Beitragsvorschreibung 2026“, „2. Erinnerung 2026“) mit Versandart |
| **Rundschreiben** | alle erhaltenen Rundschreiben als PDF sowie deren Anhänge als eigene Dateien |

Beitragsschreiben und Rundschreiben erscheinen hier automatisch, sobald sie versendet wurden – sie müssen nicht hochgeladen werden. Die bisherigen Abschnitte **Beitragsvorschreibungen** und **Rundschreiben** weiter unten auf der Mitgliedsseite bleiben unverändert.

#### Ansicht, Suche und Vorschau

- Oben rechts wechseln Sie zwischen **Liste** (mit Datum, Kategorie, Größe und Notiz) und **Kacheln** (Bilder als Vorschaubild).
- Das **Suchfeld** durchsucht den geöffneten Ordner nach Name, Kategorie und Notiz – im Ordner **Alle** also sämtliche Dateien.
- Ein Klick auf eine Datei öffnet die **Vorschau**: PDFs und Bilder werden direkt auf der Seite angezeigt, mit **Herunterladen** und **In neuem Tab**. Word-, Excel- und HEIC-Dateien (iPhone-Fotos) lassen sich nicht in der Vorschau anzeigen, sondern nur herunterladen.
- Beim Herunterladen trägt die Datei ihren Namen aus VEMA (samt ursprünglicher Endung, z. B. „.pdf“).

#### Dokumente hochladen

1. In der Ansicht **Alle** oder im Ordner **Dokumente** die Dateien in das gestrichelte Feld ziehen – oder auf **auswählen** klicken. Mehrere Dateien auf einmal sind möglich, ebenso mehrere Auswahlen nacheinander (z. B. am Smartphone Foto für Foto).
   - Erlaubt sind **PDF**, Bilder (**JPG, PNG, WEBP, HEIC**), **Word** (DOC, DOCX, ODT), **Excel** (XLS, XLSX, ODS) und **Text** (TXT), jeweils höchstens **10 MB**. Andere Dateien werden mit einem Hinweis abgelehnt.
2. Die gewählten Dateien erscheinen in einer Liste. Mit **Entfernen** nehmen Sie eine versehentlich gewählte Datei wieder heraus – gespeichert ist noch nichts.
3. Optional eine **Kategorie** eintragen, z. B. „Beitrittserklärung“. Die Kategorie ist frei wählbar; bereits verwendete Kategorien werden beim Tippen vorgeschlagen, damit die Schreibweise einheitlich bleibt.
4. Optional eine **Notiz** eintragen, z. B. „Original im Vereinsordner“.
5. Bei Bedarf **Im Mitgliederbereich für das Mitglied sichtbar** anhaken (Standard: aus).
6. Auf **Datei speichern** bzw. **… Dateien speichern** klicken.

Kategorie, Notiz und Freigabe gelten für alle Dateien dieses Speichervorgangs. Sollen Dateien unterschiedliche Kategorien bekommen, laden Sie sie einzeln hoch oder ändern Sie die Angaben anschließend über **Bearbeiten**. Hochgeladene Dokumente landen immer im Ordner **Dokumente** und stehen in **Alle** ganz oben.

#### Dokumente bearbeiten, freigeben und löschen

- **Bearbeiten** öffnet ein Fenster, in dem Sie **Name**, **Kategorie**, **Notiz** und die Freigabe **Im Mitgliederbereich für das Mitglied sichtbar** ändern. Mit **Speichern** übernehmen.
- Freigegebene Dokumente sind in der Liste mit **im Mitgliederbereich** bzw. in der Kachelansicht mit **● sichtbar** markiert.
- **Löschen** (in der Liste oder im Bearbeiten-Fenster) entfernt das Dokument nach einer Rückfrage **endgültig** – auch für das Mitglied.
- Beitragsschreiben und Rundschreiben lassen sich hier nicht bearbeiten oder löschen; sie gehören zum jeweiligen Versand.

Hochladen, Ändern und Löschen werden im **Aktivitätsprotokoll** festgehalten (Bereich „Mitglieder“), bei Änderungen mit vorher → nachher.

> **Datenschutz:** Dokumente sehen alle Funktionäre mit Zugang zu den Mitgliedern. Das Mitglied selbst sieht nur Dokumente, die ausdrücklich für den Mitgliederbereich freigegeben sind (Kapitel 13.8). Die Dateien liegen geschützt in VEMA und sind nur nach Anmeldung abrufbar – Links funktionieren für Außenstehende nicht.

> **Testmodus:** Im Testmodus hochgeladene oder gelöschte Dateien betreffen nur die Testdaten, nicht die echten Unterlagen.

### 5.9 Material

Unter **Material** verwalten Admins und Zeugwarte das Inventar des Vereins – etwa Trachten, Instrumente, Waffen, Schlüssel oder Zelte. Auf vemat.at ist die Materialverwaltung ab Paket „Verein“ enthalten.

**Material erfassen:** **+ Material** öffnet das Formular mit Bezeichnung, Kategorie, Inventarnummer, Barcode / NFC, Lagerort, Zustand, Anschaffung (Datum und Preis), Notiz und Foto. Kategorie und Lagerort tippen Sie einfach ein; bereits verwendete Einträge werden vorgeschlagen. Die Inventarnummer muss eindeutig sein.

**Liste:** Suche nach Bezeichnung, Nummer, Lagerort oder Mitglied sowie Filter nach Kategorie, Zustand und Status (*verfügbar*, *ausgegeben*, *Prüfung fällig*, *Rückgabe überfällig*). Ausgeschiedenes Material ist ausgeblendet, bis Sie beim Zustand „Ausgeschieden“ wählen. **Excel** lädt die gefilterte Liste herunter.

**Ausgabe an Mitglieder:** Auf der Seite eines Materialstücks **+ An Mitglied ausgeben** klicken, Mitglied suchen, Ausgabedatum und optional „Rückgabe bis“ eintragen. Mit **Rückgabe erfassen** wird es zurückgenommen; dabei kann der Zustand angepasst werden. Ein Stück kann nur an ein Mitglied ausgegeben sein. Frühere Ausgaben bleiben als Verlauf sichtbar.

**Mehrfachausgabe:** Für Material, das mehrere Mitglieder gleichzeitig haben (z. B. Vereins-T-Shirts, Notenmappen), beim Bearbeiten **Mehrfachausgabe erlauben** anhaken. Dann lässt es sich an beliebig viele Mitglieder ausgeben – an jedes Mitglied aber nur einmal gleichzeitig, auch per Schnellausgabe. Auf der Materialseite stehen alle Mitglieder, die es gerade haben; die **Rückgabe** wird je Mitglied erfasst. In der Liste zeigt die Spalte, an wie viele Mitglieder es ausgegeben ist. Ausschalten lässt sich die Mehrfachausgabe erst, wenn höchstens eine Ausgabe offen ist.

Auch auf der **Mitgliederseite** gibt es für Admins und Zeugwarte den Abschnitt **Material**: Dort sehen Sie alles, was das Mitglied hat oder hatte, können mit **+ Material ausgeben** ein verfügbares Stück ausgeben und mit **Zurücknehmen** die Rückgabe mit heutigem Datum erfassen. Hat ein ausgetretenes Mitglied noch Material, weist VEMA darauf hin. In der Mitgliederliste lässt sich die Spalte **Material** einblenden. Jede Ausgabe und Rückgabe steht im Aktivitätsprotokoll – auch beim Mitglied.

**Schnellausgabe per Scan:** Für viele Stücke auf einmal (z. B. Trachtenausgabe) gibt es unter **Material → Schnellausgabe** bzw. auf der Mitgliederseite unter **Schnellausgabe (Scan)** einen eigenen Ablauf:

1. Mitglied wählen und bei Bedarf „Ausgegeben am“ und „Rückgabe bis“ anpassen.
2. Material scannen – jedes erkannte Stück wird sofort an das Mitglied ausgegeben, mit kurzem Ton bzw. Vibration als Bestätigung.
   - **Am PC** mit einem USB-Barcode- oder NFC-Leser, der wie eine Tastatur arbeitet (Code + Enter). Den Code können Sie auch von Hand eintippen und mit Enter bestätigen.
   - **Am Handy** mit **Mit Kamera scannen** (Barcodes und QR-Codes, Android und iPhone). Die Kamera bleibt offen, bis Sie sie schließen. Sie funktioniert nur über eine sichere Verbindung (https).

Gefunden wird ein Stück über das Feld **Barcode / NFC** (z. B. der Hersteller-Barcode oder die Seriennummer eines NFC-Tags) oder über die **Inventarnummer**. Groß-/Kleinschreibung sowie Doppelpunkte, Bindestriche und Leerzeichen spielen keine Rolle. Den Code tragen Sie im Formular des Materials ein – am einfachsten, indem Sie ihn dort mit dem Leser oder der Kamera scannen. Ist ein Stück bereits bei diesem Mitglied, bietet VEMA **Zurücknehmen** an; ist es bei jemand anderem oder ausgeschieden, wird es nicht ausgegeben. Unbekannte Codes können mit **Material anlegen** gleich erfasst werden.

**Prüfung / Wartung:** Im Formular können Sie ein **Prüfintervall** in Monaten und die **nächste Prüfung** festlegen. **+ Prüfung erfassen** trägt Datum, Ergebnis (*In Ordnung*, *Mängel*, *Ausgeschieden*) und Notiz ein. Mit Intervall wird der nächste Termin automatisch berechnet; Sie können ihn auch von Hand setzen. „Mängel“ setzt den Zustand auf *Defekt*, „Ausgeschieden“ nimmt das Stück aus dem Bestand.

Fällige Prüfungen (ab 14 Tage vorher) und überfällige Rückgaben erscheinen in der Liste farbig, im Dashboard-Modul **Material** und in einer wöchentlichen Erinnerungs-Mail an Admins und Zeugwarte (Kapitel 14).

> **Löschen oder ausscheiden?** **Löschen** entfernt ein Stück samt Ausgabe- und Prüfverlauf. Für Material, das nicht mehr verwendet wird, setzen Sie besser den Zustand auf **Ausgeschieden** – so bleibt der Verlauf erhalten.

### 5.10 Online-Anmeldungen

Ist die Online-Anmeldung eingerichtet (Kapitel 12.8), können sich neue Mitglieder über ein Formular im Internet anmelden – statt die Beitrittserklärung auf Papier auszufüllen. Jede Anmeldung landet zuerst unter **Mitglieder → Online-Anmeldungen** und wird erst nach Ihrer Freigabe zum Mitglied. Neue Anmeldungen zeigt VEMA mit einer Zahl beim Menüpunkt **Mitglieder** und mit einem Hinweis über der Mitgliederliste an; die eingestellten Empfänger erhalten außerdem eine E-Mail.

**Anmeldung prüfen:** Ein Klick auf den Namen zeigt alle Angaben, die gewählte Mitgliedsart, die Zustimmungen und – falls verlangt – die Unterschrift. **Beitrittserklärung (PDF)** zeigt die ausgefüllte Erklärung. Gibt es bereits ein Mitglied mit gleichem Namen oder gleicher E-Mail-Adresse (auch ausgetretene), weist VEMA darauf hin. Tippfehler korrigieren Sie mit **Korrigieren**.

**Freigeben:** **Als Mitglied aufnehmen** legt das Mitglied an:
- Beitrittsdatum ist der Tag der Anmeldung.
- Adresse, E-Mail-Adresse, Telefonnummer und eigene Mitgliederfelder werden übernommen.
- Die Mitgliedsart setzt die Kennzeichnung *Ordentliches* bzw. *Unterstützendes Mitglied*.
- Die Beitrittserklärung wird als PDF unter **Dateien** beim Mitglied abgelegt (Kategorie „Beitrittserklärung“, nicht im Mitgliederbereich sichtbar).
- Auf Wunsch geht die Willkommens-E-Mail hinaus.

Fehlt die Anrede, ergänzen Sie sie vorher mit **Korrigieren**.

**Ablehnen:** Mit optionaler Begründung, auf Wunsch mit E-Mail an den Antragsteller. Die Unterschrift wird dabei gelöscht. Ein ehemaliges Mitglied, das sich erneut anmeldet, nehmen Sie besser über den **Wiedereintritt** beim bestehenden Mitglied auf (Kapitel 5.4) und lehnen die Anmeldung ab.

**Status:** *Offen* (wartet auf Freigabe), *E-Mail nicht bestätigt* (der Bestätigungslink wurde noch nicht angeklickt – solche Anmeldungen löscht VEMA nach 7 Tagen automatisch), *Freigegeben* und *Abgelehnt*. **Anmeldung löschen** entfernt eine Anmeldung endgültig.
---

## 6. Dienstplan

Mit dem Dienstplan organisieren Sie wiederkehrende Dienste wie Standaufsicht oder Ausschank. VEMA erzeugt die Termine und teilt die Helfer auf Wunsch automatisch und fair ein. Einzelne Vereinstermine wie Sitzungen oder Feste verwalten Sie dagegen unter **Termine** (Kapitel 7).

### 6.1 Überblick und Ablauf

![Dienstplan](bilder/11-dienstplan.png)

Der typische Ablauf in fünf Schritten:

1. **Dienstplan anlegen** (z. B. „Standdienst Herbst/Winter 2026“) mit Zeitraum.
2. **Dienstbezeichnungen** festlegen – welche Dienste an welchen Wochentagen mit wie vielen Helfern.
3. **Helfer verwalten** – wer bei diesem Plan mithilft und an welchen Wochentagen.
4. **Termine erzeugen** – VEMA legt alle Einzeltermine im Zeitraum an.
5. **Automatisch einteilen** – oder die Helfer manuell auswählen.

Beim Öffnen zeigt VEMA den **laufenden Dienstplan**. Läuft gerade keiner, erscheint der nächste kommende Plan, sonst der zuletzt beendete. Andere Pläne wählen Sie oben in der Auswahl.

**Statusleiste:** Oben auf der Seite zeigt VEMA diese fünf Schritte mit ihrem Stand, z. B. „3 aktiv“ bei den Helfern oder „40 von 52 vollständig · 14 Plätze offen“ bei der Einteilung. Erledigte Schritte haben einen Haken, der nächste offene Schritt ist dunkel hervorgehoben. Ein Klick auf einen Schritt bringt Sie direkt dorthin.

Darunter ist die Seite in drei Bereiche (Reiter) gegliedert:

- **Einteilung:** Termine erzeugen, automatisch einteilen, exportieren und die Einteilung monatsweise ansehen und ändern (Kapitel 6.6).
- **Helfer-Übersicht:** wer wie viele Dienste hat und wer wann abwesend ist (Kapitel 6.4).
- **Einstellungen:** Name, Zeitraum, Feiertage, PDF-Hinweis, Dienstbezeichnungen sowie Duplizieren und Löschen des Plans (Kapitel 6.2 und 6.3).

### 6.2 Dienstplan anlegen und verwalten

![Neuen Dienstplan erstellen](bilder/12-dienstplan-neu.png)

**+ Neuer Dienstplan** öffnet einen Assistenten, der Sie durch alle fünf Schritte führt:

1. **Grunddaten:** Name, Von, Bis und ob Feiertage ausgelassen werden. Unter „Dienstbezeichnungen und Helfer übernehmen von“ ist der letzte Plan vorausgewählt – so müssen Sie Dienste und Helferliste nicht neu erfassen. Termine und Einteilungen werden nie übernommen.
2. **Dienstbezeichnungen** prüfen oder anlegen.
3. **Helfer:** Anzahl der Helfer, Link zu **Helfer verwalten** und gegebenenfalls **Helfer von „…“ übernehmen**.
4. **Termine erzeugen:** VEMA zeigt vorab, wie viele Termine ungefähr entstehen.
5. **Automatisch einteilen** – oder **Lieber selbst einteilen**.

Ab Schritt 2 können Sie mit **Weiter** Schritte überspringen und den Assistenten jederzeit schließen; die Statusleiste zeigt danach, was noch fehlt.

Im Reiter **Einstellungen**:

- **Auswahlfeld „Dienstplan“** (oben auf der Seite): zwischen mehreren Plänen wechseln.
- **Speichern:** Änderungen an Name, Zeitraum, Feiertagsregel und PDF-Hinweis sichern.
- **Österreichische Feiertage auslassen:** An gesetzlichen Feiertagen (inkl. Ostermontag, Christi Himmelfahrt, Pfingstmontag, Fronleichnam) werden keine Termine erzeugt.
- **Duplizieren:** erstellt eine Kopie („… Kopie“) mit Dienstbezeichnungen und Helferliste, aber ohne Termine.
- **Löschen:** entfernt den Plan inklusive aller Termine und Einteilungen.

### 6.3 Dienstbezeichnungen

![Dienstbezeichnung bearbeiten](bilder/13-dienstbezeichnung-bearbeiten.png)

Die Dienstbezeichnungen finden Sie im Reiter **Einstellungen** (bzw. in Schritt 2 des Assistenten). Über **+ Neue Dienstbezeichnung** bzw. **Bearbeiten** legen Sie fest:

| Feld | Bedeutung |
|---|---|
| **Bezeichnung** | z. B. Standaufsicht, Ausschank |
| **Benötigte Helfer** | 1 bis 20 Personen pro Termin |
| **Beginn / Ende** | optionale Uhrzeiten (erscheinen auch im Kalender) |
| **Pflichtgruppe** | optional: mindestens *n* Helfer müssen aus einer Empfängergruppe kommen (z. B. mindestens 1 aus „Vorstand“) |
| **Pflicht-Fähigkeit** | optional: nur Helfer mit dieser Fähigkeit werden eingeteilt |
| **Wochentage** | an welchen Tagen der Dienst stattfindet |

In der Liste können Sie die Reihenfolge mit **↑ ↓** ändern, einen Dienst **Deaktivieren** (bleibt erhalten, erzeugt aber keine neuen Termine) oder **Löschen**. Löschen ist nicht möglich, wenn bereits Helfer eingeteilt sind – dann bitte deaktivieren.

### 6.4 Helfer verwalten

![Helferverwaltung](bilder/14-helferverwaltung.png)

Über **Helfer verwalten** legen Sie für **jeden Dienstplan eigens** fest, wer mithilft:

- Mit dem Knopf **Aktiv/Inaktiv** nehmen Sie ein Mitglied in die Helferliste auf (zunächst mit allen Wochentagen).
- Mit **✓ / –** bei **Mo … So** stellen Sie ein, an welchen Wochentagen jemand verfügbar ist.
- Die Spalte **Fähigkeiten** zeigt, welche Dienste die Person übernehmen darf.
- **Helfer von anderem Plan übernehmen** kopiert die Helferliste eines anderen Plans.
- Im Abschnitt **Externe Helfer** können auch Personen ohne Mitgliedschaft (aus den externen Kontakten) eingeteilt werden.

**Helfer-Übersicht:** Im gleichnamigen Reiter des Dienstplans sehen Sie für jeden Helfer, wie viele Dienste er im Zeitraum hat – davon bereits **geleistet** und **kommend**. Oben stehen der Durchschnitt sowie die geringste und höchste Zahl. Wer mindestens zwei Dienste über bzw. unter dem Durchschnitt liegt, ist mit *viele Dienste* bzw. *wenige Dienste* markiert. In der Spalte **Abwesenheiten** stehen die eingetragenen Abwesenheiten im Zeitraum.

### 6.5 Abwesenheiten

![Abwesenheiten](bilder/15-abwesenheiten.png)

Unter **Abwesenheiten** tragen Sie Urlaube oder sonstige Verhinderungen ein: **Helfer**, **Von**, **Bis** und optional eine **Notiz**, dann **Abwesenheit speichern**. Abwesende Helfer werden weder automatisch noch manuell für Termine in diesem Zeitraum vorgeschlagen.

### 6.6 Termine erzeugen und Helfer einteilen

**Termine erzeugen** legt für jeden Tag im Zeitraum und jede passende Dienstbezeichnung einen Termin an. Bereits vorhandene Termine werden aktualisiert. Termine, die nicht mehr passen, werden nur entfernt, wenn noch niemand eingeteilt ist – sonst weist VEMA darauf hin.

**Automatisch einteilen** verteilt die Helfer fair:

- Es werden nur Helfer der Helferliste berücksichtigt, die an dem Wochentag verfügbar und nicht abwesend sind.
- Pflicht-Fähigkeiten und Pflichtgruppen werden beachtet.
- Niemand wird am selben Tag für zwei Dienste eingeteilt.
- Wer bisher weniger Dienste hatte oder länger keinen Dienst hatte, kommt zuerst dran. Dienste an kurz aufeinanderfolgenden Tagen (innerhalb von 4 Tagen) werden vermieden, ebenso immer dieselben Teams.

**Einteilung während des Zeitraums anpassen:** Ist der Zeitraum bereits eingeteilt, fragt VEMA nach einem Klick auf **Automatisch einteilen**, wie vorgegangen werden soll. Das ist z. B. nötig, wenn ein Helfer mitten in der Saison ausfällt (Abwesenheit eingetragen, aus der Helferliste genommen oder Wochentage geändert) oder ein neuer Helfer dazukommt.

- **Ab Datum anpassen** (empfohlen): Sie wählen den Tag, ab dem angepasst wird (vorgeschlagen ist morgen). Alle Dienste **davor bleiben unverändert**. Ab diesem Tag
  - werden Einteilungen ersetzt, die nicht mehr gültig sind: Helfer inaktiv oder nicht mehr in der Helferliste, abwesend, an diesem Wochentag nicht verfügbar oder ohne die nötige Fähigkeit,
  - werden freie Plätze besetzt,
  - werden nur so viele Dienste verschoben, bis jeder Helfer höchstens einen Dienst mehr oder weniger hat als die anderen (gezählt über den ganzen Zeitraum). Alle übrigen Dienste bleiben, wie sie sind.

  Dienste mit einer offenen Tauschanfrage werden dabei nicht verschoben. Fällt so ein Dienst weg, weil der Helfer nicht mehr kann, wird die Anfrage als *Hinfällig* beendet. Jeder betroffene Helfer bekommt **eine E-Mail** mit seinen neuen und weggefallenen Diensten. Anschließend zeigt VEMA die Liste aller Änderungen an.
- **Komplett neu einteilen:** **Ersetzt alle bestehenden Einteilungen** im gewählten Zeitraum, auch bereits vergangene Dienste. Dabei werden keine E-Mails verschickt.

Wenn Sie nur einzelne Termine ändern möchten, tun Sie das manuell.

**Einteilung ansehen:** Der Reiter **Einteilung** zeigt immer einen Monat; mit **← →** blättern Sie. Mit **Liste | Kalender** wechseln Sie die Ansicht:

- **Liste:** Termine nach Kalenderwochen, mit den eingeteilten Helfern. Freie Plätze sind rot als *offen* markiert.
- **Kalender:** ein Monatskalender mit den Diensten und Namen je Tag. Ein roter Punkt zeigt offene Plätze.

Über die Filter zeigen Sie nur eine **Dienstbezeichnung**, nur die Dienste eines **Helfers** oder **nur offene Plätze** an.

**Manuell einteilen:** In der Liste klicken Sie beim Termin auf **Bearbeiten**, im Kalender auf den Tag. Dann wählen Sie bei **Helfer 1, Helfer 2 …** eine Person aus. Es werden nur passende und verfügbare Helfer angeboten.

![Dienstplan am Smartphone](bilder/38-mobil-dienstplan.png)

### 6.7 Export

Über **Export** im Reiter **Einteilung** erhalten Sie den Dienstplan als **Excel** oder **PDF** zum Aushängen oder Weitergeben – immer für den ganzen Zeitraum des Plans. Mit den Filtern **Wochentag** und **Dienstbezeichnung** lässt sich der Export einschränken – z. B. nur alle Freitage oder nur den Ausschank.

### 6.8 Diensttausch

Mitglieder können ihre Dienste im Mitgliederbereich selbst tauschen oder an andere Helfer desselben Dienstplans abgeben (siehe 13.5). Unter **Dienstplan → Diensttausch** sehen Sie alle Anfragen mit ihrem Status.

**Einstellungen** (nur Administratoren):

- **Diensttausch im Mitgliederbereich erlauben** – schaltet die Funktion für den Verein ein oder aus.
- **Tausch muss vom Verein freigegeben werden** – ist der Haken gesetzt, wird ein angenommener Tausch erst nach Ihrer Freigabe in den Dienstplan übernommen. Ohne Haken gilt er sofort.
- **Frist (Stunden vor Dienstbeginn)** – bis wann vor dem Dienst noch getauscht werden darf. *0* bedeutet bis zum Dienstbeginn; offene Anfragen verfallen danach automatisch.
- **Benachrichtigung an** – diese Adressen erhalten eine E-Mail bei jedem Tausch bzw. wenn eine Freigabe nötig ist. Leer = alle Administratoren.

**Freigeben:** Wartende Tausche stehen oben unter **Wartet auf Freigabe**. Hinweise (z. B. Abwesenheit oder ein weiterer Dienst am selben Tag) werden gelb angezeigt. **Freigeben** übernimmt den Tausch in den Dienstplan, **Ablehnen** lässt alles unverändert. Beide Mitglieder werden per E-Mail informiert.

Ändern Sie eine Einteilung, für die noch eine Anfrage offen ist, wird diese Anfrage hinfällig.

---

## 7. Termine

Unter **Termine** planen Sie einzelne Vereinstermine wie Sitzungen, die Jahreshauptversammlung, Feste oder Ausrückungen. Mitglieder sehen die Termine im Mitgliederbereich, können zu- oder absagen und haben sie automatisch in ihrem Kalender-Abo. Zusätzlich lassen sich **externe Kalender** (z. B. vom Verband oder der Gemeinde) einbinden, deren Termine VEMA selbstständig übernimmt.

![Termine mit aufgeklappten Rückmeldungen](bilder/45-termine.png)

### 7.1 Termin anlegen

Links auf der Seite steht das Formular **Neuer Termin**:

| Feld | Bedeutung |
|---|---|
| **Titel** | z. B. „Jahreshauptversammlung“ (Pflichtfeld) |
| **Ganztägig** | Häkchen für Termine ohne Uhrzeit, z. B. ein Fest über zwei Tage – die Uhrzeitfelder verschwinden dann |
| **Datum** / **Beginn** | Tag und Uhrzeit des Beginns (Pflichtfelder; Beginn entfällt bei ganztägigen Terminen) |
| **Enddatum** / **Ende** | optional – für mehrtägige Termine bzw. die Uhrzeit des Endes |
| **Ort** | z. B. „Gasthof Post“ |
| **Beschreibung** | weitere Informationen für die Mitglieder |
| **Mitglieder können im Mitgliederportal zu- oder absagen** | standardmäßig an; abschalten für reine Informationstermine |
| **Auf der Homepage zeigen (öffentlich)** | Termin erscheint auf der Vereinshomepage unter „Termine“ (Kapitel 16). Gilt nicht, solange der Termin nur für ausgewählte Mitglieder sichtbar ist |
| **Kategorie** | erscheint, sobald es Kategorien gibt (Kapitel 7.6): **Automatisch nach Titel**, **Keine** oder eine bestimmte |
| **Sichtbar für** | Wer den Termin sieht – siehe unten |

Mit **Termin anlegen** speichern.

**Sichtbar für:** Ist **kein Mitglied ausgewählt**, sehen **alle Mitglieder** den Termin. Hakt man Mitglieder an, sehen **nur diese** den Termin im Mitgliederbereich und in ihrem Kalender-Abo – praktisch z. B. für Vorstandssitzungen. Über **Mitglied suchen …** filtern Sie die Liste; rechts oben steht, wie viele ausgewählt sind („alle Mitglieder“ bzw. „3 ausgewählt“).

![Termin bearbeiten – nur für ausgewählte Mitglieder sichtbar](bilder/46-termin-bearbeiten.png)

**Serientermine** (z. B. die wöchentliche Probe oder der Stammtisch jeden ersten Freitag): Unter **Wiederholung** wählen Sie

| Auswahl | Beispiel |
|---|---|
| **Wöchentlich** | jeden Dienstag – mit **Alle … Wochen** auch alle 2 Wochen; über die Tasten **Mo – So** auch an mehreren Wochentagen |
| **Monatlich am 15.** | jeden Monat am gleichen Tag (Monate ohne diesen Tag, z. B. ohne 31., werden übersprungen) |
| **Monatlich am 1. Freitag** | jeden Monat am gleichen Wochentag – bei Daten in der letzten Monatswoche auch „am letzten Freitag“ |

Die Beschriftungen richten sich nach dem gewählten **Datum** des ersten Termins. Unter **Endet** geben Sie entweder ein Datum (**am …**) oder die Anzahl (**nach … Terminen**) an. Darunter steht zur Kontrolle, wie viele Termine entstehen und von wann bis wann. Eine Serie umfasst höchstens 150 Termine. Mit **Serie anlegen** speichern.

VEMA legt jeden Termin der Serie einzeln an: Mitglieder sagen für jeden Termin getrennt zu oder ab, und jeder Termin erscheint einzeln im Kalender-Abo und auf der Homepage. In der Terminliste tragen Serientermine das Etikett **↻ Serie** (mit der Maus darauf zeigen, um die Regel zu sehen).

**Serientermin bearbeiten:** Nach **Bearbeiten** fragt das Formular oben:

- **Nur diesen Termin ändern** – z. B. eine Probe, die ausnahmsweise später beginnt. Die anderen Termine bleiben unverändert.
- **Diesen und alle folgenden** – Änderungen (auch an Uhrzeit, Wiederholung und Ende) gelten ab diesem Termin. Frühere Termine bleiben, wie sie sind. Zu- und Absagen bleiben bei allen Terminen erhalten, deren Datum gleich bleibt. Wird z. B. der Wochentag geändert, entstehen neue Termine ohne Rückmeldungen.

**Serientermin löschen:** **Löschen** bietet **Nur diesen Termin** (z. B. die Probe in den Ferien – er kommt auch bei späteren Änderungen der Serie nicht wieder) oder **Diesen und alle folgenden** an.

### 7.2 Terminliste

Rechts sehen Sie die **Anstehenden Termine** – zunächst die nächsten fünf, mit **Mehr anzeigen** jeweils fünf weitere. Über **Vergangene anzeigen** wechseln Sie zu den vergangenen Terminen.

Zu jedem Termin werden angezeigt:

- Datum, Uhrzeit, Ort und Beschreibung,
- die Zahl der **Zusagen** und **Absagen** (bzw. „Ohne Zu-/Absage“),
- bei eingeschränkten Terminen „**Nur sichtbar für … Mitglieder**“ – mit der Maus darauf zeigen, um die Namen zu sehen,
- bei Terminen aus externen Kalendern ein farbiges Etikett mit dem Namen des Kalenders.

Mit **Bearbeiten** ändern Sie einen Termin (auch die Auswahl „Sichtbar für“ – alle Häkchen entfernen macht ihn wieder für alle sichtbar). **Löschen** entfernt den Termin samt allen Rückmeldungen.

### 7.3 Zu- und Absagen einsehen

Ein Klick auf **Rückmeldungen** klappt beim Termin zwei Spalten auf: **Zugesagt** und **Abgesagt**, jeweils mit Anzahl und Namen. Mitglieder melden sich im Mitgliederbereich zurück und können ihre Antwort bis zum Termin jederzeit ändern (Kapitel 13.6).

> Zu- und Absagen werden nur in VEMA gespeichert. Bei Terminen aus externen Kalendern wird nichts an den ursprünglichen Kalender zurückgemeldet.

### 7.4 Anwesenheit erfassen

Admins und Funktionäre mit der Rolle **Anwesenheit** sehen bei jedem eigenen Termin ab dem Tag des Termins den Link **Anwesenheit**. Er öffnet die Anwesenheitsliste:

- In der Liste stehen alle aktiven Mitglieder – bei Terminen, die nur für bestimmte Mitglieder sichtbar sind, nur diese.
- Beim ersten Öffnen sind alle vorausgewählt, die **zugesagt** haben. Haken Sie an, wer tatsächlich da war, und klicken Sie auf **Anwesenheit speichern**. Mit **Alle anwesend** bzw. **Keine** setzen Sie alle (gefilterten) Häkchen auf einmal, das Suchfeld filtert nach Namen.
- Die Anwesenheit lässt sich später jederzeit korrigieren. In der Terminliste steht danach „Anwesend: 12 von 20“.

Über **Anwesenheit** oben in der Terminliste öffnen Sie die **Statistik**: für das gewählte Jahr die Anwesenheitsquote jedes Mitglieds (anwesend / erfasste Termine) und rechts alle Termine mit erfasster Anwesenheit. Es zählen nur Termine, für die eine Anwesenheit gespeichert wurde. Mitglieder sehen ihre eigene Quote im Mitgliederbereich (Kapitel 13.6).

### 7.5 Externe Kalender einbinden

Im Abschnitt **Externe Kalender** unten auf der Seite binden Sie Kalender ein, die als **iCal-Link** veröffentlicht sind – etwa den Terminkalender des Landesverbands, der Gemeinde oder einen Google-Kalender des Vorstands.

![Externe Kalender einbinden](bilder/47-externe-kalender.png)

1. Unter **Kalender hinzufügen** eine **Beschriftung** eingeben, z. B. „Termine Landesverband“. Unter diesem Namen sehen die Mitglieder die Termine – wählen Sie also einen Namen, mit dem sie etwas anfangen können.
2. Den **iCal-Link** einfügen (beginnt mit `https://` oder `webcal://`).
3. Optional **Mitglieder können zu- oder absagen** anhaken.
4. **Aktiv (synchronisieren und im Portal anzeigen)** ist vorbelegt.
   Optional **Termine dieses Kalenders auf der Homepage zeigen (öffentlich)** anhaken – dann erscheinen alle Termine dieses Kalenders auf der Vereinshomepage.
5. **Kalender hinzufügen** – VEMA liest den Kalender sofort ein.

> **Wo finde ich den iCal-Link?** In Google Kalender in den Einstellungen des jeweiligen Kalenders unter „Kalender integrieren“ („Öffentliche Adresse im iCal-Format“ oder „Geheime Adresse im iCal-Format“). In Outlook über „Kalender freigeben/veröffentlichen“ → ICS-Link. Viele Verbände veröffentlichen den Link direkt auf ihrer Website.

**So funktioniert die Übernahme:**

- VEMA gleicht alle externen Kalender **stündlich** automatisch ab. Mit **Jetzt synchronisieren** geht es sofort.
- Übernommen werden Termine von einem Monat zurück bis ein Jahr im Voraus. **Serientermine** (z. B. wöchentliches Training) erscheinen als einzelne Termine.
- Änderungen im Ursprungskalender (Zeit, Ort, Titel) werden übernommen; Zu- und Absagen bleiben dabei erhalten. Termine, die dort gelöscht oder abgesagt werden, verschwinden auch in VEMA.
- Übernommene Termine können in VEMA **nicht bearbeitet oder gelöscht** werden – Änderungen bitte im Ursprungskalender vornehmen.
- Die Auswahl „Sichtbar für“ gibt es nur bei eigenen Terminen; Termine externer Kalender sehen alle Mitglieder.

In der Liste der Kalender sehen Sie, wie viele Termine übernommen wurden, ob Zu-/Absagen möglich sind und wann zuletzt synchronisiert wurde. Ist ein Kalender nicht erreichbar oder der Link ungültig, steht der Grund **rot** darunter – bereits übernommene Termine bleiben dann unverändert.

- **Bearbeiten:** Beschriftung, Link und Einstellungen ändern. Wird „Mitglieder können zu- oder absagen“ umgestellt, gilt das sofort für alle Termine dieses Kalenders.
- **Aktiv** abschalten: Der Kalender wird nicht mehr abgeglichen und seine Termine sind im Mitgliederbereich ausgeblendet.
- **Löschen:** entfernt den Kalender samt allen übernommenen Terminen und Rückmeldungen.

> **Sicherheit:** Der iCal-Link wird verschlüsselt gespeichert, weil private Kalender-Links ein Geheimnis enthalten. Links auf interne Adressen (z. B. im eigenen Netzwerk) werden aus Sicherheitsgründen abgelehnt.

### 7.6 Kategorien

Ein Verbandskalender enthält oft viele Termine, die nicht jeden betreffen. Mit **Kategorien** wählen Ihre Mitglieder selbst aus, was sie in ihrer Terminliste und im Kalender-Abo am Handy sehen. Kategorien gelten für externe **und** eigene Termine.

**Kategorien vorschlagen lassen:** Im Abschnitt **Kategorien** ganz unten auf der Seite klicken Sie auf **Kategorien vorschlagen**. VEMA sucht in den Titeln nach Mustern: Aus „1. Runde Bezirksliga LP“, „2. Runde Bezirksliga LP“ usw. wird z. B. „Bezirksliga LP“. Nach dem Hinzufügen eines externen Kalenders erscheinen passende Vorschläge von selbst.

1. Haken Sie an, was Sie übernehmen wollen. Anzahl und Beispiele helfen beim Beurteilen.
2. Ändern Sie bei Bedarf die Namen – Ihre Mitglieder sehen sie genau so.
3. Mit **Angehakte zusammenfassen** machen Sie aus mehreren Vorschlägen eine Kategorie.
4. **Angehakte übernehmen** legt die Kategorien an.

**Selbst anlegen oder ändern:** Mit **+ Kategorie** bzw. **Bearbeiten** geben Sie Name und **Suchbegriffe** ein, einen je Zeile. Ein Termin passt, wenn alle Wörter einer Zeile im Titel vorkommen. Beispiel: Die Zeilen „Tiroler Meisterschaft“ und „TM“ finden beide Schreibweisen. Kurze Wörter bis drei Buchstaben müssen genau übereinstimmen. Ein Stern findet ein Wort auch am Ende eines längeren: „*sitzung“ trifft „Vorstandssitzung“. Darunter sehen Sie sofort, welche anstehenden Termine passen.

**Ausnahmen:** Landet ein Termin in der falschen Kategorie, z. B. die „Jugendsportleitersitzung“ bei „Jugend“, tragen Sie ihn unter **Ausnahmen** ein. Am schnellsten geht es so: Klicken Sie bei der Kategorie auf **Termine zeigen** und beim Termin auf **Gehört nicht dazu**. VEMA übernimmt den Titel als Ausnahme und zeigt, welche Termine übrig bleiben. Danach **Speichern**. Bei neuen Vorschlägen nimmt VEMA Sitzungen, Versammlungen, Besprechungen und Konferenzen schon von selbst aus.

**Gut zu wissen:**

- Neue Termine ordnet VEMA automatisch zu, auch beim stündlichen Abgleich.
- Passt ein Termin zu mehreren Kategorien, gehört er zu allen: „Tiroler Meisterschaft Jugend“ zählt zu „Tiroler Meisterschaft“ **und** „Jugend“. Unter **Termine zeigen** steht dann „auch in …“. Ein Mitglied sieht den Termin, solange es mindestens eine davon ausgewählt hat. Ausnahme: Der genauere Begriff geht vor – „Tiroler Meisterschaft“ zählt dann nicht auch zu „Meisterschaft“.
- Termine **ohne Kategorie** sehen alle Mitglieder. Neue Kategorien sind für alle eingeschaltet, bis sie jemand abwählt.
- Für wichtige Termine wie die Jahreshauptversammlung wählen Sie beim Termin **Kategorie: Keine**, dann kann sie niemand abwählen.
- **Löschen** entfernt nur die Kategorie. Die Termine bleiben und sind wieder für alle sichtbar.

---

## 8. Mitgliedsbeiträge

### 8.1 Überblick

![Mitgliedsbeiträge](bilder/16-mitgliedsbeitraege.png)

Die Mitgliedsbeiträge sehen nur **Admins** und **Kassiere** – auch die Beitragsschreiben beim Mitglied und die Dashboard-Kachel.

Oben rechts wählen Sie das **Beitragsjahr** und legen mit **+ Neues Beitragsjahr** ein weiteres an.

**Statusleiste:** Darunter zeigt VEMA den Stand des Jahres in fünf Schritten:

1. **Beitragsjahr** – Standardbetrag und Fälligkeit
2. **Vorschreibungen** – z. B. „80 von 95 versendet“
3. **Erinnerungen** – wie viele gerade fällig sind
4. **Zahlungen** – z. B. „60 von 95 bezahlt · 1.050,00 € offen“
5. **Abschluss** – ob das Jahr schon abgeschlossen ist

Erledigte Schritte haben einen Haken, der nächste offene Schritt ist dunkel hervorgehoben. Ein Klick führt direkt dorthin – bei den Zahlungen zur Liste der offenen Beiträge. Am Smartphone ist die Statusleiste eine schmale Zeile zum Wischen.

Die Seite hat fünf Reiter:

- **Beiträge:** die Liste mit Suche, Filtern und dem Abhaken von Zahlungen (Kapitel 8.6)
- **Versand & Erinnerungen:** Vorschreibungen und Erinnerungen mit wenigen Klicks versenden (Kapitel 8.4 und 8.5)
- **Zahlungsabgleich:** Kontoauszug einlesen und Überweisungen automatisch zuordnen (Kapitel 8.9)
- **Auswertung:** Jahresvergleich, Zahlungsarten und Wirkung der Erinnerungen (Kapitel 8.10)
- **Einstellungen:** Standardbetrag, Erinnerungsregeln, Kassabuch und Jahresabschluss (Kapitel 8.3 und 8.7)

**Reiter „Beiträge“:** Oben stehen drei Kacheln **Offen**, **Bezahlt** und **Befreit** mit Anzahl und Eurosumme – ein Klick filtert die Liste danach. Darunter folgen die Suche nach Name oder Zahlungsreferenz und die Filter **Status**, **Versand** (*Ohne Vorschreibung*, *Erinnerung fällig*, *Bereits erinnert*) und **E-Mail** (*Mit E-Mail*, *Ohne E-Mail*). Suche und Filter bleiben beim Scrollen oben stehen. Am Smartphone sind die Filter hinter **Filter** zugeklappt.

**Zahlungsreferenz:** Unter jedem Namen steht die Referenz, die auch als Verwendungszweck auf der Vorschreibung gedruckt ist, z. B. MB2026-00042. Geben Sie sie in die Suche ein, um eine Überweisung dem richtigen Mitglied zuzuordnen – auch ohne Bindestrich oder nur die letzten Ziffern (z. B. 42). Gesucht wird im gewählten Beitragsjahr; gehört eine vollständige Referenz zu einem anderen Jahr, nennt VEMA dieses Jahr.

Die Liste zeigt pro Mitglied:

| Spalte | Bedeutung |
|---|---|
| **Häkchen** | Auswahl für Sammelaktionen; das Häkchen im Tabellenkopf wählt alle angezeigten Beiträge |
| **Betrag** | direkt änderbar (z. B. für ermäßigte Beiträge) |
| **Status** | **✓ Bezahlt** zum Abhaken, bei bezahlten Beiträgen das Zahlungsdatum |
| **Versand** | *Noch nicht versendet*, *Vorschreibung TT.MM.* (ggf. „· Post“) oder *n. Erinnerung TT.MM.*, dazu *Erinnerung fällig* bzw. *Erinnerung ab TT.MM.JJJJ* |
| **PDF** | die Vorschreibung als PDF |

**Excel-Export:** Der Knopf **Excel** (am Smartphone unter **Filter**) lädt die gerade angezeigte Liste als Excel-Datei herunter – mit Betrag, Status, Zahlungsdatum, Zahlungsart, Vorschreibung, Anzahl der Erinnerungen und Notiz.

### 8.2 Neues Beitragsjahr anlegen

![Neues Beitragsjahr](bilder/17-beitragsjahr-anlegen.png)

1. Oben rechts **+ Neues Beitragsjahr** klicken.
2. **Jahr**, **Bezeichnung** (z. B. „Mitgliedsbeitrag 2027“), **Standardbetrag** und optional die **Fälligkeit** eingeben.
3. **Beitragsjahr anlegen** klicken.

Für **jedes aktive Mitglied** wird automatisch ein offener Beitrag mit dem Standardbetrag angelegt. Später eintretende Mitglieder erhalten ihren Beitrag automatisch dazu.

Gibt es noch gar kein Beitragsjahr (z. B. bei einem neu eingerichteten Verein), zeigt die Seite „Noch kein Beitragsjahr angelegt“ – legen Sie dann wie oben beschrieben das erste an.

> **Tipp:** Die **Fälligkeit** unbedingt eintragen – ohne Fälligkeitsdatum kann VEMA keine Erinnerungen berechnen.

### 8.3 Standardbetrag und Erinnerungsregeln

Beides finden Sie im Reiter **Einstellungen**:

- **Standardbetrag:** Betrag ändern und **Speichern**. Mit **Auf alle offenen Beiträge anwenden** wird der neue Betrag für alle noch offenen Beiträge übernommen.
- **Erinnerungsregeln** (je Beitragsjahr):
  - *Erste Erinnerung nach Tagen* – Tage nach der Fälligkeit bis zur ersten Erinnerung
  - *Abstand zwischen Erinnerungen* – Tage zwischen weiteren Erinnerungen
  - *Maximale Erinnerungen* – danach wird nicht mehr erinnert
- **Kassabuch:** Mit **Von Hand abgehakte Beiträge ins Kassabuch buchen** entsteht bei jedem **✓ Bezahlt** automatisch eine Einnahme „Mitgliedsbeitrag“ (Kategorie *Mitgliedsbeiträge*) im offenen Vereinsjahr. Wird der Beitrag wieder auf offen gesetzt oder befreit, verschwindet die Buchung wieder – außer das Vereinsjahr im Kassabuch ist schon abgeschlossen, dann weist VEMA darauf hin. Zahlungen aus dem Kontoauszug-Abgleich (Kapitel 8.9) werden immer gebucht.

### 8.4 Vorschreibungen versenden

**Der einfache Weg – Reiter „Versand & Erinnerungen“:** Die Karte **Vorschreibungen versenden** zählt alle offenen Beiträge, die noch keine Vorschreibung bekommen haben, getrennt nach „per E-Mail“ und „per Post (ohne E-Mail)“.

- **Per E-Mail senden (n)** – jedes Mitglied erhält ein persönliches PDF auf Vereinsbriefpapier per E-Mail.
- **PDF für Post (n)** – ein Sammel-PDF mit einem Brief je Mitglied ohne E-Mail-Adresse zum Ausdrucken. Diese Briefe gelten damit als per Post versendet, damit später auch hier Erinnerungen fällig werden.

Wer schon eine Vorschreibung hat, wird dabei automatisch übersprungen.

Während des Versands zeigt ein Fenster den **Fortschritt**, z. B. „45 von 79 E-Mails erledigt“. Lassen Sie die Seite offen, bis er fertig ist. Mit **Anhalten** unterbrechen Sie den Versand. Wurde er unterbrochen oder die Seite geschlossen, klicken Sie einfach erneut auf **Per E-Mail senden**: VEMA macht beim Rest weiter, niemand bekommt die E-Mail doppelt.

Kann eine E-Mail nicht zugestellt werden, etwa weil die Adresse abgelehnt wird, verschickt VEMA die übrigen trotzdem. Am Ende nennt ein Hinweis die betroffenen Mitglieder. Ihre Beiträge bleiben offen: Bessern Sie die Adresse aus oder schicken Sie den Brief per Post: im Reiter **Beiträge** die Mitglieder ankreuzen und **Vorschreibung ▾ → Als PDF für Post** wählen.

**Für einzelne Mitglieder – Reiter „Beiträge“:** Häkchen setzen. Oben erscheint eine dunkle Leiste mit **Vorschreibung ▾** (*Per E-Mail senden*, *Als PDF für Post* oder *Als PDF ansehen*), **Erinnerung ▾**, **✓ Als bezahlt** und **Auswahl aufheben**.

*Als PDF für Post* erstellt Briefe auch für Mitglieder mit E-Mail-Adresse. Die Vorschreibungen offener Beiträge gelten damit als per Post versendet. *Als PDF ansehen* ändert den Versandstand nicht.

> **Hinweis:** Hat ein ausgewähltes Mitglied bereits eine Vorschreibung erhalten, hält der Versand dort an und fragt nach: **Trotzdem erneut senden**, **Als Erinnerung senden** oder **Abbrechen**. Die danach folgenden Mitglieder werden in diesem Durchgang noch nicht versendet – starten Sie den Versand anschließend erneut.

Alle versendeten Schreiben werden beim Mitglied gespeichert und sind dort und im Mitgliederbereich jederzeit abrufbar. Im Reiter **Versand & Erinnerungen** gibt es außerdem die **Liste offener Beiträge (PDF)** und **Alle offenen Vorschreibungen (PDF)** zum Nachsehen – diese ändern den Versandstand nicht.

**Zahlungskasten:** Unter dem Text jeder Vorschreibung und Erinnerung druckt VEMA einen Kasten mit Empfänger, IBAN, BIC, Betrag und dem **Verwendungszweck** (z. B. *MB2026-00042*) sowie einen **QR-Code**, den das Mitglied mit der Banking-App scannt – Betrag und Verwendungszweck sind dann schon ausgefüllt. Über diesen Verwendungszweck ordnet der Zahlungsabgleich (Kapitel 8.9) die Überweisung sicher zu. Voraussetzung ist die IBAN unter **Einstellungen → Allgemein**. Mitglieder mit SEPA-Mandat bekommen stattdessen den Hinweis, dass der Betrag eingezogen wird. Auch die E-Mail nennt IBAN und Verwendungszweck.

Der Text der Schreiben wird unter **Kommunikation → Templates** gepflegt (Kapitel 9.5), Briefpapier, Ort in der Datumszeile und Unterschriften unter **Einstellungen → Briefpapier & E-Mail** (Kapitel 12.2).

### 8.5 Erinnerungen (Mahnungen)

![Beiträge mit fälligen Erinnerungen](bilder/18-beitraege-erinnerung-faellig.png)

Eine Erinnerung ist **fällig**, wenn

- der Beitrag noch offen ist,
- bereits eine Vorschreibung versendet wurde (per E-Mail oder als „PDF für Post“),
- die maximale Zahl an Erinnerungen noch nicht erreicht ist und
- die in den Erinnerungsregeln festgelegte Frist abgelaufen ist.

So versenden Sie Erinnerungen: Im Reiter **Versand & Erinnerungen** zeigt die Karte **Fällige Erinnerungen**, wie viele per E-Mail und per Post fällig sind. **Per E-Mail (n)** versendet sie sofort, **PDF für Post (n)** erstellt die Briefe für Mitglieder ohne E-Mail. Die Stufe (1., 2., … Erinnerung) wird automatisch hochgezählt. Fortschritt, Anhalten und nicht zustellbare Adressen funktionieren wie bei den Vorschreibungen (Kapitel 8.4).

Einzelne Erinnerungen: im Reiter **Beiträge** den Filter **Versand → Erinnerung fällig** wählen, Häkchen setzen und in der Leiste **Erinnerung ▾** wählen.

### 8.6 Zahlungen erfassen

Im Reiter **Beiträge** steht bei jedem offenen Beitrag der Knopf **✓ Bezahlt** – ein Klick, und der Beitrag ist mit dem heutigen Datum bezahlt. Danach erscheint oben ein Hinweis mit **Rückgängig**, falls Sie sich vertippt haben. Über **⋯** daneben können Sie ein Mitglied **befreien**. Bei bezahlten oder befreiten Beiträgen setzt **zurück auf offen** den Beitrag wieder zurück.

**Am Smartphone abhaken:** Mitglied in der Suche eingeben und auf den großen Knopf **✓ Bezahlt** tippen. Die Suche bleibt oben stehen, Sie können also gleich das nächste Mitglied suchen.

**Mehrere auf einmal:** Häkchen setzen und in der Leiste **✓ Als bezahlt** wählen.

**Überweisungen automatisch abhaken:** Statt jede Zahlung einzeln zu suchen, können Sie den Kontoauszug einlesen (Kapitel 8.9). Ob von Hand abgehakte Beiträge auch ins Kassabuch gebucht werden, stellen Sie im Reiter **Einstellungen** ein (Kapitel 8.3).

### 8.7 Beitragsjahr abschließen

Im Reiter **Einstellungen** sperrt **Beitragsjahr abschließen** ein Jahr – Beträge und Status können dann nicht mehr verändert werden. Über **Beitragsjahr wieder öffnen** lässt sich das rückgängig machen.

### 8.8 SEPA-Lastschrift

Beiträge von Mitgliedern mit Lastschriftmandat lassen sich per SEPA-Lastschrift einziehen (ab Paket Verein; nur für Admins und Kassiere).

**Einrichten (einmalig):** Unter **Einstellungen → SEPA-Lastschrift** die **Gläubiger-ID** eintragen – sie wird bei der Hausbank beantragt. Die IBAN des Vereinskontos steht unter **Einstellungen → Allgemein**. Außerdem wählen Sie, wie bestätigte Einzüge ins Kassabuch kommen (eine Sammelbuchung, je Mitglied oder gar nicht), den Vorlauf für das Einzugsdatum und optional einen eigenen Mandatstext.

**Mandate:** Beim Mitglied gibt es die Karte **SEPA-Lastschrift**. Dort erfassen Sie ein unterschriebenes Papier-Mandat (Kontoinhaber, IBAN, optional BIC, Datum der Unterschrift) oder widerrufen es. Mitglieder können das Mandat auch selbst im Mitgliederbereich erteilen (Kapitel 13.3) – Admins und Kassiere bekommen dann eine E-Mail. Ein neues Mandat ersetzt das bisherige. Andere Funktionäre sehen nur, *ob* ein Mandat vorliegt, nicht die Bankdaten.

**Einzug durchführen:**

1. Unter **Mitgliedsbeiträge → Versand & Erinnerungen** auf **Zur SEPA-Lastschrift** klicken. Vorausgewählt sind alle offenen Beiträge mit Mandat; Beiträge ohne Mandat stehen darunter in einer eigenen Liste.
2. **Einzugsdatum** prüfen, optional **Mitglieder per E-Mail vorab informieren** (Betrag, Datum, Mandatsreferenz) und **Lastschrift-Datei erstellen**. Die Beiträge stehen jetzt auf **Im Einzug** und lassen sich nicht mehr von Hand ändern.
3. **XML herunterladen** und im Online-Banking (z. B. ELBA, George) als SEPA-Lastschrift-Datei hochladen.
4. Sobald der Betrag am Konto gutgeschrieben ist: **Einzug bestätigen**. Erst jetzt gelten die Beiträge als **bezahlt** (Zahlungsdatum = Einzugsdatum, „per Lastschrift“) und die Einnahme wird – je nach Einstellung – ins Kassabuch gebucht.

Wurde die Datei doch nicht eingereicht, setzt **Verwerfen** die Beiträge wieder auf offen. Kommt nach der Bestätigung eine **Rücklastschrift**, öffnen Sie beim Lauf **Posten anzeigen** und klicken beim Mitglied auf **Rücklastschrift**: der Beitrag ist wieder offen. Bei Kassabuch-Buchung je Mitglied wird die Rücklastschrift automatisch als Ausgabe gebucht, bei einer Sammelbuchung bitte selbst korrigieren.

Die erste Lastschrift auf ein Mandat wird als Erstlastschrift (FRST), alle weiteren als Folgelastschrift (RCUR) eingereicht – darum kümmert sich VEMA.

### 8.9 Zahlungsabgleich per Kontoauszug

Überwiesene Beiträge müssen Sie nicht einzeln abhaken: VEMA liest den Kontoauszug ein und ordnet die Zahlungseingänge den offenen Beiträgen zu (ab Paket Verein; nur für Admins und Kassiere).

**1. Kontoauszug exportieren:** Im Online-Banking die Umsätze des Vereinskontos exportieren – am besten als **CAMT.053** (XML, bieten George, ELBA und alle anderen österreichischen Banken an) oder als **CSV**.

**2. Einlesen:** Unter **Mitgliedsbeiträge → Zahlungsabgleich** die Datei auswählen. Bei einer CSV-Datei zeigt VEMA zuerst die **Spaltenzuordnung** (Buchungsdatum, Betrag, Auftraggeber, IBAN, Verwendungszweck, Zahlungsreferenz) mit einer Vorschau – meist ist sie schon richtig vorbelegt und wird für den nächsten Import gemerkt.

**3. Prüfen:** Jede Gutschrift erscheint mit einer Einschätzung:

| Kennzeichen | Bedeutung |
|---|---|
| **sicher** | Verwendungszweck (z. B. *MB2026-00042*) und Betrag passen – bereits angehakt |
| **Vorschlag** | Verwendungszweck passt, aber der Betrag weicht ab – oder Name bzw. IBAN des Mitglieds und Betrag passen. Bitte prüfen und anhaken. |
| **keine Zuordnung** | z. B. Spenden oder Zahlungen ohne Verwendungszweck |

Mit **Beitrag zuordnen** bzw. **ändern** wählen Sie selbst einen offenen Beitrag; suchen können Sie nach Name oder Zahlungsreferenz. Bereits bezahlte Beiträge und solche im Lastschrift-Einzug werden nie vorgeschlagen. Zahlungen, die schon einmal eingelesen wurden, sind als *schon verbucht* ausgegraut – ein Auszug kann also gefahrlos mehrfach eingelesen werden.

**4. Übernehmen:** Die angehakten Beiträge gelten als **bezahlt** (Zahlungsdatum = Buchungsdatum, Zahlungsart *Überweisung*) und jede Zahlung wird als eigene **Einnahme ins Kassabuch** gebucht (Kategorie *Mitgliedsbeiträge*). Liegt das Buchungsdatum in keinem offenen Vereinsjahr des Kassabuchs, wird der Beitrag nur abgehakt – VEMA weist vorher darauf hin.

**Offene Zahlungen:** Nicht zugeordnete Eingänge merkt sich VEMA unter **Offene Zahlungen**. Dort können Sie sie später einem Beitrag zuordnen oder **ausblenden**.

> **Tipp:** Je mehr Mitglieder den Verwendungszweck aus der Vorschreibung (oder den QR-Code) verwenden, desto mehr Zahlungen sind „sicher“ und müssen gar nicht mehr geprüft werden.

### 8.10 Auswertung

Der Reiter **Auswertung** zeigt drei Übersichten:

- **Jahresvergleich:** je Beitragsjahr das **Soll** (ohne befreite Beiträge), **bezahlt**, **offen** und **befreit** sowie die **Zahlungsquote** als Balken – mit der Veränderung zum Vorjahr in Prozentpunkten (▲/▼).
- **Zahlungsart** (für das oben gewählte Beitragsjahr): wie viele Beiträge per **Überweisung** (Kontoauszug-Abgleich), per **SEPA-Lastschrift** oder **von Hand abgehakt** bezahlt wurden.
- **Erinnerungen** (für das gewählte Jahr): wie viele **ohne Erinnerung** und wie viele erst **nach der 1., 2., 3. Erinnerung** bezahlt haben. Gezählt wird die letzte Erinnerung vor dem Zahlungsdatum. Darunter steht, wie viele Beiträge **trotz Erinnerung noch offen** sind.

Am Smartphone erscheint der Jahresvergleich als Karten je Jahr.

---

## 9. Kommunikation

### 9.1 Rundschreiben

![Rundschreiben](bilder/20-rundschreiben.png)

Die Übersicht zeigt alle Rundschreiben mit Status (*Entwurf* / *Teilversendet* / *Versendet*), Anzahl der Empfänger (aufgeteilt in E-Mail und Post) und ob noch Empfänger offen sind.

**Neues Rundschreiben erstellen:**

![Rundschreiben bearbeiten](bilder/21-rundschreiben-bearbeiten.png)

1. **Neues Rundschreiben** klicken.
2. **Titel** (interne Bezeichnung) eingeben, optional ein **Template** wählen, **Betreff** und **Text** verfassen. Unter dem Textfeld stehen die **Platzhalter** (Anrede, Vorname, Adresse und eigene Mitgliederfelder): Ein Klick fügt den Platzhalter an der Schreibposition ein, beim Versand wird er für jeden Empfänger persönlich ersetzt.
3. **Empfänger** auswählen:
   - einzeln per Häkchen oder über die Suche,
   - mit **Alle gefilterten auswählen** (kombinierbar mit *Mit E-Mail* / *Ohne E-Mail*),
   - oder über die Knöpfe der **Empfängergruppen** (z. B. „Vorstand (7)“).
4. Optional **Anhänge** hinzufügen (PDF, Word, Excel, JPG, PNG – je max. 10 MB).
5. Mit **Vorschau** prüfen, wie das Rundschreiben aussieht – auch schon vor dem Speichern.
6. **Entwurf anlegen** klicken.

**Vorschau:** Wählen Sie links einen Empfänger. Rechts sehen Sie das Rundschreiben genau so, wie diese Person es bekommt, als **E-Mail** oder als **Brief (PDF)** auf Ihrem Briefpapier. Ist noch kein Empfänger gewählt, dient ein Mitglied als Beispiel. Platzhalter, die VEMA nicht ersetzen kann, werden oben angezeigt. Die Vorschau gibt es auch in der Übersicht; verschickt wird dabei nichts.

**Versandart:** Mitglieder mit E-Mail-Adresse erhalten das Rundschreiben per **E-Mail**, Mitglieder ohne E-Mail werden für den **Postversand** vorgemerkt. Externe Kontakte erhalten es immer per E-Mail. Jeder Empfänger bekommt eine **eigene E-Mail** – niemand sieht die Adressen der anderen.

**Gemeinsame E-Mail-Adresse (z. B. Familien):** Haben mehrere Empfänger dieselbe E-Mail-Adresse, kommt dort nur **eine** E-Mail an, in der jede Person angesprochen wird – aus `{{salutation}} {{first_name}}` wird z. B. „Liebe Anna, lieber Max und liebe Lisa“. Als versendet gilt das Rundschreiben trotzdem für jedes Mitglied einzeln, es erscheint also auch bei jedem im Mitgliederbereich und auf der Mitgliedsseite. Die **Testmail** geht weiterhin nur an die gewählte Person. Briefe per Post werden nicht zusammengefasst.

**Versenden** (Knöpfe in der Spalte *Aktionen*):

- **E-Mail versenden** – verschickt an alle noch offenen E-Mail-Empfänger. Ein Fenster zeigt den Fortschritt.
- **Post-PDF** – ein Sammel-PDF aller Briefe auf Vereinsbriefpapier zum Ausdrucken.
- **Post erledigt** – markiert alle Post-Empfänger als versendet, nachdem die Briefe abgeschickt wurden.

**Fortschritt:** Während des Versands sehen Sie laufend, wie viele E-Mails erledigt sind, z. B. „45 von 79 E-Mails erledigt“. Lassen Sie die Seite offen, bis er fertig ist. Mit **Anhalten** unterbrechen Sie den Versand. Wurde er unterbrochen oder die Seite geschlossen, klicken Sie einfach erneut auf **E-Mail versenden**: VEMA macht beim Rest weiter, niemand bekommt die E-Mail doppelt.

**Nicht zustellbare Adressen:** Lehnt der Mailserver eine Adresse sofort ab, gehen die übrigen E-Mails trotzdem hinaus. Am Ende nennt VEMA die nicht erreichten Empfänger; sie bleiben offen.

**Nach dem Versand:**

- **Ansehen** zeigt das Rundschreiben samt Anhängen und wann es an wen versendet wurde.
- **Kopieren** legt einen neuen Entwurf mit demselben Text und denselben Anhängen an. Die Empfänger wählen Sie neu.
- *Teilversendet* (z. B. E-Mails verschickt, Briefe noch offen): Mit **Empfänger ändern** ergänzen Sie Empfänger oder entfernen noch offene. Text, Betreff und Anhänge sind gesperrt, damit alle dasselbe bekommen.
- *Versendet*: **Bearbeiten** ist nur nach einer Rückfrage möglich. Bisherige Empfänger bekommen die Änderung nicht, im Mitgliederbereich steht danach aber der geänderte Text. Besser ist meist eine Kopie. Wer nachträglich als Empfänger ergänzt wird, ist wieder offen und kann beschickt werden.

Bereits versendete Empfänger und ihr Versanddatum bleiben in jedem Fall erhalten.

### 9.2 Empfängergruppen

![Empfängergruppen](bilder/22-empfaengergruppen.png)

Gruppen fassen Mitglieder und externe Kontakte zusammen, z. B. „Vorstand“, „Jungschützen“ oder „Wettkampfschützen“. Name und Beschreibung eingeben, Mitglieder/Kontakte anhaken und **Gruppe anlegen**.

Gruppen werden verwendet für:

- die schnelle Empfängerauswahl bei Rundschreiben,
- **Pflichtgruppen** im Dienstplan,
- die automatischen **Geburtstags-E-Mails**: Diese gehen an die Gruppe, die unter **Einstellungen → Briefpapier & E-Mail** gewählt ist – standardmäßig die Gruppe mit dem Namen **„Vorstand“**. Wenn Sie diese Gruppe umbenennen, wählen Sie sie dort neu aus.

### 9.3 Externe Kontakte

![Externe Kontakte](bilder/23-externe-kontakte.png)

Externe Kontakte sind Personen ohne Mitgliedschaft – z. B. Gemeinde, Nachbarvereine oder Helfer von außen. Pflicht sind **Vorname, Nachname und E-Mail**. Kontakte können Empfängergruppen angehören, Rundschreiben erhalten und als externe Helfer im Dienstplan eingeteilt werden. Mit **Deaktivieren** blenden Sie Kontakte aus, ohne sie zu löschen.

**Kontakte aus Excel oder CSV importieren**

Viele Kontakte auf einmal – z. B. eine Liste aller Nachbarvereine – übernehmen Sie über **Kontakte importieren** rechts oben.

![Vorschau beim Import externer Kontakte](bilder/48-kontakte-import.png)

1. Eine Datei auswählen: **Excel (.xlsx, .xls) oder CSV**, höchstens 5 MB. Gelesen wird das erste Tabellenblatt.
2. VEMA sucht in den ersten 20 Zeilen die **Kopfzeile** und erkennt die Spalten anhand ihrer Überschrift:

   | Spalte | erkannte Überschriften (Auszug) |
   |---|---|
   | Name | „Name“, „Obmann“, „Obfrau“, „Ansprechpartner“, „Kontakt“ – im Format „Nachname Vorname“ – oder getrennt „Vorname“ und „Nachname“ |
   | E-Mail | alles mit „Mail“ |
   | Telefon | „Telefon“, „Handy“, „Mobil“, „Tel“ |
   | Organisation | „Verein“, „Organisation“, „Firma“, „Körperschaft“, „Institution“ |
   | Adresse | „Adresse“, „Anschrift“, „Straße“ |

   Pflicht sind eine **Namens-** und eine **E-Mail-Spalte**. Adresse, weitere E-Mail-Adressen, weitere Personen und nicht erkannte Spalten landen in der **Notiz** des Kontakts.
3. Es erscheint eine **Vorschau** mit allen Zeilen und dem Ergebnis je Zeile: *Neu*, *Aktualisieren* oder der Grund, warum die Zeile übersprungen wird (z. B. „Keine E-Mail-Adresse“, „Ungültige E-Mail-Adresse“, „E-Mail bereits in Zeile …“).
4. Mit **… Kontakte importieren** bestätigen.

> **Doppelte Kontakte:** Gibt es bereits einen Kontakt mit derselben E-Mail-Adresse, wird dieser **aktualisiert** statt neu angelegt. Eine vorhandene Notiz bleibt dabei erhalten. Zeilen ohne E-Mail-Adresse werden übersprungen.

### 9.4 Fähigkeiten

![Fähigkeiten](bilder/24-faehigkeiten.png)

Fähigkeiten beschreiben Qualifikationen wie *Standaufsicht*, *Schießleiter* oder *Erste Hilfe*. Sie werden beim Mitglied (Anlegen/Bearbeiten) bzw. in der Helferverwaltung bei externen Helfern zugeordnet und im Dienstplan als **Pflicht-Fähigkeit** genutzt. Eine Fähigkeit kann nicht gelöscht werden, solange eine Dienstbezeichnung sie voraussetzt.

### 9.5 Templates (Textvorlagen)

![Templates](bilder/19-templates.png)

Hier bearbeiten Sie die Texte für Beitragsvorschreibungen, Erinnerungen, Rundschreiben und die Willkommens-E-Mails:

1. **Template auswählen**.
2. **Bezeichnung**, **Betreff** und **Text** anpassen (mit Fett, Kursiv, Listen usw.).
3. **Template speichern**; **PDF Vorschau** zeigt das Ergebnis auf dem Briefpapier.

**Betreff bei Vorschreibung und Erinnerung:** Der Betreff aus dem Template steht im Brief über dem Text und ist zugleich der Betreff der E-Mail. Platzhalter wie `{{year}}` oder `{{reminder_level}}` werden auch hier ersetzt. Unter **Darstellung des Betreffs im Brief** legen Sie für jedes der beiden Templates fest, ob der Betreff im Brief erscheint, und wählen **Schriftgröße**, **Ausrichtung**, **Schriftfarbe** und **Schriftstil** (fett, kursiv, unterstrichen). Die Zeile darunter zeigt sofort, wie er aussieht. Ist der Betreff im Brief ausgeblendet, gilt er weiterhin für die E-Mail. Die Anrede schreiben Sie selbst in den Text, z. B. „Hallo {{first_name}},“.

**Position von Ort und Datum:** Ebenfalls je Template wählen Sie, ob die Zeile „Musterort, am …“ links, zentriert oder rechts steht.

Neue Vereine starten mit fertigen Vorlagen, die Sie an Ihren Verein anpassen können: **„Mitgliedsbeitragsvorschreibung“** und **„Mitgliedsbeitrag Erinnerung“** sowie die Willkommens-E-Mails **„Willkommen – neues Mitglied“** und **„Willkommen – neuer Funktionärszugang“**.

> **Willkommens-E-Mails:** Hier bearbeiten Sie nur Betreff und Begrüßungstext. Die Buttons (Mitgliederbereich, WhatsApp-Community bzw. Passwort festlegen und Anmeldung) fügt VEMA automatisch darunter an. Unter der Vorlage stehen die jeweils passenden Platzhalter, z. B. `{{club_name}}` für den Vereinsnamen oder `{{username}}` für den Benutzernamen; eine PDF-Vorschau gibt es für E-Mail-Vorlagen nicht. Sie erscheinen auch nicht als Vorlage für Rundschreiben.

**Verfügbare Platzhalter:**

| Platzhalter | wird ersetzt durch |
|---|---|
| `{{salutation}}` | Anrede passend zum Geschlecht („lieber“ / „liebe“ – bei Bedarf am Satzanfang selbst großschreiben) |
| `{{first_name}}`, `{{last_name}}`, `{{full_name}}` | Vorname, Nachname, vollständiger Name |
| `{{street}}`, `{{zip}}`, `{{city}}` | Adresse |
| `{{year}}` | Beitragsjahr |
| `{{amount}}` | Beitragsbetrag |
| `{{due_date}}` | Fälligkeitsdatum |
| `{{reminder_level}}` | Stufe der Erinnerung (1, 2, …) |
| `{{payment_reference}}` | Zahlungsreferenz für den Verwendungszweck, z. B. MB2026-00042 |

---

## 10. Kassabuch

*Nur für Kassier und Admin.*

### 10.1 Buchungen

![Kassabuch](bilder/25-kassabuch.png)

Das Kassabuch erfasst alle Einnahmen und Ausgaben je **Vereinsjahr** (von Jahreshauptversammlung zu Jahreshauptversammlung).

- Oben wählen Sie das **Vereinsjahr**; daneben steht, ob es *Offen* oder *Abgeschlossen* ist.
- Die Kacheln zeigen **Anfangsbestand**, **Einnahmen**, **Ausgaben** und den aktuellen **Kassastand**.
- **Suche** nach Text, Kategorie oder Belegnummer (z. B. `#12`), Filter nach Einnahmen/Ausgaben und Kategorie.
- In der Spalte **Beleg** sehen Sie sofort, wo ein Beleg **fehlt**.
- **PDF Kassabericht** erstellt den Bericht für die Kassaprüfung.

### 10.2 Buchung erfassen

![Neue Buchung](bilder/26-kassabuch-buchung.png)

1. **+ Einnahme** oder **+ Ausgabe** klicken.
2. **Betrag**, **Datum** (muss im Vereinsjahr liegen) und **Beschreibung** eingeben; optional **Kategorie** (VEMA schlägt bereits verwendete vor) und **Notiz**.
3. Unter **Belege** mit **Foto aufnehmen / Datei wählen** einen oder mehrere Belege anhängen (PDF, JPG, PNG, WEBP, HEIC – je max. 10 MB). Am Smartphone können Sie die Rechnung direkt fotografieren.
4. **Speichern**.

Die **Belegnummer** wird automatisch fortlaufend vergeben. Über **Bearbeiten** lassen sich Buchungen ändern oder löschen, solange das Jahr offen ist.

> **Vereine auf vemat.at:** Das Anhängen von Belegen ist ab dem Paket „Basis“ enthalten.

### 10.3 Vereinsjahre

![Vereinsjahre](bilder/27-vereinsjahre.png)

Unter dem Reiter **Vereinsjahre** sehen Sie alle Jahre mit ihren Summen.

- **+ Vereinsjahr** legt ein neues Jahr an. VEMA schlägt Beginn, Ende, Bezeichnung (z. B. „2026/27“) und den Anfangsbestand aus dem Vorjahr vor.
- **Bearbeiten** ändert Bezeichnung, Zeitraum und Anfangsbestand. Zeiträume dürfen sich nicht überschneiden.

### 10.4 Vereinsjahr abschließen

![Vereinsjahr abschließen](bilder/28-vereinsjahr-abschliessen.png)

Nach der Jahreshauptversammlung wird das Jahr abgeschlossen:

1. Beim Vereinsjahr auf **Abschließen** klicken.
2. Die Übersicht zeigt Anfangsbestand, Einnahmen, Ausgaben und Endbestand sowie eine Warnung bei **Buchungen ohne Beleg**.
3. **Datum der Jahreshauptversammlung** und optional eine **Anmerkung** (z. B. „Entlastung durch die Kassaprüfer“) eintragen.
4. **Endgültig abschließen**.

> **Achtung:** Ein abgeschlossenes Jahr kann **nicht wieder geöffnet** werden. Der Endbestand wird automatisch als Anfangsbestand ins Folgejahr übernommen; gibt es noch kein Folgejahr, wird es automatisch angelegt.

---

## 11. Rechnungen

*Nur für Kassier und Admin.* Über die Reiter **Rechnungen | Empfänger | Artikel** erreichen Sie alle Bereiche.

### 11.1 Rechnungsübersicht

![Rechnungen](bilder/29-rechnungen.png)

Die Liste zeigt alle Rechnungen mit Nummer, Empfänger, Datum, Betrag und Status (*Entwurf*, *Offen*, *Bezahlt*, *Storniert*). Oben sehen Sie die Summe aller **offenen Rechnungen**. Suche und Statusfilter helfen beim Finden.

### 11.2 Rechnung erstellen

![Rechnung bearbeiten](bilder/30-rechnung-bearbeiten.png)

1. **+ Neue Rechnung** klicken.
2. **Empfänger** suchen und auswählen – oder über **+ Neuen Empfänger anlegen** direkt erfassen.
3. **Rechnungsdaten:** Rechnungsdatum, *Fällig bis*, Anlass und Einleitungstext. Das Häkchen **Kleinunternehmer** (keine USt.) ist gemäß Einstellungen vorbelegt.
4. **Positionen:** Bezeichnung, Menge, Einheit, Preis netto, Rabatt und USt. Beim Tippen werden passende **Artikel** vorgeschlagen, deren Preis, Einheit und Steuersatz automatisch übernommen werden. Mit **+ Position hinzufügen** weitere Zeilen ergänzen.
5. Rechts sehen Sie die **Vorschau der Summen**.
6. Speichern:
   - **Als Entwurf speichern** – jederzeit weiter bearbeitbar.
   - **Rechnung erstellen** – vergibt die **Rechnungsnummer** und erzeugt das **PDF**.

> **Wichtig:** Nach „Rechnung erstellen“ ist die Rechnung **nicht mehr änderbar**. Die Nummern werden fortlaufend vergeben – standardmäßig pro Jahr im Format 2026-0001, 2026-0002 … Den **Nummernkreis** (Format und nächste Nummer) kann der Admin unter **Einstellungen → Vereinseinstellungen** anpassen (Kapitel 12.1).

> **Tipp:** Neue Positionen, die noch keinem Artikel entsprechen, werden automatisch als Artikel angelegt – so bauen Sie Ihren Artikelstamm nebenbei auf.

### 11.3 Rechnung versenden und verwalten

![Rechnungsdetails](bilder/31-rechnung-detail.png)

Auf der Detailseite einer erstellten Rechnung:

- **PDF ansehen** – die fertige Rechnung.
- **Per E-Mail senden** – schickt das PDF an die E-Mail-Adresse des Empfängers (auch mehrmals möglich).
- **Als bezahlt markieren** – nach Zahlungseingang.
- **Stornieren** – die Rechnung wird ungültig, bleibt aber zur Nachvollziehbarkeit erhalten.

Entwürfe haben stattdessen die Knöpfe **Bearbeiten** und **Rechnung erstellen**.

### 11.4 Empfänger und Artikel

![Rechnungsempfänger](bilder/32-rechnungsempfaenger.png)

**Empfänger** sind Sponsoren, Firmen oder Vereine, an die Rechnungen gehen. Erforderlich ist eine Firma oder ein Nachname. Nicht mehr benötigte Empfänger werden **deaktiviert**.

![Artikel](bilder/33-artikel.png)

**Artikel** sind wiederkehrende Leistungen mit Bezeichnung, Einheit, Nettopreis und Steuersatz (z. B. „Standmiete pro Stunde“). Auch Artikel werden nicht gelöscht, sondern deaktiviert.

---

## 12. Administration

*Nur für Admins.* Über **Einstellungen** unten in der Seitenleiste erreichen Sie die Reiter **Vereinseinstellungen | Briefpapier & E-Mail | Vorstandsfunktionen | Benutzerverwaltung | Aktivitätsprotokoll**.

### 12.1 Vereinseinstellungen

![Einstellungen](bilder/34-einstellungen.png)

- **Vereinsdaten:** Name, Adresse, E-Mail, Telefon und Website. Diese erscheinen in E-Mails, auf dem Briefkopf und auf der Anmeldeseite.
- **WhatsApp-Community-Link:** Einladungslink zur WhatsApp-Community des Vereins (in WhatsApp: Community → Mitglieder einladen → Link, beginnt mit `https://chat.whatsapp.com/`). Er erscheint als Button in der Willkommens-E-Mail für neue Mitglieder. Mitglieder können damit selbst beitreten; je nach Community-Einstellung bestätigt ein Admin die Anfrage. Telefonnummern automatisch in die Community aufzunehmen ist mit WhatsApp nicht möglich.
- **Rechnungsdaten:** Bank, IBAN, BIC, UID-Nummer, Standard-Steuersatz, Kleinunternehmer-Voreinstellung und Standard-Fußtext für neue Rechnungen.
- **Nummernkreis** für Rechnungen – siehe unten.
- **Testmodus:** siehe 12.5.
- **Paket** (nur auf vemat.at): gebuchtes Paket, Ende der Testphase bzw. Lizenz, Anzahl aktiver Mitglieder und Vorstandszugänge im Verhältnis zum Paket sowie die enthaltenen Funktionen (Kapitel 15).

> **Hinweis:** Wird der **Standard-USt.-Satz auf 0 %** gesetzt, gilt 0 % für alle Rechnungspositionen – auch wenn beim Artikel ein anderer Satz hinterlegt ist.

**Nummernkreis der Rechnungen**

![Nummernkreis mit Vorschau der nächsten Rechnungsnummer](bilder/49-nummernkreis.png)

Unter **Rechnungsdaten → Nummernkreis** legen Sie fest, wie Rechnungsnummern aussehen:

- **Format** mit Platzhaltern:

  | Platzhalter | wird zu |
  |---|---|
  | `{JAHR}` | 2026 |
  | `{JJ}` | 26 |
  | `{NR}` | fortlaufende Nummer (1, 2, 3 …) |
  | `{NR:4}` | fortlaufende Nummer mit führenden Nullen auf 4 Stellen (0001, 0002 …) |

  Außer den Platzhaltern sind Buchstaben, Ziffern sowie `-` `_` `/` `.` erlaubt, z. B. `RE-{JJ}/{NR}`. Eine Rechnungsnummer darf höchstens 20 Zeichen lang sein.
- **Nächste Nummer:** mit welcher Zahl die nächste Rechnung beginnt.
- Darunter zeigt die **Vorschau**, wie die nächste Rechnungsnummer aussehen wird. Mit **Speichern** übernehmen.

Enthält das Format ein Jahr (`{JAHR}` oder `{JJ}`), beginnt die Nummer **jedes Jahr neu bei 1**. Ohne Jahr läuft sie **durchgehend** weiter. Der Standard ist `{JAHR}-{NR:4}` (2026-0001).

> **Beispiel – Umstieg unter dem Jahr:** Ein Verein hat bisher mit einem anderen Programm Rechnungen geschrieben und möchte in VEMA bei 202610001 weitermachen. Dazu Format `{JAHR}{NR:5}` und nächste Nummer `10001` eintragen – die Vorschau zeigt „202610001“.

> **Keine doppelten Nummern:** Ist eine Nummer bereits an eine Rechnung vergeben, überspringt VEMA sie automatisch. Ändern Sie die nächste Nummer trotzdem nur bewusst – Rechnungsnummern sollten lückenlos und fortlaufend sein.

### 12.2 Briefpapier & E-Mail

![Einstellungen „Briefpapier & E-Mail“](bilder/50-briefpapier-email.png)

Hier legen Sie fest, wie Briefe und E-Mails des Vereins aussehen:

**Logo & Briefpapier**

- **Logo** (JPG oder PNG, max. 5 MB): erscheint auf den Anmeldeseiten, in der E-Mail-Signatur und auf Listen.
- **Briefpapier** (PDF, max. 10 MB): Die erste Seite wird unter jeden Brief gelegt – Rundschreiben, Beitragsvorschreibungen und Rechnungen. Ohne Briefpapier werden Briefe auf weißem Papier erstellt.
- **Hochladen** bzw. **Ersetzen** speichert die Datei sofort, **Entfernen** löscht sie (nach Rückfrage). Im Testmodus können Dateien nicht geändert werden.

**Briefe**

- **Ort in der Datumszeile:** z. B. „Musterort, am 26.09.2026“. Leer lassen, um den Ort aus den Vereinsdaten zu verwenden.
- **Unterschrift 1** (steht im Brief links) und **Unterschrift 2** (rechts): jeweils **Funktion** (z. B. „Der Obmann“), **Name** (z. B. „MUSTER Max“) und optional ein Bild der **Unterschrift** (JPG/PNG). Unterschriften ohne Funktion und Name werden weggelassen.
- **Größe auf dem Brief:** Sobald ein Bild hinterlegt ist, stellen Sie mit dem Regler ein, wie hoch die Unterschrift gedruckt wird (5 bis 30 mm, üblich sind 11 mm). Die Vorschau darunter ändert sich sofort mit. Funktion und Name bleiben dabei an ihrem Platz: Eine größere Unterschrift ragt über den Text hinaus, wie von Hand unterschrieben. Der weiße Hintergrund des Bildes wird im Brief durchsichtig. Die Größe gilt für Rundschreiben, Vorschreibungen und Erinnerungen und für jede Unterschrift getrennt. Sehr breite Bilder verkleinert VEMA so weit, dass beide Unterschriften nebeneinander Platz haben.
- Mit **Speichern** übernehmen.

**E-Mail**

Leere Felder verwenden die Einstellungen des Servers.

- **Absender-Adresse** und **Absender-Name** (leer = Vereinsname).
- **Empfängergruppe für Geburtstags-Benachrichtigungen:** welche Empfängergruppe die automatischen Geburtstags-E-Mails erhält (Standard: „Vorstand“).
- **Eigener Mailserver (SMTP):** Damit VEMA E-Mails über Ihr eigenes Vereinspostfach verschickt, tragen Sie **Server**, **Port und Verschlüsselung**, **Benutzername** und **Passwort** ein (die Daten erhalten Sie von Ihrem E-Mail-Anbieter). Die **Absender-Adresse** muss zu diesem Postfach passen. Ohne Angaben verschickt VEMA über den eigenen Server. Ist Ihr Mailserver einmal nicht erreichbar, melden Rundschreiben und Rechnungen einen Fehler; Anmelde-Links, Codes und Passwort-Mails gehen trotzdem hinaus.
- **Gesendet-Ordner (IMAP):** Damit jede von VEMA versendete E-Mail auch im „Gesendet“-Ordner Ihres Vereinspostfachs landet, tragen Sie **Server**, **Port**, **Verschlüsselung**, **Benutzername**, **Passwort** und den Namen des **Gesendet-Ordners** ein (die Daten erhalten Sie von Ihrem E-Mail-Anbieter). Das Passwort wird verschlüsselt gespeichert; zum Behalten des gespeicherten Passworts das Feld leer lassen.
- **Speichern**, danach mit **Testmail an mich senden** den Versand und mit **Gesendet-Ordner testen** den Zugang zum Postfach prüfen. Beide Tests verwenden die gespeicherten Angaben.

> Alle Änderungen auf dieser Seite werden im Aktivitätsprotokoll festgehalten.

### 12.3 Benutzerverwaltung

![Benutzerverwaltung](bilder/35-benutzerverwaltung.png)

**Neuen Funktionär einladen:**

1. **+ Mitglied einladen** klicken.
2. Mitglied suchen und anklicken. Benutzername und E-Mail werden vorgeschlagen.
3. Optional **Admin-Rechte geben**.
4. **Benutzer anlegen & einladen** – die Person erhält eine Willkommens-E-Mail mit Benutzernamen, einem Link zum Festlegen des Passworts und einem Link zur Anmeldeseite (Text anpassbar unter Kommunikation → Templates, Vorlage „Willkommen – neuer Funktionärszugang“).

**In der Tabelle** können Sie per Klick:

- den **Status** zwischen *Aktiv* und *Gesperrt* umschalten (sich selbst kann man nicht sperren),
- die Rolle **Admin** / *Mitarbeiter* vergeben (der letzte Admin kann seine Rechte nicht verlieren),
- die Rolle **Kassier** vergeben oder entziehen,
- die Rolle **Homepage** vergeben oder entziehen (Kapitel 16.10),
- die Rolle **Zeugwart** vergeben oder entziehen (Kapitel 5.9; nur wenn die Materialverwaltung im Paket enthalten ist),
- die Rolle **Anwesenheit** vergeben oder entziehen (Kapitel 7.4; nur wenn die Vereinstermine im Paket enthalten sind),
- mit **Link erneut senden** eine neue Einladung bzw. einen Passwort-Link verschicken,
- bei einem Zugang mit Zwei-Faktor-Anmeldung („2FA: …“ unter dem Benutzernamen) diese mit **zurücksetzen** entfernen, etwa nach einem verlorenen Handy.

**Zwei-Faktor-Anmeldung für den Verein:** Oben auf der Seite machen Sie mit **Verpflichtend machen** die Zwei-Faktor-Anmeldung für alle Funktionäre zur Pflicht (Kapitel 2.5) und schalten sie mit **Ausschalten** wieder ab. Zugänge, die sie noch nicht eingerichtet haben, sind mit *2FA noch nicht eingerichtet* markiert. Der Plattform-Support (Anmeldung über vemat.at) ist davon ausgenommen.

**Login-E-Mail ändern:** Mit **ändern** neben der E-Mail-Adresse passen Sie die Adresse an, mit der sich der Funktionär anmeldet und an die Passwort-Links gehen. Ändern Sie beim Mitglied (Kapitel 5) die E-Mail-Adresse, die zugleich Login-E-Mail ist, zieht der Zugang automatisch nach; wird sie gelöscht, übernimmt der Zugang die nächste Adresse des Mitglieds. In beiden Fällen bekommt die **bisherige** Adresse einen Sicherheitshinweis. Steht die Login-E-Mail nicht (mehr) in den Mitgliedsdaten, zeigt die Tabelle den Hinweis *nicht in den Mitgliedsdaten*.

> **Vereine auf vemat.at:** Die Zahl der aktiven Vorstandszugänge hängt vom Paket ab. Ist sie erreicht, können keine weiteren Benutzer angelegt oder entsperrt werden – sperren Sie bei Bedarf einen nicht mehr benötigten Zugang.

### 12.4 Aktivitätsprotokoll

![Aktivitätsprotokoll](bilder/36-aktivitaetsprotokoll.png)

Das Protokoll zeigt, wer wann was getan hat – Anmeldungen, Änderungen an Mitgliedern, Einstellungen, Kassabuchungen, Rechnungen u. v. m. – mit Zeitpunkt, Akteur und IP-Adresse. Über das Auswahlfeld lässt sich nach Ereignisart filtern.

### 12.5 Testmodus

Im Testmodus können Funktionäre VEMA gefahrlos ausprobieren, z. B. zum Einschulen neuer Vorstandsmitglieder.

- Der Admin aktiviert in den Einstellungen **Testmodus für Benutzer verfügbar** und wählt, ob die Testdaten **jede Nacht automatisch** oder **nur manuell** auf den Live-Stand zurückgesetzt werden. **Jetzt auf Live-Stand zurücksetzen** kopiert die aktuellen Daten sofort in die Testumgebung.
- Funktionäre starten ihn über **Testmodus starten** in der Seitenleiste. Oben erscheint dann ein Banner „TESTMODUS – Änderungen betreffen nicht die Live-Daten“.
- Im Testmodus wird mit einer **Kopie** der Daten gearbeitet. **Alle E-Mails gehen ausschließlich an den Tester selbst** – Mitglieder bekommen nichts, auch keine Push-Benachrichtigungen.
- Mit **Testmodus verlassen** kehren Sie zu den echten Daten zurück.
- Nach einem VEMA-Update bringt sich die Testumgebung beim ersten Aufruf selbst auf den neuen Stand (neue Bereiche wie die Homepage stehen dann auch im Testmodus zur Verfügung); vorhandene Testdaten bleiben dabei erhalten. Klappt das ausnahmsweise nicht, verlässt VEMA den Testmodus mit einem Hinweis – dann die Testdaten einmal **auf den Live-Stand zurücksetzen**.

> **Tipp:** Offene Browser-Tabs aus dem jeweils anderen Modus zeigen nach dem Wechsel „Seite abgelaufen“ – das ist Absicht und verhindert, dass versehentlich in die falschen Daten geschrieben wird. Einfach die Seite neu laden.

### 12.6 Vorstandsfunktionen

Hier pflegen Sie die Liste der Funktionen, die Mitgliedern zugewiesen werden können (Kapitel 5.5). Neue Vereine starten mit allgemeinen Bezeichnungen (Obmann/Obfrau, Obmann-Stv., Schriftführer, Kassier mit Stellvertretern und Ausschussmitglied).

**Vorlage übernehmen:** Solange noch keine Funktion an Mitglieder vergeben ist, können Sie unten auf der Seite eine passende Vorlage wählen – **Allgemein**, **Schützengilde** (Oberschützenmeister … Schützenrat), **Musikkapelle** oder **Sportverein**. Die Vorlage ersetzt alle bisherigen Funktionen; danach lassen sie sich wie gewohnt anpassen.

- **+ Neue Funktion** legt eine weitere Funktion an (z. B. Jugendwart, Beirat); sie erscheint am Ende der Liste.
- **Bearbeiten** ändert die Bezeichnung. Die neue Bezeichnung gilt auch für bisherige Zuweisungen und den Funktionsverlauf.
- **↑ / ↓** bestimmen die Reihenfolge auf der Mitgliederseite und auf der Vereinshomepage.
- **Deaktivieren** blendet eine Funktion bei der Auswahl und auf der Homepage aus, ohne den Verlauf zu verlieren.
- **Löschen** ist nur möglich, solange die Funktion noch nie zugewiesen wurde – sonst bitte deaktivieren.

Beim Bearbeiten legen Sie außerdem fest:

- **Spitzenfunktion** – z. B. Obmann und Stellvertreter. Wer eine Spitzenfunktion hat, erhält keine automatische Rats-Funktion.
- **Erhält automatisch …** – wer diese Funktion übernimmt, wird zusätzlich der Rats-Funktion zugewiesen (z. B. Schriftführer, Kassier).
- **Ist die Rats-Funktion** – z. B. Schützenrat, Ausschuss oder Beirat. Es kann nur eine geben; wird sie einer anderen Funktion gegeben, verliert die bisherige das Kennzeichen.

### 12.7 Mitgliederfelder

Unter **Einstellungen → Mitgliederfelder** legen Admins eigene Angaben zu den Mitgliedern an, z. B. *Instrument*, *Verbandsnummer* oder *Trachtenträger* (ab Paket „Verein“).

- **Art:** Text, Zahl, Datum, Ja/Nein, Auswahlliste (genau ein Wert) oder **Mehrfachauswahl** (Checkboxen, mehrere Werte – z. B. mehrere Instrumente oder die Disziplinen Luftgewehr und Luftpistole). Auswahlmöglichkeiten tragen Sie eine pro Zeile ein. Sobald Werte erfasst sind, lässt sich die Art nicht mehr ändern und verwendete Auswahlmöglichkeiten nicht mehr entfernen.
- **Mitgliederportal:** *Nicht im Portal*, *Im Portal sichtbar* oder *Im Portal bearbeitbar* – dann können Mitglieder den Wert in ihrem Profil selbst pflegen.
- **↑ / ↓** bestimmen die Reihenfolge, **Deaktivieren** blendet ein Feld aus, ohne die Werte zu verlieren. **Löschen** entfernt das Feld samt aller Werte.
- **Auch in der Online-Anmeldung abfragen:** Das Feld erscheint im Anmeldeformular (Kapitel 12.8); der Wert wird bei der Freigabe übernommen.
- **Platzhalter:** Jedes Feld hat einen Platzhalter wie `{{feld_instrument}}`, der in Rundschreiben, Beitragsvorschreibungen, Erinnerungen und der Willkommens-E-Mail durch den Wert des Mitglieds ersetzt wird.

Die Felder erscheinen beim Mitglied unter **Weitere Angaben**, als Spalte und Filter in der Mitgliederliste und im Excel-Export. Bei einer Mehrfachauswahl werden die gewählten Werte mit Komma getrennt angezeigt; der Filter findet alle Mitglieder, bei denen der gewählte Wert angehakt ist.

### 12.8 Online-Anmeldung

Unter **Einstellungen → Online-Anmeldung** richten Admins das Anmeldeformular für neue Mitglieder ein (in allen Paketen enthalten):

- **Online-Anmeldung aktivieren** und den **Link zum Formular** kopieren, etwa für einen Button „Mitglied werden“ auf Ihrer Homepage. Auf der Vereinshomepage von VEMA führt auch die Adresse `/anmeldung` zum Formular.
- **Texte:** Die **Einleitung** steht oben im Formular (z. B. Höhe des Mitgliedsbeitrags), die **Datenschutzhinweise** unten. Beide erscheinen auch in der Beitrittserklärung (PDF).
- **Felder:** Anrede, Geburtsdatum, Adresse, Telefon und Ort der Unterzeichnung lassen sich ein- und ausblenden und als Pflicht markieren. Vorname, Nachname und E-Mail werden immer abgefragt. Das Beitrittsdatum ist fix der Tag der Anmeldung. Ergibt das Geburtsdatum ein Alter unter 18 Jahren, fragt das Formular nach der/dem Erziehungsberechtigten. Eigene Mitgliederfelder nehmen Sie mit der Option **Auch in der Online-Anmeldung abfragen** auf (Kapitel 12.7).
- **Mitgliedsarten:** z. B. *Ordentliches Mitglied* und *Unterstützendes Mitglied*, jeweils mit einem **Infotext**, der im Formular direkt darunter steht. **Beim Mitglied** legt fest, welche Kennzeichnung das Mitglied bei der Freigabe erhält.
- **Zustimmungen:** Checkboxen unter den Datenschutzhinweisen, z. B. zur Datenverarbeitung oder zur Veröffentlichung von Fotos. Als **Pflicht** markierte müssen angehakt werden.
- **Unterschrift verlangen:** Das Formular zeigt ein Feld, in dem mit Finger oder Maus unterschrieben wird.
- **Spam-Schutz:**
  - **E-Mail-Bestätigung:** Die Anmeldung erscheint erst, wenn der Link in der Bestätigungs-E-Mail angeklickt wurde (72 Stunden gültig).
  - **Captcha:** Eine Sicherheitsprüfung von Cloudflare Turnstile beim Absenden; die Anmeldung erscheint sofort. Erwähnen Sie den Dienst in den Datenschutzhinweisen.
  - **Beides** kombiniert die zwei Verfahren.

  Zusätzlich sind unsichtbare Fallen für Bots und eine Begrenzung auf wenige Anmeldungen pro Stunde je Anschluss immer aktiv. Captcha ist nur wählbar, wenn es auf dem Server eingerichtet ist.
- **Benachrichtigung an:** E-Mail-Adressen, die bei jeder neuen Anmeldung informiert werden (leer: alle Administratoren). Der Antragsteller erhält eine Eingangsbestätigung mit seinen Angaben.

Die Bearbeitung der Anmeldungen ist in Kapitel 5.10 beschrieben.

### 12.9 Push-Benachrichtigungen und App

VEMA lässt sich wie eine App auf Handy oder Computer installieren und kann Push-Benachrichtigungen schicken – auch wenn VEMA gerade nicht geöffnet ist.

- **Installieren:** Am Android-Handy oder im Chrome/Edge-Browser bietet der Browser **App installieren** bzw. **Zum Startbildschirm hinzufügen** an. Am iPhone/iPad in Safari auf **Teilen → Zum Home-Bildschirm** tippen. Das Symbol zeigt Ihr Vereinslogo.
- **Aktivieren:** Unten links unter **🔔 Benachrichtigungen** auf **Auf diesem Gerät aktivieren** tippen und die Nachfrage des Browsers erlauben. Jedes Gerät wird einzeln aktiviert; am iPhone/iPad geht das nur in der installierten App.
- **Kategorien:** Für Funktionäre gibt es **Verwaltung** (neue Online-Anmeldungen, Diensttausche, die auf Freigabe warten – an alle Administratoren). Mit **Testnachricht senden** prüfen Sie, ob alles funktioniert.

Mitglieder richten Push-Benachrichtigungen im Mitgliederbereich selbst ein (Kapitel 13.10).

---

## 13. Der Mitgliederbereich

Im Mitgliederbereich können sich **alle Mitglieder** selbst anmelden – ganz ohne Passwort.

### 13.1 Anmeldung per E-Mail

![Mitglieder-Login](bilder/03-mitglieder-login.png)

1. Die Anmeldeseite des Mitgliederbereichs öffnen (auf der normalen Anmeldeseite **Zum Mitglieder-Login**).
2. Die **E-Mail-Adresse** eingeben, die im Verein hinterlegt ist.
3. **Anmeldung per E-Mail anfordern** klicken.
4. In der E-Mail auf den Link klicken – oder den sechsstelligen **Code** aus der E-Mail auf der Anmeldeseite eingeben.

**App am Home-Bildschirm:** Hier immer den **Code** verwenden. Am iPhone und iPad öffnet sich der Link in Safari, und die App bekommt davon nichts mit.

**Angemeldet bleiben:** Mitglieder bleiben auf ihrem Gerät angemeldet, bis sie sich abmelden. Nach einem verlorenen oder verkauften Handy meldet das Mitglied unter **Mein Profil** mit **Andere Geräte abmelden** alle übrigen Geräte ab. Wird ein Mitglied inaktiv oder seine E-Mail-Adresse entfernt, endet der Zugang von selbst.

> Link und Code sind **30 Minuten gültig** und funktionieren je **einmal**. Pro E-Mail-Adresse können innerhalb von 10 Minuten höchstens 3 E-Mails angefordert werden. Kommt keine E-Mail an, bitte den Spam-Ordner prüfen – und beim Verein nachfragen, ob die richtige Adresse hinterlegt ist.

**Familien mit gemeinsamer E-Mail-Adresse:** Sind mehrere aktive Mitglieder mit derselben Adresse gespeichert, erscheint nach dem Login die Auswahl **Profil auswählen**. VEMA merkt sich das zuletzt gewählte Profil auf dem Gerät. Über **Profil wechseln** kann jederzeit zwischen den Profilen gewechselt werden.

### 13.2 Mein Profil

![Mein Profil](bilder/40-portal-profil.png)

Ganz oben können Mitglieder unter **Profilbild** mit **Foto hochladen** bzw. **Foto ändern** ein eigenes Bild wählen und den Ausschnitt selbst festlegen (wie in Kapitel 5.3 beschrieben) oder es mit **Foto entfernen** löschen. Der Vorstand sieht das Bild auf der Mitgliedsseite.

Mitglieder können Vorname, Nachname, Straße, PLZ und ihre **Telefonnummern** selbst aktualisieren und mit **Änderungen speichern** sichern. Der Ort ergibt sich aus der PLZ. E-Mail-Adresse und Geburtsdatum können nur vom Verein geändert werden.

### 13.3 Meine Beiträge

![Meine Beiträge](bilder/41-portal-beitraege.png)

Übersicht aller Mitgliedsbeiträge mit Betrag, Zahlungsstatus und Fälligkeit. Versendete Vorschreibungen und Erinnerungen können direkt als PDF geöffnet werden.

**Lastschrift:** Bietet der Verein SEPA-Lastschrift an, kann das Mitglied unter **Meine Beiträge** mit **Lastschrift erteilen** selbst ein Mandat erteilen: Kontoinhaber und IBAN eingeben, den Mandatstext bestätigen – fertig. **Konto ändern** erteilt ein neues Mandat, **Widerrufen** beendet es. Beiträge im laufenden Einzug sind als *Wird per Lastschrift eingezogen* markiert.

### 13.4 Meine Rundschreiben

![Meine Rundschreiben](bilder/42-portal-rundschreiben.png)

Alle Rundschreiben, die das Mitglied erhalten hat, als PDF – inklusive Anhängen.

### 13.5 Mein Dienstplan

![Meine Dienste](bilder/43-portal-dienste.png)

- **Anstehende** und **vergangene Dienste** auf einen Blick.
- **Kalender-Abo:** siehe 13.7.
- **Dienste freigeben:** siehe unten.
- **Dienste tauschen oder abgeben:** siehe unten.
- **E-Mail-Erinnerung:** Ist der Schalter aktiv (Standard), erhält das Mitglied **2 Tage vor jedem Dienst** eine Erinnerung per E-Mail.

**Dienste freigeben:** Unter **Meine Dienste freigeben** sucht das Mitglied ein anderes aktives Mitglied nach **Name** oder **E-Mail-Adresse** und klickt auf **Freigeben** – z. B. damit der Partner oder die Eltern die Dienste im eigenen Kalender sehen. Freigegeben werden nur Datum, Uhrzeit und Bezeichnung der Dienste. **Freigabe beenden** nimmt sie jederzeit zurück.

Wer Dienste freigegeben bekommt, sieht sie unter **Mit mir geteilte Dienste** und entscheidet pro Mitglied:

- **In meinem Kalender-Abo** (Schalter): Die Dienste erscheinen im eigenen Abo als „Dienst von Anna Huber: …“.
- **Eigener Abo-Link:** ein separater Link nur mit den Diensten dieses Mitglieds, z. B. als eigener Kalender mit eigener Farbe. **Link erneuern** macht den alten Link ungültig.
- **Entfernen** löscht die Freigabe auch auf dieser Seite.

Endet die Freigabe oder tritt das Mitglied aus, verschwinden die Dienste beim nächsten Abgleich aus dem Kalender; der eigene Link funktioniert dann nicht mehr.

**Dienste tauschen oder abgeben:** Bei jedem anstehenden Dienst gibt es den Button **Tauschen / abgeben** (sofern der Verein die Funktion aktiviert hat und die Frist noch nicht abgelaufen ist):

- **Abgeben:** Jemand anderer übernimmt den Dienst. Die Anfrage geht an **alle im Dienstplan** – wer zuerst annimmt, übernimmt – oder an eine bestimmte Person.
- **Tauschen:** Das Mitglied wählt eine Person aus dem Dienstplan und einen ihrer Dienste; beide Dienste wechseln.

Optional kann eine kurze Nachricht mitgeschickt werden. Die angefragten Mitglieder erhalten eine E-Mail und sehen die Anfrage unter **Tauschanfragen** mit **Übernehmen** bzw. **Tauschen** und **Ablehnen**. Hinweise wie eine eingetragene Abwesenheit oder ein weiterer Dienst am selben Tag werden gelb angezeigt, verhindern den Tausch aber nicht. Eigene Anfragen lassen sich mit **Zurückziehen** zurücknehmen, solange sie offen sind.

Nach der Annahme wird der Dienstplan sofort angepasst – oder, falls der Verein das eingestellt hat, nach dessen Freigabe. Das anfragende Mitglied wird jeweils per E-Mail informiert.

### 13.6 Termine

![Termine im Mitgliederbereich](bilder/51-portal-termine.png)

Unter **Termine** sehen Mitglieder die anstehenden Vereinstermine – zunächst die nächsten fünf, mit **Mehr anzeigen** weitere. Termine aus externen Kalendern tragen ein Etikett mit dem Namen des Kalenders (z. B. „Termine Landesverband“).

- Mit **Zusagen** bzw. **Absagen** melden sich Mitglieder zurück. Die gewählte Antwort steht beim Termin („Zugesagt“ / „Abgesagt“) und kann bis zum Termin jederzeit geändert werden.
- Bei reinen Informationsterminen gibt es keine Knöpfe.
- Termine, die der Verein nur für bestimmte Mitglieder freigegeben hat, sehen auch nur diese.
- Hat der Verein **Kategorien** angelegt (Kapitel 7.6), steht oben **Was interessiert dich?**. Abgewählte Kategorien verschwinden aus der Terminliste und aus dem Kalender-Abo. Mit **Alle anzeigen** über der Liste sind sie vorübergehend wieder da. Termine ohne Kategorie, persönlich freigegebene und zugesagte Termine bleiben immer sichtbar. Für abgewählte Kategorien kommt auch keine Push-Nachricht über neue Termine.
- Erfasst der Verein die Anwesenheit (Kapitel 7.4), steht darunter **Meine Anwesenheit** mit der Quote des laufenden Jahres und den letzten erfassten Terminen („Anwesend“ / „Nicht anwesend“).

### 13.7 Kalender-Abo

Auf den Seiten **Mein Dienstplan** und **Termine** steht derselbe persönliche **Kalender-Abo-Link**. Mit **Zum Kalender hinzufügen** wird er in Google Kalender, Apple Kalender oder Outlook abonniert und aktualisiert sich danach automatisch.

Das Abo enthält:

- alle eigenen **Dienste**,
- **Dienste anderer Mitglieder**, die sie freigegeben haben und für die der Schalter **In meinem Kalender-Abo** aktiv ist (13.5),
- alle **Vereinstermine**, die das Mitglied sehen darf – außer solchen, für die es **abgesagt** hat oder deren **Kategorie** es abgewählt hat (13.6),
- Termine **externer Kalender** nur, wenn das Mitglied sie einschaltet: Auf der Seite **Termine** gibt es dafür unter **Weitere Kalender ins Abo übernehmen** pro Kalender einen Schalter (standardmäßig aus). In der Terminliste des Mitgliederbereichs stehen diese Termine auch ohne den Schalter. Abgewählte Kategorien fehlen auch hier.

Am besten wählt das Mitglied zuerst aus, was es interessiert, und fügt den Link danach am Handy hinzu. Die Auswahl lässt sich jederzeit ändern: Der Link bleibt gleich, das Handy übernimmt die Änderung beim nächsten Abgleich.

**Link erneuern** macht den alten Link ungültig (z. B. wenn er versehentlich weitergegeben wurde). Danach muss der neue Link im Kalender neu abonniert werden.

![Mitgliederbereich am Smartphone](bilder/44-portal-mobil.png)

### 13.8 Meine Dokumente

Unter **Meine Dokumente** findet das Mitglied Unterlagen, die der Verein für es freigegeben hat – etwa die eigene Beitrittserklärung. Sie lassen sich **ansehen** (PDF und Bilder) und **herunterladen**. Beitragsschreiben und Rundschreiben stehen weiterhin unter **Meine Beiträge** bzw. **Meine Rundschreiben**.

### 13.9 Mein Material

Hat der Verein einem Mitglied Material ausgegeben (z. B. Tracht oder Instrument), erscheint im Mitgliederbereich der Punkt **Mein Material**. Dort steht, was das Mitglied seit wann hat und bis wann es zurückzugeben ist, darunter frühere, bereits zurückgegebene Stücke. Ändern kann das Mitglied hier nichts – dafür ist der Zeugwart zuständig.

### 13.10 Benachrichtigungen aufs Handy

Unter **🔔 Benachrichtigungen** (unten links) aktiviert das Mitglied Push-Benachrichtigungen für das aktuelle Gerät. Am iPhone/iPad muss der Mitgliederbereich dafür zuerst über **Teilen → Zum Home-Bildschirm** als App installiert werden.

Einzeln ein- und ausschaltbar (gilt für alle Geräte):

- **Dienste:** Erinnerung 2 Tage vor einem Dienst (wenn die E-Mail-Erinnerung aktiv ist), neue Einteilungen sowie Tauschanfragen und Antworten darauf.
- **Termine:** neue Vereinstermine und Änderungen von Zeit oder Ort bei Terminen, für die zugesagt wurde.
- **Rundschreiben & Dokumente:** neue Rundschreiben und neue, für das Mitglied freigegebene Dokumente.

Ein Tipp auf die Benachrichtigung öffnet die passende Seite im Mitgliederbereich.

---

## 14. Automatische Abläufe im Hintergrund

VEMA erledigt einige Aufgaben selbstständig:

| Was | Wann | Details |
|---|---|---|
| **Geburtstags-Erinnerung** | täglich 7:00 Uhr | Bei runden und halbrunden Geburtstagen aktiver Mitglieder erhält die eingestellte Empfängergruppe (Standard **„Vorstand“**) eine E-Mail – die Empfänger stehen im BCC. |
| **Monatliche Geburtstagsliste** | am 1. jedes Monats, 6:30 Uhr | PDF-Liste aller Geburtstage des Monats an dieselbe Gruppe, ebenfalls im BCC. |
| **Material-Erinnerung** | montags 7:15 Uhr | Admins und Zeugwarte erhalten eine Sammel-Mail mit fälligen Prüfungen und überfälligen Rückgaben – nur wenn seit der letzten Erinnerung etwas Neues fällig wurde (Kapitel 5.9). |
| **Unbestätigte Online-Anmeldungen löschen** | täglich 3:40 Uhr | Anmeldungen, deren E-Mail-Adresse nach 7 Tagen nicht bestätigt ist, werden gelöscht (Kapitel 5.10). |
| **Dienst-Erinnerung** | täglich 7:00 Uhr | Helfer mit Dienst in 2 Tagen erhalten eine E-Mail (sofern nicht abgeschaltet und E-Mail vorhanden). |
| **Externe Kalender abgleichen** | stündlich | Termine aller aktiven externen Kalender werden übernommen (Kapitel 7.5). |
| **Beiträge per E-Mail abrufen** | alle 5 Minuten | Berechtigte Mails im Beitrags-Postfach werden zu Homepage-Entwürfen (Kapitel 16.6). |
| **Testdaten zurücksetzen** | nachts (Standard 3:00 Uhr) | nur wenn in den Einstellungen „Jede Nacht automatisch“ gewählt ist |
| **Zahlungsverzug prüfen** | täglich 7:30 Uhr (nur vemat.at) | 14 Tage nach einer fehlgeschlagenen Abbuchung gilt das Paket Starter (Kapitel 15.4) |
| **Gelöschte Vereine entfernen** | täglich 4:15 Uhr (nur vemat.at) | 14 Tage nach dem Löschantrag werden alle Daten des Vereins endgültig gelöscht (Kapitel 15.6) |
| **Hinweise zu Testphase, Lizenz und Verlängerung** | täglich (nur vemat.at) | E-Mail an die Kontaktadresse des Vereins vor Ende der Testphase, vor Ablauf der Lizenz bzw. 30 Tage vor der Verlängerung eines Jahrespakets (Kapitel 15.3 und 15.4) |

Alle von VEMA versendeten E-Mails werden zusätzlich im **„Gesendet“-Ordner** des Vereinspostfachs abgelegt, sodass der Schriftverkehr vollständig nachvollziehbar bleibt (Einrichtung siehe Kapitel 12.2).

---

## 15. VEMA auf vemat.at: Registrierung, Pakete und Testphase

Dieses Kapitel betrifft nur Vereine, die VEMA über die Plattform **vemat.at** nutzen. Preise, AGB und Datenschutzerklärung finden Sie auf **vemat.at**.

### 15.1 Verein registrieren

![Verein registrieren auf vemat.at](bilder/52-verein-registrieren.png)

1. Auf **app.vemat.at/registrieren** (oder über **Kostenlos registrieren** auf vemat.at) das Formular ausfüllen:
   - **Name des Vereins**
   - **Adresse eures Vereins** – daraus wird die eigene Adresse, z. B. `musikverein-musterdorf.vemat.at`. VEMA schlägt sie aus dem Vereinsnamen vor. Erlaubt sind 3 bis 40 Zeichen: Kleinbuchstaben, Ziffern und Bindestriche (nicht am Anfang oder Ende).
   - **Dein Name** und **Deine E-Mail-Adresse** – mit dieser Adresse melden Sie sich später als Administrator an.
   - Häkchen bei den **AGB** und der **Datenschutzerklärung**.
2. **Kostenlos registrieren** klicken. Sie erhalten eine E-Mail „Registrierung bei VEMA bestätigen“.
3. Den Link in der E-Mail öffnen (gültig **72 Stunden**) und **Verein jetzt einrichten** klicken. Das dauert einen Moment.
4. Anschließend legen Sie direkt Ihr **Passwort** fest. Zusätzlich kommt eine Willkommens-E-Mail mit der Adresse des Vereins.

Danach melden Sie sich unter der Adresse Ihres Vereins mit Ihrer **E-Mail-Adresse als Benutzername** an. Vereinsname und E-Mail-Adresse sind in den Einstellungen bereits eingetragen; weitere Funktionäre laden Sie über die Benutzerverwaltung ein (Kapitel 12.3).

> Nicht bestätigte Registrierungen werden nach 72 Stunden gelöscht – die Adresse ist dann wieder frei. Kommt keine E-Mail an, bitte auch im Spam-Ordner nachsehen.

### 15.2 Pakete

Jedes Paket enthält alles aus den kleineren Paketen. **Mitglieder, Beiträge, Kassabuch und Rundschreiben** sind in jedem Paket enthalten.

| Paket | Aktive Mitglieder | Vorstandszugänge | zusätzlich enthalten |
|---|---|---|---|
| **Starter** (kostenlos) | bis 10 | 1 | – |
| **Basis** | bis 50 | 2 | Belegablage im Kassabuch, Eigene Vorlagen & Briefpapier |
| **Verein** | bis 150 | 3 | Dienstplan, Rechnungen, Empfängergruppen & externe Kontakte, Vereinstermine, Vereinshomepage mit News |
| **Verein Plus** | bis 500 | 10 | Mitgliederportal, Aktivitätsprotokoll, Testmodus |
| **Großverein / Verband** | unbegrenzt | unbegrenzt | alles (individuelles Angebot) |

Gezählt werden nur **aktive** Mitglieder und **nicht gesperrte** Vorstandszugänge.

**Was passiert, wenn etwas nicht im Paket enthalten ist?** Menüpunkte und Bereiche der Funktion werden ausgeblendet. Ruft jemand die Seite trotzdem auf, erscheint z. B. „„Dienstplan“ ist in eurem Paket „Basis“ nicht enthalten (ab Paket „Verein“).“ Mitglieder sehen im Mitgliederbereich eine entsprechende Hinweisseite. Ist eine Grenze erreicht, weist VEMA beim Anlegen darauf hin (Kapitel 5.2 und 12.3).

Welches Paket gebucht ist, was enthalten ist und wie viel davon genutzt wird, sehen Admins unter **Einstellungen → Vereinseinstellungen** im Kasten **Paket**. **Paket buchen** führt zur Buchung (Kapitel 15.4).

### 15.3 Testphase und Lizenz

- Nach der Einrichtung können Sie **30 Tage lang alle Funktionen kostenlos testen** – ohne Zahlungsdaten. Dabei gelten mindestens die Grenzen von „Verein Plus“ (500 Mitglieder, 10 Vorstandszugänge).
- Admins sehen währenddessen oben einen Hinweis „Testphase mit allen Funktionen: noch … Tage (bis …), danach Paket …“.
- Eine Woche und einen Tag vor Ende sowie nach Ende der Testphase erhält die Kontakt-E-Mail-Adresse des Vereins eine Erinnerung.
- Nach der Testphase geht es im gebuchten Paket weiter – ohne Buchung im kostenlosen **Starter**-Paket. **Alle Daten bleiben erhalten**; Funktionen außerhalb des Pakets sind nur ausgeblendet und mit einem größeren Paket sofort wieder da.
- Online gebuchte Pakete verlängern sich von selbst (Kapitel 15.4). Bei individuell vereinbarten Lizenzen kommt 30 und 7 Tage vor Ablauf eine Erinnerung; zum Verlängern einfach auf diese E-Mail antworten.
- Ist eine solche Lizenz abgelaufen oder der Zugang gesperrt, zeigt die Adresse des Vereins nur noch einen entsprechenden Hinweis. Die Lizenz gilt bis einschließlich zum Ablaufdatum.

### 15.4 Paket buchen und bezahlen

*Nur für Admins.* Unter **Einstellungen → Paket & Bezahlung** buchen Sie die Pakete Basis, Verein und Verein Plus. Für Großverein und Verband erstellen wir ein Angebot.

1. **Jährlich** oder **Monatlich** wählen; bei jährlicher Zahlung ist der Preis pro Monat günstiger. Alle Preise verstehen sich zuzüglich 20 % USt.
2. Paket wählen. Ist es für die aktuelle Mitgliederzahl zu klein, weist VEMA darauf hin.
3. Bestätigen, dass der Verein seinen Sitz in Österreich hat, und **Weiter zur Bezahlung** klicken.
4. Beim Zahlungsanbieter **Stripe** mit **Karte** oder per **SEPA-Lastschrift** bezahlen und die Rechnungsadresse angeben. VEMA speichert keine Karten- oder Kontodaten.

Das Paket ist kurz danach freigeschaltet, auch bei Lastschrift, obwohl die Abbuchung dort einige Werktage dauert. Buchen Sie während der Testphase, läuft diese weiter und es wird erst an ihrem Ende abgebucht. Endet die Testphase in den nächsten zwei Tagen, wird sofort abgebucht; die Seite zeigt das vor der Buchung an. Die Rechnung erhalten Sie per E-Mail.

Über **Zahlungsart, Paketwechsel, Kündigung** ändern Sie später alles selbst:

- Ein **größeres Paket** gilt sofort und wird anteilig verrechnet.
- Ein **kleineres Paket** gilt ab dem Ende der bezahlten Laufzeit.
- Eine **Kündigung** gilt ab dem Ende der bezahlten Laufzeit. Danach geht es im kostenlosen Paket Starter weiter, alle Daten bleiben erhalten.

Endet ein Paket ausnahmsweise schon vor dem Ende der Laufzeit, etwa nach einem Widerruf, informieren wir die Kontaktadresse des Vereins per E-Mail.

**Jahrespakete** verlängern sich um ein weiteres Jahr, wenn Sie nicht kündigen. 30 Tage vorher erinnern wir die Kontaktadresse des Vereins per E-Mail daran.

**Vertrag widerrufen:** Verbraucher können ein online gebuchtes Paket binnen 14 Tagen ohne Angabe von Gründen widerrufen. Der Link **Vertrag widerrufen** steht unten auf der Seite „Paket & Bezahlung“ und auf den Seiten von app.vemat.at; eine Anmeldung ist dafür nicht nötig. Prüfen Sie Ihre Angaben und klicken Sie **Widerruf bestätigen**. Den Eingang bestätigen wir sofort per E-Mail.

**Abbuchung fehlgeschlagen?** Der Verein erhält eine E-Mail und Admins sehen einen Hinweis in VEMA. Sie haben **14 Tage** Zeit, die Zahlungsart zu prüfen. Danach gilt das Paket Starter, bis Sie wieder ein Paket buchen.

### 15.5 Neuigkeiten

Über neue Funktionen informiert VEMA die Administratoren des Vereins direkt in der App: Im Menü unten steht **Neuigkeiten** mit der Anzahl ungelesener Beiträge, das Dashboard zeigt einen Hinweis. Beim Öffnen der Seite gelten alle Neuigkeiten als gelesen; neue sind bis zum nächsten Besuch mit **neu** markiert. Wichtige Neuigkeiten kommen zusätzlich per E-Mail an die Kontaktadresse des Vereins.

### 15.6 Verein löschen

*Nur für Admins.* Möchten Sie VEMA nicht mehr verwenden, löschen Sie den Verein unter **Einstellungen → Verein löschen** selbst.

1. Laden Sie vorher alles herunter, was Sie noch brauchen, z. B. Kassabuch, Belege, Rechnungen und die Mitgliederliste. Für die Buchhaltung gelten oft mehrjährige Aufbewahrungspflichten.
2. Geben Sie zur Bestätigung die Adresse des Vereins (den Teil vor `.vemat.at`) und Ihr Passwort ein und klicken Sie **Verein löschen**.
3. Der Zugang ist sofort für alle gesperrt, auch der Mitgliederbereich und die Homepage.

**Doch nicht löschen?** Die Kontaktadresse des Vereins und alle Admins erhalten eine E-Mail mit einem Link. Damit stellen Sie den Verein **14 Tage** lang mit allen Daten wieder her. Danach werden alle Daten **endgültig gelöscht**; auch der Support kann sie nicht zurückholen.

Ein laufendes Paket wird gekündigt und nicht mehr verlängert, bereits bezahlte Zeit wird nicht erstattet. Stellen Sie den Verein wieder her, solange das Paket noch läuft, wird auch die Kündigung zurückgenommen. War ein Wechsel auf ein kleineres Paket vorgemerkt, muss er danach neu gewählt werden.

> Im Testmodus ist das Löschen gesperrt. Daten zu Rechnungen für das VEMA-Paket müssen gesetzlich aufbewahrt werden; in Sicherungskopien des Servers verschwinden die Daten, sobald diese ablaufen.

### 15.7 Updates

Neue Versionen spielt der Betreiber für alle Vereine gleichzeitig ein. Währenddessen ist VEMA kurz nicht erreichbar und zeigt eine Wartungsseite.

- **Vor dem Update** erscheint oben auf jeder Seite ein gelber Hinweis mit der Uhrzeit. Speichern Sie bis dahin Ihre Eingaben.
- **Während des Updates** lassen Sie eine offene Seite einfach stehen und laden Sie sie nicht neu. Ihre Eingaben bleiben erhalten, das Speichern ist solange gesperrt.
- **Nach dem Update** meldet der Hinweis, dass Sie wieder speichern können. Laden Sie die Seite danach neu, damit Sie die neue Version sehen.

> Bereits gespeicherte Daten sind von einem Update nicht betroffen.

---

## 16. Vereinshomepage

*Nur für Admins und Benutzer mit der Rolle **Homepage**.* Bei Vereinen auf vemat.at ab Paket „Verein“.

VEMA erstellt aus Ihren Inhalten eine öffentliche Homepage für den Verein. Sie wählen eine von vier Vorlagen und schreiben News-Beiträge direkt in VEMA – ohne zusätzliches Programm. Alle Einstellungen finden Sie im Menü unter **Homepage**.

Die Homepage besteht aus diesen Seiten:

| Seite | Inhalt |
|---|---|
| **Start** | Überschrift, Begrüßungstext und Titelbild, darunter die neuesten Beiträge (Vorlage „Verein“ zusätzlich Ankündigung, Kacheln und Kennzahlen, Kapitel 16.5) |
| **News** | alle veröffentlichten Beiträge, neueste zuerst, mit Filter nach Jahr |
| **Termine** | kommende öffentliche Vereinstermine nach Monat, darunter einklappbar die vergangenen der letzten zwölf Monate; auf der Startseite zusätzlich „Nächste Termine“ (drei Stück) |
| **Über uns** | freier Text und Abschnitte (nur sichtbar, wenn etwas eingetragen ist, Kapitel 16.4) |
| **Vorstand** | automatisch aus den aktuellen Vorstandsfunktionen der Mitglieder (Kapitel 5.5) |
| **Kontakt** | Anschrift, E-Mail, Telefon und WhatsApp-Community aus den Vereinseinstellungen |
| **Eigene Seiten** | z. B. Impressum, Datenschutz, Training, „Mitglied werden“ – auch aus Abschnitten aufgebaut |

### 16.1 Gestaltung und Einstellungen

Unter **Homepage → Gestaltung**:

1. **Vorlage** wählen:
   - **Klassisch** – ruhig und seriös, Serifenschrift, News als Liste.
   - **Modern** – hell und luftig, großes Titelbild, News als Karten.
   - **Sportlich** – kräftig, dunkler Kopfbereich, große News-Kacheln.
   - **Verein** – frisch und übersichtlich: Titelbild mit Farbverlauf, Ankündigung, Info-Kacheln, News-Karten, Kennzahlen, farbige Seitenköpfe und eine ausführliche Fußzeile. Die zusätzlichen Inhalte pflegen Sie unter **Homepage → Inhalte** (Kapitel 16.5).
2. **Hauptfarbe** und **Akzentfarbe** festlegen, z. B. die Vereinsfarben. Die Akzentfarbe hebt Datum, aktiven Menüpunkt und Seitenköpfe hervor (Vorlage „Verein“). Die Vorschaubilder der Vorlagen zeigen beide sofort.
3. Unter **Startseite** **Überschrift**, **Begrüßungstext** und **Titelbild** eintragen. Das Titelbild wird beim Hochladen gespeichert.
4. Unter **Seiten & Daten** festlegen, ob **Kontaktseite**, **Vorstand** und **Termine** erscheinen und ob die Vorstandsseite **Profilbilder** zeigt.
5. Den Text für **Über uns** schreiben.
6. **Einstellungen speichern**.

Das Vereinslogo kommt automatisch aus den Vereinseinstellungen (Kapitel 12).

> **Datenschutz:** Auf der Vorstandsseite stehen nur Name und Funktion. Profilbilder erscheinen nur, wenn Sie **Mit Profilbildern** einschalten. Tun Sie das erst, wenn alle Vorstandsmitglieder der Veröffentlichung ihres Fotos zugestimmt haben.

**Veröffentlichen:** Solange **Homepage ist öffentlich erreichbar** ausgeschaltet ist, sehen nur angemeldete Homepage-Verantwortliche die Seiten. Oben erscheint dann ein gelber Hinweis „Vorschau“. Über **Homepage ansehen** öffnen Sie die Homepage in einem neuen Fenster.

*[Abbildung folgt: Homepage → Gestaltung mit den vier Vorlagen]*

### 16.2 Beiträge schreiben

Unter **Homepage → Beiträge** sehen Sie alle Beiträge mit Status, Datum und Anzahl der Bilder. Mit den Filtern **Veröffentlicht** und **Entwürfe** grenzen Sie die Liste ein.

1. **Neuer Beitrag** klicken.
2. **Titel** eingeben. Die **Adresse** (z. B. `/news/sommerfest-2026`) schlägt VEMA vor; Sie können sie ändern.
3. Optional einen **Kurztext** eintragen. Er erscheint in der Übersicht und in Suchmaschinen. Ohne Kurztext nimmt VEMA den Anfang des Beitrags. Eigenen Titel und eigene Beschreibung für Google tragen Sie unter **Suchmaschinen (Google)** ein (Kapitel 16.9).
4. Den **Text** schreiben: Überschriften, fett/kursiv, Links, Zitate und Aufzählungen. Tabellen, Bilder oder Videos fügen Sie als HTML ein (siehe unten).
5. Unter **Bildergalerie** **Bilder auswählen** (JPG, PNG oder WebP, je max. 10 MB, mehrere auf einmal).
6. Optional unter **Downloads** **PDF auswählen**, z. B. eine Ergebnisliste (je max. 20 MB). Die Bezeichnung können Sie ändern.
7. **Status** wählen und **Beitrag anlegen** bzw. **Änderungen speichern**.

**Status und Veröffentlichungsdatum:**

- **Entwurf** – nur in VEMA sichtbar.
- **Veröffentlicht** ohne Datum – sofort auf der Homepage.
- **Veröffentlicht** mit Datum in der Zukunft – in der Liste als **Geplant** markiert und ab diesem Zeitpunkt automatisch sichtbar.

**Vorschau** zeigt den Beitrag im Design der Homepage, auch als Entwurf.

**HTML im Editor:** Alle Textfelder der Homepage (Beiträge, Seiten, Abschnitte, Hinweis-Popup, Über uns) können auch HTML:

- **`</>` in der Werkzeugleiste** fügt an der Cursorposition einen **HTML-Block** ein, z. B. eine Tabelle mit Ergebnissen oder den Einbettungscode eines YouTube-Videos (auf YouTube unter *Teilen → Einbetten*). Im Editor erscheint der Block als Vorschau mit gestricheltem Rahmen; **Doppelklick** bearbeitet oder entfernt ihn.
- **HTML-Quelltext** (rechts über dem Editor) zeigt den gesamten Text als HTML zum direkten Bearbeiten. Mit **Editor** wechseln Sie zurück; Teile, die der Editor nicht selbst darstellen kann, bleiben als HTML-Blöcke erhalten.

Erlaubt sind Tabellen, Bilder (Adresse mit `https://`), Bildunterschriften, Videos von YouTube und Vimeo, Google-Maps-Karten sowie Inline-Styles wie Farben, Ausrichtung, Abstände und Rahmen. YouTube-Videos werden automatisch im erweiterten Datenschutzmodus (youtube-nocookie.com) eingebunden. Skripte, Formulare, andere Einbettungen und Styles, die die Seite überdecken könnten, entfernt VEMA beim Speichern.

**Bildergalerie:** Das erste Bild ist das **Titelbild** des Beitrags. So tauschen Sie es nachträglich:

- bei einem Bild der Galerie auf **Als Titelbild** klicken, oder
- oben im Kasten **Titelbild** auf **Titelbild ersetzen** klicken und ein neues Bild hochladen.

Das bisherige Titelbild bleibt in beiden Fällen in der Galerie. Mit **↑** und **↓** ändern Sie die Reihenfolge, mit **Löschen** entfernen Sie ein Bild. Bildunterschriften werden mit **Änderungen speichern** übernommen. Bei einem neuen Beitrag werden die ausgewählten Bilder beim Anlegen gespeichert.

**Auf der Homepage** öffnet ein Klick auf ein Bild die Vollbild-Ansicht im selben Fenster. Mit den Pfeil-Buttons, den Pfeiltasten oder durch Wischen am Handy blättern Sie durch alle Bilder des Beitrags; **Esc** oder **×** schließt die Ansicht. Der Button oben rechts schaltet zusätzlich in den echten Vollbildmodus des Browsers. Dasselbe gilt für Bilder in Seitenabschnitten.

> **Umstieg von WordPress:** Beiträge einer bisherigen WordPress-Seite übernimmt ein Administrator des Servers einmalig mit `php artisan homepage:import-wordpress https://mein-verein.at` (mit `--dry-run` zuerst nur anzeigen). Übernommen werden Text, Titelbild, Bilder und verlinkte PDFs; bereits übernommene Beiträge werden übersprungen. Die alte Adresse jedes Beitrags wird gespeichert und später automatisch weitergeleitet (Kapitel 16.9) – den Import also **vor** dem Umstellen der Domain ausführen.

> **Hinweis:** Bilder werden beim Hochladen automatisch verkleinert und neu gespeichert. Dabei gehen versteckte Metadaten wie der Aufnahmeort (GPS) verloren – gewollt, aus Datenschutzgründen.

*[Abbildung folgt: Beitrag bearbeiten mit Bildergalerie]*

### 16.3 Eigene Seiten

Unter **Homepage → Seiten** legen Sie weitere Seiten an:

1. **Titel** eingeben. Die **Adresse** wird vorgeschlagen.
2. Optional eine **Überschrift im Seitenkopf** eintragen.
3. **Inhalt** schreiben – oder leer lassen und die Seite aus Abschnitten aufbauen (Kapitel 16.4).
4. **Reihenfolge** festlegen (kleine Zahlen zuerst).
5. **Im Menü anzeigen**: Ohne Häkchen erscheint die Seite nur als Link in der Fußzeile, z. B. das Impressum.
6. **Veröffentlicht** anhaken und **Seite anlegen**.

Die Adressen der festen Seiten (z. B. `news`, `vorstand`, `kontakt`) sind reserviert.

**Überschrift im Seitenkopf:** Bei der Vorlage „Verein“ steht über jeder Seite ein farbiger Kopf. Ohne Eintrag zeigt er den Titel, mit Eintrag steht der Titel klein darüber – z. B. Titel „Training“, Überschrift „Jeden Montag ab 18 Uhr“.

> **Hinweis:** Eine Homepage braucht in Österreich ein **Impressum** (Offenlegung nach Mediengesetz) und meist eine **Datenschutzerklärung**. Legen Sie beides als eigene Seiten an.

### 16.4 Seiten aus Abschnitten aufbauen

Eigene Seiten und „Über uns“ lassen sich aus **Abschnitten** zusammensetzen – wie mit einem Baukasten. Unter **Homepage → Seiten** klicken Sie bei einer Seite auf **Abschnitte**, für „Über uns“ auf **Abschnitte** in der grauen Zeile ganz oben.

1. Links unter **Abschnitt hinzufügen** den passenden Baustein wählen.
2. Rechts die Inhalte eintragen und **Abschnitt speichern**.
3. Mit **↑** und **↓** die Reihenfolge ändern, mit **Löschen** entfernen.

| Baustein | Wofür |
|---|---|
| **Text** | Überschrift und formatierter Text |
| **Text mit Bild** | Text neben einem Bild; das Bild steht wahlweise links oder rechts |
| **Zahlen-Kacheln** | bis zu vier Kacheln mit großer Zahl, Titel und Text, z. B. „8 – Elektronische Stände“ |
| **Text mit Info-Box** | Text mit hervorgehobener Box, z. B. Mitgliedsbeitrag „€ 40,– pro Saison“ mit Button zur Beitrittserklärung. Nummerierte Listen im Text erscheinen als Schritte mit Kreis-Nummern; der Rahmen der Box lässt sich abschalten |
| **Bild** | ein einzelnes Bild mit optionaler Überschrift und Bildunterschrift, Breite *Schmal*, *Normal* oder *Volle Breite*; ein Klick öffnet die Vollbild-Ansicht |
| **Bilderpaar** | zwei Bilder nebeneinander mit Bildunterschrift |
| **Aufruf mit Button** | kurzer Text mit Button, z. B. „Zum Mitgliederbereich“ |
| **Vorstand** | Tabelle „Funktion – Namen“, automatisch aus den aktuellen Vorstandsfunktionen (Kapitel 5.5). Hat jemand mehrere Funktionen, stehen sie in einer Zeile (z. B. „1. Schützenmeister & Kassier“); mehrere Personen mit derselben Funktion werden zusammengefasst |
| **Termine** | die nächsten öffentlichen Vereinstermine (Anzahl 1–10) mit Link zur Seite „Termine“ |
| **Titel mit Aufzählung** | Überschrift, optional ein Einleitungstext und Punkte mit fettem Stichwort und Text – als nummerierte Schritte, Punkte oder Häkchen (z. B. „So einfach geht’s“) |
| **Info-Box** | eigenständige Box mit Titel, großer Angabe, Text und Button; **Rahmen anzeigen** lässt sich abschalten, z. B. wenn nur ein Button erscheinen soll |
| **Zwei Spalten** | Rahmen für weitere Abschnitte links und rechts – z. B. links Text und Aufzählung, rechts eine Info-Box |

**Buttons** führen zu einem hochgeladenen **PDF**, zum **Mitgliederbereich** von VEMA oder zu einem **Link**. Links auf eigene Seiten der Homepage beginnen mit „/“, z. B. `/kontakt`.

**Grauer Hintergrund:** Damit heben sich aufeinanderfolgende Abschnitte voneinander ab (am besten abwechselnd setzen).

**Abschnitte in Spalten anordnen:**

1. Den Abschnitt **Zwei Spalten** hinzufügen und **Breite der Spalten** (gleich breit, links oder rechts breiter) sowie die **Ausrichtung** wählen.
2. In der Liste erscheinen darunter die Bereiche **Links** und **Rechts**. Dort mit **+ Abschnitt hinzufügen** die Inhalte anlegen.
3. Mit **↑** und **↓** die Reihenfolge innerhalb einer Spalte ändern, mit **⇄** einen Abschnitt in die andere Spalte legen.

Steht in einer Spalte nur ein Abschnitt und in der anderen mehrere, wird der einzelne automatisch vertikal mittig daneben ausgerichtet – z. B. eine Info-Box neben Text und Aufzählung. Abstand und grauer Hintergrund gelten für den ganzen Spalten-Abschnitt. Auf dem Handy stehen die Spalten untereinander. Wird der Spalten-Abschnitt gelöscht, werden alle Abschnitte darin mitgelöscht.

**Abstand:** Mit *Kein*, *Klein*, *Normal* oder *Groß* legen Sie fest, wie viel Platz über und unter einem Abschnitt bleibt – z. B. *Klein*, damit zwei Abschnitte enger zusammenrücken.

Der Inhalt einer Seite (bzw. der Text „Über uns“ unter **Gestaltung**) steht über den Abschnitten. Er kann auch leer bleiben.

*[Abbildung folgt: Seitenabschnitte bearbeiten]*

### 16.5 Inhalte der Vorlage „Verein“

Unter **Homepage → Inhalte** pflegen Sie die zusätzlichen Elemente der Vorlage „Verein“ (bei anderen Vorlagen bleiben sie unsichtbar):

- **Titelbereich:** eine Zeile über der Überschrift (z. B. „Sportschießen in Angerberg seit 1991“) und ein zweiter Button (z. B. „Probetraining“ → `/training`). Ohne Eintrag führt der zweite Button zur Kontaktseite.
- **Ankündigung:** großes Banner unter dem Titelbereich mit Kennzeichnung (z. B. „Einladung“), Titel, Text, Bild und Button. Ist ein PDF hochgeladen, öffnet der Button das PDF, sonst den eingetragenen Link. Bild und PDF werden sofort gespeichert.
- **Kacheln:** bis zu drei Kacheln mit kleiner Zeile, Titel, Text und Link. Sind alle leer, erscheinen automatisch Kacheln zu den Seiten im Menü.
- **Kennzahlen:** dunkle Leiste am Ende der Startseite mit bis zu vier Zahlen, z. B. „1991 – gegründet“.
- **Überschriften der Seitenköpfe** für News, Termine, Über uns, Vorstand und Kontakt sowie die **Bezeichnung der News im Menü** (z. B. „Aktuelles“).
- **Kontakt & Fußzeile:** ein Text auf der Kontaktseite, eine **Info-Spalte** (z. B. „Training – Jeden Montag ab 18:00 Uhr“; erscheint in der Fußzeile und als Karte auf der Kontaktseite) und der Link **Mitgliederbereich** in der Fußzeile.

Alle Änderungen mit **Inhalte speichern** übernehmen.

> **Tipp:** Soll der Vorstand wie auf vielen Vereinsseiten unter „Über uns“ stehen, schalten Sie unter **Gestaltung** die eigene Vorstandsseite aus und fügen bei „Über uns“ den Abschnitt **Vorstand** hinzu.

### 16.6 Beiträge per E-Mail

Beiträge lassen sich auch per E-Mail einreichen – praktisch für Trainer oder den Pressewart, die unterwegs Fotos vom Wettkampf schicken wollen. VEMA ruft dafür ein eigenes Postfach ab und legt jede berechtigte Mail als **Entwurf** an.

**Einrichten (Admin)** unter **Homepage → Per E-Mail**:

1. Bei Ihrem Mail-Anbieter ein **eigenes Postfach nur für Beiträge** anlegen, z. B. `homepage@mein-verein.at`. Jede Mail darin wird verarbeitet.
2. **Adresse für Einreichungen**, **IMAP-Server**, **Port**, **Verschlüsselung**, **Benutzername** und **Passwort** eintragen (die Daten finden Sie bei Ihrem Anbieter unter „IMAP“).
3. Optional einen Ordner angeben, in den verarbeitete Mails verschoben werden; sonst werden sie nur als gelesen markiert.
4. Unter **Weitere erlaubte Absender** zusätzliche Adressen eintragen (eine je Zeile).
5. **Beiträge per E-Mail aktiv** anhaken, **Speichern** und mit **Gespeicherte Verbindung testen** prüfen.

**Wer darf einreichen?** Alle VEMA-Benutzer mit der Rolle **Homepage** oder **Admin** (mit der E-Mail-Adresse ihres Zugangs) sowie die weiteren erlaubten Absender. Mails anderer Absender werden ohne Antwort verworfen.

**Beitrag schreiben:**

- **Betreff** = Titel des Beitrags („AW:“, „WG:“ usw. werden entfernt).
- **Text** = Inhalt. Eine Leerzeile beginnt einen neuen Absatz, Zeilen mit „- “ werden zur Aufzählung, Web-Adressen werden zu Links. Signatur und zitierte frühere Nachrichten werden weggelassen.
- **Anhänge:** Fotos (JPG, PNG, WebP, je max. 10 MB) kommen in die Bildergalerie – das erste ist das Titelbild. PDFs (max. 20 MB) werden Downloads. Andere Dateien werden ignoriert.

VEMA ruft das Postfach **alle 5 Minuten** ab; mit **Jetzt abrufen** geht es sofort. Der Absender erhält eine Bestätigung mit Link zum Beitrag. In der Beitragsliste ist der Entwurf mit „per E-Mail von …“ gekennzeichnet – prüfen, bei Bedarf Titelbild und Text anpassen und auf **Veröffentlicht** stellen.

> **Hinweis:** Im Testmodus wird das Postfach nicht abgerufen. Fotos im HEIC-Format (iPhone) bitte als JPG senden – die meisten Handys tun das beim Mailen automatisch.

### 16.7 Hinweise: Popup und Cookie-Hinweis

Unter **Homepage → Hinweise**:

**Popup auf der Startseite** – für wichtige Informationen, z. B. eine Terminabsage oder geänderte Trainingszeiten:

1. **Popup anzeigen** anhaken und einen **Titel** eintragen.
2. Optional **Text**, ein **Bild** und einen **Button** (Text und Link, z. B. `/termine`) ergänzen.
3. Optional einen Zeitraum **Anzeigen ab** / **Anzeigen bis** festlegen – das Popup erscheint dann nur in dieser Zeit (leer = sofort bzw. unbegrenzt).
4. **Wie oft** wählen: einmal pro Besucher, einmal pro Besuch oder bei jedem Aufruf der Startseite.
5. **Hinweise speichern**.

Oben steht, ob das Popup gerade angezeigt wird. Besucher schließen es mit **×**, **Schließen**, **Esc** oder einem Klick daneben. Nach einer Änderung von Titel, Text, Bild oder Button sehen alle Besucher das Popup erneut.

**Cookie-Hinweis** – eine Leiste am unteren Rand, bis der Besucher **Verstanden** klickt. Text (leer = Standardtext) und die verlinkte **Datenschutzseite** sind einstellbar; legen Sie die Datenschutzerklärung dazu als eigene Seite an (Kapitel 16.3).

> **Datenschutz:** Die Homepage setzt nur technisch notwendige Cookies (Sitzung und Schutz von Formularen) und lädt keine Inhalte von fremden Servern. Ein Hinweis genügt daher – eine Auswahl wie „Statistik erlauben“ ist nicht nötig. Ob ein Besucher Popup oder Hinweis geschlossen hat, merkt sich nur sein Browser.

### 16.8 Eigene Domain

Die Homepage ist zunächst unter der Adresse von VEMA mit `/site` erreichbar, z. B. `https://vema.mein-verein.at/site`. Damit sie unter einer eigenen Domain wie `www.mein-verein.at` erscheint:

- **Eigene Installation:** Die Domain unter **Homepage → Gestaltung → Eigene Domain** eintragen (ohne `https://` und ohne `www.` – beide Varianten funktionieren). Die Domain muss per DNS auf den VEMA-Server zeigen und dort im Webserver samt SSL-Zertifikat eingerichtet sein.
- **Vereine auf vemat.at:** Teilen Sie dem Support Ihre Wunschdomain mit. Nach der Einrichtung steht sie unter **Eigene Domain**.

Unter der eigenen Domain ist **nur die Homepage** erreichbar – Anmeldung und Verwaltung laufen weiter über die bisherige VEMA-Adresse. Aufrufe mit `www.` werden automatisch auf die Domain ohne `www.` umgeleitet.

### 16.9 Suchmaschinen und Weiterleitungen

Damit die Homepage bei Google gut gefunden wird, erledigt VEMA das Wichtigste selbst:

- **Sitemap** – ein Verzeichnis aller Seiten und Beiträge unter `https://mein-verein.at/sitemap.xml`, dazu eine passende `robots.txt`. Solange die Homepage nicht veröffentlicht ist, bleibt sie für Suchmaschinen gesperrt. Die VEMA-Adresse selbst (Anmeldung, Verwaltung, Vorschau unter `/site`) erscheint nie in Suchmaschinen.
- **Eine Adresse je Seite** – jede Seite nennt Suchmaschinen ihre maßgebliche Adresse unter der eigenen Domain.
- **Strukturierte Daten** – Verein (Name, Logo, Anschrift), Beiträge und Termine werden zusätzlich maschinenlesbar beschrieben. Google kann Termine dadurch direkt in den Suchergebnissen zeigen.
- **Vorschau beim Teilen** – Titel, Beschreibung und Bild für Facebook, WhatsApp & Co.
- **Bildbeschreibungen** – Bilder ohne Bildunterschrift werden mit dem Titel des Beitrags beschrieben.

**Titel und Beschreibung anpassen:** Bei jedem Beitrag und jeder eigenen Seite gibt es den aufklappbaren Bereich **Suchmaschinen (Google)**:

- **Titel in Suchergebnissen** – leer = Titel der Seite. Der Vereinsname wird automatisch angehängt. Bis etwa 60 Zeichen zeigt Google vollständig.
- **Beschreibung in Suchergebnissen** – leer = Kurztext bzw. Anfang des Beitrags, bei Seiten die allgemeine Beschreibung unter **Gestaltung**. Ideal sind ein bis zwei Sätze mit bis zu 160 Zeichen.

**Bei Google anmelden:** In der [Google Search Console](https://search.google.com/search-console) die Domain bestätigen und unter „Sitemaps“ die Adresse `https://mein-verein.at/sitemap.xml` einreichen. Die genaue Adresse steht unter **Homepage → Suchmaschinen**.

**Weiterleitungen** – wichtig beim Umstieg von einer früheren Homepage, damit Links in Google, bei Partnern oder in alten Mails nicht ins Leere führen:

- Viele alte Adressen erkennt VEMA **automatisch** und leitet sie dauerhaft weiter, z. B. `/archive/sommerfest-2024/` → Beitrag `/news/sommerfest-2024`, `/archive/2024/06/30/` → News des Jahres 2024, `/kategorie/…`, `/thema/…` oder `/aktuelles/page/2/` → News, `/mitglied-werden.html` → eigene Seite `/mitglied-werden`.
- Ändern Sie die **Adresse** eines veröffentlichten Beitrags oder einer Seite, wird die alte Adresse automatisch weitergeleitet.
- Weitere Weiterleitungen legen Sie unter **Homepage → Suchmaschinen** an: **Alte Adresse** (z. B. `/ergebnisse`) und **Ziel** (z. B. `/news`, `/ergebnisse-2025` oder eine vollständige Adresse mit `https://`). Endet die alte Adresse auf `*`, gilt sie für alle Adressen, die so beginnen – z. B. `/files/*` → `/news`.

**Nicht gefunden:** Rechts auf derselben Seite listet VEMA die Adressen, die aufgerufen wurden, aber nicht existieren – mit Anzahl und letztem Aufruf. Mit **Weiterleiten** übernehmen Sie eine Adresse direkt ins Formular, mit **Ausblenden** entfernen Sie sie aus der Liste. Schauen Sie nach dem Umstellen der Domain in den ersten Wochen regelmäßig hinein.

### 16.10 Berechtigung „Homepage“

Damit z. B. ein Pressewart Beiträge schreiben kann, ohne Admin zu sein, vergibt ein Admin in der **Benutzerverwaltung** die Rolle **Homepage** (Kapitel 12.3). Wer diese Rolle hat, darf Beiträge, Seiten, Inhalte und Gestaltung bearbeiten, aber keine anderen Admin-Bereiche öffnen.

Alle Änderungen an der Homepage stehen im Aktivitätsprotokoll (Kapitel 12.4).

---

## 17. Häufige Fragen und Tipps

**Ich sehe den Menüpunkt „Kassabuch“ oder „Rechnungen“ nicht.**
Diese Bereiche sind Kassier und Admin vorbehalten. Wenden Sie sich an einen Admin. Bei Vereinen auf vemat.at kann ein Menüpunkt außerdem fehlen, weil die Funktion nicht im gebuchten Paket enthalten ist (Kapitel 15.2).

**Ein neues Mitglied hat keinen Beitrag im laufenden Jahr.**
Beiträge werden automatisch für alle *offenen* Beitragsjahre ab dem Eintrittsjahr angelegt. Prüfen Sie Eintrittsdatum und ob das Beitragsjahr abgeschlossen ist.

**Bei einem Mitglied kann keine Erinnerung verschickt werden.**
Voraussetzungen: Beitrag offen, Vorschreibung versendet, Fälligkeit beim Beitragsjahr eingetragen, Frist abgelaufen und Maximum nicht erreicht. Die Spalte *Erinnerung* zeigt den Grund (z. B. „Vorschreibung fehlt“ oder „ab 11.10.2026“).

**Warum wird ein Helfer im Dienstplan nicht angeboten?**
Mögliche Gründe: nicht in der Helferliste dieses Plans, an diesem Wochentag nicht verfügbar, abwesend, fehlende Pflicht-Fähigkeit oder am selben Tag bereits für einen anderen Dienst eingeteilt.

**Ich habe versehentlich „Automatisch einteilen“ geklickt.**
Die Einteilung wurde neu erstellt. Einzelne Änderungen können Sie manuell in der Terminliste vornehmen. Nutzen Sie vorher am besten **PDF exportieren**, wenn Sie einen bestehenden Stand sichern möchten.

**Ein Mitglied sieht einen Termin nicht.**
Prüfen Sie beim Termin, ob unter **Sichtbar für** Mitglieder ausgewählt sind – dann sehen nur diese ihn. Termine externer Kalender sind ausgeblendet, wenn der Kalender auf inaktiv gestellt ist. Im Kalender-Abo fehlen außerdem Termine, für die das Mitglied abgesagt hat, und Termine externer Kalender, die es nicht eingeschaltet hat.

**Ich kann einen Termin nicht bearbeiten oder löschen.**
Er stammt aus einem externen Kalender (erkennbar am farbigen Etikett). Ändern Sie ihn im Ursprungskalender – VEMA übernimmt die Änderung beim nächsten Abgleich, spätestens nach einer Stunde.

**Ein externer Kalender wird nicht aktualisiert.**
Unter dem Kalender steht in Rot der Grund, z. B. dass der Server nicht erreichbar ist oder der Link keinen Kalender liefert. Prüfen Sie den Link (öffnet er im Browser eine .ics-Datei?) und klicken Sie dann **Jetzt synchronisieren**.

**Wir wechseln unter dem Jahr zu VEMA – wie geht der Rechnungsnummernkreis weiter?**
Unter **Einstellungen → Vereinseinstellungen → Nummernkreis** Format und nächste Nummer passend zu Ihren bisherigen Rechnungen einstellen (Beispiel in Kapitel 12.1).

**Kann ich ein abgeschlossenes Kassajahr korrigieren?**
Nein – der Abschluss ist endgültig. Korrekturen werden als neue Buchung im Folgejahr erfasst.

**Kann ich eine erstellte Rechnung ändern?**
Nein. Stornieren Sie die Rechnung und erstellen Sie eine neue.

**Wo lege ich die unterschriebene Beitrittserklärung ab?**
Auf der Mitgliedsseite im Kasten **Dateien**: Datei hineinziehen, Kategorie „Beitrittserklärung“ eintragen und speichern (Kapitel 5.8). Mit einem Handy-Foto geht das auch direkt unterwegs.

**Ein Mitglied findet ein Dokument nicht im Mitgliederbereich.**
Dokumente sind standardmäßig nur für den Vorstand sichtbar. Öffnen Sie beim Dokument **Bearbeiten** und haken Sie **Im Mitgliederbereich für das Mitglied sichtbar** an.

**Eine Datei lässt sich nicht hochladen.**
Erlaubt sind PDF, Bilder, Word-, Excel- und Textdateien bis 10 MB. Große Scans am besten als PDF mit geringerer Auflösung speichern oder Fotos verkleinern.

**Wie probiere ich etwas aus, ohne echte Daten zu verändern?**
Nutzen Sie den **Testmodus** (Kapitel 12.5) – dort gehen alle E-Mails nur an Sie selbst.

**Meine Änderungen erscheinen nicht.**
Laden Sie die Seite neu (Taste F5). Wenn Sie längere Zeit inaktiv waren, müssen Sie sich eventuell neu anmelden.

---

*VEMA – Vereinsmanagement · Benutzerhandbuch*
