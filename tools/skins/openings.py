"""The opening of the Free skins (0.16.0): the header area and first screen, one different composition per skin.

dsl.write() calls replace(slug, root) for every skin it writes: the node(s) named "Hero" are swapped for what OPEN[slug]
returns, so the old text-left / photo-right hero is gone. Every opening has a version for a missing photo.
Free skins use only widgets of HexaBuilder Free and HexaAddOns Free, PRO skins also the PRO ones.
"""
from dsl import *  # noqa

D, A, S = "{{color_dark}}", "{{color_accent}}", "{{color_soft}}"
WHITE = "#ffffff"


def sect(name, children, props, gap="0", inner="1140px", mobile=None):
    """Full-width section with its content centred in a column of width `inner`."""
    c = C([C(children, {"max_width": inner, "margin": "0 auto", "display": "flex", "direction": "column", "gap": gap, "width": "100%"})],
          {"tag": "section", **props}, name=name, mobile=mobile or {"padding": "48px 18px"})
    return c


def both(builder):
    """[version with the chosen hero photo, version without]: builder(has_photo) -> node."""
    a, b = builder(True), builder(False)
    a["$if"], b["$unless"] = "hero_image", "hero_image"
    return [a, b]


def cta_row(*b, justify="start"):
    return C(list(b), {"display": "flex", "direction": "row", "wrap": True, "gap": "12px", "justify": justify, "align": "center"})


def mini(icon, title, text, color=A, align="left"):
    return stack([Icon(icon, "m", "circle", "primary", align), H(title, "h3", align, props={"font_size": "1.15rem"}), T(f"<p>{text}</p>", align)], "8px")


def WX(widget, data, props=None, cond=None, unless=None):
    return W(widget, data, props, cond, unless)


def kicker(text, color="{{color_accent}}", align="left"):
    return T(f"<p><strong>{text}</strong></p>", align, props={"text_color": color})


def Box(icon, title, text, align="left", url="", **kw):
    return W("hexa/icon-box", {"icon": icon, "title": title, "text": f"<p>{text}</p>", "url": url, "align": align}, **kw)


# ======================================================================== FREE ====
def apexcraft():
    """Photo background, a quote form on a card at the right."""
    def build(photo):
        form = Shortcode(form=Form([("Your name", "text", "yes", "half"), ("Phone", "tel", "yes", "half"),
                                    ("Type of work", "select", "yes", "full", "Kitchen or bathroom\nElectrical\nPlumbing\nRoof and exterior\nPainting\nSomething else"),
                                    ("Tell us about the project", "textarea", "no", "full")], "Get my free estimate", "Quick estimate", "Thank you! We will call you back today."))
        bg = {"bg_image": "{{hero_image_url}}", "bg_size": "cover", "bg_position": "center", "overlay_color": "#0b1220", "overlay_opacity": 66} if photo else {"bg_color": D}
        return sect("Hero", [row([
            col([kicker("Licensed · Insured · 5-year guarantee", "#ffffff"), H("{{hero_title}}", "h1"), T("<p>{{hero_text}}</p>"),
                 Rating("5.0", "Rated 5.0 by 240+ local homeowners"),
                 IL([("check", "Free written quote within 24 hours"), ("check", "Fixed price, no surprises"), ("check", "Clean worksite every day")]),
                 ], "420px", "18px"),
            card([H("Get your free estimate", "h2", props={"font_size": "1.6rem"}), T("<p>Tell us what you need. We call back within one working day.</p>"), form,
                  T('<p style="text-align:center">Prefer to talk? <a href="{{phone_href}}"><strong>{{phone}}</strong></a></p>', "center")],
                 WHITE, "14px", "32px", grow=0, basis="400px", radius="16px", shadow="lg"),
        ], "56px", "center")], {"text_color": WHITE, "padding": "88px 20px", "min_height": "620px", "display": "flex", "direction": "column", "justify": "center", **bg},
            mobile={"padding": "48px 18px"})
    return both(build)


