"""Tiny DSL that writes HexaThemes skin layouts (layout.json tree, version 2)."""
import itertools, json, os

_ids = itertools.count(1)


def reset():
    global _ids
    _ids = itertools.count(1)


def _id(p):
    return f"{p}_{next(_ids):03d}"


def _when(n, cond=None, unless=None, has=None, lacks=None):
    """Conditions of a node, see Builder::hidden() in PHP."""
    for key, value in (("$if", cond), ("$unless", unless), ("$has", has), ("$lacks", lacks)):
        if value:
            n[key] = value
    return n


def C(children, props=None, name=None, mobile=None, tablet=None, cond=None, unless=None, has=None, lacks=None):
    n = {"id": _id("c"), "type": "container", "props": props or {}}
    if name:
        n["name"] = name
    n["children"] = [c for c in children if c]
    resp = {}
    if tablet:
        resp["tablet"] = tablet
    if mobile:
        resp["mobile"] = mobile
    if resp:
        n["responsive"] = resp
    return _when(n, cond, unless, has, lacks)


def W(widget, data, props=None, cond=None, unless=None, has=None, lacks=None):
    n = {"id": _id("w"), "type": "widget", "widget": widget if "/" in widget else "hxb/" + widget, "data": data}
    if props:
        n["props"] = props
    return _when(n, cond, unless, has, lacks)


# ---- widgets -------------------------------------------------------------
def H(text, tag="h2", align="left", **kw):
    return W("heading", {"text": text, "tag": tag, "align": align}, **kw)


def T(html, align="left", **kw):
    return W("text", {"content": html, "align": align}, **kw)


def Btn(text, url, style="primary", size="m", **kw):
    return W("button", {"text": text, "url": url, "style": style, "size": size}, **kw)


def Icon(icon, size="l", style="circle", color="primary", align="left", **kw):
    return W("icon", {"icon": icon, "size": size, "style": style, "color": color, "align": align}, **kw)


def IL(items, **kw):
    return W("icon-list", {"same_icon": False, "icon": "check", "items": [{"text": t, "icon": i} for i, t in items]}, **kw)


def Stats(items, columns="4", **kw):
    return W("stats", {"columns": columns, "items": [{"number": a, "label": b} for a, b in items]}, **kw)


def Quote(text, author, align="left", **kw):
    return W("quote", {"text": f"<p>{text}</p>", "author": author, "align": align}, **kw)


def Rating(value, caption, align="left", **kw):
    return W("rating", {"value": value, "caption": caption, "size": "m", "color": "gold", "align": align}, **kw)


def Map(title="Our location", height="m", zoom="15", **kw):
    """Google Maps by address. HexaBuilder still loads it only after the visitor clicks (GDPR)."""
    return W("map", {"provider": "google", "address": "{{address}}", "lat": "", "lon": "", "zoom": zoom, "height": height, "title": title}, **kw)


DIRECTIONS = "https://www.google.com/maps/search/?api=1&query={{address_q}}"


def logo(align="left", invert=False):
    """Text logo (company short name, links home) or the chosen image logo at the width set in the panel."""
    return [
        T('<p><a href="{{logo_href}}">{{short_name}}</a></p>', align, props={"css_class": "hxt-logo"}, unless="logo"),
        C([W("image", {"image": "{{logo}}", "size": "medium", "alt": "{{company_name}}", "url": "{{logo_href}}", "new_tab": False, "align": align})],
          {"width": "{{logo_width}}px", "max_width": "100%", **({"margin": "0 auto"} if align == "center" else {})}, cond="logo"),
    ]


def burger(nav, label="Menu", cta="#contact"):
    """Phone menu: a <details> drop-down (no script needed) with the links and, last, the header button."""
    links = "".join(f'<a href="#{a}">{b}</a>' for a, b in nav)
    return T(f'<details class="hxt-burger"><summary>{label}</summary><nav>{links}<a class="hxt-burger__cta" href="{cta}">{{{{cta_text}}}}</a></nav></details>')


def nav_text(nav, align="left", sep=" &nbsp;&nbsp; ", **props):
    links = sep.join(f'<a href="#{a}">{b}</a>' for a, b in nav)
    return T(f"<p>{links}</p>", align, props={"css_class": "hxt-nav", **props})


def Shortcode(field="form_shortcode", form=None, **kw):
    """The skin's form: the one of HexaAddOns when it is there, unless a shortcode (e.g. Contact Form 7) is set in the panel."""
    if form is None:
        form = Form()
    forms = form if isinstance(form, list) else [form]
    for n in forms:
        n["$unless"] = field
    return C(forms + [W("shortcode", {"code": "{{%s}}" % field}, cond=field, **kw)], {"width": "100%"})


