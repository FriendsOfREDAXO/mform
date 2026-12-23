# MForm - REDAXO Addon für Modul-Input-Formulare

## Version 10.2.2

Wartungsrelease. Update von 10.2.1 ohne Datenmigration, keine Breaking Changes.

### Behoben

- **Custom-Link: Dateien ohne Medienpool-Eintrag.** Seit 10.2.1 wurden Dateien im Medienordner, die nicht im Medienpool eingetragen sind, nicht mehr als Medium erkannt. Sie werden wieder als Medien-Link ausgegeben (nur einfache Dateinamen ohne Pfadangabe).
- **Weniger Datenbankabfragen:** URLs, Artikel-Links, `mailto:`/`tel:` und Anker werden nicht mehr im Medienpool nachgeschlagen.

## Version 10.2.1

Wartungsrelease. Update von 10.2.0 ohne Datenmigration, keine Breaking Changes. Ein Update wird empfohlen.

### Verbessert

- **Backend-Schnittstellen vereinheitlicht:** Linknamen-Anzeige, Barrierefreiheits-Prüfung und Formbuilder-Vorschau nutzen jetzt eine gemeinsame Basis mit einheitlicher Anmelde- und Rechteprüfung. Linknamen von YForm-Datensätzen werden nur noch angezeigt, wenn die Person Rechte an der Tabelle hat; sonst erscheint der Link-Wert. Benutzerkonten (REDAXO-Benutzer und YCom-Tabellen) sind als Link-Ziel gesperrt und werden nie aufgelöst.
- **Medienerkennung über den Medienpool:** Custom-Link-Feld und Ausgabe-Helfer erkennen Medien jetzt über den Medienpool statt über das Dateisystem.
- **JavaScript gehärtet:** Flex-Repeater-Überschriften, Bildliste und Medienliste bauen Vorschau und Titel aus Feldwerten jetzt ohne `innerHTML` bzw. mit kodierten URLs. Der Formbuilder erzeugt IDs über `crypto.getRandomValues()`. Die GitHub-Workflows laufen mit Leserechten.
- **Übersetzungen:** Spanisch, Französisch, Portugiesisch (Brasilien) und Schwedisch sind vollständig. Die englische Sprachdatei enthielt zusammengeklebte Einträge und einen falsch benannten Schlüssel; beides ist korrigiert, ungenutzte Einträge sind entfernt.

### Aufgeräumt

- Die nicht mehr erreichbare Seite `pages/info.php` ist entfernt.
- Beim Update werden veraltete Asset-Dateien (`alpinejs.js`, `repeater.js`) gelöscht.

Danke an Frank Hamburger für Hinweise.

## Version 10.2.0

Feature-Release (01.12.2026). Update von 10.1.1 ohne Datenmigration, keine Breaking Changes. Das Speicherformat bleibt gleich.

### Neu

- **Medienfelder mit Vorschaubild:** `addMediaField()` im Flex-Repeater, `addMFormMediaField()` und – mit `MForm::useCustomLinkForClassicWidgets(true)` – `addMediaField()` zeigen das Bild direkt im Feld, bei anderen Dateien ihre Endung. Ein Klick darauf öffnet die Auswahl. Auswählen und Entfernen haben eigene Symbole (Ordner, Papierkorb), Entfernen erscheint nur bei gefülltem Feld. Mit `'preview' => 0` bleibt das Feld ohne Vorschau.

### Behoben

- **Anker-Knopf an Medienfeldern im Flex-Repeater:** Er gehörte nie zu Medienfeldern und ist entfernt.
- **`addMFormMediaField()`:** Der Parameter `preview` wirkte außerhalb des Repeaters nicht.

## Version 10.1.1

Wartungsrelease. Update von 10.1.0 ohne Datenmigration, keine Breaking Changes.

### Behoben

- **Bild-Picker unsichtbar nach „editieren“:** Wurde ein Block über PJAX geöffnet, umschloss bootstrap-select das Feld zuerst; der Knopf des Bild-Pickers wurde dann wieder entfernt, das Feld blieb leer. Beim direkten Laden trat das nicht auf.

### Verbessert

- **Bild-Picker: kompaktere Kacheln.** Die Kacheln im Auswahlfenster von `addImgPickerField()` waren zu groß (mindestens 150 px breit, drei pro Zeile in einem normalen Feld). Jetzt mindestens 84 px, also etwa vier pro Zeile, mit kleinerer Schrift für Name und Beschreibung. Die Breite lässt sich pro Projekt über die CSS-Variable `--mform-img-picker-tile` anpassen.

## Version 10.1.0

Feature-Release (17.11.2026). Update von 10.0.8 ohne Datenmigration, keine Breaking Changes.

### Neu

- **Bild-Picker `addImgPickerField()`:** Kompakte Auswahl mit Vorschaubild. Im Formular steht nur die gewählte Option, ein Klick öffnet alle Optionen als Bildkacheln (mit optionaler Beschreibung). Gedacht für Auswahlen, bei denen `addRadioImgField()` zu viel Platz braucht – etwa die Typ-Auswahl in Repeater-Items. Optionen wie bei `addRadioImgField()` (`img` + `label`), zusätzlich `description` oder `icon`. Gespeichert wird wie bei `addSelectField()`; im Hintergrund bleibt ein `<select>`, deshalb funktionieren `setVisibleIf()`, Conditional Fieldsets, Flex-Repeater und Kopieren/Einfügen unverändert. Bedienbar per Tastatur (Pfeiltasten im Raster, Pos1/Ende, Enter/Leertaste, Esc; schließt auch, wenn der Fokus das Feld verlässt), Hell- und Dunkelmodus über die MForm-Tokens. Für nachgeladene Inhalte: `window.MFormImgPicker.init(container)`. Browser-Test: `tests/e2e/img-picker.spec.js`. Doku: [Grundlagen](docs/01_basics.md), Demo: *Demo → Basis → Bild-Picker*.

## Version 10.0.8

Wartungsrelease (16.11.2026). Update von 10.0.7 ohne Datenmigration, keine Breaking Changes. Betrifft nur die MBlock-Migration (`mform:migrate --show-code`, Assistent „MBlock zu Repeater“).

### Behoben

- **MBlock-Migration: Ausgabe mit `isset($item['REX_MEDIA_1'])` war kein gültiges PHP:** Der Fallback auf den neuen Key machte daraus `isset(($item['media'] ?? …))` – PHP bricht mit „Cannot use isset() on the result of an expression“ ab. In `isset()` entsteht jetzt `(isset($item['media']) || isset($item['REX_MEDIA_1']))`, in `unset()` werden beide Keys entfernt; bei Zuweisungen, `++`/`--`, `isset()` mit mehreren Argumenten und `{$item[...]}` in Strings wird nur der Key umbenannt. Gilt auch für numerische Keys (`$item[1]`).
- **MBlock-Migration: Repeater bekam das Einstellungs-Formular statt der Block-Felder:** Bei `$blocks = MBlock::show($id, $mform->show()); $mform = new MForm(); … $mform->addHtml($blocks);` entstand `$mform->addFlexRepeaterElement($id, $mform)`. Wird die Formular-Variable zwischen `MBlock::show()` und `addHtml()` neu belegt, heißt das Block-Formular bis zur Neubelegung jetzt `$repeaterForm`; der Konverter weist darauf hin.
- **MBlock-Migration: `$slice->getValueArray(n)` in der Ausgabe nicht erkannt:** Ausgaben, die die Items über `$slice->getValueArray(1)` bzw. `$this->getCurrentSlice()->getValueArray(1)` lesen, wurden nicht auf `MFormRepeaterHelper::decode(1)` umgestellt – deaktivierte Items wären sichtbar geblieben, und Zugriffe wie `$item["REX_MEDIA_1"]` bekamen keinen Fallback. Beide Schreibweisen werden jetzt wie `rex_var::toArray("REX_VALUE[n]")` behandelt; Einstellungs-Slots, fremde und neu belegte Slice-Variablen bleiben unverändert. Ohne erkannten Repeater-Zugriff behauptet die Warnung zu `REX_MEDIA_n` nicht mehr, es seien Fallbacks ergänzt worden.
- **MBlock-Migration: `\MBlock::show()` wurde zu `\MForm::factory()`:** Der führende Backslash bzw. `FriendsOfRedaxo\MBlock\` vor `MBlock::show()` bleibt nicht mehr stehen. Außerdem werden Item-Variablen auch in `foreach (MFormRepeaterHelper::decode(1) as $item)` erkannt.

- **MBlock-Migration: `use …\Repeater\MFormRepeaterHelper;` vor `declare(strict_types=1)`:** Der Import landete vor dem `declare`-Statement, das dann nicht mehr das erste Statement war. Er steht jetzt dahinter.

### Verbessert

- **MBlock-Migration: `use FriendsOfRedaxo\MForm;` wird ergänzt:** Nutzt der konvertierte Eingabe-Code `new MForm()` oder `MForm::factory()` ohne Import, setzt der Konverter `use FriendsOfRedaxo\MForm;` hinter das erste `<?php` (bzw. hinter `declare(...)`, auch nach Kommentaren), statt nur darauf hinzuweisen. Bei Namespaces oder einem anderen `MForm`-Import bleibt es beim Hinweis.

## Version 10.0.7

Wartungsrelease (07.11.2026). Update von 10.0.6 ohne Datenmigration, keine Breaking Changes.

### Behoben

- **MBlock-Migration: Felder nach Zeilen mit Kommentar am Ende fehlten:** Steht hinter einem Aufruf ein Kommentar (`$mform->addTextField("$id.0.text"); // Hinweis`), gehörte er für den Analyzer zum Anfang der nächsten Anweisung. Die wurde deshalb nicht mehr dem Block-Formular zugeordnet und fehlte in Analyse, Key-Map und Konvertierung – etwa ein `addCustomLinkField("$id.0.1")`, dessen Daten dann nicht auf `link` umbenannt wurden. Kommentare am Anfang einer Anweisung werden jetzt übersprungen.
- **MBlock-Migration: Feldnamen mit Block-Index ungleich 0:** `"$id.2.extern"` oder `'1.3.content'` wurden weder erkannt noch konvertiert. MBlock schreibt den Block-Index beim Umnummerieren ohnehin um und speichert nur den Feldnamen; Analyzer und Konverter behandeln jetzt jeden Index wie `0`.

## Version 10.0.6

Wartungsrelease (05.11.2026). Update von 10.0.5 ohne Datenmigration, keine Breaking Changes.

### Behoben