def emberoak():
    """Centred headline, a strip of dishes, a wide photo banner under it."""
    def build(photo):
        banner = C([Img("hero_image", "Wood-fired pizza and a glass of red wine", "large")], {"radius": "6px", "max_width": "1000px", "margin": "0 auto"}) if photo else \
            C([], {"min_height": "320px", "radius": "6px", "bg_grad_from": A, "bg_grad_to": "#3b1d0a", "bg_grad_angle": 135, "max_width": "1000px", "margin": "0 auto", "width": "100%"})
        return sect("Hero", [
            T("<p><strong>WOOD-FIRED · SEASONAL · SINCE 2009</strong></p>", "center", props={"text_color": "{{color_accent}}"}),
            H("{{hero_title}}", "h1", "center", props={"max_width": "820px", "margin": "0 auto"}),
            T("<p>{{hero_text}}</p>", "center", props={"max_width": "620px", "margin": "0 auto"}),
            cta_row(Btn("See the menu", "#menu", "primary", "l"), Btn("Book a table: {{phone}}", "{{phone_href}}", "outline", "l"), justify="center"),
            W("hxb/spacer", {"size": "s"}),
            C([banner], {"margin": "0"}),
        ], {"bg_color": D, "text_color": WHITE, "padding": "72px 20px 0"}, gap="22px", mobile={"padding": "48px 18px 0"})
    root = both(build)
    # the banner sits on the edge of the next band: the next band starts on a strip of dishes.
    strip = strip_band(["Margherita", "Diavola", "Burrata", "Tiramisu", "Espresso", "Negroni", "Focaccia"], A, WHITE, "14px 0", size="l", stroke=True)
    return root + [strip]


def vitalis():
    """Care finder: a centred question and four big service tiles, no photo."""
    tiles = grid([
        card([Icon("heart", "l", "circle", "primary", "left"), H("Check-up", "h3"), T("<p>Annual health check, blood tests and a plan.</p>"), Btn("Book a check-up", "#contact", "outline", "s")], WHITE, "10px", "26px", radius="20px"),
        card([Icon("shield", "l", "circle", "primary", "left"), H("Prevention", "h3"), T("<p>Vaccines, screening and advice to stay well.</p>"), Btn("See prevention", "#services", "outline", "s")], WHITE, "10px", "26px", radius="20px"),
        card([Icon("clock", "l", "circle", "primary", "left"), H("Same-day visit", "h3"), T("<p>A short wait when something cannot wait.</p>"), Btn("Same-day slots", "#contact", "outline", "s")], WHITE, "10px", "26px", radius="20px"),
        card([Icon("star", "l", "circle", "primary", "left"), H("Second opinion", "h3"), T("<p>A calm review of a diagnosis or a plan.</p>"), Btn("Ask for one", "#contact", "outline", "s")], WHITE, "10px", "26px", radius="20px"),
    ], 4, "18px")
    return [sect("Hero", [
        T("<p><strong>CARING · ON TIME · NO RUSH</strong></p>", "center", props={"text_color": A}),
        H("{{hero_title}}", "h1", "center", props={"max_width": "780px", "margin": "0 auto"}),
        T("<p>{{hero_text}}</p>", "center", props={"max_width": "620px", "margin": "0 auto"}),
        T("<p><strong>What brings you here today?</strong></p>", "center", props={"margin": "18px 0 0"}),
        tiles,
        T("<p>Open {{hours}} · <a href=\"{{phone_href}}\">{{phone}}</a></p>", "center", props={"font_size": "0.95rem"}),
    ], {"bg_grad_from": "#ecfdf9", "bg_grad_to": "#d1f5ee", "bg_grad_angle": 180, "text_color": D, "padding": "72px 20px 64px"}, gap="18px")]


