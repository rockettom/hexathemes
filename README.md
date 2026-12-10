# HexaThemes

Gotowe skórki stron (układy) dla HexaBuildera. Wtyczka-dodatek: nie zmienia buildera, instaluje się obok niego (HexaBuilder Free lub PRO, 1.8.0+).

## Wymagania
- WordPress 7.0+, PHP 8.3+, HexaBuilder 1.8.0+ (Free albo PRO). Skórki z formularzem kontaktowym wymagają Contact Form 7 (skórka deklaruje to w `skin.json`, `requires`).

## Repozytoria
- `rockettom/hexathemes` (prywatne) - Free, gałąź `main`.
- `rockettom/hexathemes-pro` (prywatne) - PRO: Free + `freemius/`, `src/Licensing/`, `skins-pro/`, `languages/`; zmiany Free przenosimy: `git fetch free main && git merge free/main`. Push do `main` w `-pro` wdraża na traxx.pl.

## Skórka
- Folder `skins/<slug>/` (PRO: `skins-pro/<slug>/`): `layout.json` + `skin.json` (pola panelu, grupy, `requires`, `tier`, szablon canvas/wide), `images/`, `thumbnail.webp`, `CREDITS.txt`.
- Pliki skórek generuje `tools/skins/skins.py` (ręczne zmiany tylko przez `tools/skins/overrides/`). CI (`Skin checks`) pilnuje zgodności.
- Czcionki: `fonts/<id>/` (WOFF2, OFL), generator `tools/fonts/build-fonts.py`.

## Narzędzia
- `python3 tools/build-zip.py <folder>` - paczka ZIP ze sprawdzeniem zawartości (Free bez `freemius/`, `skins-pro/`, `languages/`).
- `python3 -I tools/validate-skins.py . --builder ../hexabuilder` - walidacja skórek.
- `hexastudio/` - prywatna wtyczka tylko dla autora (osobna paczka: `tools/build-studio-zip.py`).

## Licencja
GPL-2.0-or-later (`LICENSE`). Zdjęcia przykładowe: CC0 (źródła w `skins/<slug>/CREDITS.txt`), czcionki: SIL OFL.
