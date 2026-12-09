# Skin tools (not shipped in the plugin ZIP)

- `python3 -I tools/validate-skins.py . --builder <hexabuilder-folder>` checks every skin (JSON, fields, tokens,
  sample photos, fonts, widgets and icons). CI runs it on every push to main (.github/workflows/validate-skins.yml),
  together with a check that `skins.py` output matches the committed skins.

- `python3 tools/skins/skins.py .` regenerates the free skins (layout.json + skin.json) from `skins.py`.
  Edit the Python source, not the JSON, for these five skins (emberoak, vitalis, velvet, lumen, ledger).
- `php tools/skins/render-html.php <hexabuilder-folder> <out>` renders each skin to standalone HTML with
  HexaBuilder's CSS. Screenshot each file at 1280x960 and save it as `skins/<slug>/thumbnail.webp` (640x480, quality ~72).
  The render uses the sample photos, so thumbnails show the skins with photos.
- `python3 tools/skins/samples.py . [<cropped-webp-folder>]` adds the sample photos (`"samples"` in skin.json) and
  writes `skins/<slug>/CREDITS.txt`; with a folder it also copies `<folder>/<slug>/<key>.webp` to `skins/<slug>/images/`.
  `skins.py` runs it at the end. Only CC0 photos (StockSnap.io); keep each file small (WebP q~70, max 960px).
- Fonts: `python3 -I tools/fonts/build-fonts.py <folder>` copies the bundled fonts from extracted Fontsource npm packages
  (`npm pack @fontsource-variable/<id>` / `@fontsource/<id>`, then `tar -x` into `<folder>/<package-name>/`).
  Pairs per skin: `FONT_PAIRS` in `common.py` (adds `"fonts"` and the `font_mode` panel field to skin.json).