def velvet():
    """Photo bleeding to the left edge, a price list on a pink panel at the right."""
    def build(photo):
        left = C([], {"width": "50%", "basis": "480px", "grow": 1, "min_height": "560px", "bg_image": "{{hero_image_url}}", "bg_size": "cover", "bg_position": "center"},
                 mobile={"width": "100%", "basis": "100%", "min_height": "320px"}) if photo else \
            C([], {"width": "50%", "basis": "480px", "grow": 1, "min_height": "560px", "bg_grad_from": "#f9c9d8", "bg_grad_to": A, "bg_grad_angle": 160}, mobile={"width": "100%", "basis": "100%", "min_height": "280px"})
        right = C([C([
            T("<p><strong>HAIR · COLOUR · NAILS</strong></p>", props={"text_color": A}),
            H("{{hero_title}}", "h1"), T("<p>{{hero_text}}</p>"),
            Prices([("Cut & finish", "$55", "", ""), ("Full colour", "$95", "", "popular"), ("Gloss treatment", "$45", "", ""), ("Gel manicure", "$40", "", "")], "dots", "1", tag="h3"),
            cta_row(Btn("{{cta_text}}", "#visit", "primary", "l"), Btn("See all prices", "#prices", "outline", "l")),
        ], {"display": "flex", "direction": "column", "gap": "18px", "max_width": "520px"})],
            {"width": "50%", "basis": "480px", "grow": 1, "bg_color": "#fff1f5", "text_color": D, "padding": "72px 56px", "display": "flex", "direction": "column", "justify": "center"},
            mobile={"width": "100%", "basis": "100%", "padding": "44px 20px"})
        return C([left, right], {"tag": "section", "display": "flex", "direction": "row", "wrap": True, "gap": "0", "align": "stretch"}, name="Hero")
    return both(build)


def lumen():
    """Giant moving words, the headline small and quiet, a strip of the photographer's pictures."""
    def build(photo):
        big = Strip(["Photography", "Portraits", "Brand work", "Editorial", "Film"], "50", "xl", "dash", True, "left", "56")
        pics = C([Gallery("gallery", "4", "3x4")], {"width": "100%"}, cond="gallery") if True else None
        fallback = C([Img("hero_image", "A photographer with a camera", "large")], {"max_width": "560px", "margin": "0 auto"}, cond="hero_image", unless="gallery")
        return C([
            C([big], {"padding": "40px 0 16px"}, has="hxa/marquee"),
            sect("Intro", [row([
                col([H("{{hero_title}}", "h1", props={"font_size": "clamp(1.6rem, 1rem + 2vw, 2.6rem)", "font_weight": "medium"})], "420px"),
                col([T("<p>{{hero_text}}</p>"), cta_row(Btn("See the work", "#work", "primary", "m"), Btn("{{cta_text}}", "#contact", "outline", "m"))], "340px", "16px"),
            ], "56px", "start")], {"padding": "16px 20px 40px"}, gap="0"),
            pics, fallback,
        ], {"tag": "section", "bg_color": "#0b0b0f", "text_color": WHITE}, name="Hero") if photo else \
            C([C([big], {"padding": "40px 0 16px"}, has="hxa/marquee"),
               sect("Intro", [H("{{hero_title}}", "h1"), T("<p>{{hero_text}}</p>"), cta_row(Btn("See the work", "#work"), Btn("{{cta_text}}", "#contact", "outline"))], {"padding": "16px 20px 72px"}, gap="18px")],
              {"tag": "section", "bg_color": "#0b0b0f", "text_color": WHITE}, name="Hero")
    return both(build)


def ledger():
    """Ruled paper: the headline and a list of services with their prices, nothing else."""
    return [sect("Hero", [
        T("<p><strong>BOOKKEEPING · TAX · PAYROLL</strong></p>", props={"text_color": A}),
        row([
            col([H("{{hero_title}}", "h1"), T("<p>{{hero_text}}</p>"), cta_row(Btn("{{cta_text}}", "#contact", "primary", "l"), Btn("See all fees", "#fees", "outline", "l"))], "420px", "18px"),
            col([card([T("<p><strong>Fixed monthly fees</strong></p>"),
                       Prices([("Bookkeeping", "from $120", "Up to 50 transactions", ""), ("Payroll", "from $9", "per employee", ""), ("VAT returns", "$60", "per quarter", ""),
                               ("Annual accounts", "from $450", "Small company", "popular"), ("Tax return", "from $180", "Sole trader", "")], "dots", "1"),
                       T("<p>Prices are examples. A written quote after a free 30-minute call.</p>", props={"font_size": "0.9rem"})], WHITE, "12px", "28px", radius="4px",
                      border_width="1px", border_style="solid", border_color="#c8d0e0")], "420px"),
        ], "64px", "start"),
    ], {"bg_color": "#f3f1ea", "text_color": D, "padding": "80px 20px 72px"}, gap="22px")]


