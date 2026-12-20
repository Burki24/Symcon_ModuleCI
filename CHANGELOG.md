# Unveröffentlicht

## Neu

- Die Actions `style` und `style-fix` geben PHP-CS-Fixer bei Projekten ohne
  `composer.json` die PHP-Mindestversion mit. Über `minimum-php-version` lässt
  sich der Standardwert `8.5` anpassen. Eine Composer-Installation entfällt.

- Gemeinsame Kodierungsprüfung in der php-tests-Action erkennt ungültiges UTF-8
  und beschädigte deutsche Sonderzeichen vor den bibliothekseigenen Tests.
  Eingebundene Fremdquellen und Abhängigkeiten bleiben ausgeschlossen.
- Derselbe Prüfer ist lokal mit explizitem Projektpfad verwendbar. Für lokale
  Bibliothekstests stellt die Action SYMCON_MODULE_CI_ROOT bereit.
