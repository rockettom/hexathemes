#!/usr/bin/env python3
"""Copy the bundled skin fonts (WOFF2, latin + latin-ext only) from extracted Fontsource npm packages.

Usage: python3 -I tools/fonts/build-fonts.py <folder with extracted packages>
Each package is expected at <folder>/fontsource[-variable]-<id>-<ver>/package (npm pack + tar).
Writes fonts/<id>/*.woff2, fonts/<id>/font.css (@font-face rules), fonts/<id>/OFL.txt and fonts/fonts.json.
"""
import json, os, re, shutil, sys

ROOT = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
SRC = sys.argv[1]
SERIF = "Georgia,'Times New Roman',serif"
SANS = "system-ui,-apple-system,'Segoe UI',Roboto,Arial,sans-serif"
COND = "'Arial Narrow','Roboto Condensed',system-ui,sans-serif"
# id: (name, fallback, static weights or None for the variable 'wght' axis)
FONTS = {
    "inter": ("Inter", SANS, None), "manrope": ("Manrope", SANS, None), "fraunces": ("Fraunces", SERIF, None),
    "dm-sans": ("DM Sans", SANS, None), "figtree": ("Figtree", SANS, None), "nunito-sans": ("Nunito Sans", SANS, None),
    "cormorant-garamond": ("Cormorant Garamond", SERIF, None), "jost": ("Jost", SANS, None),
    "space-grotesk": ("Space Grotesk", SANS, None), "source-serif-4": ("Source Serif 4", SERIF, None),
    "source-sans-3": ("Source Sans 3", SANS, None), "lora": ("Lora", SERIF, None), "oswald": ("Oswald", COND, None),
    "playfair-display": ("Playfair Display", SERIF, None),
    "barlow": ("Barlow", SANS, [400, 600, 700]), "lato": ("Lato", SANS, [400, 700]),
}
SUBSETS = ["latin-ext", "latin"]

out_all = {}
os.makedirs(os.path.join(ROOT, "fonts"), exist_ok=True)
for fid, (name, fallback, weights) in FONTS.items():
    pkg = [d for d in os.listdir(SRC) if re.fullmatch(r"fontsource(-variable)?-%s-[0-9.]+" % re.escape(fid), d)]
    assert len(pkg) == 1, (fid, pkg)
    base = os.path.join(SRC, pkg[0], "package")
    css_src = open(os.path.join(base, "wght.css" if weights is None else "index.css"), encoding="utf-8").read()
    if weights is not None:
        css_src = "".join(open(os.path.join(base, "%d.css" % w), encoding="utf-8").read() for w in weights)
    dest = os.path.join(ROOT, "fonts", fid)
    shutil.rmtree(dest, ignore_errors=True)
    os.makedirs(dest)
    rules, files = [], []
    for block in re.findall(r"@font-face\s*\{[^}]*\}", css_src):
        m = re.search(r"files/([a-z0-9-]+)\.woff2", block)
        fname = m.group(1)
        subset = next((s for s in SUBSETS if re.search(r"-%s-(wght|\d+)-normal$" % re.escape(s), fname)), None)
        if not subset or "italic" in fname:
            continue
        weight = re.search(r"font-weight:\s*([0-9 ]+);", block).group(1).strip()
        rng = re.search(r"unicode-range:\s*([^;]+);", block).group(1).strip()
        short = subset + ("" if weights is None else "-" + weight) + ".woff2"
        shutil.copyfile(os.path.join(base, "files", fname + ".woff2"), os.path.join(dest, short))
        files.append(short)
        fmt = "woff2-variations" if weights is None else "woff2"
        rules.append("@font-face{font-family:'%s';font-style:normal;font-display:swap;font-weight:%s;src:url(%s) format('woff2')%s;unicode-range:%s}"
                     % (name + " HXT", weight, short, "" if fmt == "woff2" else "", rng))
    assert len(files) == len(SUBSETS) * (1 if weights is None else len(weights)), (fid, files)
    with open(os.path.join(dest, "font.css"), "w", encoding="utf-8") as fh:
        fh.write("/* %s - SIL Open Font License 1.1 (OFL.txt). Latin and Latin Extended subsets. */\n" % name + "\n".join(rules) + "\n")
    shutil.copyfile(os.path.join(base, "LICENSE"), os.path.join(dest, "OFL.txt"))
    preload = "latin.woff2" if weights is None else "latin-%d.woff2" % (700 if 700 in weights else weights[-1])
    out_all[fid] = {"name": name, "family": "'%s HXT',%s" % (name, fallback), "preload": preload,
                    "bytes": sum(os.path.getsize(os.path.join(dest, f)) for f in files)}
with open(os.path.join(ROOT, "fonts", "fonts.json"), "w", encoding="utf-8") as fh:
    json.dump(out_all, fh, indent=1)
    fh.write("\n")
print("\n".join("%-20s %6.1f KB" % (k, v["bytes"] / 1024) for k, v in out_all.items()))