def haven():
    """A slider of the house, rooms and lake, with the booking bar under it."""
    slider = WX("hexa/slider", {"slides": [
        {"image": "{{hero_image}}", "title": "{{hero_title}}", "text": "{{hero_text}}", "btn_text": "Check availability", "btn_url": "#book"},
        {"image": "{{room1_photo}}", "title": "Six rooms, each with its own view", "text": "Garden, lake or forest side.", "btn_text": "See the rooms", "btn_url": "#rooms"},
        {"image": "{{room2_photo}}", "title": "Breakfast is made in our kitchen", "text": "Bread, eggs and jam, served until 10.", "btn_text": "The house", "btn_url": "#about"},
    ], "label": "Our guesthouse", "ratio": "21x9", "autoplay": "8", "overlay": True, "align": "left", "h1": True})
    bar = C([wrap([C([
        C([T("<p><strong>Check-in</strong><br>from 3 pm</p>")], {"grow": 1, "basis": "140px"}), C([T("<p><strong>Check-out</strong><br>by 11 am</p>")], {"grow": 1, "basis": "140px"}),
        C([T("<p><strong>Breakfast</strong><br>included</p>")], {"grow": 1, "basis": "140px"}), C([T("<p><strong>Pets</strong><br>welcome on request</p>")], {"grow": 1, "basis": "140px"}),
        C([Btn("Book a room", "#book", "primary", "l")], {"grow": 0, "basis": "190px", "display": "flex", "align": "center"}, mobile={"basis": "100%", "width": "100%"}),
    ], {"display": "flex", "direction": "row", "wrap": True, "gap": "24px", "align": "center"})], "0")],
        {"tag": "section", "bg_color": WHITE, "text_color": D, "padding": "22px 20px", "border_width": "1px", "border_style": "solid", "border_color": "#e7dfd2"}, name="Booking bar", mobile={"padding": "20px 18px"})
    slide_fb = sect("Hero", [H("{{hero_title}}", "h1"), T("<p>{{hero_text}}</p>"), Btn("Check availability", "#book")], {"bg_color": D, "text_color": WHITE, "padding": "96px 20px"}, gap="16px")
    s1 = C([C([slider], {"width": "100%", "basis": "100%", "grow": 1})], {"tag": "section", "display": "flex", "direction": "row", "wrap": True, "gap": "0", "align": "stretch", "bg_color": "#f7f3ec"}, name="Hero", cond="hero_image")
    s2 = dict(slide_fb, **{"$unless": "hero_image"})
    return [s1, s2, bar]


def torque():
    """Dark workshop: a big phone number and four service tiles, no photo behind the text."""
    tiles = grid([
        Box("lucide:disc-3", "Tyres", "Fitting, balancing, seasonal swap.", url="#services"), Box("lucide:octagon", "Brakes", "Pads, discs and fluid.", url="#services"),
        Box("lucide:clipboard-check", "MOT", "Test and re-test on the spot.", url="#services"), Box("lucide:wrench", "Service", "Interim, full and major.", url="#services"),
    ], 2, "18px")
    for t in tiles["children"]:
        t.setdefault("props", {}).update({"bg_color": "#23252b", "padding": "22px", "radius": "6px", "border_width": "2px", "border_style": "solid", "border_color": "#3a3d45"})
    return [sect("Hero", [row([
        col([T("<p><strong>CAR SERVICE · REPAIRS · DIAGNOSTICS</strong></p>", props={"text_color": "{{color_accent_light}}"}), H("{{hero_title}}", "h1"), T("<p>{{hero_text}}</p>"),
             Rotate("Trouble with", ["the brakes?", "the engine?", "the air conditioning?", "a warning light?"], effect="slide", props={"font_size": "1.3rem"}),
             T('<p style="font-size:2.2rem;font-weight:700;line-height:1.1"><a href="{{phone_href}}">{{phone}}</a></p>'),
             T("<p>Call or book online. Courtesy car on request.</p>"), cta_row(Btn("Book a service", "#contact", "primary", "l"))], "420px", "18px"),
        col([tiles], "420px"),
    ], "48px", "center")], {"bg_color": "#15161a", "text_color": WHITE, "padding": "88px 20px", "border_width": "0", "min_height": "560px", "display": "flex", "direction": "column", "justify": "center"}, mobile={"padding": "48px 18px"})]


