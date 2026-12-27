"""Sample texts of the skins in other languages: writes skins/<slug>/content/pl_PL.json (English text => Polish text).

The plugin uses the file when the site is in that language (Skin::content_map()). The translations live here, sentence by
sentence, in content-pl.json (Free skins) and content-pl-pro.json (PRO skins), names of sections in content-pl-names.json; HTML, tokens and separators stay as they are.
skins.py runs this at the end; a text without a translation stops it.

Usage: python3 -I tools/skins/content.py <plugin-root>
"""
import glob, json, os, re, sys

ROOT = sys.argv[1] if len(sys.argv) > 1 else "."
HERE = os.path.dirname(os.path.abspath(__file__))
# Keys of widget data that hold text people read (the rest are settings, links and colours).
TEXT = set("""text content label title alt author role quote btn_text caption number suffix features period period_b label_a label_b bio
end_text placeholder button date badge rows note before_label after_label more less link_text empty price price_b plans btn_texts
before words marked after name labels submit_label success consent_text options form_name old b_title b_text button more_label first_step next_label back_label
email_label name_label when all caption_text ask yes no cond_field cond_value when_text
""".split()) | {"name%d" % i for i in range(1, 9)}
# Settings of single widgets under a key that holds text elsewhere.
SETTINGS = {"hxa/events": ("when",), "hxa/post-field": ("button",)}
NAMES = {"short_name", "company_name", "form_shortcode", "phone"}
BREAK = re.compile(r"(<[^>]*>|\n| \| | (?=Sample review: ))")


def readable(t):
    return re.search(r"[A-Za-z]{2}", re.sub(r"\{\{[^}]*\}\}|&\w+;|<[^>]+>", "", t))


def collect(node, out, widget=""):
    if isinstance(node, dict):
        if node.get("type") == "container" and node.get("name"):
            out[node["name"]] = 1  # shown in the Layers panel of the editor.
        for k, v in node.items():
            if not isinstance(v, str):
                collect(v, out, node.get("widget", widget))
            elif k == "name" and node.get("type") == "container":
                continue
            elif k in SETTINGS.get(widget, ()):
                continue
            elif k in TEXT and (readable(v) or re.fullmatch(r"\$\d+(\.\d+)?", v)):
                out[v] = 1
    elif isinstance(node, list):
        for v in node:
            collect(v, out, widget)


def translate(text, words, missing):
    out = []
    for part in BREAK.split(text):
        t = part.strip()
        if readable(t) and not t.startswith("<") or t in words:
            if t not in words:
                missing.add(t)
                continue
            part = part.replace(t, words[t])
        out.append(part)
    # Sample prices: round amounts in the local currency.
    return re.sub(r"\$(\d+(?:\.\d+)?)", lambda m: "%d zł" % (round(float(m.group(1)) * 4 / 5) * 5 or 5), "".join(out))


def run():
    words = {}
    for name in ("content-pl-names.json", "content-pl.json", "content-pl-openings.json", "content-pl-pro.json"):
        if os.path.isfile(os.path.join(HERE, name)):
            with open(os.path.join(HERE, name), encoding="utf-8") as fh:
                words.update(json.load(fh))
    missing, used = set(), {}
    for d in sorted(glob.glob(os.path.join(ROOT, "skins", "*", "")) + glob.glob(os.path.join(ROOT, "skins-pro", "*", ""))):
        with open(os.path.join(d, "skin.json"), encoding="utf-8") as fh:
            skin = json.load(fh)
        known = dict(words, **skin.get("translations", {}).get("pl_PL", {}))
        texts = {x["default"]: 1 for x in skin["fields"] if x["type"] in ("text", "textarea") and x["key"] not in NAMES and readable(x.get("default", ""))}
        for group in skin.get("extras", {}).values():
            texts.update({v: 1 for k, v in group.items() if k in ("text", "button", "title", "label", "message") and readable(v)})
        for f in [os.path.join(d, "layout.json")] + sorted(glob.glob(os.path.join(d, "p*", "*.json"))):
            with open(f, encoding="utf-8") as fh:
                collect(json.load(fh), texts)
        out = {t: translate(t, known, missing) for t in texts}
        os.makedirs(os.path.join(d, "content"), exist_ok=True)
        with open(os.path.join(d, "content", "pl_PL.json"), "w", encoding="utf-8") as fh:
            json.dump({k: v for k, v in sorted(out.items()) if k != v}, fh, ensure_ascii=False, indent=1)
            fh.write("\n")
        used[skin["slug"]] = len(out)
    if missing:
        sys.exit("No Polish text in content-pl.json for:\n  " + "\n  ".join(sorted(missing)))
    print("ok content pl_PL:", sum(used.values()), "texts in", len(used), "skins")


run()