- **Flex-Repeater: Bedingte Felder in zugeklappten Zeilen falsch sichtbar** (#470): Bei `collapsed => true` war ein per `setVisibleIf()`/`setHiddenIf()` auszublendendes Feld nach dem Aufklappen einer gespeicherten Zeile sichtbar. Die Sichtbarkeitslogik wertete das durch die zugeklappte Zeile unsichtbare Feld als „bereits versteckt“ und setzte den Zustand nie. Maßgeblich ist jetzt nur noch der eigene Anzeigezustand des Felds.
- **Flex-Repeater: Select in neuen Zeilen ohne Auswahl** (#470): Neue Zeilen setzten Select-Felder auf einen leeren Wert, auch wenn es keine leere Option gibt – der Select stand dann auf „nichts ausgewählt“ statt auf der ersten Option, und davon abhängige bedingte Felder griffen nicht. Ohne leere Option bleibt jetzt die erste Option ausgewählt; gespeicherte Werte sind nicht betroffen.

### Intern

- CI: `actions/checkout@v7`, `ramsey/composer-install@v4`, PHP-Lint zusätzlich mit PHP 8.5; rexstan-Job nutzt einen MySQL-Service-Container (Ubuntu 26.04 bringt kein MySQL mehr mit).

## Version 10.0.5

Wartungsrelease (30.10.2026), Nachtrag zum Review von #468. Update von 10.0.4 ohne Datenmigration, keine Breaking Changes.

### Behoben

- **Bildliste im Flex-Repeater ignorierte Dateityp- und Kategoriefilter**: `addImagelistField('bilder', ['types' => 'jpg,png', 'category' => 2])` öffnete den Medienpool im Repeater ohne Filter, weil nur `data-*`-Attribute gelesen wurden. Die Bildliste übernimmt jetzt wie Medienfeld und Medienliste die Parameter `types` (normalisiert) und `media_category`/`category`.

### Neu

- **Custom-Link/Medienfeld: Vorschau-Schaltfläche abschaltbar**: Mit dem Parameter bzw. Argument `preview` = `0`/`false` blendet das Custom-Link-Widget die Vorschau-Schaltfläche aus (z. B. `addMediaField('datei', ['preview' => 0])` im Repeater oder bei `useCustomLinkForClassicWidgets(true)`). Ohne Angabe bleibt sie wie bisher sichtbar, sobald die gewählte Datei eine Vorschau erlaubt.

## Version 10.0.4

Wartungsrelease (30.10.2026). Update von 10.0.3 ohne Datenmigration, keine Breaking Changes.

### Behoben

- **Formbuilder: Felder in Spalten, Fieldsets, Tabs & Co. wurden nicht gespeichert**: Felder in Layout-Containern (Spalte, Fieldset, Tab, Collapse, Accordion, Inline, Modal) bekamen im erzeugten Eingabe-Code Repeater-Schlüssel wie `'checkbox'` statt einer Slot-Nummer. Außerhalb eines Repeaters landen solche Werte in keinem Slot – Checkbox, Radio & Co. blieben nach dem Speichern leer, der Ausgabe-Code las `REX_VALUE[n]` ins Leere. Slots und Schlüssel vergibt jetzt eine zentrale Funktion für Eingabe-Code, Ausgabe-Code, Sichtbarkeitsbedingungen und die Anzeige im Canvas:
  - außerhalb eines Repeaters Slot-Nummern je REDAXO-Slot-Typ, lückenlos (`REX_VALUE` 1–20, `REX_MEDIA`/`REX_MEDIALIST`/`REX_LINK`/`REX_LINKLIST` je 1–10). Bisher zählten alle Feldtypen gemeinsam hoch, sodass z. B. ein Medienfeld nach elf anderen Feldern auf `REX_MEDIA[12]` landete und nicht gespeichert wurde.
  - innerhalb eines Repeaters Schlüssel, die über alle Container dieses Repeaters eindeutig sind (vorher bekamen gleiche Labels in verschiedenen Containern im Eingabe-Code denselben Schlüssel, im Ausgabe-Code verschiedene).
  - Überschriften, Hinweise und HTML-Blöcke verbrauchen keine Slots/Schlüssel mehr; das Abzeichen im Canvas zeigt den Slot (`REX_VALUE 3`) bzw. Schlüssel.
  - Warnung, wenn Slots überlaufen – mit den betroffenen Feldern statt pauschal „1–20“.
- **Formbuilder: Variablen im Ausgabe-Code überschrieben sich**: Gleiche Labels erzeugten dieselbe Variable, auch über Repeater-Schleifen hinweg; ein Feld „Row“ hätte die Schleifenvariable überschrieben. Variablennamen sind jetzt im ganzen Ausgabe-Code eindeutig.
- **Formbuilder: Checkbox und Toggle-Checkbox**: `addCheckboxField()` ist ein Einzelschalter (MForm rendert nur die erste Option). Neue Checkboxen starten mit einer Option, der Code enthält nur die erste, der Ausgabe-Code liest einen Einzelwert statt eines Arrays; bei mehreren Optionen weist der Builder auf die Checkbox-Gruppe hin. Die Toggle-Checkbox bekam bisher das Optionsformat des Farbfelds.
- **Custom-Link: YForm-Datensatz über die Linkmap gespeichert als `rex-rex-…://`**: Mit aktivem Linkmap-Addon wählte der Datensatz-Picker den Link mit doppeltem Präfix (`rex-rex-news://5` statt `rex-news://5`). Die übrigen Wege und die Erkennung im Widget nutzen `rex-news://5`. Bereits so gespeicherte Werte bleiben unverändert und müssen ggf. einmal neu gewählt werden.
- **MBlock-Assistent: Zielnamen konnten nach dem Zurücksetzen erneut kollidieren**: Die Prüfung auf doppelte Namen läuft jetzt so lange, bis alle Namen eindeutig sind.
- **`addTabElement()` mit `$showWrapper = true`** schaltete versehentlich den Debug-Modus von `addForm()` ein (Argument an falscher Position).
- **Doku**: Code-Beispiele gegen die aktuelle API geprüft und korrigiert (311 PHP-Blöcke, `php -l`): nicht existierende Methoden (`addStartGroupTab()`, `addColumn()` …) durch `addTabElement()`/`addColumnElement()`/`addInlineElement()` ersetzt, falsche Argumenttypen (`setSize('full')`, Default-Wert an Position 4 von `addSelectField()`), doppelte Slot-IDs, String-Schlüssel außerhalb eines Repeaters, Float-IDs (`1.10` = `1.1`), Ausgabe mit `rex_var::toArray()` statt `MFormOutputHelper::values()`, `REX_VALUE` statt `REX_MEDIA`/`REX_MEDIALIST`, fehlende `use`-Zeilen und Syntaxfehler. `addCheckboxField()` ist als Einzelschalter beschrieben, `addMedialistField()`/`addLinklistField()` nutzen im klassischen Formular ohne `useCustomLinkForClassicWidgets(true)` die Core-Widgets, die Repeater-Option `open` ist als derzeit wirkungslos gekennzeichnet.
- **MBlock-zu-Repeater-Assistent übernahm geänderte Feldnamen nicht** (#466, danke @goldfoot): Die Eingabefelder der Key-Map lagen außerhalb des Konvertierungsformulars und wurden nicht mitgeschickt. Nach „Konvertieren“ sprang die Tabelle auf die automatischen Namen (`media`, `media_2`) zurück, Code, Probelauf und Datenmigration nutzten ebenfalls die automatischen Namen. Die Key-Map ist jetzt Teil des Formulars; Anzeige, Eingabe- und Ausgabe-Code, Probelauf und Datenmigration verwenden dieselben Namen. Ungültige Namen (Leerzeichen, Ziffer am Anfang) und doppelte Namen werden mit Warnung auf den automatischen Namen zurückgesetzt, Medien-/Linklisten werden unter dem neuen Namen normalisiert. Neu: `MBlockModuleAnalyzer::applyKeyMaps()`.
- **`mform:migrate --map` wirkte nur auf die Daten**: Analyse-Tabelle, Hinweise und erzeugter Code zeigten weiter die automatischen Namen. `--map` gilt jetzt überall. Keys aus `--map`, die die Analyse nicht kennt, werden wie bisher an die Datenmigration durchgereicht.
- **`mform:migrate --apply` meldete Erfolg, wenn nichts zu migrieren war**: Ohne `MBlock::show()` im Modul enden `--apply` und `--create-module` jetzt mit Exit-Code 1, damit Skripte (`… --apply && …`) abbrechen. Die reine Analyse bleibt bei 0.
- **Dateityp- und Kategorie-Filter von Medienfeldern im Flex-Repeater ignoriert**: `addMediaField('video', ['types' => 'mp4,mov,webm'])` filterte im klassischen Formular, im Repeater nicht – der Renderer las nur `data-media-type`/`data-types`. Medienfelder und Medienlisten im Repeater übernehmen jetzt wie das klassische Formular die Parameter `types` (Kleinbuchstaben, ohne Leerzeichen) und `media_category`/`category`. Damit bleibt der Filter auch nach einer MBlock-Migration erhalten.

## Version 10.0.3

Wartungsrelease (20.10.2026). Update von 10.0.2 ohne Datenmigration, keine Breaking Changes.

### Behoben

- **Radio-Felder im Flex-Repeater speicherten beim Umschalten den alten Wert**: Die Radios eines Repeater-Items hatten kein `name`-Attribut und bildeten deshalb keine Radio-Gruppe. Beim Anklicken eines anderen Radios blieb das zuvor gewählte ebenfalls angehakt, und beim Speichern gewann das letzte angehakte Radio in der Liste. Wer etwa bei `addRadioColorField()` von „Gelb“ auf das weiter oben stehende „Weiß“ umschaltete, behielt nach dem Speichern „Gelb“. Betroffen waren auch Radios in Nested Repeatern. Jedes Item (auch Nested-Items, neu hinzugefügte, kopierte und eingefügte) gibt seinen Radios jetzt je Feld einen eigenen `name`, die Gruppen bleiben beim Verschieben erhalten und mischen sich nicht zwischen Items oder mit Nested Repeatern. Das Speicherformat ändert sich nicht.

## Version 10.0.2

Wartungsrelease (07.10.2026). Update von 10.0.1 ohne Datenmigration, keine Breaking Changes.

### Behoben

- **Entities in Repeater-Werten machten Module leer oder verfälschten Inhalte** (#463, danke @anveno): Beim Lesen eines Slots wurden Entities umgewandelt, bevor das JSON gelesen wurde. Das ist nur für den escapten Platzhalter (`decode('REX_VALUE[1]')`) richtig. Per Slot-Id kommt der Wert roh aus der Datenbank. Ein `&quot;` aus TinyMCE (etwa in einem Linktitel `Sagt "Hallo"`) machte das JSON ungültig, `decode()` lieferte `[]` und das Modul blieb im Frontend leer. Als Text getippte Tags (`&lt;h2&gt;`) kamen als Markup zurück und wurden in der Eingabemaske beim nächsten Speichern als Markup übernommen. `MFormOutputHelper::decodeRaw()` (und damit `decode()`, `values()`, `value()`, `isRepeater()`, `dataVersion()`) liest jetzt zuerst das rohe JSON und wandelt Entities nur noch als Rückfall um. `MFormValueHandler` liest die Werte für die Eingabemaske ohne `htmlspecialchars_decode()`. Der escapte Platzhalter liefert dasselbe wie bisher. Wer sich darauf verlassen hat, dass `decode(1)` Entities in den Werten umwandelt, bekommt die Werte jetzt so, wie sie gespeichert sind.
- **MBlock-Konverter scheiterte an Entities im Inhalt**: `MBlockToRepeaterConverter::convertData()` hatte denselben Fehler. Ein Slice mit `&quot;` im Editor-Inhalt brach mit „Daten sind kein gültiges JSON“ ab, `&lt;h2&gt;` wurde zu Markup. Der Konverter liest jetzt ebenfalls zuerst roh.
- **`addTabElement()` ignorierte `pullNaviItemRight: true`** (#462, danke @dpf-dd): Seit die horizontale Tab-Leiste in MForm 10 auf Flexbox umgestellt ist, wirkte Bootstraps `float: right` der Klasse `pull-right` nicht mehr, rechte Reiter blieben links. Sie werden jetzt per Flex an den rechten Rand geschoben, auch wenn sie nicht am Ende der Reiterliste stehen. Mehrere rechte Reiter erscheinen in Quelltext-Reihenfolge, nicht mehr gespiegelt wie beim Float.

## Version 10.0.1

Wartungsrelease (23.09.2026). Update von 10.0.0 ohne Datenmigration, keine Breaking Changes.

### Behoben

- **Beispielmodule liefen teilweise auf einen Fatal Error** (Demo-Seiten unter „Beispiele“): Fünf der mitgelieferten Module brachen beim Ausführen ab, ließen sich aber per Button als echte Module installieren. `expert/repeater_helper_api` übergab den Default-Wert als 4. Argument an `addSelectField()`, wo ein `int $size` erwartet wird (Default ist Argument 5); `extended/attribute_method` und `extended/options_method` riefen `setSize('full')` statt `setSize(int)`; `expert/html_form_elements` fehlte das `use`-Statement für `MForm`; `wrapper/modal` nutzte das nicht existierende `rex_var::toStr()`. Alle 42 Demo-Module werden jetzt gegen eine laufende REDAXO-Instanz gerendert und sind fehlerfrei.
- **`MFormRepeaterHelper::decode()` warf einen TypeError bei Nicht-Repeater-Slots**: Wurde ein Slot mit Punkt-Notation (`{"1":"…","2":"…"}`) übergeben – auch versehentlich –, lief `filterEnabledItems()` in einen `TypeError`, weil die Werte keine Item-Arrays sind. `decode()` prüft jetzt, ob der Slot überhaupt eine Repeater-Liste enthält, und liefert sonst `[]`. Alle Datenformate, die 10.0.0 bereits verarbeitet hat, liefern unverändert dasselbe Ergebnis (durch Tests abgesichert).
- **Ausgabe-Beispiele von 14 Demo-Modulen waren nur ein Debug-Stub**: Die `output.inc` bestand aus `dump(MFormRepeaterHelper::decode(…))` – bei Nicht-Repeater-Demos (Tabs, Accordion, Collapse, Columns, Inline, Text, Select …) zusätzlich mit der falschen Methode, die dort nur `[]` liefern kann. Alle 14 haben jetzt einen echten, lauffähigen Ausgabe-Code.

### Neu

- **`MFormOutputHelper::values()`, `value()` und `isRepeater()`** für Slots, die kein Repeater sind: `values()` liest Felder mit Punkt-Notation (`1.1`, `1.2`, …) als Map, `value()` ein einzelnes Feld (optional mit Default und Punkt-Pfad für verschachtelte Werte), `isRepeater()` unterscheidet beide Slot-Arten – praktisch, wenn ein Modul von einem einfachen Feld auf einen Repeater migriert wurde. Gegenüber `rex_var::toArray()` nehmen die Methoden eine Slot-Id statt eines `REX_VALUE`-Strings, dekodieren HTML-Entities und reparieren durch `nl2br()` eingefügte `<br>`-Tags. `values()` gibt dabei immer ein Array zurück (nie `null`); `value()` liefert den angefragten Slot- bzw. Pfadwert oder den übergebenen Default. Dieselben drei Methoden gibt es als Alias auf `MFormRepeaterHelper`, damit der gewohnte Einstieg über `decode()` weiter funktioniert.

### Geändert

- **Label-Spalte im Flex-Repeater bei `setFull()`** (#460, danke @JulianSchnaars): Die Label-Spalte bekam zusätzlich `control-label`, obwohl der klassische Parser-Pfad bei `setFull()` nur `col-sm-12` setzt. Da `.form-horizontal .control-label` rechtsbündig ausrichtet, stand das Label rechts über einem linksbündigen Feld voller Breite.
- **CSS des Flex-Repeaters spricht die Label-Spalte über `.mfr-field-label` an** statt über `.control-label`. Sonst hätten `setFull()`-Felder nach #460 in den Layouts `vertical` und `inline` ihre Label-Formatierung (`margin-bottom`, `font-weight`, `overflow-wrap`) verloren.

## Version 10.0.0

MForm 10 ist final (20.09.2026) und darf produktiv eingesetzt werden. Update von 9.5.x und von den Vorabversionen ohne Datenmigration; wie immer vorher ein Backup anlegen. Voraussetzung ist PHP 8.4. Was gegenüber 9.5 neu ist, steht gesammelt in `docs/00_whats_new.md` samt Umstiegs-Checkliste, die Einzelheiten in den Einträgen der Vorabversionen unten.

Für wiederholbare Inhalte empfehlen wir den Flex-Repeater. MBlock wird nicht mehr aktiv getestet und bei der Weiterentwicklung nicht mehr berücksichtigt, bestehende MBlock-Module sollten aber weiter funktionieren. Wer umstellen möchte, findet unter „MBlock zu Repeater“ einen Assistenten mit Probelauf, Backup und Rollback. 9.5.x wird im Branch `9.x` weiter gepflegt.

### Geändert

- Hinweise auf den Beta- und RC-Status in README und Doku entfernt, Formulierungen zu MBlock angepasst.

### Behoben

- **`addCustomLinkMultipleField()` im Repeater, externer Link ließ sich nicht abschalten** (#459): Der Flex-Repeater gab `data-extern` als `extern` an das Multi-Widget weiter, das innere Link-Widget kennt aber nur `external`. Der Button für externe Links blieb deshalb trotz `'data-extern' => 'disable'` sichtbar; im klassischen Formular war das nicht betroffen. Der Repeater reicht jetzt `external` durch, `rex_var_custom_link_multi` nimmt `extern` weiter als Alias an (auch in `REX_CUSTOM_LINK_MULTI[... extern=0]`). `CustomLinkMultiTypesTest` deckt Repeater, klassisches Formular und Alias ab.

## Version 10.0.0-rc.4

**Release Candidate, noch nicht für Produktion.** Vierter Release Candidate von MForm 10 (19.09.2026), erster öffentlicher. Inhaltlich identisch mit rc.3, nur die Versionsnummer.

## Version 10.0.0-rc.3

**Release Candidate, noch nicht für Produktion.** Dritter Release Candidate von MForm 10 (14.09.2026), eine Fehlerbehebung. Update von rc.2 ohne Datenänderung.

### Behoben

- **Klassen stapelten sich bei wiederholtem `show()`:** Der Parser hängte `active` an das geöffnete Tab-Pane, `in` an geöffnete Collapse-Bereiche und die Zeilenklasse an Spaltengruppen per String-Verkettung an die Item-Objekte. Bei mehrfachem Rendern desselben Formulars (Modul oder Addon ruft `show()` mehr als einmal auf) sammelten sich die Klassen an, etwa `class="tab-pane active active active"`. Klassen werden jetzt über `MFormLayoutCore::appendClass()` nur angehängt, wenn sie fehlen; `ShowIdempotencyTest` deckt Tabs, Collapse und Spaltengruppen mit ab.

## Version 10.0.0-rc.2

**Release Candidate, noch nicht für Produktion.** Zweiter Release Candidate von MForm 10 (13.09.2026). Nur zum Testen, vorher Backup anlegen. Rückmeldungen im Tracking-Issue #448, 9.5.x wird im Branch `9.x` gepflegt. Update von rc.1 ohne Datenänderung.

### Neu

- **Repeater, Überschrift je Eintrag:** Option `item_title` als Vorlage mit `{n}` (laufende Nummer) und `{feld}` (Feldwert ohne HTML), z. B. `'Abschnitt {n}: {title}'`. Erscheint im Kopf jedes Eintrags, auch in verschachtelten Repeatern, und aktualisiert sich beim Tippen; hängende Trennzeichen bei leeren Feldern werden entfernt. Im Form Builder als „Überschrift je Eintrag“ am Repeater.
- **Repeater, einleitender Text:** Option `description` zeigt einen Text unter der Kopfzeile, etwa eine kurze Anleitung; HTML erlaubt, auch in verschachtelten Repeatern, im Builder als „Einleitender Text“.

## Version 10.0.0-rc.1

**Release Candidate, noch nicht für Produktion.** Erster Release Candidate von MForm 10 (13.09.2026): funktional vollständig, jetzt geht es um Stabilisierung. Nur zum Testen, vorher Backup anlegen. Plan und Stand in `docs/ROADMAP_10.md`, Rückmeldungen im Tracking-Issue #448. 9.5.x wird im Branch `9.x` gepflegt. Update von beta.4 ohne Datenänderung.

### Neu

- **Bedingungen mit mehreren Regeln** (#417): `setVisibleIf()` nimmt eine Liste von Tripeln, `addVisibleIf()` hängt eine Bedingung an, `setVisibleIfLogic('any')` lässt eine zutreffende genügen (Standard: alle), `setHiddenIf()` blendet aus statt ein. `addConditionalFieldsetArea()` akzeptiert ebenfalls eine Liste, der zweite Parameter ist dann die Verknüpfung. Die Bedingungen liegen wie bisher als JSON in `data-mform-condition`, neu dazu `data-mform-condition-logic="any"`; `assets/mform.js` wertet beides aus. Im Form Builder ersetzt ein Editor die bisherige Einzelbedingung: beliebig viele Zeilen aus Quellfeld, Operator und Wert plus Verknüpfung, Export/Import-Format `mformBuilderVersion` 2 (alte Dateien werden übernommen). Nebenbei behoben: die Builder-Operatoren „größer/kleiner als“ landeten als `gt`/`lt` im Code.
- **Tags-Feld** (#412): `addTagsField($id, $suggestions, $attributes, $default)` für Schlagworte als Pills, gespeichert kommasepariert. Vorschläge über die Browser-Autovervollständigung, `allow_new => false` beschränkt auf die Vorschläge, `max` begrenzt die Anzahl. Enter oder Komma bestätigt, Backspace entfernt das letzte Tag. Klassisches Formular, Flex-Repeater und Form Builder (Typ „Tags“, Ausgabecode als Array). Markup in `FriendsOfRedaxo\MForm\Template\MFormTagsWidget`, Logik in `assets/mform.js`.

### Geändert

- **Form Builder, Felder:** Jedes Feld hat „Weitere Attribute“ (eine je Zeile, `name=wert`), die 1:1 ins Attribut-Array wandern, etwa `maxlength`, `autocomplete` oder `data-*`; `class` wird mit den CSS-Klassen zusammengeführt. Textareas haben statt der TinyMCE-Checkbox eine Editor-Auswahl: TinyMCE, CKEditor 5 oder MarkdownEditor, jeweils mit Profil (Vorschläge aus den installierten Addons). Die Live-Vorschau lädt die Assets der Editor-Addons mit, TinyMCE und CKEditor 5 erscheinen dort also wie im Modul.
- **Form Builder:** Vorschau, Eingabe- und Ausgabecode liegen jetzt als unabhängig auf- und zuklappbare Abschnitte unter der Baufläche, anfangs ist nur die Vorschau offen. Offene Abschnitte werden im Browser gemerkt, in der Leiste darüber gibt es „Alle auf / zu“ und „Eingabecode kopieren“. Die Slot-Warnung bleibt außerhalb sichtbar.

### Behoben

- **Form Builder, Wrapper ohne Ablagefläche:** Collapse, Accordion, Spalte und Inline hatten in der Baufläche keinen Bereich für Kinder, man konnte nichts hineinlegen. Jetzt haben alle Container eine Ablage; Spalten liegen in ihrer Breite nebeneinander (12er-Raster) und zeigen „Spalte 6/12“ im Kopf, die Palette hat die Vorlagen „2 Spalten (6 + 6)“ und „3 Spalten (4 + 4 + 4)“, die Wrapper-Einträge tragen Tooltips.
- **Bedingungen mit mehrteiligen Ids:** `setVisibleIf('1.0.type', …)` fand das Quellfeld im klassischen Modul nicht (Name `REX_INPUT_VALUE[1][0][type]`), die Bedingung blieb wirkungslos. `assets/mform.js` löst gepunktete Ids jetzt auf Namen und Id-Suffix auf.
- **Wrapper-Attribute nicht escaped:** Attributwerte an Fieldset, Tabs, Collapse und Modal wurden roh ausgegeben; das JSON in `data-mform-condition` eines bedingten Fieldsets war damit ungültig und fiel auf die erste Bedingung zurück. Der Parser escaped Wrapper-Attribute jetzt wie die form-group-Attribute.
- **Flex-Repeater:** Steuerwerte (`form-group-class`, `form-group-attributes`, `visible_if`, `hidden_if`, `a11y`) landeten als Attribute am Eingabeelement statt nur an der form-group.

## Version 10.0.0-beta.4

**BETA, nicht für Produktion.** Vierte Beta von MForm 10 (13.09.2026): nur zum Testen, vorher Backup anlegen. Plan und Stand in `docs/ROADMAP_10.md`, Rückmeldungen im Tracking-Issue #448. 9.5.x wird im Branch `9.x` gepflegt. Update von beta.3 ohne Datenänderung.

### Geändert

- **Form Builder:** Die Vorschau steht jetzt unter dem Ausgabecode, Eingabe- und Ausgabecode bleiben damit direkt untereinander.
- **Doku:** Seite „Was ist neu in MForm 10“ (bisher MForm 9), MBlock-Bezüge aus den Kapiteln Widgets, Custom-Link, Repeater und CheckboxGroup entfernt bzw. auf die Migration verwiesen, HTML5-Feldmethoden in den Grundlagen, falsche Beispiele korrigiert (Spalten im Tutorial, `addSelectField`-Parameter, `addTextAreaField`, Repeater-`layout`), Optionstabellen des Repeaters vervollständigt, README.de mit Beta-Hinweis und PHP-8.4-Badge. Neue Umstiegs-Checkliste 9.5 → 10 in „Was ist neu“. Der MBlock-Konverter bleibt Teil von MForm.

### Behoben

- **`MFormOutput::link()` / `linkUrl()`:** lösen jetzt auch `redaxo://ID` auf, das Format, das das Custom-Link-Widget speichert (bisher nur `rex-article://ID` und numerische Ids). Doku und Changelog nannten `addMFormMedialistField()`, diese Methode gibt es nicht.

## Version 10.0.0-beta.3

**BETA, nicht für Produktion.** Dritte Beta von MForm 10 (13.09.2026): nur zum Testen, vorher Backup anlegen. Plan und Stand in `docs/ROADMAP_10.md`, Rückmeldungen im Tracking-Issue #448. 9.5.x wird im Branch `9.x` gepflegt. Update von beta.2 ohne Datenänderung.

### Neu

- **Repeater-Bedienung:** Kopfzeile mit Label, Anzahl der Einträge und den Aktionen rechts („Alle auf / zu“, „Hinzufügen“, „Einfügen“); unter der Liste ein durchgehender „Hinzufügen“-Streifen statt eines frei stehenden Buttons, ebenso in verschachtelten Repeatern. `show_add_button => false` zeigt bei leerem Repeater den Streifen unter der Liste. Das Label trägt nicht mehr `control-label` (stand im horizontalen Formular rechtsbündig).

## Version 10.0.0-beta.2

**BETA, nicht für Produktion.** Zweite Beta von MForm 10 (11.09.2026): nur zum Testen, vorher Backup anlegen. Plan und Stand in `docs/ROADMAP_10.md`, Rückmeldungen im Tracking-Issue #448. 9.5.x wird im Branch `9.x` gepflegt. Update von beta.1 ohne Datenänderung; die neue Repeater-Datenversion ist Opt-in.

### Neu

- **Migrationsassistent, Teil 2** (#451): M5 Medialist-/Linklist-/Bildlisten-Werte werden normalisiert und gegen Medienpool und Struktur geprüft (fehlende Dateien/Artikel als Warnung), Listenfelder kommen aus der Modul-Analyse. M6 mehrsprachige Werte (Sprach-Id → MBlock-Liste) werden je Sprache konvertiert. M7 YForm: Schritt 6 des Assistenten und `mform:migrate --yform[=tabelle.spalte]` konvertieren MBlock-Daten in YForm-Tabellen (Typ `mblock` oder Text-Spalten mit MBlock-JSON) mit Backup und Rollback und stellen den Feldtyp optional auf `textarea` um. Klasse `YFormMBlockMigrator`.
- **Barrierefreiheits-Prüfung für Medien-Felder** (#397): Option `a11y` an `addMediaField()`, `addMedialistField()`, `addMFormMediaField()`, `addImagelistField()`, `addCustomLinkField()` und `addCustomLinkMultipleField()`. Prüft zur Laufzeit gegen den Medienpool (API `mform_a11y_check`, nur für Backend-Benutzer), zeigt Befunde direkt unter dem Widget mit Link „Metadaten bearbeiten“, je Datei bei Listen, `strict` blockiert das Speichern. `med_alt` berücksichtigt dekorative Bilder (MediaPlace-ALT-Status, `med_alt_decorative`); ist MediaPlace mit eigenem ALT-Feld aktiv, zählt wie dort nur dieses Feld, jedes weitere `med_*`-Feld ist prüfbar, mehrsprachige metainfo_lang_fields-Felder je Online-Sprache, MediaPlace-Metadaten über `mediaplace:<key>`. Keine Änderung an gespeicherten Daten. Neue Seite „Einstellungen“: Prüfung global abschaltbar und optional als Standardprüfung (ALT-Text) für alle Medien-Felder; `'a11y' => false` nimmt ein Feld aus. Befunde haben einen „Erneut prüfen“-Button, nach Rückkehr aus dem Medienpool-Tab wird automatisch neu geprüft; direkt nach einer neuen Auswahl erscheint „Metadaten werden geprüft …“, bis die Antwort da ist; ohne Befund erscheint kein Hinweis. Klasse `FriendsOfRedaxo\MForm\A11y\MediaMetaChecker`, Doku `docs/16_a11y.md`. Nebenbei behoben: Steuerwerte `form-group-attributes` landeten im Parser auch als Attribute am Eingabeelement, und form-group-Attribute wurden im Parser nicht HTML-escaped.
- **Repeater-Datenformat mit Version** (#452): Option `'data_version' => 2` speichert einen Umschlag `{"__v":2,"items":[...]}`; Standard bleibt die reine Liste, bestehende Werte bleiben lesbar. `MFormRepeaterHelper::decode()`, `MFormOutput` und die Ausgabehelfer lesen beide Formate (auch verschachtelt), neu `encode()`, `dataVersion()`, `unwrap()`, `items()`. Typisierter Zugriff über `MFormOutput::items()` / `item()` mit `MFormRepeaterItem`: `media()`, `medialist()`, `article()`, `linklist()`, `dataset()` (MForm- und Linkmap-Format), `url()`, `linkType()`, `items()` für verschachtelte Repeater.
- **Linkmap-Bridge** (#447): Bei installiertem Linkmap öffnen Custom-Link-Buttons das Linkmap-Overlay, `ylink`-Quellen nutzen den Datensatz-Picker von Linkmap statt des YForm-Popups (Speicherformat unverändert `rex-<tabelle>://<id>`). `assets/js/linkmap-bridge.js` definiert `window.rex5LinkmapBridge` nur, wenn Linkmap es nicht schon tut; ohne Linkmap keine Verhaltensänderung.
- **Form Builder**: Palette um Collapse, Accordion, Column, Inline, Radio Image/Icon/Color und Text/Textarea (readonly) ergänzt (#425); Medien-Felder haben eine Checkbox für die A11y-Prüfung (`'a11y' => ['med_alt']`). JSON-Export und -Import des Builder-Stands mit Versionsmarker `mformBuilderVersion` und Migrations-Hook (#406). Live-Vorschau im Iframe über die API `mform_builder_preview` (nur Admins, CSRF): rendert den erzeugten Eingabe-Code wie ein Modul, Backend-CSS und Theme (Light/Dark) inklusive, Auto-Aktualisierung mit Verzögerung oder per Button (#407).
- **Renderpfade, Teil 2** (#437): Wrapper-Markup (Fieldset, Legend, Collapse mit Toggle, Collapse-Gruppe, Spalten, Tabs, Modal) kommt in beiden Pfaden aus dem Theme-Fragment `mform_wrapper.php` über den neuen `MFormWrapperRenderer`. Der Flex-Repeater hatte das Markup bisher per `sprintf` nachgebaut; eigene Themes greifen damit auch im Repeater. Nebenbei behoben: `addModalElement()` ignorierte im klassischen Parser die Button-Klasse (immer `btn-default`). Golden-Snapshots für beide Pfade unter `tests/__snapshots__`. Teil 4: Die Feld-Zeile (form-group mit Label- und Feldspalte, Notice) rendert der Flex-Repeater über das Parser-Fragment `mform_default.php` (`MFormWrapperRenderer::formGroup()`); die Repeater-Klassen `mfr-field-group`, `mfr-field-label`, `mfr-field-col` bleiben für die Layouts erhalten. Teil 3: Collapse- und Accordion-Gruppen werden auch im Flex-Repeater gebildet (vorher ließ sich ein Collapse im Repeater-Item nicht öffnen, weil `mform.js` Toggles nur in `.collapse-group` initialisiert), und `addInlineElement()` rendert im Repeater wie im Parser über das Fragment.

## Version 10.0.0-beta.1

**BETA, nicht für Produktion.** Erste Beta von MForm 10 (11.09.2026): nur zum Testen, vorher Backup anlegen. Plan und Stand in `docs/ROADMAP_10.md`, Rückmeldungen im Tracking-Issue #448. 9.5.x wird im Branch `9.x` gepflegt.

### Neu

- **Field-Type-Registry** (#399): `MForm::registerFieldType($type, $renderer)` registriert eigene Feldtypen aus Fremd-Addons, `addCustomField($type, $id, …)` setzt sie ins Formular. Der Renderer (`FieldTypeInterface`) wird im klassischen Parser und im Flex-Repeater genutzt; der `FieldRenderContext` liefert Name/Id/Wert bzw. den Repeater-Feldschlüssel. Grundlage für Linkmap-, MediaPlace- und relation_select-Feldtypen.
- **Migrationsassistent MBlock → Repeater, Teil 1** (#450): Die Seite „MBlock zu Repeater“ führt in fünf Schritten: Inventar (M10: Module mit `MBlock::show()`, Slices, Slots, Feldtypen, Risiko), Code konvertieren, Modul-Kopie anlegen, Daten migrieren, Slices umhängen. Neu: Legacy-Key-Map automatisch aus dem Eingabe-Code (M1: `addMediaField(2)` → `media_2`, `addCustomLinkField("$id.0.1")` → `link`, editierbar), alle Slots eines Moduls in einem Lauf (M2), verschachtelte MBlock-Daten rekursiv und `MBlock::show($id, $form)` ohne `->show()` (M3), `mblock_offline` → `__disabled` inkl. Entfernen des Hidden-Felds (M4), Backup-Tabelle mit Rollback je Lauf-Token (M8), Console-Command `mform:migrate` mit Inventar, Dry-Run, `--apply`, `--create-module`, `--reassign`, `--rollback` (M9). Auskommentierter Code wird ignoriert, `copy_paste` wird übernommen. Klassen: `MBlockModuleAnalyzer`, `MBlockInventory`, erweiterte `MBlockToRepeaterConverter`/`MBlockToRepeaterMigrator`.
- **Modul-Linter** (#454): `mform:lint [--module=ID] [--yform] [--severity=…] [--json]` findet `MBlock::show()`, MBlock-`use`, `mblock_offline`, numerische Widget-Ids und Präfix-Feldnamen in Repeater-Formularen, `rex_var::toArray()` für Repeater-Slots und YForm-Felder vom Typ mblock. Exit-Code 1 bei Fehlern. Klasse `FriendsOfRedaxo\MForm\Lint\ModuleLinter`.
- **Test-Suite, Grundstock** (#453): PHPUnit 11 (`composer install`, `vendor/bin/phpunit`). Suite `unit` läuft ohne REDAXO (Analyzer, Konverter, Linter), Suite `redaxo` bootet eine Installation über `MFORM_REDAXO_PATH` (klassisches Layout) oder `MFORM_REDAXO_BOOT` (eigene Boot-Datei) und deckt Parser-Regressionen aus #443/#444 (show() mehrfach, Widget-IDs, Escaping) sowie Migrator, Backup/Rollback und Umhängen gegen die Datenbank ab. CI führt beide Suiten aus, dazu einen Playwright-Smoke (`tests/e2e`, `npm run test:e2e`) gegen die frisch installierte Instanz: Renderer-Parität, Demo-Seiten, Form Builder, Migrationsseite.
- **Renderpfade** (#437): Tab-Logik in `MFormLayoutCore` zusammengezogen (`tabNavLabel()`, `tabGroupClass()`, `stripTabMetaAttributes()`, `TAB_META_ATTRIBUTES`), Parser und Flex-Repeater nutzen dieselben Helfer. Paritäts-Test `RenderParityTest` prüft Wrapper-Kombinationen (Tooltip, Spalten, Modal, Full, Tabs, Collapse) in beiden Pfaden und hält das Parser-HTML als Golden-Snapshot fest (`MFORM_UPDATE_SNAPSHOTS=1` erneuert ihn).
- **HTML5-Eingabefelder** (#409): `addNumberField()`, `addRangeField()` (mit Live-Wertanzeige), `addDateField()`, `addDateTimeField()`, `addTimeField()`, `addEmailField()`, `addColorField()`. Dünne Wrapper um `addInputField()`, `min`/`max`/`step`/`pattern` über `$attributes`. Funktionieren im Flex-Repeater, stehen im Builder in der Palette (mit Min/Max/Step-Eingaben) und in der Demo „HTML5-Eingabefelder“.

- **Gemeinsame Design-Tokens** (#455): `assets/css/mform-tokens.css` definiert eine Palette (`--mform-surface`, `--mform-text`, `--mform-border`, `--mform-link`, `--mform-radius`, …) für Light, Dark (`body.rex-theme-dark`) und Auto (`prefers-color-scheme`). Custom Link, Custom Link Multiple, Bild-/Linkliste, Flex-Repeater, Checkbox-Gruppe, Farb- und Range-Felder und die Tabs mappen ihre bisher drei voneinander abweichenden Farbsätze auf diese Basis. Abgestimmt auf Linkmap und MediaPlace, damit Overlay und Widget zusammenpassen. Eingabefelder, Input-Groups und Buttons sind eckig wie im REDAXO-Backend (`--mform-radius: 0`), abgerundet bleiben nur Container wie Repeater-Items. Eigene Anpassungen: Tokens im Projekt-CSS überschreiben, siehe `docs/09_templates.md`.

### Behoben

- **Range-Feld:** Slider und Live-Wert stehen jetzt auch im klassischen Formular in einer Zeile (die Regel griff nur mit `form-control`, das Range-Felder nicht tragen). Farbfelder bekommen Rahmen und Fokus-Ring der übrigen Eingaben.
- **Tabs:** Horizontale Reiter brechen bei wenig Platz zeilenweise um statt spaltenweise zu stapeln (Flex statt Bootstrap-Floats).
- **`show()` mehrfach aufrufbar, Teil 3:** `setCustomId()` stellte bei jedem Durchlauf erneut das `rv`-Präfix voran (`rvrv1_1_0_t`), `setDefaultClass()` hängte die Standardklasse jedes Mal wieder an. Beide passieren jetzt nur noch einmal je Item.

### Voraussetzungen

- **PHP-Mindestversion 8.4** (bisher 8.0). Grund: der neue HTML5-Parser `\Dom\HTMLDocument` (#402, #446). CI prüft nur noch 8.4.

### Entfernt

- **MBlock-Support** (#449): MBlock wird nicht mehr getestet und dokumentiert. `MBlock::show($id, $mform->show())` mit String funktioniert technisch weiter. Das Demo-Modul „MBlock-Test: Medialist + Linklist“ und das Doku-Kapitel zur Weiterverwendung sind entfernt. Die Tooltip-Klasse heißt jetzt `mform-info-tooltip`, `mblock-info-tooltip` bleibt als zweite Klasse am Element erhalten.

## Version 9.5.0

### Neu

- **Repeater-Option `show_add_button`:** Mit `'show_add_button' => false` erscheint nur noch ein einzelner „Hinzufügen"-Button (oben), und nur solange der Repeater leer ist. Sobald ein Item existiert, reicht das „+"-Icon am Item, und die Toolbar-Buttons verschwinden. So bleibt der Einstieg bei `default_count => 0` möglich, ohne dass die Buttons danach doppelt herumstehen. Gilt auch für verschachtelte Repeater. `show_add_buttons` (Plural) wird als Alias akzeptiert. Im Formbuilder als Checkbox verfügbar. (#442)

### Behoben

- **`show()` mehrfach aufrufbar auch bei mehrteiligen Feld-IDs (`1.0.feld`):** Nachbesserung zu 9.4.2 (CodeRabbit-Hinweis in #443). `getWidgetId()` schrieb die Variablen-ID weiterhin als String ins Item zurück, und `setVarAndIds()` wandelt Arrays ohnehin in Klammer-Strings um. Beim zweiten `show()` (MBlock ruft es je Block auf) erkannte der Parser mehrteilige IDs deshalb nicht mehr und rendert Medien-, Medialist- und Link-Felder mit `REX_INPUT_MEDIA[1][0][feld]` statt `REX_INPUT_VALUE[1][0][feld]`. Jetzt liest `getWidgetId()` nur noch, Feldnamen entstehen über `varIdBracketed()`, und die Erkennung mehrteiliger IDs (`varIdParts()`) funktioniert für Array und String gleichermaßen. Betrifft `lib/MForm/Parser/MFormParser.php`.
- **Werte wurden bei wiederholtem `show()` doppelt escaped:** `MFormItemManipulator::setVarAndIds()` wendete `htmlspecialchars()` bei jedem Durchlauf erneut auf den bereits escapten Wert an – aus `&amp;` wurde `&amp;amp;`, aus `&quot;` `&amp;quot;`. Betraf Text-, Textarea- und ähnliche Felder, sobald `show()` mehrfach lief (MBlock mit übergebenem MForm-Objekt). `MFormItem` merkt sich jetzt, dass der Wert escaped ist (`$valueEscaped`, wird von `setValue()` zurückgesetzt), das Escaping passiert nur noch einmal. Betrifft `lib/MForm/DTO/MFormItem.php`, `lib/MForm/Utils/MFormItemManipulator.php`.

## Version 9.4.2

### Behoben

- **Medien-/Medialist-Felder im zweiten und jedem weiteren MBlock-Block verloren ihren Feldnamen:** `MFormParser::getWidgetId()` schrieb die Variablen-ID beim ersten `show()` ohne äußere Klammern zurück ins Item (`[1]` → `1`) und schnitt bei jedem weiteren `show()` erneut ein Zeichen vorn und hinten ab (`1` → leer). MBlock ruft `show()` bei übergebenem MForm-Objekt je Block auf, ab dem zweiten Block hießen die Felder deshalb `REX_INPUT_MEDIA[]` statt `REX_INPUT_VALUE[1][n][REX_MEDIA_1]` und alle Widgets bekamen dieselbe ID. Sichtbarer Effekt: Das gewählte Medium stand zwar im Feld, wurde beim Speichern aber nicht dem Block zugeordnet – unabhängig davon, ob Medienpool oder MediaPlace die Auswahl lieferte. `getWidgetId()` entklammert jetzt nur noch, wenn tatsächlich Klammern vorhanden sind, und ist damit beliebig oft aufrufbar. Betrifft `lib/MForm/Parser/MFormParser.php`.

## Version 9.4.1

> **Voraussetzung: [MediaPlace](https://github.com/FriendsOfREDAXO/mediaplace) ≥ 2.0.0.** Wer MediaPlace einsetzt, sollte vor diesem Update auf Version 2.0.0 oder neuer aktualisieren (siehe "Behoben" unten) – mit einer älteren MediaPlace-Version wird das Overlay sonst nicht mehr erkannt und es öffnet sich wieder der klassische Medienpool-Popup.

### Behoben

- **MediaPlace-Erkennung nutzte noch das alte globale JS-Objekt `MP3`:** `window.rex5MediaplaceBridge` in `assets/js/mediaplace-bridge.js` prüfte auf `MP3.open()`/`MP3.openFile()`, MediaPlace hat sein globales Overlay-Objekt seit Version 2.0.0 aber in `MP` umbenannt. Dadurch öffnete sich bei aktuellem MediaPlace wieder der klassische Medienpool-Popup statt des Overlays. Auf `MP` aktualisiert.

## Version 9.4.0

### Neu

- **MediaPlace-Unterstützung für alle Medien-Picker-Widgets** - Custom-Link (Einzelmedium + Vorschau), Medialisten-Widget (`REX_MEDIALIST`/`REX_CUSTOM_MEDIALIST`, "Öffnen"/"Hinzufügen"/"Ansehen") und das ältere Bilderlisten-Widget öffnen jetzt automatisch das [MediaPlace](https://github.com/FriendsOfREDAXO/mediaplace)-Overlay statt des klassischen Medienpool-Popups, sofern das AddOn installiert und aktiv ist - ohne MediaPlace ändert sich nichts. Die Erkennung läuft über die neue, zentrale `assets/js/mediaplace-bridge.js` (`window.rex5MediaplaceBridge`, gleiches Prinzip wie bei tinymce/cke5), auf die alle drei Widget-Skripte zurückgreifen, statt die Weiche mehrfach zu duplizieren. Eine konfigurierte `types="jpg,png"`-Beschränkung bleibt dabei hart durchgesetzt (MediaPlace ≥1.3.6 vorausgesetzt, über `MP3.open()`s neue `allowedExtensions`-Option) - ohne diese MediaPlace-Version filtert sie nur den Start-Tab, ohne die Auswahl zu blockieren.

## Version 9.3.1

### Neu

- **YLink-Labelspalten konfigurierbar** - Für `ylink`-Quellen können die Spalten zur sichtbaren Datensatz-Beschriftung jetzt explizit angegeben werden, z. B. per `label_columns` im Array oder per vierter String-Komponente mit `|`-getrennter Spaltenliste.

### Behoben

- **Dropdowns im Flex-Repeater werden nicht mehr abgeschnitten** - Offene Bootstrap-Dropdowns dürfen in Repeater- und Nested-Repeater-Items jetzt über den Item-Rahmen hinausragen, statt durch `overflow: hidden` gekappt zu werden.
- **Custom-Link erkennt `rex-<table>://<id>` im Widget klarer** - Gespeicherte YForm-/Datensatz-Links zeigen im sichtbaren Label jetzt nach Möglichkeit einen lesbaren Datensatznamen statt nur des Rohwerts.

### Verbesserungen

- **Datensatz-Label mit sinnvollen Fallbacks** - Für `rex-<table>://<id>` werden bevorzugt `name` + `surname`, alternativ `title`, `label`, `headline` oder `bezeichnung` als Widget-Beschriftung verwendet.
- **Custom-Link-Datensatzauflösung flexibler** - Bei gespeicherten `rex-<table>://<id>`-Werten nutzt das Widget bevorzugt die je Linkquelle konfigurierten Label-Spalten und fällt erst danach auf die bisherigen Standard-Fallbacks zurück.

## Version 9.3.0

### Behoben

- **Row/Column-Grundverhalten vereinheitlicht (klassischer Parser + Flex-Repeater)** - `addColumnElement()` wird jetzt in allen relevanten Renderpfaden konsistent in `row`-Gruppen geführt. Damit ist kein manueller HTML-Workaround mit `addHtml('<div class="row">')` mehr nötig.
- **Modal-Wrapper auf Bootstrap-Row ausgerichtet** - Der Modal-Button-Wrapper rendert jetzt konsistent als `row form-group` (klassischer Parser und Flex-Repeater), damit `col-*`-Spalten erwartungsgemäß funktionieren.
- **`setTooltipInfo()` im Flex-Repeater funktionsgleich zum Parser** - Label- und Tooltip-Rendering laufen jetzt über einen gemeinsamen internen Renderer. Dadurch wird der Tooltip im Repeater nicht mehr ignoriert und die Label-Aufbereitung (inkl. Sprach-Array-Fallback) bleibt über beide Pfade konsistent.
- **Default-Tooltip-Icon angepasst** - Wenn bei `setTooltipInfo()` kein eigenes Icon übergeben wird, verwendet MForm jetzt standardmäßig `fa-info-circle` statt `fa-exclamation`.
- **Label-Auflösung für Wrapper/Navigation vereinheitlicht** - Repeater-, Modal-, Collapse- und Tab-Labels verwenden jetzt in beiden Renderpfaden dieselbe locale-fähige Auflösung (statt „erstes Array-Element“). Das reduziert Drift bei mehrsprachigen Label-Arrays.
- **Tabs in beiden Pfaden generell angeglichen** - Active-/Pull-Right-Auswertung, Nav-Klassenbildung, Layout-/Style-Flags (`vertical`/`modern`) sowie die Bereinigung tab-spezifischer Meta-Attribute sind jetzt in Parser und Flex-Repeater konsistent umgesetzt (inkl. robuster Truthy-Auswertung für `true`/`1`).
- **Selectpicker in Repeatern stabilisiert** - Wenn bei `.selectpicker` kein explizites `data-container` gesetzt ist, wird beim Initialisieren standardmäßig `body` verwendet. Das verhindert falsch angedockte Dropdowns in verschachtelten Wrappern/Reapeatern.
- **Copy/Paste-UX im Repeater entkoppelt und bereinigt** - Das Kopieren ist jetzt eine klare Aktion ohne klebrigen Toggle-Zustand. Die Einfügen-Buttons folgen konsequent dem Clipboard-Status und bleiben nicht mehr unbeabsichtigt sichtbar.
- **Clipboard auf Modultyp + Repeater begrenzt** - Ein kopiertes Item kann jetzt nur noch in Blöcken desselben Modultyps und im selben Repeater eingefügt werden. Dadurch erscheinen Einfügen-Aktionen nicht mehr in fachfremden Bereichen.
- **Toolbar-Einfügen semantisch aufgeteilt** - Oben wird jetzt am Anfang eingefügt, unten am Ende. Beide Buttons bleiben kompakt mit dem Label „Einfügen“, die genaue Position wird über den Title vermittelt.
- **Kopieren beenden kompakt und eindeutig** - Für den aktiven Clipboard-Zustand gibt es ein eigenes Symbol (Copy mit X-Overlay) inklusive Tooltip-Titel „Kopieren beenden“, damit der Exit aus dem Copy-Modus sofort erkennbar ist.
- **Style-Fixes für Repeater-Aktionsbuttons** - Die Buttonflächen und Hover-Zustände im Flex-Repeater wurden für Light- und Dark-Mode vereinheitlicht. Der Plus-Button bleibt grün, der Delete-Button wieder klar als weißer Danger-Button mit rotem Icon erkennbar, und die Icon-Kontraste bleiben in beiden Dark-Modi sauber lesbar.
- **Einfache Feldparität im Flex-Repeater erweitert** - `datetime` wird im Repeater-Template jetzt direkt gerendert, Textfelder unterstützen Datalist-Optionen analog zum Parser, und `markitup` wird bewusst als normale `textarea`-Fallback-Ausgabe behandelt.
- **Password-Input in beiden Renderpfaden angeglichen** - `password` wird jetzt wie andere einfache Input-Typen sowohl im klassischen Parser als auch im Flex-Repeater konsistent als Eingabefeld gerendert.
- **Conditional Fieldset im Builder korrekt generiert** - Für bedingte Fieldsets wird kein doppeltes verschachteltes Fieldset mehr erzeugt.
- **`setVisibleIf()` im Top-Level-Codegenerator repariert** - Die Builder-Ausgabe erzeugt jetzt gültiges Method-Chaining und zerschießt keine nachfolgenden Feldaufrufe mehr.
- **`visible_if` im Flex-Repeater funktionsfähig** - Die Condition-Quellfeldsuche erkennt jetzt auch Repeater-Felder zuverlässig (inkl. Toggle/Checkbox-Fälle), sodass `setVisibleIf('toggle_checkbox', '=', '1')` korrekt reagiert.

### Neu

- **Renderer-Parität Demo/Smoke-Checks** - Neue Demo-Seite `demo_renderer_parity` zur Gegenprobe von Parser-HTML und Flex-Repeater-Template-HTML inkl. Marker-Checks für Tooltip, Row-/Modal-Klassen und Full-Layout.
- **Optionale Row-Klassen für Auto-Column-Gruppen** - Für automatisch erzeugte Column-Row-Wrapper können jetzt zusätzliche Klassen per `data-group-column-row-class` (Alias: `data-group-row-class`) gesetzt werden.
- **Optionale Row-Klassen für Modal-Wrapper** - Zusätzliche Klassen für den Modal-Row-Wrapper sind jetzt per `data-modal-row-class` (Alias: `data-group-row-class`) möglich.
- **Einfaches `visible_if` für Einzelfelder** - Über `setVisibleIf($sourceField, $operator, $compareValue)` lassen sich einzelne Felder direkt ein- und ausblenden, ohne zusätzliches Wrapper-Fieldset.
- **Builder-Optionen für beide Sichtbarkeitsmodi** - Der Form Builder unterstützt jetzt sowohl feldbasiertes `visible_if` (Einzelfelder) als auch `addConditionalFieldsetArea()` für komplette Fieldset-Bereiche.
- **Neue Extended-Demo `visible_if`** - Beispielmodul ergänzt, das beide Varianten kombiniert (Einzelfeld + Conditional-Fieldset + Repeater).

## Version 9.2.4

### Entfernt

- **Legacy-Alpine-Assets bereinigt** - Die alten, nicht mehr eingebundenen Alpine-Repeater-Dateien wurden entfernt. Der Flex-Repeater ist jetzt der einzige aktive Repeater-Pfad im AddOn.

## Version 9.2.3

### Behoben

- **Repeater + Custom-Link stabilisiert** - Bestehende String-Werte in `addCustomLinkField()`-Repeatern werden beim Initialisieren jetzt in das erwartete Objektformat normalisiert. Dadurch verschwinden die `[object Object]`-Fehler im Label-Feld, und das Speichern überschreibt nicht mehr unberührt gelassene Links mit kaputten Werten.
- **Bootstrap-Wrapper im Flex-Repeater korrigiert** - Die gemeldeten `form-group`-Container erhalten jetzt konsistent die fehlende `row`-Klasse, damit `col-*`-Spalten wieder mit den erwarteten Abständen gerendert werden.

## Version 9.2.2

### Behoben

- **FlexRepeater-Decode mit Richtext stabilisiert** - `MFormRepeaterHelper::decode()` behandelt Inhalte mit `<br>` (z. B. aus TinyMCE/CKE5) jetzt korrekt. Das JSON wird zuerst unverändert decodiert; die `<br>`-Normalisierung greift nur noch als Fallback für durch `nl2br()` veränderten REX-Output. Dadurch liefern Repeater mit mehrzeiligem Richtext nicht mehr fälschlich ein leeres Array.

## Version 9.1.4

### Neu

- **MBlock-Konverter deutlich erweitert** - Das Migrationswerkzeug (`mform/migration`) bietet jetzt einen robusteren End-to-End-Workflow fuer MBlock -> Repeater, inklusive:
  - Erzeugen eines neuen konvertierten Moduls mit Prefix `mfr_` und Timestamp
  - Direktes Umhaengen ausgewaehlter Slices auf ein Zielmodul
  - **Revert-Funktion** fuer die letzte protokollierte Umhaengung (Rollback per Reassign-Token)
- **Legacy-Key-Mapping im Datenlauf** - Fuer problematische Alt-Keys (z. B. numerischer Key `1`) kann jetzt ein explizites Mapping auf sprechende Repeater-Feldnamen gesetzt werden (Einzelfeld + JSON-Mapping).

### Verbesserungen

- **Media-Migration robuster** - `REX_MEDIA_1` wird in der Datenmigration auf `media` gemappt; leere Legacy-Keys werden bereinigt.
- **Output-Fallback fuer Alt-/Neu-Keys** - Konvertierter Output kann auf neue und alte Keys reagieren (`media` / `REX_MEDIA_1`), um Uebergangsphasen abzufangen.
- **UX im Migrationswerkzeug verbessert**
  - klare Erfolgsrueckmeldungen nach Laden, Konvertierung, Dry-Run, Umhaengen und Revert
  - Form-Aktionen springen nach Submit wieder zum passenden Abschnitt (Anker-Navigation)
  - sichtbarer Hinweis auf Konverter-Grenzen (nicht alle Spezialfaelle sind vollautomatisch konvertierbar)

### Qualitaet

- **RexStan-Check durchgefuehrt und bereinigt** - Das Addon `mform` ist nach den Anpassungen erneut statisch geprueft, Ergebnis: **0 Fehler**.

## Version 9.1.3

### Neu

- **Migrationswerkzeug MBlock → Repeater** – neue Backend-Seite (`mform/migration`), die MBlock-basierten Modul-Code halbautomatisch auf den MForm-9-Repeater umstellt. Eingabe: entfernt Feldnamen-Präfixe (`1.0.header` → `header`) und ersetzt `MBlock::show(...)` durch `addRepeaterElement(...)`. Ausgabe: stellt `rex_var::toArray("REX_VALUE[n]")` der Repeater-Slot-ID auf `MFormRepeaterHelper::decode(n)` um. Gruppierte Einzel-Einstellungsfelder (andere Slot-IDs) bleiben unangetastet; Hinweise markieren manuell zu prüfende Konstrukte (z. B. numerische Media-/Link-Felder). Das Werkzeug erzeugt nur Vorschlags-Code und verändert keine Module oder Daten. Zugrunde liegende Logik in `FriendsOfRedaxo\MForm\Migration\MBlockToRepeaterConverter` (auch programmatisch nutzbar).

### Behoben

- **Schalter-Konsistenz fuer Listen-Widgets** - `addLinklistField()` und `addMedialistField()` respektieren jetzt wie `addLinkField()` den Schalter `MForm::useCustomLinkForClassicWidgets(true/false)`.
- **MBlock-Testbeispiel ergaenzt** - neue Expert-Demo fuer `medialist`/`linklist` im MBlock-Kontext mit direkt kopierbarem Modulcode.

## Version 9.1.2

### Behoben

- **`decodeById()` Slice-Kontext korrigiert** – die Aufloesung verwendet keinen global gecachten Slice mehr. Dadurch erfolgt die Ausgabe jetzt korrekt je Struktur-Slice (`ctype`), Sprache (`clang`) und aktivem Request-/Versionskontext.

---

## Version 9.1.1

### Verbesserungen

- **Flex-Repeater: konsistentere Collapse-Icons** – das Umschalten zwischen offen/geschlossen verwendet jetzt klar unterscheidbare Font-Awesome-`fa-regular`-Zustände (`fa-window-minimize` / `fa-window-maximize`) statt gemischter Darstellungen.
- **Flex-Repeater: Icon-State-Handling vereinfacht** – alte Zwischenvarianten und Custom-Icon-Sonderfälle wurden entfernt, wodurch das Verhalten in Header und Nested-Elementen einheitlicher ist.

---

## Version 9.1.0

### Neu

- **Tabs als ID-freie Implementierung** – `addTabElement()` funktioniert jetzt stabil in verschachtelten und dynamischen Kontexten (z. B. FlexRepeater, Fieldset, Collapse, Modal), ohne Bootstrap-ID-Verkabelung und ohne Kollisionen zwischen geklonten Instanzen.
- **Optionale Tab-Modernisierung** – Tab-Navigation kann optional als modernisierte Variante gerendert werden über `tab-style => 'modern'` bzw. `data-group-tab-style => 'modern'`.
- **Optionale vertikale Tab-Navigation** – Tabs können optional links neben dem Inhalt dargestellt werden über `tab-layout => 'vertical'` bzw. `data-group-tab-layout => 'vertical'` (inkl. Mobile-Fallback auf gestapelte Ansicht).
- **Font-Awesome-Icons je Tab** – Icon-Unterstützung über `tab-icon` bleibt erhalten und funktioniert weiterhin in den neuen Tab-Varianten.
- **Form Builder erweitert (Issue #403, 9.1 Scope)** – neue Palette-/Generator-Unterstützung für `addColorSwatchField()`, `addToggleCheckboxField()`, `addModalElement()` sowie Alert-Elemente (`addAlertInfo/Warning/Danger/Success`).

### Verbesserungen

- **Repeater-Decode mit Slot-ID** – `MFormRepeaterHelper::decode()` akzeptiert jetzt neben String-Payloads auch direkt numerische Value-Slots (z. B. `decode(1)`).
- **Klare API für Slot-basierten Zugriff** – neue Methode `MFormRepeaterHelper::decodeById(int $valueId)` für die direkte Auflösung über den REDAXO-Value-Slot.
- **MFormOutput mit Slot-ID** – `MFormOutput::from()` akzeptiert nun ebenfalls numerische Value-Slots (z. B. `from(3)`) zusätzlich zu String-Quellen und Arrays.
- **Form Builder Output aktualisiert** – generierter Repeater-Output nutzt nun bevorzugt `MFormRepeaterHelper::decode(<slot>)` statt `decode('REX_VALUE[...]')`.
- **Doku und Demo-Beispiele vereinheitlicht** – Repeater-Beispiele wurden auf die bevorzugte Slot-ID-Variante umgestellt, die alte String-Nutzung bleibt kompatibel.
- **ColorSwatch-UX im Form Builder** – zusätzliche Hilfe im Eigenschaften-Panel, Beispiel-Palette per Klick und erweiterte Options-Syntax für CSS-Klassen-Swatches mit optionaler Preview-Farbe (z. B. `.text-primary=Primaer CSS|#2f77bc`).
- **Palette-Suche im Form Builder** – Live-Filter über Feld- und Wrapper-Typen inkl. Alias-Suche (z. B. `color`, `alert`, `link`) und Leerzustand-Hinweis bei keinen Treffern.
- **Schneller Fokus auf die Suche** – `/` fokussiert direkt das Suchfeld in der Palette.
- **Bessere Übersicht bei langen Listen** – Feld- und Wrapper-Liste haben jetzt eine maximale Höhe mit eigenem Scrollbereich in der linken Palette.
- **Barrierefreiheit bei Tabs verbessert** – ARIA-Zustände und Verknüpfungen wurden für Standard-Tabs und Repeater-Tabs ergänzt (`aria-selected`, `aria-controls`, `aria-labelledby`).

### Behoben

- **Tab-Active-Class im Parser** – fehlendes Leerzeichen beim Anhängen von `active` korrigiert, damit bestehende Klassen nicht zu ungültigen Tokens zusammenlaufen.
- **Dokubeispiele korrigiert** – fehlerhafte Beispiele in der Wrapper-/Repeater-Doku angepasst (`addCheckboxField`-Parameter, `addTextAreaField`-Methodenname).

### Kompatibilität

- Standardverhalten bleibt unverändert: Ohne neue Attribute bleiben Tabs visuell und funktional wie bisher.
- Bestehende Module mit `addTabElement()` bleiben kompatibel.

---

## Version 9.0.1

### Behoben

- **Bugfix:** Beim Hinzufügen eines neuen Slices (function=add) werden die Formularfelder nicht mehr mit den Werten des Vorgängers vorbefüllt. Das Verhalten entspricht jetzt wieder dem REDAXO-Standard. Danke an @abra100pro für den Hinweis!

## Version 9.0.0

MForm 9 fasst den neuen FlexRepeater-Standardpfad, die modernisierte Link-/Media-API, neue Feld- und Wrapper-Typen, den visuellen Form Builder sowie umfangreiche Stabilitäts- und Doku-Arbeiten in einem Major Release zusammen. Die Detailhistorie der Betas bleibt unten erhalten; diese Sektion bündelt die 9er Änderungen release-tauglich. Alle Änderungen wurden unter Wahrung der Kompatibilität umgesetzt.

### Neu

- **Neuer Standardpfad für wiederholbare Inhalte** – `addFlexRepeaterElement()` etabliert den FlexRepeater als robusten Repeater für REDAXO-Backend-Kontexte, inklusive Drag-and-Drop, stabiler Editor-Initialisierung, Copy/Paste, Aktiv/Inaktiv-Status, Toggle-All und verschachtelten Strukturen. `addRepeaterElement()` kann weiterhin verwendet werden; bestehende Repeater-Setups funktionieren also weiter und koennen schrittweise auf den neuen FlexRepeater-Pfad umgestellt werden, ohne dass bestehende Module pauschal neu gebaut werden muessen.
- **Neue Feld- und Wrapper-Typen** – hinzugekommen sind u. a. `addConditionalFieldsetArea()`, `addModalElement()`, `addColorSwatchField()`, `addCustomLinkMultipleField()` sowie die YForm-Value-Types `custom_link_multi` und `color_swatch`.
- **Modernisierte Link-/Media-Integration** – MForm bringt eigene Widgets mit und ersetzt die Systemwidgets. Mit `MFormOutputHelper::createLinkData()` / `normalizeLinkData()`, `normalizeRepeaterItems()`, `useCustomLinkForClassicWidgets(true)`, `addMFormMediaField()` und der überarbeiteten Custom-Link-Integration lassen sich klassische Widgets und neue Linkformate einheitlich verarbeiten.
- **Visueller Form Builder** – neue Backend-Seite zum Zusammenklicken von MForm-Modulen mit Live-PHP-Code-Generator, Repeater-/Wrapper-Support und Copy-Funktion für Input- und Output-Code.
- **`MFormOutput` für Frontend-Ausgabe** – neuer Fluent-Output-Helper mit Filter-, Sortier-, Gruppen-, Render- und Tag-API sowie Single-Value-Helfern wie `linkUrl()`, `picture()`, `mediaList()`, `richtext()` und `excerpt()`.
- **Template- und Projektintegration** – `registerTemplate()`, `fromTemplate()` und `applyTemplate()` ergänzen MForm um eine wiederverwendbare Template-Registry für projektweite Defaults.

### Verbesserungen

- **FlexRepeater funktional ausgebaut** – Layout-Steuerung (`horizontal`, `vertical`, `inline`), Wrapper-Support für Tabs, Collapse, Fieldsets, Inline- und Column-Gruppen, bessere Default-Styles und sauberes Scoping über eigene `.mform`-Container pro Item.
- **Link-, Media- und Listen-Widgets deutlich robuster** – Imagelist, Medialist, Linklist, Custom-Link und Multi-Link verhalten sich im Repeater und nach Reload konsistenter, inklusive Vorschau, Validierung und Popup-Übernahme.
- **Dokumentation, Demos und Backend-Navigation erweitert** – neue Einstiegsseite „Was ist neu in MForm 9?“, MFormOutput-Doku, Security-Seite, zusätzliche Demo-Module und konsistentere Backend-Struktur.
- **Code-Ausgabe komfortabler** – Copy-to-Clipboard ist nun zentralisiert und robust; falls das `code`-Addon installiert ist, werden Doku-Codeblöcke und Form-Builder-Code read-only über Monaco dargestellt.

### Stabilität und Qualität

- **Viele Repeater- und Wrapper-Regressionen behoben** – darunter Rendering von Widgets, Readonly-Feldern, Tabs, Collapse, Fieldsets, Legends, Label-HTML, Toggle-Optionen, TinyMCE-/CKE5-Reinit und MBlock-Reindexing.
- **Statische Analyse und Codebasis aufgeräumt** – Rexstan auf 0 Fehler gebracht, `empty()`-Verwendungen bereinigt, veraltete TODOs entfernt und Doku-spezifisches Inline-CSS/JS in eigene Assets ausgelagert.
- **CI- und Sicherheitsartefakte ergänzt** – `SECURITY.md` sowie GitHub-Workflow für Linting, PHP-CS-Fixer und Rexstan sind Teil des 9er Releases.

### Hinweise

- Bestehende Module bleiben weitgehend kompatibel; für bestimmte MBlock-Szenarien mit klassischen Link-/Media-Widgets wird `MForm::useCustomLinkForClassicWidgets(true)` empfohlen.
- Klassische Systemwidgets werden in diesem Kontext durch MForm-Widgets ersetzt.
- Für Repeater-Ausgabe mit Online/Offline-Status ist `MFormRepeaterHelper::decode()` der bevorzugte Pfad statt reinem `json_decode()`.

---

## Version 9.0.0-beta6

### Neu

- **Visueller Form Builder** (`Backend → MForm → Form Builder`) – Drei-Spalten-Oberfläche zum Zusammenklicken von MForm-Modulen mit Drag-and-Drop und Live-PHP-Code-Generator.
  - 16 Feld-Typen: Text, Textarea, Select, Radio, Checkbox, Hidden, Headline, Description, Media, Medialist, Imagelist, Link, Linklist, Custom Link, Custom Link Multiple, Flex Repeater
  - 2 Repeater-Verschachtelungs-Ebenen, mit eigenständigen Drop-Zonen
  - Feld-Eigenschaften: Label, Default-Value, Placeholder, Hinweistext, CSS-Klassen, Zeilen (Textarea), Optionen, Required, TinyMCE-Editor, `setFull()`, Custom-Link-Linktypen-Toggles, Link-/Media-Kategorien, Extern-Link-Prefix, Media-Type-Whitelist, Add-Button-Text
  - Im Canvas: Repeater einklappbar, Item **Duplizieren / Kopieren / Einfügen** mit rekursiver UID/ID-Neuvergabe
  - Generator emittiert nur Optionen, die vom Core-Default abweichen

### Changed

- **Flex Repeater Defaults** angepasst:
  - `collapsed` jetzt `false` (war `true`)
  - `first_open` jetzt `false` (war `true` – ohne `collapsed=true` ohne Wirkung)
  - `open` (neu hinzugefügtes Item geöffnet) jetzt `true` (war `false`)
  - `copy_paste` jetzt `true` (war `false`)
  - `confirm_delete` jetzt `true` (war `false`)
  - Hinweis: Bestehende Module ohne explizite Optionen verhalten sich daher leicht anders. Bei Bedarf alte Werte explizit setzen.
- Neue Repeater-Optionen im Builder verfügbar: `default_count`, `collapsed`, `first_open`, `show_toggle_all`, `open`, `copy_paste`, `confirm_delete`, `confirm_delete_msg`, `btn_text`, `btn_class`.

### Demo

- **Layout Preview Demo** (`Backend → MForm → Demos → Layout Preview`) – Demo-Seite für `HtmlToSvgConverter` und `LayoutPreviewBuilder` mit Beispielen für SVG-Tag-Sets und CSS-Style-Attribut-Mapping.

---

## Version 9.0.0-beta5

### Code-Qualität

- **Rexstan: 0 Fehler im gesamten Addon** – Alle statischen Analyse-Fehler (`variable.undefined`, `method.notFound`, `nullCoalesce.offset`, `argument.type`) behoben. Betrifft `boot.php`, Demo-Seiten (`pages/demo.*.php`), `pages/docs.php` sowie alle YForm-Templates (`ytemplates/bootstrap/` und `ytemplates/classic/`).
  - `$this`-Aufrufe in Addon-Includes auf `rex_addon::get('mform')` umgestellt
  - Explizite `@var`- und `@psalm-scope-this`-Annotationen in allen YForm-Templates ergänzt
  - `$counter ?? 0`-Fallback in Templates für YForm-injizierte Variablen
  - Null-Guard für `rex_file::get()` in `docs.php`

### Fixed

- **Custom-Link-Widget: Werte und Vorschau nach Reload korrekt** – Bereits gespeicherte Werte werden im Single- und Multi-Widget wieder korrekt übernommen und lesbar aufgelöst, auch für `redaxo://ID`-Links. Der Vorschau-Button für Medien steht jetzt direkt hinter dem Namensfeld und ist mit bewusstem Abstand von den restlichen Aktionen getrennt.
- **Linklist im Flex-Repeater: Artikelnamen nach Reload korrekt** – Bereits gespeicherte Linklisten-Einträge werden nach dem erneuten Öffnen nicht mehr nur als Platzhalter wie `Artikel 5` angezeigt, sondern wieder zu den echten Artikelnamen aufgelöst.
- **Custom-Link-Multi: Trash-Icon** – Der Entfernen-Button je Eintrag zeigt jetzt ein `fa-trash`-Symbol statt des durchgestrichenen Link-Icons.
- **Custom-Link: E-Mail-Validierung** – Die `mailto:`-Eingabe prüft vor dem Speichern, ob die eingegebene E-Mail-Adresse syntaktisch valide ist. Ungültige Eingaben werden mit einem Hinweis abgelehnt.
- **Custom-Link: Telefon-Validierung** – Die `tel:`-Eingabe lässt nur Ziffern, `+`, `-`, Leerzeichen und Klammern zu. Ungültige Eingaben werden mit einem Hinweis abgelehnt.

---

## Version 9.0.0-beta4

### Fixed

- **Flex-Repeater: Custom-Link-Widgets korrekt gerendert** – `addCustomLinkField()`, `addMFormLinkField()`, `addMediaField()`, `addMFormMediaField()` und `addCustomLinkMultipleField()` zeigten im Flex-Repeater zuvor den Platzhalter „Widget-Typ nicht unterstützt". Sie werden jetzt als vollständige Widgets gerendert.
- **Flex-Repeater: Bilderliste vollständig identisch zum normalen Widget** – `addImagelistField()` nutzt jetzt `rex_var_custom_medialist::getWidget()` direkt und rendert damit das vollständige Widget mit Galerie/Raster/Listen-Ansicht, View-Toggle und vertikaler Toolbar – identisch zur Nutzung außerhalb des Flex-Repeaters. Zuvor wurde nur ein einfaches Skelett ohne Preview und Ansichts-Umschalter angezeigt.
- **Flex-Repeater: Readonly-Felder korrekt gerendert** – `addTextReadonlyField()` und `addTextareaReadonlyField()` gaben zuvor einen leeren String zurück. Werden jetzt als `readonly`-Input/Textarea dargestellt.
- **Flex-Repeater: Radio- und Checkbox-Styling** – `addRadioField()` und `addCheckboxField()` rendern jetzt Bootstrap-3-konforme `<div class="radio">` / `<div class="checkbox">`-Wrapper statt nackter `radio-inline`-Labels. Vertikale Abstände und Ausrichtung korrigiert.
- **Flex-Repeater: Dead-Code entfernt** – Unreachable-Code-Block nach dem `custom-link-multi`-Case im Renderer bereinigt.

---

## Version 9.0.0-beta3

### Neu

- **`addModalElement()`** – Bootstrap-Modal als Sub-Formular direkt im Modul-Input
  - Trigger-Button und Modal-Titel konfigurierbar über `$label`
  - Sub-Formular als MForm-Instanz, Callable oder HTML-String (`$form`)
  - Button-Klasse (`$btnClass`, Standard `btn-default`) und Ausrichtung (`$align`: `'left'`, `'center'`, `'right'`) frei wählbar
  - Felder werden beim Speichern des Moduls normal übernommen – kein AJAX erforderlich
  - Vollständig im Flex-Repeater unterstützt (eindeutige IDs per Row via `__MFRID__`-Placeholder)
  - Einfache Felder (Text, Select, Checkbox) auch innerhalb des Modals verwendbar; TinyMCE/MarkdownEditor nicht empfohlen
- **`addColorSwatchField()`** – Farbwähler mit Vorschau-Input und Swatches-Popup
  - Speichert direkte Hex-Werte (`#2f77bc`) **oder** CSS-Klassennamen (`.bg-primary`)
  - Swatches unterstützen optionalen `preview`-Schlüssel für CSS-Klassen-Einträge
  - Vollständig im Flex-Repeater unterstützt
  - Verfügbar in: Klassisches Modul ✓ · YForm ✓
- **YForm Value-Type `color_swatch`** – ColorSwatch-Feld nativ in YForm-Formularen nutzbar
  - Swatches als JSON im Feld-Parameter konfigurierbar
  - Korrekte Listenansicht im YForm-Manager (Farbvorschau-Quadrat bei Hex-Werten)

### Fixed

- Verfügbarkeitstabelle in der Dokumentation korrigiert: `addToggleCheckboxField` und `addColorSwatchField` spiegeln jetzt die tatsächlich vorhandenen Implementierungen wider

---

## Version 9.0.0-beta2

### Neu

- **`MFormOutputHelper::createLinkData()` / `normalizeLinkData()`** – Unified Link-API als einheitlicher Einstieg für alle Link-Typen
  - Akzeptiert alle Eingabeformen: einfachen String (`redaxo://`, `https://`, `mailto:`, `tel:`), Array mit `id`/`name` (Repeater-Format aus Issue #357), bereits vorbereitetes `customlink_*`-Array
  - Parameter `mode` (`frontend` | `raw` | `strict`): steuert ob Backend-Labels (`name` mit ID-Suffix) erhalten bleiben oder bereinigt werden
  - Optionaler Parameter `extern_blank` (bool) für `target="_blank"` bei externen Links
- **`MFormOutputHelper::normalizeRepeaterItems()`** – normalisiert Link-Felder in einem kompletten Repeater-Array in einem Schritt
  - Standard: fügt normalisiertes Array als `<feldname>_normalized` hinzu (kein Datenverlust)
  - Option `replace => true` überschreibt das Original-Feld
- **`MForm::useCustomLinkForClassicWidgets(true)`** – rendert `addMediaField()` und `addLinkField()` intern über das `custom_link`-Widget
  - Kein Änderung am Speicherformat (`REX_MEDIA_n` / `REX_LINK_n` bleiben identisch)
  - Standard `false` für vollständige Rückwärtskompatibilität
- **`addCustomLinkMultipleField()`** – mehrere Custom-Links in einem Feld (Repeater-basiert), Single-Format bleibt unverändert
- **`addConditionalFieldsetArea()`** – regelbasierte Anzeige von Formularbereichen
- **`addFlexRepeaterElement()`** – neuer Flex-Repeater als Standardpfad, inkl. stabiler Initialisierung in dynamischen Backend-Kontexten
- **Kopieren / Einfügen für Flex-Repeater** – `copy_paste => true` am `addRepeaterElement()`
  - Copy-Button pro Item speichert Daten im `sessionStorage`
  - Einfügen-Button fügt das kopierte Item als neues Element am Ende ein
  - Clipboard bleibt nach Seitenreload erhalten; `__disabled`-Status wird nicht übernommen
- **`MFormRepeaterHelper::decode()`** – bequemes Dekodieren von Repeater-Werten inkl. Filterung deaktivierter Items
- **`MFormRepeaterHelper::filterByField()`** – Items nach Feldwert filtern (optionaler strikter Vergleich)
- **`MFormRepeaterHelper::sortByField()`** – Items nach Feldwert sortieren (asc/desc, auto numerisch/alphabetisch)
- **`MFormRepeaterHelper::groupByField()`** – Items nach Feldwert gruppieren
- **`MFormRepeaterHelper::limitItems()`** – Items begrenzen / Pagination-Unterstützung
- **Template-API:** `MForm::registerTemplate($key, $class)`, `MForm::fromTemplate($key)`, `->applyTemplate($key)` über interne Registry (projektweite Defaults wiederverwendbar)
- **YForm Value-Type `custom_link_multi`** – mehrere Custom-Links in einem YForm-Feld (JSON-Array)
- **`addMFormMediaField()`** – MForm-natives Media-Widget ohne Reindex-Problem beim Klonen in MBlock
- **Dokumentationsseite „Was ist neu in MForm 9?"** als Einstiegsseite in den Backend-Docs

### Erweitert

- Repeater-UI: Aktiv/Inaktiv-Status pro Item (Auge-Icon), Ausgabe-Filter für deaktivierte Items, verbesserte Toggle-All-Logik
- Repeater-Header: Statusanzeige als gefüllter Punkt (grün = aktiv, rot = offline)
- Repeater-Symbole und Bedienung vereinheitlicht (konsistentes Auf-/Zuklappen inkl. verschachtelter Repeater)
- Linklist/Medialist-Repeater-Widget: robuste Übernahme aus Linkmap/Mediapool-Popups
- Medialist-Widget: View-Switch zwischen Listen- und Rasteransicht (`view`, `view_switch`)
- Medialist-Widget: Toggle wieder als Symbol-Button in der Toolbar
- Medialist-Widget: echte Datei-Previews analog zur `imagelist`
- `imagelist` auf das neue List-Widget-Muster umgestellt (schlanker Wrapper um `medialist`)
- Neue Demo-Module ergänzt (Conditional Fields Builder, erweiterte Repeater-Szenarien)
- Dokumentation erweitert: Repeater, Output-Filter, Conditional Fields, neue Einstiegsseite
- Navigations- und Titelkonsistenz im Backend verbessert
- Bestehende Helper `prepareCustomLink()`, `getCustomUrl()`, `getCustomLinkUrl()` bleiben unverändert, werden intern auf die neue Normalisierung geroutet

### Fixed

- TinyMCE-Kompatibilität: stabileres Save/Destroy/Reinit bei Add/Move/Sort/Remove im Repeater
- Medialist-Widget: Preview-URLs korrekt aufbereitet (HTML-Entity-Decode für `rex_medialistbutton_preview`)
- YForm Value-Type `custom_link`: Bug im Classic-Template (`extern` → `external`) behoben; Anker-Button über `anchor: 0` ausblendbar
- Verhindert Reindex-Probleme in MBlock beim Klonen von Blöcken (via `useCustomLinkForClassicWidgets`)

### Migration

- Bestehende MBlock-Module mit `addMediaField()` / `addLinkField()` benötigen `MForm::useCustomLinkForClassicWidgets(true)` vor dem `MForm::factory()`-Aufruf, um Reindex-Probleme beim Klonen von Blöcken zu vermeiden – in einem Modul-Input reicht der einmalige Aufruf; das Zurücksetzen auf `false` ist nur nötig, wenn im selben Request weitere MForm-Instanzen ohne das Flag folgen (z. B. in `boot.php` oder Addon-Seiten)
- Repeater-Ausgabe: `MFormRepeaterHelper::decode()` ist bei Verwendung des Online/Offline-Toggles (`__disabled`) erforderlich; für einfache Repeater ohne Toggle bleibt `json_decode()` ausreichend
- Namespace-Änderungen: keine neuen Breaking Changes gegenüber v8 (Namespace `FriendsOfRedaxo\MForm` bleibt)
- Siehe [08_mblock_migration.md](08_mblock_migration.md) für den Migrationsleitfaden

## Version 8.1.6
- fix: `notice` Attribut kann nun auch über den Parameter-Array übergeben werden (z.B. `addMediaField`, `addTextField` etc.) – schließt #389

## Version 8.0.8
- add simple anchor link support for custom link

## Version 8.0.7
- add toggle wrapper for inputs element

## Version 8.0.6
- add form-group-class attribute  
- add html to svg converter
- fix toggle issues with repeater

## Version 8.0.5
- Add new icon radio input element field `addIconRadioField`
- fix some repeater issues with cke5 and collapses

## Version 8.0.4
- Repeater issues with addLinkField, addCustomLinkField, addMediaField, addInputs, addToggleCheckboxField, addCollapseElement, setToggleOptions solved
- Repeater CustomLink yForm link option issue solved
- Fix radio collapse not work in repeater issue 
- cke5 reinit issue fixed

## Version 8.0.3
- add showWrapper functionality

## Version 8

- **Major Release and major changes included**
- **IMPORTANT: breaking namespace change -> from `MForm` to `FriendsOfRedaxo\MForm`**
- **New:** alpine repeater with 2 level support
- **New:** Complete docs by Alexander Walther @alxndr-w
- All demo modules now directly installable
- **New:** addRadioImgField

and much more

## Version 8-beta7

- **IMPORTANT: breaking namespace change -> from `MForm` to `FriendsOfRedaxo\MForm`**
- new docs added - thanks @alxndr-w
- added install button to collapse title for example modules
- fixed multiple select default value issue
- fixed select '0' value issue
- ensured full option functionality for description
- some beauty changes
- custom link name issue fixed
- add english translations
- add placeholder example
- add outputs for each examples

## Version 8-beta6

- fix button style, ensure that buttons ever will display, added potential disable style for buttons
- min and max count of blocks for repeater
- rename `addRadioImgInlineField` to `addRadioImgField` and `addRadioColorInlineField` to `addRadioColorField`

## Version 8-beta5

- added delete confirmation option for repeater group and fields
- added radio image / color inline field
- default value support for repeater added

## Version 8-beta4

- fix repeater parentId issue
- added handling for cke5 move preparation
- fix :id label issue
- added the option to hide the repeater if empty
- css for repeater exchanged

## Version 8-beta3

- added repeater examples
- fix :id, move addInputs method to elements class

## Version 8-beta2

- add recursion for repeater mform subform obj structure

## Version 8-beta1

- change mform css filename
- remove unused $inline variable
- add inputs for default form input forms
- alpine repeater with 2 level support
- remove dynamic creation of property in fragments

## Version 7.2.2

- fix PHP 8.1 deprecation warnings
- prevent module action when Gridblock addon is used @skerbis

## Version 7.2.1

- make mform manipulable

## Version 7.2.0

- Stretch height of ImageList

## Version 7.1.2

- PRESAVE-Action: Die REX_VALUES werden nach einer PRESAVE Aktion aus dem $_POST geladen.
- Dadurch sind Validierungen ohne Neueingabe des Contents jetzt möglich. @skerbis

## Version 7.1.1

- use mblock:change event to reinit mform elements

## Version 7.1.0

- remove form-group wrapper for hidden input fields
- fix collapse accordion aria-expanded click issue
- added the selectpicker class by default, to remove it you have use the class `none-selectpicker` on your select element
- added mblock compatibility for mform usage of with the selectpicker
- fix some small issues to get ability for combined and nested wrapper element usage  

## Version 7.0.0

- added column element for some form input column elements
- removed element fragments and added stuff to wrapper fragment
- removed author email address
- wrapper fragment changed, remove id handling in output and js for accordion, collapse and tab
- properties direction changed in `addAccordionField`, `addCollapseField`
- open properties added to `addTabField`
- added inline wrapper element `addInlineElement`
- minor css changes @skerbis
- add php 7.x compatibility
- add fragment files
- remove data themes and use fragments as theme templates
- add radio-, checkbox and select toggle options for collapse
- add radio-, checkbox and select toggle options for tabs
- create generic collapse, accordion and tab handling for mblock usage
- remove deprecated stuff
- remove default theme config form in addon page
- ytemplates moved from data to addon root path
- remove docs plugin and unused lang strings
- make example modules installable
- revised all example modules remove all .ini's and use instead of them .inc files
- add new wrapper example files
- validations removed
- changed screenshot @skerbis
- correcting readme @skerbis
- add english readme @sckerbis
- add readme to backend pages @skerbis
- add changelog to backend navigation @skerbis 
- fix double quote issue @dtpop

### Migration to from v6.x.x to v7.x.x

1. Removed class methods:
   1. addEditorField
   2. addCke5Field
   3. addFieldset
   4. closeFieldset
   5. addTab
   6. closeTab
   7. addCollapse
   8. closeCollapse
   9. addAccordion
   10. closeAccordion
   11. isSerial
   12. setToggle
   13. setValidation
   14. setValidations

2. Renamed class methods:
   1. addOption => setOption 
   2. addAttribute => setAttribute
   4. disableOptions => setDisableOptions
   5. disableOption => setDisableOption
   6. addFieldsetField => addFieldsetArea
   7. addCollapseField => addCollapseElement
   8. addTabField => addTabElement
   9. addAccordionField => addAccordionElement
   10. addTooltipInfo => setTooltipInfo
   11. addCollapseInfo => setCollapseInfo
   12. addParameters => setParameters
   13. addParameter => setParameter

### Migration how do?

- `Call to undefined method MForm::addFieldset()` or `MForm::closeFieldset()`
  - Use `addFieldsetArea` like `MForm::factory()->addFieldsetArea('Label', MForm::factory()->addTextField(1, ['label' => 'Text']));`
- `Call to undefined method MForm::addCollapse()` or `MForm::closeCollapse()`
    - Use `addCollapseElement` like `MForm::factory()->addCollapseElement('Collapse', MForm::factory()->addTextField(1, ['label' => 'Text']));`
- `Call to undefined method MForm::addTab()` or `MForm::closeTab()`
    - Use `addTabElement` like `MForm::factory()->addTabElement('Tab', MForm::factory()->addTextField(1, ['label' => 'Text']));`
- `Call to undefined method MForm::addAccordion()` or `MForm::closeAccordion()`
    - Use `addAccordionElement` like `MForm::factory()->addAccordionElement('Accordion' MForm::factory()->addTextField(1, ['label' => 'Text']));`
- `Call to undefined method MForm::addEditorField()` or `MForm::addCke5Field`
  - Use `addTextAreaField` with editor attributes like `$mform->addTextAreaField('1', ['class' => 'cke5-editor', 'data-lang' => \Cke5\Utils\Cke5Lang::getUserLang(), 'data-profile' => 'default']);`
- `Call to undefined method MForm::addOption()` or `MForm::addAttribute()` or `MForm::disableOptions()` or `MForm::disableOption()`
    - Check the list `Renamed class methods` and use the new method name instead of the old one
- `Call to undefined method MForm::setToggle()`
    - Use `addToggleCheckboxField` instead of `addCheckboxField` with `setToggle`

## Version 6.1.2

- Fix: UTF-8 encoding for arabic and other charsets in link and link-lists

## Version 6.1.1

- Adding return types for yform methods

## Version 6.1.0

- New: Dark-mode support for REDAXO >= 5.13 @schuer @skerbis

## Version 6.0.9 – 6.0.13

- Select fix. @dtpop, @IngoWinter, @skerbis, multiple issues fixed regarding single select- and multiselect-fields
- Allow callable @DanielWeitenauer
- new check for JSON Values 1.x.x

## Version 6.0.6

- fixed: delete all entries in imagelist @ynamite 
- fixed: wrong var prevents cusrtom classes on tabs @bitshiftersgmbh 

## Version 6.0.4

- Fixed missing external link in widget
- Some minor fixes
thx @lexplatt  @Hirbod

## Version 6.0.3
prepareCustomLink fixed

## Version 6.0.2
- readme style fixes @crydotsnake 
- remove .formcontrol on input fields type color @olien
- some validation methods changed and calls deleted @skerbis

## Version 6.0.1
- added some docs
- minor bugfixes

## Version 6.0.0

* use rex_factory_trait in MForm class
* added YForm Links in custom_link
* removed `parsley` validation @skerbis, you should use html validations: https://developer.mozilla.org/en-US/docs/Learn/Forms/Form_validation
* deprecated: `closeCollapse`, `closeTab`, `closeAccordion`
* change `addCollapse`, `addAccordion`, `addTab` functionality, use `addForm` to add content in this methods
* added `addForm` method
* added Media inUseCheck for media inside `custom_link` and `imagelist` in YForm
* added some styling
* added some Svensk översättning @interweave-media 
* added some English translation @ynamite
* added some docs @skerbis

### Breaking changes: 

The REX_CUSTOM_LINK Var now saves the data in a regular REX_VAR. So the usage of REX_CUSTOM_LINK is not backward compatible. You should move the values from Linklist to a value field. 

Parsley has been removed. AddValidation is functionless. 

removed `closeCollapse`, `closeTab`, `closeAccordion`
> Look at the new wrapper field examples

## Version 5.3

* added custom link as widget
* exchange custom link for yform and rex_form
* added image list widget for mfrom, rex_form and yform 

## Version 5.2.5

* add possibility to disable select options
* fix fieldset and grouping issues

## Version 5.2.4

* re-add special input types support

## Version 5.2.3

* removed tab history

## Version 5.2.2

* Parameter must be an array warning fix

## Version 5.2.1

* fixed: Media-Button Parameter type space
* Link-Title for Custom-Link Buttons added
* Attributes for media- and link-elements added, which allows validation via Parsley
* fixed: c14n html body wrapping removed

Changes: 

* now uses includeCurrentPageSubPath to show pages @christophboecker
* Cache buster will be added by rex core @staabm
* init.js simplified @staabm

## Version 5.2.0 pre-release

* Add Info Tooltip
* [Bootstrap Toggle Checkbox](http://www.bootstraptoggle.com) als neues Element `addToggleCheckboxField` hinzugefügt
```
$mform->addToggleCheckboxField('1.show_icons', [1 => ''], ['label' => 'Icon verwenden', 'label-col-class' => 'col-md-3', 'form-item-col-class' => 'col-md-9'], null, 1);
```
* `setLabelColClass` und `setFormItemColClass` hinzugefügt, ermöglicht das überschrieben der Standard "col-md-x" Classen
```
$mform->addTextField('2.0.title', ['label' => 'Titel'], ['empty']);
$mform->setLabelColClass('col-md-3');
$mform->setFormItemColClass('col-md-9');
```
* 4 Alert Message Elemente hinzugefügt
```
$mform->addAlertInfo('Heads up! This alert needs your attention, but it\'s not super important.');
$mform->addAlertSuccess('Well done! You successfully read this important alert message.');
$mform->addAlertDanger('Oh snap! Change a few things up and try submitting again.');
$mform->addAlertWarning("<strong>Warning!</strong> Better check yourself, you're not looking too good.");
```
* Collapse Panel für Formular elemente hinzugefügt, das steuern der Collapse über Checkboxen ist möglich
* Output helper class `MFormOutputHelper` bereit gestellt

## Version 5.1.0

* Javascript für Multipe Selects entfernt, dafür nötiges Hidden-Input ebenfalls entfernt. 
    * **Zu beachten bei Updates**:
        * Ein Hidden-Input Feld welches Komma-separiert die selected-options aufnimmt gibt es nicht mehr.
        * Multiple Selects werden künftig als JSON-String direkt im REX_VALUE gespeichert.
        * Dies Wirkt sich auf die Auswertung der REX_VALUES im Modul-Output aus.
        * Künftig muss für diese REX_VALUES `rex_var::toArray` genutzt werden um die JSON-Strings in Arrays zu decodieren.
        * Beim editieren alter REX_VALUES gehen keine zuordnungen verloren, beim erneuten Speichern wird im neuen Format gespeichert.
        * Im DB Column des REX_VALUES wird aus dem String `1,2` der JSON-String `["1","2"]`
* Docu Plugin hinzugefügt
    * Das alte MForm Github Wiki wurde in das Docu-Plugin übernommen
    * Alle Inhalte wurden überarbeitet
    * Thanks Alexander Walther, Paul Götz, Tim Filler
* Bootstrap Tabs integriert
* Selected und Checked haben einen Leerzeichen-Prefix erhalten.
* EN-Sprachdatei wurde übersetzt    
    * Thanks Thomas Skerbis, ynamite 
