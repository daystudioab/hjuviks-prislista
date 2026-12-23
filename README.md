# Hjuviks Marina – Prislista

WordPress-tillägg för hjuviksmarina.se. Byggt av Studio Day.

## Ny version

1. Höj `Version:` i `hjuviks-prislista.php` (och versionskonstanten under).
2. Committa och pusha till `main`. Commit-meddelandet blir releasens anteckningar.
3. GitHub Actions ser att versionen är ny, bygger `hjuviks-prislista.zip` och publicerar releasen `v` + versionsnumret.
   Ändringar utan ny version ger ingen release.
4. Sajten visar uppdateringen under **Tillägg** (kollar var 12:e timme, eller direkt via länken *Sök efter uppdateringar* på tilläggets rad).

## Kortkoder

- `[hjuviks_prislista]` – hela listan som tabell. `grupp="Båtplatser"` visar en grupp, `rubrik="nej"` tar bort rubrikraden, `noter="nej"` tar bort noterna.
- `[hjuviks_prislista stil="flikar"]` – en flik per grupp och ett reglage för pris med eller utan moms. Följer sidans typsnitt. Utan JavaScript visas alla grupper efter varandra.
- `moms="bada"` (med stil="flikar") – inget reglage; pris inklusive och exklusive moms i varsin kolumn, en rad per plats.
- `[hjuviks_aktuellt]` – rutan Just nu och Nästa, som byter innehåll efter dagens datum (säsong 1 april–31 oktober, vinterplatsavtal senast 1 oktober, vinterplats 1 november–31 mars).

Kortkoderna kan skrivas som vanlig text i en Elementor-widget.

## Momsfria priser

Kryssa i **Momsfri** på en rad i prislistan. Raden får inget momspålägg, och kolumnen Exkl. moms visar texten Momsfri i stället för ett pris.

## Publikt repo

Repot är publikt, så sajten hämtar releaser utan nyckel. Om repot görs privat behöver `wp-config.php` en läsnyckel
(fine-grained token med **Contents: Read-only**): `define( 'STUDIODAY_GITHUB_TOKEN', 'github_pat_…' );`

## Innehåll

- `lib/plugin-update-checker/` – [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) v5.6 (MIT), sköter uppdateringarna.


## Elementor-widget

Widgeten **Hjuviks prislista** (under Allmänt i Elementors widgetpanel) visar flikprislistan.
Under Innehåll väljer du grupp, momsvisning och noter. Under Stil styrs utseendet för flikar,
kolumnrubriker, rader (benämning, period, priser, radhöjd, kolumnbredd, linjer), momsreglage och noter,
med egna värden för dator, surfplatta och mobil. Tomma reglage behåller standardutseendet.

## Dokument

Under menyn **Dokument** lägger du upp blanketter och dokument som besökarna kan ladda ned: en rubrik och en fil per rad. Raderna kan sorteras, och en rad utan fil visas med texten "Kommer snart".

Listan visas med kortkoden `[hjuviks_dokument]` eller Elementor-widgeten **Hjuviks dokument**, där utseendet (kolumner, typsnitt, färger, linjer och ikon) styrs i Stil-fliken.