# ---- widgets of HexaAddOns (Free): left out on sites without them, see write() -------------------------------
CONSENT = "I agree to the processing of my data to answer my message."
NAME_MAIL = [("Your name", "text", "yes", "half"), ("Your email", "email", "yes", "half")]
MESSAGE = ("Your message", "textarea", "yes", "full")


def form_fields(fields):
    """(label, type, required, width[, choices, one per line[, placeholder]])"""
    return [{"label": f[0], "type": f[1], "required": f[2], "width": f[3], "options": f[4] if len(f) > 4 else "",
             "placeholder": f[5] if len(f) > 5 else ""} for f in fields]


def Form(fields=None, submit="Send message", name="Contact form", success="Thank you! Your message has been sent.", **kw):
    return W("hxa/contact-form", {"form_name": name, "fields": form_fields(fields or NAME_MAIL + [MESSAGE]), "consent": True, "consent_text": CONSENT,
                                  "submit_label": submit, "success": success}, **kw)


def Prices(items, layout="dots", columns="1", note="", tag="h3", **kw):
    """Price list: (name, price[, description[, labels[, old price]]]) or a string: the heading of a group."""
    rows = []
    for x in items:
        if isinstance(x, str):
            rows.append({"kind": "section", "name": x})
            continue
        x = tuple(x) + ("",) * (5 - len(x))
        rows.append({"kind": "item", "name": x[0], "price": x[1], "text": x[2], "labels": x[3], "old": x[4]})
    return W("hxa/price-list", {"items": rows, "layout": layout, "columns": columns, "tag": tag, "color": "primary", "note": note}, **kw)


def Strip(texts, speed="60", size="m", sep="dot", stroke=False, dir="left", gap="48", **kw):
    """Moving strip of short texts."""
    return W("hxa/marquee", {"items": [{"text": t} for t in texts], "speed": speed, "size": size, "sep": sep, "stroke": stroke, "dir": dir, "gap": gap,
                             "hover": True, "fade": True}, **kw)


def strip_band(texts, bg, fg, padding="18px 0", **opts):
    """The strip as a full-width band; the whole band is left out without the add-on."""
    return C([Strip(texts, **opts)], {"tag": "section", "bg_color": bg, "text_color": fg, "padding": padding}, name="Moving strip", has="hxa/marquee")


def Rotate(before, words, after="", effect="type", tag="p", align="left", color="primary", pause="2", **kw):
    """Line with changing words."""
    return W("hxa/headline", {"mode": "rotate", "before": before, "words": "\n".join(words), "after": after, "effect": effect, "pause": pause, "repeat": "loop",
                              "color": color, "tag": tag, "align": align}, **kw)


def Marked(before, marked, after="", shape="underline", tag="h2", align="left", color="primary", **kw):
    """Heading with an animated mark on some words; a plain heading without the add-on."""
    plain = " ".join(x for x in (before, marked, after) if x)
    return [W("hxa/headline", {"mode": "highlight", "before": before, "marked": marked, "after": after, "shape": shape, "repeat": "once",
                               "color": color, "tag": tag, "align": align}, **kw),
            H(plain, tag, align, lacks="hxa/headline")]


def Share(nets=("facebook", "whatsapp", "email", "copy"), label="Share", look="outline", align="left", shape="pill", show="icon", **kw):
    return W("hxa/share", {"items": [{"network": n} for n in nets], "label": label, "look": look, "align": align, "shape": shape, "show": show, "size": "m", "place": "here"}, **kw)


def Pdf(field, name, view="scroll", height="520", **kw):
    return W("hxa/pdf", {"url": "{{%s}}" % field, "name": name, "view": view, "height": height, "load": "click", "download": True}, cond=field, **kw)


def Audio(field, name, look="light", **kw):
    return W("hxa/audio", {"source": "file", "url": "{{%s}}" % field, "name": name, "look": look, "remember": False}, cond=field, **kw)


def Gallery(field="gallery", columns="3", ratio="1x1", **kw):
    return W("gallery", {"images": "{{%s}}" % field, "columns": columns, "columns_tablet": "2", "columns_mobile": "2", "gap": "s", "ratio": ratio, "size": "medium", "link": "lightbox", "captions": False}, cond=field, **kw)


def Social(nets, style="circle", colors="mono", align="left", size="m", **kw):
    return W("social", {"items": [{"network": n, "link": "{{%s}}" % f} for n, f in nets], "style": style, "colors": colors, "size": size, "align": align, "new_tab": True}, **kw)


