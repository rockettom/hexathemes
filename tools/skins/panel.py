"""Header and Footer groups in the settings of every skin: the fields of the header (logo, name, button) and of the footer
(social links, address, hours) are listed under their own tabs. Read after the finished manifests, like addons.py."""
import glob
import json
import os
import sys

HEADER = ("logo", "logo_width", "logo_link", "short_name", "cta_text")
FOOTER_SOCIAL = ("instagram_url", "facebook_url", "linkedin_url", "youtube_url", "tiktok_url", "x_url", "twitter_url", "pinterest_url")
FOOTER = FOOTER_SOCIAL + ("address", "hours")
PL = {"Header": "Nagłówek", "Footer": "Stopka"}


def main(root):
    for path in sorted(glob.glob(os.path.join(root, "skins*", "*", "skin.json"))):
        with open(path, encoding="utf-8") as fh:
            m = json.load(fh)
        ids = [g["id"] for g in m["groups"]]
        if "header" not in ids:
            at = ids.index("brand") + 1 if "brand" in ids else 0
            m["groups"][at:at] = [{"id": "header", "label": "Header"}, {"id": "footer", "label": "Footer"}]
        for f in m["fields"]:
            if f["key"] in HEADER:
                f["group"] = "header"
            elif f["key"] in FOOTER:
                f["group"] = "footer"
        m.setdefault("translations", {}).setdefault("pl_PL", {}).update(PL)
        with open(path, "w", encoding="utf-8") as fh:
            json.dump(m, fh, ensure_ascii=False, indent=1)
            fh.write("\n")
        print("panel", m["slug"])


main(sys.argv[1] if len(sys.argv) > 1 else ".")
