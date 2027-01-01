# 01.01.2027 - Version 1.3.0

## Neu

- Modultests können mit `VisuToolkitCheck` die Gestaltungsquelle und die
  Kontrastoption für Kachel und IPSView im erzeugten Formular prüfen.
- Ein optionaler Vergleich meldet geänderte feste Farbwerte je Quelldatei.
  Bestehende Workflows ohne Aufruf der Prüfung laufen unverändert weiter.

# 20.12.2026 - Version 1.2.0

## Neu

- `library-metadata` ermittelt Version, Build und Datum für die `library.json`
  einer Symcon-Bibliothek. `application-metadata` übernimmt diese Aufgabe
  für Anwendungen mit einer dreiteiligen Versionsnummer in `version.json`.
  Beide Actions lassen höhere Versionen bestehen und überspringen reine
  Metadaten-Commits sowie überholte Quellstände.
- `php-tests` prüft standardmäßig vor den Projekttests die eigenen Textdateien
  auf ungültiges UTF-8 und typische Zeichenfehler. Bei einem Fund bricht die
  Prüfung mit Dateipfad und Zeilennummer ab. Eingebundene Fremdquellen und
  Abhängigkeiten bleiben ausgeschlossen.
- Der Kodierungsprüfer lässt sich lokal mit einem Projektpfad aufrufen.
  Für projektspezifische Tests stellt `php-tests` den Pfad zur zentralen
  Implementierung über `SYMCON_MODULE_CI_ROOT` bereit.

## Fixes

- `style` und `style-fix` vermeiden die PHP-CS-Fixer-Warnung bei fehlender
  `composer.json`. Die Actions stellen die PHP-Mindestversion vorübergehend
  bereit und entfernen die erzeugte Datei nach der Prüfung. Die Option
  `minimum-php-version` ist auf `8.5` voreingestellt. Bestehende Projektangaben
  haben Vorrang. Eine Composer-Installation ist nicht erforderlich.
