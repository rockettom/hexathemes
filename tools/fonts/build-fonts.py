#!/usr/bin/env python3
"""Copy the bundled skin fonts (WOFF2, latin + latin-ext only) from extracted Fontsource npm packages.

Usage: python3 -I tools/fonts/build-fonts.py <folder with extracted packages> [font id ...]
Each package is expected at <folder>/fontsource[-variable]-<id>-<ver>/package (npm pack + tar).
Writes fonts/<id>/*.woff2, fonts/<id>/font.css (@font-face rules), fonts/<id>/OFL.txt and fonts/fonts.json.
"""
import json, os, re, shutil, sys
from fontTools.ttLib import TTFont  # pip install fonttools brotli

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
    "newsreader": ("Newsreader", SERIF, None), "public-sans": ("Public Sans", SANS, None), "sora": ("Sora", SANS, None),
    "albert-sans": ("Albert Sans", SANS, None), "bricolage-grotesque": ("Bricolage Grotesque", SANS, None),
    "libre-franklin": ("Libre Franklin", SANS, None), "epilogue": ("Epilogue", SANS, None), "literata": ("Literata", SERIF, None),
}
# Optional: ids after the folder build only those fonts and keep the others in fonts.json as they are.
ONLY = set(sys.argv[2:])
SUBSETS = ["latin-ext", "latin"]

# Metric-matched fallback (no layout shift when the web font arrives): the local system font is scaled with size-adjust
# and its vertical metrics overridden to match the web font (same method as Next.js / Capsize).
LIB = "/usr/share/fonts/truetype/liberation/"  # Liberation Sans / Serif have the metrics of Arial / Times New Roman.
FALLBACK = {
    "sans": ("Liberation" + "Sans-Regular.ttf", "local('Arial'),local('Liberation Sans'),local('Roboto'),local('Helvetica Neue')"),
    "serif": ("Liberation" + "Serif-Regular.ttf", "local('Times New Roman'),local('Liberation Serif'),local('Noto Serif'),local('Georgia')"),
}
# Letter frequencies of English text (with space), as used by Capsize for the average character width.
FREQ = {" ": .1855, "e": .1029, "t": .0752, "a": .0653, "o": .0616, "n": .0571, "i": .0567, "s": .0532, "r": .0499, "h": .0498,
        "l": .0332, "d": .0328, "u": .0228, "c": .0223, "m": .0203, "f": .0198, "w": .0170, "g": .0162, "p": .0151, "y": .0143,
        "b": .0126, "v": .0080, "k": .0056, "x": .0014, "j": .0010, "q": .0008, "z": .0005}


def metrics(path):
    f = TTFont(path)
    upm = f["head"].unitsPerEm
    cmap, hmtx = f.getBestCmap(), f["hmtx"]
    w = sum(hmtx[cmap[ord(ch)]][0] * q for ch, q in FREQ.items() if ord(ch) in cmap) / sum(FREQ.values())
    hh = f["hhea"]
    return {"upm": upm, "avg": w / upm, "asc": hh.ascent / upm, "desc": abs(hh.descent) / upm, "gap": hh.lineGap / upm}


def fallback_face(name, font_file, kind):
    fb = metrics(LIB + FALLBACK[kind][0])
    m = metrics(font_file)
    adj = m["avg"] / fb["avg"]
    return ("@font-face{font-family:'%s HXT Fallback';src:%s;size-adjust:%.2f%%;ascent-override:%.2f%%;descent-override:%.2f%%;line-gap-override:%.2f%%}"
            % (name, FALLBACK[kind][1], adj * 100, m["asc"] / adj * 100, m["desc"] / adj * 100, m["gap"] / adj * 100))

out_all = {}
if ONLY:
    with open(os.path.join(ROOT, "fonts", "fonts.json"), encoding="utf-8") as fh:
        out_all = json.load(fh)
os.makedirs(os.path.join(ROOT, "fonts"), exist_ok=True)
for fid, (name, fallback, weights) in FONTS.items():
    if ONLY and fid not in ONLY:
        continue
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
    kind = "serif" if fallback == SERIF else "sans"
    rules.append(fallback_face(name, os.path.join(dest, "latin.woff2" if weights is None else "latin-%d.woff2" % weights[0]), kind))
    with open(os.path.join(dest, "font.css"), "w", encoding="utf-8") as fh:
        fh.write("/* %s - SIL Open Font License 1.1 (OFL.txt). Latin and Latin Extended subsets. */\n" % name + "\n".join(rules) + "\n")
    shutil.copyfile(os.path.join(base, "LICENSE"), os.path.join(dest, "OFL.txt"))
    # Variable fonts: one Latin file. Static fonts: regular and the next weight used for menus and buttons.
    preload = ["latin.woff2"] if weights is None else ["latin-%d.woff2" % w for w in weights[:2]]
    out_all[fid] = {"name": name, "family": "'%s HXT','%s HXT Fallback',%s" % (name, name, fallback), "preload": preload,
                    "bytes": sum(os.path.getsize(os.path.join(dest, f)) for f in files)}
with open(os.path.join(ROOT, "fonts", "fonts.json"), "w", encoding="utf-8") as fh:
    json.dump(out_all, fh, indent=1)
    fh.write("\n")
print("\n".join("%-20s %6.1f KB" % (k, v["bytes"] / 1024) for k, v in out_all.items()))
