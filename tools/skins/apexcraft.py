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

    form = Shortcode(form=Form(NAME_MAIL + [("Phone", "tel", "yes", "half"), ("Type of work", "select", "yes", "half", "Kitchen or bathroom\nElectrical\nPlumbing\nRoof and exterior\nPainting\nSomething else"),
                                            ("Tell us about the project", "textarea", "yes", "full")], "Request a free estimate", "Estimate request", "Thank you! You will get our answer within one business day."))
    rotate = Rotate("We are good at", ["kitchens", "bathrooms", "roofs", "electrical work"], effect="type", props={"font_size": "1.35rem"})

    def walk(n):
        if n.get("widget") == "hxb/map":
            n["data"].update({"provider": "google", "address": "{{address}}", "lat": "", "lon": ""})
        kids = n.get("children", [])
        for i, c in enumerate(kids):
            if c.get("widget") == "hxb/shortcode" and "$if" not in c:
                kids[i] = form
                continue
            walk(c)
        if n["type"] == "container":  # the changing line goes under the hero text.
            n["children"] = kids = [c for c in kids if c.get("widget") != "hxa/headline"]
            at = [i for i, c in enumerate(kids) if c.get("data", {}).get("content") == "<p>{{hero_text}}</p>"]
            if at:
                kids.insert(at[0] + 1, rotate)
    for n in root:
        walk(n)

    # Sections that need add-ons: made again on every run.
    root = [n for n in root if n.get("name") not in ("Moving strip", "Prices")]
    at = [n.get("name") for n in root].index("Why choose us")
    root[at:at] = [
        C([wrap([
            intro("Prices", "What it usually costs", "Guide prices with labour. You get the exact price in writing after a free visit.", "center"),
            Prices([("Bathroom remodel", "from $6,900", "10-15 working days"), ("Kitchen installation", "from $3,400", "Cabinets, worktop and appliances"), ("Interior painting", "from $3 / sq ft", "Two coats, floors covered"),
                    ("Handyman for half a day", "$190", "A list of small repairs in one visit", "popular"), ("Panel upgrade", "from $1,200", "With the paperwork"), ("Roof check", "$120", "Photos and a written report")], "cards", "3"),
        ])], {"tag": "section", "bg_color": "#ffffff", "text_color": "{{color_dark}}", "padding": "0 20px 88px", "html_id": "prices"}, name="Prices", mobile={"padding": "0 18px 56px"}, has="hxa/price-list"),
        strip_band(["Kitchens", "Bathrooms", "Electrical", "Plumbing", "Roofing", "Painting", "Solar"], "{{color_dark}}", "#ffffff", size="l"),
    ]
    by = {n.get("name"): i for i, n in enumerate(root)}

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
    fields = [dict(x, help=form_field()["help"]) if x["key"] == "form_shortcode" else x for x in fields]
    b = {x["key"]: x for x in brand("ApexCraft", "", "", 180)}
    i = [x["key"] for x in fields].index("logo") + 1
    fields[i:i] = [b["logo_width"], b["logo_link"]]
    for x in fields:
        if x["key"] == "address":
            x["help"] = "Also used for the Google map and the directions link."
    i = [x["key"] for x in fields].index("phone")
    fields[i:i] = [gallery_field(), video_field()] + social_fields("facebook", "instagram")
    pl = dict(m.get("translations", {}).get("pl_PL", {}))
    manifest(mp, "apexcraft", m["name"], m["description"], fields, all_groups, pl, [dict(CF7, reason=m["requires"][0]["reason"])], extras("Free estimate within 24 hours.", "Ask for a price"))