def Video(field="video_url", **kw):
    return W("video", {"source": "youtube", "url": "{{%s}}" % field, "file": "", "poster": "", "title": "", "ratio": "16x9"}, cond=field, **kw)


def Notice(title, text, kind="info", **kw):
    return W("notice", {"type": kind, "title": title, "text": f"<p>{text}</p>"}, **kw)


def Divider(**kw):
    return W("divider", {"line": "solid", "weight": "1", "width": "full", "color": "muted", "align": "center"}, **kw)


def Spacer(size="m"):
    return W("spacer", {"size": size})


def Img(field, alt, size="large", align="center", **kw):
    return W("image", {"image": "{{%s}}" % field, "size": size, "alt": alt, "url": "", "new_tab": False, "align": align}, cond=field, **kw)


# ---- layout helpers ------------------------------------------------------
def stack(children, gap="16px", **props):
    return C(children, {"display": "flex", "direction": "column", "gap": gap, **props})


def wrap(children, gap="32px"):
    return C(children, {"max_width": "1140px", "margin": "0 auto", "display": "flex", "direction": "column", "gap": gap})


def section(name, children, bg, fg, html_id=None, padding="88px 20px", gap="32px", tag="section", extra=None):
    props = {"tag": tag, "bg_color": bg, "text_color": fg, "padding": padding}
    if html_id:
        props["html_id"] = html_id
    props.update(extra or {})
    return C([wrap(children, gap)], props, name=name, mobile={"padding": "56px 18px"} if tag == "section" else None)


def row(children, gap="48px", align="center"):
    return C(children, {"display": "flex", "direction": "row", "wrap": True, "align": align, "gap": gap},
             mobile={"direction": "column", "gap": "28px", "align": "stretch"})


def col(children, basis="420px", gap="18px", **props):
    return C(children, {"display": "flex", "direction": "column", "gap": gap, "grow": 1, "basis": basis, **props},
             mobile={"basis": "100%", "grow": 0})


def grid(children, columns=3, gap="24px"):
    return C(children, {"display": "grid", "columns": columns, "gap": gap},
             tablet={"columns": min(columns, 2)}, mobile={"columns": 1})


def card(children, bg="#ffffff", gap="12px", padding="28px", **props):
    return C(children, {"display": "flex", "direction": "column", "gap": gap, "bg_color": bg, "text_color": "{{color_dark}}", "padding": padding, "radius": "14px", "shadow": "sm", **props})


def photo(field, alt, grad_from, grad_to, min_height="360px", basis="400px"):
    """Photo panel: the chosen image, or a colour gradient panel while no photo is chosen."""
    flex = {"grow": 1, "basis": basis, "display": "flex", "direction": "column", "justify": "center"}
    mob = {"basis": "100%", "grow": 0}
    return [
        C([Img(field, alt)], dict(flex), mobile=dict(mob), cond=field),
        C([], {**flex, "radius": "18px", "min_height": min_height, "bg_grad_from": grad_from, "bg_grad_to": grad_to,
               "bg_grad_angle": 135}, mobile={**mob, "min_height": "240px"}, unless=field),
    ]


def intro(kicker, title, text=None, align="left"):
    items = [T(f"<p><strong>{kicker}</strong></p>", align, props={"text_color": "{{color_accent}}"}) if kicker else None,
             H(title, "h2", align)]
    if text:
        items.append(T(f"<p>{text}</p>", align))
    return stack(items, "10px", max_width="720px", margin="0 auto" if align == "center" else "0 auto 0 0")


def header(nav, cta_url="#contact", bg="#ffffff"):
    links = " &nbsp;·&nbsp; ".join(f'<a href="#{a}">{b}</a>' for a, b in nav)
    return C([C([C([
        H("{{short_name}}", "h3", unless="logo"),
        C([W("image", {"image": "{{logo}}", "size": "medium", "alt": "{{company_name}}", "url": "", "new_tab": False, "align": "left"})], {"max_width": "200px"}, cond="logo"),
        T(f"<p>{links}</p>", props={"hide_mobile": True}),
        Btn("{{cta_text}}", cta_url, size="s"),
    ], {"display": "flex", "direction": "row", "justify": "between", "align": "center", "wrap": True, "gap": "16px"})],
        {"max_width": "1140px", "margin": "0 auto"})],
        {"tag": "header", "bg_color": bg, "text_color": "{{color_dark}}", "padding": "18px 20px"}, name="Header")


