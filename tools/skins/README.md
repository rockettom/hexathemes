# Skin tools (not shipped in the plugin ZIP)

- `python3 tools/skins/skins.py .` regenerates the free skins (layout.json + skin.json) from `skins.py`.
  Edit the Python source, not the JSON, for these five skins (emberoak, vitalis, velvet, lumen, ledger).
- `php tools/skins/render-html.php <hexabuilder-folder> <out>` renders each skin to standalone HTML with
  HexaBuilder's CSS. Screenshot each file at 1280x960 and save it as `skins/<slug>/thumbnail.jpg` (640x480).