def evermore():
    """Three tall pictures, the middle one lower, with the title above and the date line below."""
    def pic(key, alt, top):
        return C([Img(key, alt, "large")], {"basis": "260px", "grow": 1, "margin_top": top, "radius": "200px 200px 0 0"}, mobile={"basis": "100%", "margin_top": "0"})
    def build(photo):
        pics = C([pic("hero_image", "A couple in the garden", "56px"), pic("hero_image_2", "Table set for dinner", "0"), pic("hero_image_3", "Flowers and a ceremony arch", "56px")],
                 {"display": "flex", "direction": "row", "wrap": True, "gap": "20px", "align": "start"}) if photo else \
            C([], {"min_height": "280px", "radius": "200px 200px 0 0", "bg_grad_from": "#ead9c6", "bg_grad_to": A, "bg_grad_angle": 160})
        return sect("Hero", [
            T("<p><strong>WEDDINGS · CELEBRATIONS · PLANNING</strong></p>", "center", props={"text_color": A}),
            H("{{hero_title}}", "h1", "center"), T("<p>{{hero_text}}</p>", "center", props={"max_width": "640px", "margin": "0 auto"}),
            pics,
            T("<p>Venue · Flowers · Music · Day-of coordination &nbsp;|&nbsp; <a href=\"#packages\">See packages</a></p>", "center"),
        ], {"bg_color": "#faf6f1", "text_color": D, "padding": "72px 20px 48px"}, gap="22px", mobile={"padding": "48px 18px 32px"})
    return both(build)



# ---- sections after the opening: one signature section per Free skin, made of widgets the others do not use ----
def Tabs(items, orientation="horizontal"):
    return W("hexa/tabs", {"items": [{"label": a, "content": f"<p>{b}</p>"} for a, b in items], "orientation": orientation})


def Accordion(items, faq=False):
    return W("hexa/accordion", {"items": [{"title": a, "content": f"<p>{b}</p>"} for a, b in items], "open_first": True, "exclusive": True, "faq_schema": faq})


def Progress(items, height="m"):
    return W("hexa/progress", {"items": [{"label": a, "value": b} for a, b in items], "show": True, "animate": True, "height": height, "color": "primary"})


def Counter(items, columns="4"):
    return W("hexa/counter", {"items": [{"number": a, "prefix": "", "suffix": b.replace(" ", "\u00a0"), "label": c} for a, b, c in items], "columns": columns, "duration": "2"})


def Testi(quote, name, role, rating="5"):
    return W("hexa/testimonial", {"quote": quote, "name": name, "role": role, "photo": "", "rating": rating})


def ImageBox(image, title, text, url="", ratio="3x2"):
    return W("hxb/image-box", {"image": image, "alt": title, "title": title, "tag": "h3", "text": f"<p>{text}</p>", "url": url, "position": "top", "ratio": ratio, "size": "medium_large", "align": "left"})


def titled(kick, title, text=None, align="center"):
    return intro(kick, title, text, align)


def band(name, children, bg, fg, html_id=None, padding="88px 20px", gap="32px"):
    return section(name, children, bg, fg, html_id, padding, gap)


