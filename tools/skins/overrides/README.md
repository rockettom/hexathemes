# Saved skin versions

A file `<slug>.json` here replaces the generated `skins/<slug>/layout.json` when `tools/skins/skins.py` runs.

It comes from WordPress: open the skin page in **HexaThemes > Skins**, improve it in HexaBuilder, then
**Save as the skin's version** (this site) and **Download layout.json** (for the package). Panel tokens
such as `{{hero_title}}` are kept where the text was not changed by hand.

Generator changes to that skin (new sections, colours) no longer apply while the file is here.