def footer(about, nav, extra_title, extra_html, social=None):
    links = "<br>".join(f'<a href="#{a}">{b}</a>' for a, b in nav)
    return C([wrap([
        grid([
            stack([H("{{company_name}}", "h3"), T(f"<p>{about}</p>"), social], "10px"),
            stack([H("Quick links", "h3"), T(f"<p>{links}</p>")], "10px"),
            stack([H(extra_title, "h3"), T(extra_html)], "10px"),
        ], 3, "32px"),
        Divider(),
        T("<p>© {{year}} {{company_name}}. All rights reserved.</p>", "center"),
    ], "28px")], {"tag": "footer", "bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "56px 20px 28px"}, name="Footer")


def contact_lines(show_email=True):
    lines = ['<p><strong>Phone:</strong> <a href="{{phone_href}}">{{phone}}</a></p>']
    if show_email:
        lines.append('<p><strong>Email:</strong> <a href="mailto:{{email}}">{{email}}</a></p>')
    lines.append("<p><strong>Address:</strong> {{address}}</p>")
    lines.append("<p><strong>Opening hours:</strong> {{hours}}</p>")
    return "".join(lines)


OVERRIDES = os.path.join(os.path.dirname(os.path.abspath(__file__)), "overrides")


def write(path, root, start=1):
    """Write a skin's layout.json. A version saved by hand in WordPress (tools/skins/overrides/<slug>.json,
    from "Save as the skin's version" / "Download layout.json") wins over the generated one."""
    slug = os.path.basename(os.path.dirname(os.path.abspath(path)))
    own = os.path.join(OVERRIDES, slug + ".json")
    if os.path.exists(own):
        with open(own, encoding="utf-8") as f:
            data = json.load(f)
        with open(path, "w", encoding="utf-8") as f:
            json.dump({"version": data.get("version", 2), "root": data["root"]}, f, ensure_ascii=False, indent=1)
            f.write("\n")
        print("override", slug)
        return
    root = json.loads(json.dumps(root))
    import openings  # the first screen of every skin: one composition per skin (openings.py).
    root = openings.replace(slug, root)
    counter = itertools.count(start)

    def renum(n):
        n["id"] = ("c_" if n["type"] == "container" else "w_") + f"{next(counter):03d}"
        for c in n.get("children", []):
            renum(c)
    for n in root:
        renum(n)
    on_dark(root)
    guard(root)
    with open(path, "w", encoding="utf-8") as f:
        json.dump({"version": 2, "root": root}, f, ensure_ascii=False, indent=1)
        f.write("\n")


def guard(nodes):
    """Widgets of HexaAddOns appear only where their module is on."""
    for n in nodes:
        if n.get("widget", "").startswith("hxa/"):
            n.setdefault("$has", n["widget"])
        guard(n.get("children", []))


def _is_dark(props):
    """Does this container paint a dark background (its own colour, or an image/gradient with white text)?"""
    bg = props.get("bg_color", "")
    if bg == "{{color_dark}}":
        return True
    if isinstance(bg, str) and len(bg) == 7 and bg.startswith("#"):
        r, g, b = (int(bg[i:i + 2], 16) / 255 for i in (1, 3, 5))
        f = lambda c: c / 12.92 if c <= 0.03928 else ((c + 0.055) / 1.055) ** 2.4  # noqa: E731
        return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b) < 0.18
    if bg:
        return False
    if (props.get("bg_image") or props.get("bg_grad_from")) and props.get("text_color") == "#ffffff":
        return True
    return None


def on_dark(nodes, dark=False):
    """Accent text and outline buttons on dark sections use {{color_accent_light}}, so they keep AA contrast."""
    for n in nodes:
        p = n.get("props", {})
        if n["type"] == "container":
            d = _is_dark(p)
            on_dark(n.get("children", []), dark if d is None else d)
            continue
        if not dark:
            continue
        if p.get("text_color") == "{{color_accent}}":
            p["text_color"] = "{{color_accent_light}}"
        if n.get("widget") == "hxb/button" and n.get("data", {}).get("style") == "outline" and "text_color" not in p:
            n["props"] = dict(p, text_color="{{color_accent_light}}", border_color="{{color_accent_light}}")
        if n.get("widget") in ("hxb/stats", "hxa/headline", "hxa/price-list", "hxa/loop", "hxa/reviews", "hxa/events"):  # numbers take the builder's primary colour: Fonts::type_css lightens them here
            n["props"] = dict(p, css_class=(p.get("css_class", "") + " hxt-on-dark").strip())