def sig_apexcraft():
    return {"Services": band("Services", [titled("Services", "Six trades, one team"), Tabs([
        ("Kitchen & bath", "Full remodels from the first drawing to the last tile. One project manager, one price in writing."),
        ("Electrical", "Panel upgrades, lighting, EV chargers and fault finding by licensed electricians."),
        ("Plumbing", "Leaks, boilers, new bathrooms and kitchens. Emergency visits the same day."),
        ("Heating & cooling", "Heat pumps, air conditioning and servicing contracts."),
        ("Roofing", "Repairs, re-roofing and gutters, with photos before and after."),
        ("Painting", "Interior and exterior, two coats, floors and furniture covered.")], "vertical"),
        cta_row(Btn("Get a free estimate", "#contact", "primary", "l"), justify="center")], "#ffffff", D, "services")}


def sig_emberoak():
    car = W("hxb/carousel", {"images": "{{gallery}}", "visible": "3", "visible_tablet": "2", "visible_mobile": "1", "gap": "m", "ratio": "4x3", "size": "large", "link": "lightbox", "captions": False, "autoplay": "4", "label": "Dishes"}, cond="gallery")
    return {"Gallery": band("Gallery", [titled("Gallery", "From the oven, to the table"), car], D, WHITE, "gallery", "80px 20px")}


def sig_evermore():
    return {"Process": band("Process", [titled("How it works", "From hello to happily ever after"), Accordion([
        ("1. We meet", "A free call or a coffee. You tell us the story you want to tell, the budget and the date."),
        ("2. We plan together", "Venue, flowers, music and a timeline. You approve every step on paper."),
        ("3. We fine-tune", "Tastings, rehearsals and the small things that guests remember."),
        ("4. We celebrate", "We are there from the first guest to the last dance, so you can be in the moment.")])],
        "#ffffff", D, None, "88px 20px")}


def sig_haven():
    boxes = grid([ImageBox("{{room1_photo}}", "{{room1_name}}", "{{room1_price}}", "#book"), ImageBox("{{room2_photo}}", "{{room2_name}}", "{{room2_price}}", "#book"),
                  ImageBox("{{room3_photo}}", "{{room3_name}}", "{{room3_price}}", "#book")], 3, "24px")
    return {"Rooms": band("Rooms", [titled("Rooms", "Choose your room", "All rooms have a private bathroom, Wi-Fi and a view."), boxes], "#f7f3ec", D, "rooms")}


def sig_ledger():
    return {"Key numbers": band("Key numbers", [Counter([("20", "+", "Years in practice"), ("450", "+", "Clients served"), ("100", "%", "Deadlines met"), ("3", "", "Licensed advisors")], "4")],
                               "#ffffff", D, None, "56px 20px"),
            "FAQ": band("FAQ", [titled("Questions", "Frequently asked questions"), row([
                col([W("hxb/toc", {"title": "On this page", "levels": "2", "numbered": True, "style": "plain"})], "220px"),
                col([Accordion([("How much do your services cost?", "Fixed monthly fees, listed above. A written quote after a free 30-minute call."),
                                ("Can I switch to you in the middle of the year?", "Yes. We take over the books and file what is due, with no gap."),
                                ("Do I have to come to the office?", "No. Most clients send documents online and talk to us on the phone."),
                                ("Do you work with sole traders?", "Yes, from sole traders to companies with fifty staff.")], True)], "520px")], "40px", "start")],
                         "#f3f1ea", D, "faq")}


def sig_lumen():
    return {"About": band("About", [row([
        col([Img("about_image", "The photographer at work", "large")], "360px"),
        col([W("hxb/breadcrumbs", {"home": "Home", "current": True, "schema": False}), H("About me", "h2"), T("<p>I have photographed people and brands for twelve years. I like quiet light, honest faces and clients who know what they want.</p>"),
             Progress([("Portraits", "95"), ("Brand and product", "90"), ("Editorial", "80"), ("Retouching", "85")]),
             cta_row(Btn("{{cta_text}}", "#contact", "primary", "m"))], "420px", "18px")], "56px", "center")], "#111118", WHITE, "about")}


