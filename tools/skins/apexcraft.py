"""ApexCraft (the first skin) is kept as JSON; this script brings it in line with the generated skins (0.7.0):
its own header and footer design, Google map, gallery, video and social icons, logo width and link fields.
Safe to run again: parts are replaced by name and fields are added only when missing."""
import json, os
from dsl import *  # noqa
from common import *  # noqa
from parts import *  # noqa


def apexcraft(out, all_groups):
    reset()
    d = out("apexcraft")
    lp, mp = os.path.join(d, "layout.json"), os.path.join(d, "skin.json")
    root = json.load(open(lp, encoding="utf-8"))["root"]
    m = json.load(open(mp, encoding="utf-8"))
    nav = [("services", "Services"), ("about", "About"), ("reviews", "Reviews"), ("contact", "Contact")]
    social = Social([("facebook", "facebook_url"), ("instagram", "instagram_url")], "circle", "mono")
    social_s = Social([("facebook", "facebook_url"), ("instagram", "instagram_url")], "plain", "mono", "right", "s")
    by = {n.get("name"): i for i, n in enumerate(root)}
    root[by["Header"]] = header_topbar(nav, "#contact", social_s)
    root[by["Footer"]] = footer_columns("Licensed and insured home repair and remodeling team. A written quote within 24 hours.", nav,
                                        ["Kitchen & bath remodeling", "Repairs & handyman", "Electrical & plumbing", "Painting & finishing"], social)

    def walk(n):
        if n.get("widget") == "hxb/map":
            n["data"].update({"provider": "google", "address": "{{address}}", "lat": "", "lon": ""})
        for c in n.get("children", []):
            walk(c)
    for n in root:
        walk(n)

    if "Gallery" not in by:
        gallery = C([wrap([intro("Our work", "Recent projects", None, "center"), Gallery("gallery", "3", "4x3")])],
                    {"tag": "section", "bg_color": "#ffffff", "text_color": "{{color_dark}}", "padding": "80px 20px"},
                    name="Gallery", mobile={"padding": "56px 18px"}, cond="gallery")
        root.insert(by["Reviews"], gallery)
    if not any(n.get("name") == "Video" for n in root):
        video = C([wrap([C([Video()], {"max_width": "860px", "margin": "0 auto", "width": "100%"})])],
                  {"tag": "section", "bg_color": "#f8fafc", "text_color": "{{color_dark}}", "padding": "64px 20px"},
                  name="Video", mobile={"padding": "40px 18px"}, cond="video_url")
        root.insert([n.get("name") for n in root].index("Reviews"), video)
    write(lp, root)

    drop = {"map_lat", "map_lon", "font_mode", "logo_width", "logo_link", "gallery", "video_url", "facebook_url", "instagram_url"}
    fields = [x for x in m["fields"] if x["key"] not in drop]
    b = {x["key"]: x for x in brand("ApexCraft", "", "", 180)}
    i = [x["key"] for x in fields].index("logo") + 1
    fields[i:i] = [b["logo_width"], b["logo_link"]]
    for x in fields:
        if x["key"] == "address":
            x["help"] = "Also used for the Google map and the directions link."
    i = [x["key"] for x in fields].index("phone")
    fields[i:i] = [gallery_field(), video_field()] + social_fields("facebook", "instagram")
    pl = dict(m.get("translations", {}).get("pl_PL", {}))
    manifest(mp, "apexcraft", m["name"], m["description"], fields, all_groups, pl, m.get("requires"))
