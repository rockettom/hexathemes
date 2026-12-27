# Skin tools (not shipped in the plugin ZIP)

- `python3 -I tools/validate-skins.py . --builder <hexabuilder-folder>` checks every skin (JSON, fields, tokens,
  sample photos, fonts, widgets and icons). CI runs it on every push to main (.github/workflows/validate-skins.yml),
  together with a check that `skins.py` output matches the committed skins.

- `python3 tools/skins/skins.py .` regenerates the free skins (layout.json + skin.json) from `skins.py`.
  Edit the Python source, not the JSON.
- Thumbnails (`thumbnail.webp`, 1200x900) are also the pictures under Appearance > Themes. `pictures.mjs` makes them on a
  test site with HexaAddOns (`tests/ci/make-site.sh` of HexaBuilder): `node tools/skins/pictures.mjs <url> [skin,skin]`.
  The trade shown on the picture is in `pictures.json`. Use a new site for each shop skin.
  `php tools/skins/render-html.php <hexabuilder-folder> <out>` renders a skin to plain HTML, without add-ons.
- HexaAddOns widgets (`hxa/*`) come from the helpers in `addons.py`. Every one of them needs a fallback for sites without
  HexaAddOns, and every module used is listed in `"addons"` of skin.json. Site-wide settings of modules are in `"extras"`.
- `python3 tools/skins/samples.py . [<cropped-webp-folder>]` adds the sample photos (`"samples"` in skin.json) and
  writes `skins/<slug>/CREDITS.txt`; with a folder it also copies `<folder>/<slug>/<key>.webp` to `skins/<slug>/images/`.
  `skins.py` runs it at the end. Only CC0 photos (StockSnap.io); keep each file small (WebP q~70, max 960px).
- Fonts: `python3 -I tools/fonts/build-fonts.py <folder>` copies the bundled fonts from extracted Fontsource npm packages
  (`npm pack @fontsource-variable/<id>` / `@fontsource/<id>`, then `tar -x` into `<folder>/<package-name>/`).
  Pairs per skin: `FONT_PAIRS` in `common.py` (adds `"fonts"` and the `font_mode` panel field to skin.json).