def sig_torque():
    html = ('<div style="display:grid;gap:0;max-width:760px;margin:0 auto">' + "".join(
        f'<div style="display:grid;grid-template-columns:64px 1fr;gap:18px;padding:0 0 28px;border-left:3px solid var(--hxt-accent,#dc2626);margin-left:22px;padding-left:28px;position:relative">'
        f'<div style="font:700 2rem/1 var(--hxt-heading,inherit);color:var(--hxt-accent,#dc2626)">{n}</div><div><strong style="font-size:1.2rem">{t}</strong><p style="margin:.3em 0 0;opacity:.85">{x}</p></div></div>'
        for n, t, x in (("01", "Check-in", "We listen, take the keys and write down what you have noticed. No charge to look."),
                        ("02", "Diagnosis", "A technician finds the cause with a scanner and a road test. You get photos and a price."),
                        ("03", "Repair", "Work starts only after you say yes. Original-quality parts and a written warranty."),
                        ("04", "Hand-over", "We show you the old parts and explain what was done. Most repairs are ready the same day."))) + "</div>")
    return {"How it works": band("How it works", [titled("How it works", "What happens when you bring the car in"), W("hxb/html", {"code": html})],
                                 "#1a1b20", WHITE, "how"),
            "Numbers": band("Numbers", [Counter([("12", "k", "Cars repaired"), ("4.9", "", "Average rating"), ("24", "h", "Typical turnaround"), ("12", " mo", "Warranty")], "4")], "#0f1013", WHITE, None, "56px 20px")}


def sig_velvet():
    return {"Reviews": band("Reviews", [titled("Reviews", "Kind words"), grid([
        Testi("The only place that gets my colour right. I leave feeling like myself, only better.", "Maria", "Regular since 2019"),
        Testi("Calm, clean and always on time. The nails lasted three weeks.", "Julia", "Gel manicure"),
        Testi("My bridal hair was exactly what I drew on a napkin.", "Kate", "Bride, June")], 3, "24px")], "#fff1f5", D, "reviews")}


def sig_vitalis():
    return {"Services": band("Services", [titled("Specialities", "Find the right specialist"), Tabs([
        ("Physiotherapy", "Back, neck and joint pain, treated with manual therapy and exercise you can do at home."),
        ("Rehabilitation", "After an operation, injury or stroke. A plan with goals, checked every two weeks."),
        ("Sports medicine", "Return-to-play testing, taping and training advice for amateurs and pros."),
        ("Pain clinic", "Long-term pain assessed by a team: doctor, physiotherapist and psychologist.")]),
        cta_row(Btn("Book a visit", "#contact", "primary", "l"), justify="center")], "#ffffff", D, "services")}


SIG = {"apexcraft": sig_apexcraft, "emberoak": sig_emberoak, "evermore": sig_evermore, "haven": sig_haven, "ledger": sig_ledger,
       "lumen": sig_lumen, "torque": sig_torque, "velvet": sig_velvet, "vitalis": sig_vitalis}


OPEN = {k: v for k, v in dict(globals()).items() if k in (
    "apexcraft", "emberoak", "vitalis", "velvet", "lumen", "ledger", "haven", "torque", "evermore")}

try:  # the PRO skins' openings exist only in hexathemes-pro.
    import openings_pro
    OPEN.update(openings_pro.OPEN)
except ImportError:
    openings_pro = None


def replace(slug, root):
    """Swap the nodes named "Hero" of a skin's root for its new opening (the first one takes the place)."""
    if slug not in OPEN:
        return root
    new = OPEN[slug]()
    swap = SIG[slug]() if slug in SIG else {}
    if openings_pro and slug in openings_pro.SIG:
        swap = openings_pro.SIG[slug]()
    out, done = [], False
    for n in root:
        if n.get("name") in swap:
            repl = swap.pop(n["name"])
            if repl is not None:  # None drops the section
                out.append(repl)
            continue
        if n.get("name") == "Hero":
            if not done:
                out += new
                done = True
            continue
        out.append(n)
    return out
