"""Shared manifest pieces (fields, groups, Polish labels) for HexaThemes skins."""
import json


def f(key, type_, group, label, default=None, help_=None):
    d = {"key": key, "type": type_, "group": group, "label": label}
    if default is not None:
        d["default"] = default
    if help_:
        d["help"] = help_
    return d


def brand(short, company, cta, logo_width=180):
    w = f("logo_width", "number", "brand", "Logo width", str(logo_width), "Width of the image logo in the header. The height follows the logo's proportions.")
    w.update({"min": 40, "max": 400, "unit": "px"})
    return [
        f("logo", "image", "brand", "Logo", help_="Leave empty to show the company name as a text logo."),
        w,
        f("logo_link", "url", "brand", "Logo link", help_="Where a click on the logo leads. Leave empty for the home page."),
        f("short_name", "text", "brand", "Text logo", short),
        f("company_name", "text", "brand", "Company name", company),
        f("cta_text", "text", "brand", "Header button text", cta),
    ]


def hero(title, text, image_label="Hero photo"):
    return [
        f("hero_title", "text", "hero", "Main headline", title),
        f("hero_text", "textarea", "hero", "Intro text", text),
        f("hero_image", "image", "hero", image_label),
    ]


def contact(phone, email, address, hours, lat="52.2297", lon="21.0122"):
    return [
        f("phone", "text", "contact", "Phone number", phone),
        f("email", "email", "contact", "Email address", email),
        f("address", "text", "contact", "Address", address, "Also used for the Google map and the directions link."),
        f("hours", "text", "contact", "Opening hours", hours),
    ]


def colours(dark, accent):
    return [
        f("color_dark", "color", "style", "Dark colour (text, dark sections)", dark),
        f("color_accent", "color", "style", "Accent colour (highlights, photo frames)", accent),
    ]


GROUPS = {
    "brand": "Brand", "hero": "Hero section", "content": "Photos and links", "team": "Team",
    "contact": "Contact details", "style": "Colours and fonts", "rooms": "Rooms",
}

CF7 = {
    "name": "Contact Form 7", "slug": "contact-form-7", "file": "contact-form-7/wp-contact-form-7.php", "required": True,
    "unless": "hxa/contact-form",  # not needed while HexaAddOns provides the form.
}

PL = {
    "Brand": "Marka", "Hero section": "Sekcja główna", "Photos and links": "Zdjęcia i linki", "Team": "Zespół",
    "Contact details": "Dane kontaktowe", "Colours and fonts": "Kolory i czcionki", "Rooms": "Pokoje",
    "Fonts": "Czcionki", "Theme fonts": "Czcionki motywu",
    "Skin fonts are bundled with the plugin (no Google requests). Choose theme fonts to use the fonts of your WordPress theme.":
        "Czcionki skórki są dołączone do wtyczki (bez zapytań do Google). Wybierz czcionki motywu, aby użyć czcionek Twojego motywu WordPress.",
    "Logo": "Logo", "Leave empty to show the company name as a text logo.": "Zostaw puste, aby w miejscu logo wyświetlić nazwę firmy.",
    "Text logo": "Logo tekstowe", "Company name": "Nazwa firmy", "Header button text": "Tekst przycisku w nagłówku",
    "Main headline": "Główny nagłówek", "Intro text": "Tekst wprowadzający", "Hero photo": "Zdjęcie w sekcji głównej",
    "Phone number": "Numer telefonu", "Email address": "Adres e-mail", "Address": "Adres", "Opening hours": "Godziny otwarcia",
    "Map latitude": "Szerokość geograficzna mapy", "Decimal degrees, e.g. 52.2297.": "Stopnie dziesiętne, np. 52.2297.",
    "Map longitude": "Długość geograficzna mapy",
    "Logo width": "Szerokość logo",
    "Width of the image logo in the header. The height follows the logo's proportions.": "Szerokość logo graficznego w nagłówku. Wysokość dopasuje się do proporcji logo.",
    "Logo link": "Link logo",
    "Where a click on the logo leads. Leave empty for the home page.": "Dokąd prowadzi kliknięcie w logo. Zostaw puste, aby prowadziło na stronę główną.",
    "Also used for the Google map and the directions link.": "Używany też na mapie Google i w linku do wyznaczenia trasy.",
    "Video (YouTube or Vimeo link)": "Film (link do YouTube lub Vimeo)",
    "Leave empty to hide the video.": "Zostaw puste, aby ukryć film.",
    "Dark colour (text, dark sections)": "Kolor ciemny (tekst, ciemne sekcje)",
    "Accent colour (highlights, photo frames)": "Kolor akcentu (wyróżnienia, tła zdjęć)",
    "Gallery photos": "Zdjęcia do galerii",
    "Leave empty to hide the gallery section.": "Zostaw puste, aby ukryć sekcję galerii.",
    "Instagram profile URL": "Adres profilu na Instagramie", "Facebook page URL": "Adres strony na Facebooku",
    "TikTok profile URL": "Adres profilu na TikToku", "LinkedIn profile URL": "Adres profilu na LinkedInie",
    "YouTube channel URL": "Adres kanału na YouTube",
    "Leave a link empty to hide that icon.": "Zostaw link pusty, aby ukryć tę ikonę.",
    "Replace with the link to your own profile. Leave a link empty to hide that icon.": "Wpisz link do własnego profilu. Zostaw link pusty, aby ukryć tę ikonę.",
    "Form shortcode": "Shortcode formularza",
    "Leave empty for the built-in form (HexaAddOns). To use another one, e.g. from Contact Form 7, paste its shortcode here.": "Zostaw puste, aby użyć wbudowanego formularza (HexaAddOns). Aby użyć innego, np. z Contact Form 7, wklej tutaj jego shortcode.",
    "Address of a PDF file from the media library. Leave empty to hide it.": "Adres pliku PDF z biblioteki mediów. Zostaw puste, aby go ukryć.",
}


def video_field(label="Video (YouTube or Vimeo link)", help_="Leave empty to hide the video."):
    return f("video_url", "url", "content", label, help_=help_)


# Type scale per skin (Fonts::TYPE in PHP holds the defaults): heading sizes, body, menu, buttons, logo, heading style.
TYPE = {
    "apexcraft": {"form_radius": "8px", "form_fill": "#ffffff", "form_border": "#cbd5e1", "h1": "clamp(2.5rem, 1.5rem + 3.2vw, 4.1rem)", "heading_weight": "800", "heading_tracking": "-0.02em", "logo": "1.6rem"},
    "emberoak": {"form_radius": "6px", "h1": "clamp(2.6rem, 1.6rem + 3.4vw, 4.4rem)", "h2": "clamp(2rem, 1.5rem + 2vw, 3rem)", "heading_weight": "600", "heading_tracking": "-0.015em", "logo": "1.9rem"},
    "vitalis": {"form_radius": "12px", "form_fill": "#f0fdfa", "form_border": "#99f6e4", "h1": "clamp(2.4rem, 1.6rem + 2.8vw, 3.75rem)", "heading_weight": "700", "heading_tracking": "-0.02em", "button": "1.0625rem"},
    "velvet": {"form_radius": "24px", "h1": "clamp(3rem, 1.8rem + 4vw, 5rem)", "h2": "clamp(2.4rem, 1.7rem + 2.4vw, 3.5rem)", "h3": "clamp(1.5rem, 1.3rem + .6vw, 1.85rem)",
               "heading_weight": "500", "heading_tracking": "0", "logo": "2.3rem", "nav": ".875rem"},
    "lumen": {"form_radius": "2px", "form_fill": "#f9fafb", "form_border": "#e5e7eb", "h1": "clamp(2.7rem, 1.6rem + 3.8vw, 4.75rem)", "heading_weight": "700", "heading_tracking": "-0.035em", "logo": "1.6rem"},
    "ledger": {"form_radius": "4px", "h1": "clamp(2.4rem, 1.6rem + 2.8vw, 3.75rem)", "h2": "clamp(1.9rem, 1.4rem + 1.6vw, 2.75rem)", "heading_weight": "600", "heading_tracking": "-0.01em", "logo": "1.7rem"},
    "haven": {"form_radius": "10px", "h1": "clamp(2.5rem, 1.6rem + 3vw, 4rem)", "heading_weight": "600", "heading_tracking": "-0.01em", "logo": "1.9rem"},
    "torque": {"form_radius": "4px", "button_case": "uppercase", "h1": "clamp(2.9rem, 1.6rem + 4.4vw, 5.25rem)", "h2": "clamp(2.2rem, 1.6rem + 2.2vw, 3.25rem)", "h3": "clamp(1.3rem, 1.2rem + .5vw, 1.6rem)",
               "heading_weight": "600", "heading_case": "uppercase", "heading_tracking": "0.01em", "logo": "1.9rem", "button": "1.0625rem"},
    "verdant": {"form_radius": "12px", "form_fill": "#f3f7ee", "form_border": "#cfdcc6", "card_radius": "14px", "h1": "clamp(2.5rem, 1.6rem + 3vw, 4rem)", "heading_weight": "600", "heading_tracking": "-0.01em", "logo": "1.8rem"},
    "roast": {"form_radius": "2px", "form_fill": "#fbf8f3", "form_border": "#d9c9b6", "card_radius": "2px", "button_case": "uppercase", "h1": "clamp(2.6rem, 1.6rem + 3.6vw, 4.4rem)", "h2": "clamp(2rem, 1.5rem + 2vw, 3rem)", "heading_weight": "600", "heading_tracking": "0", "logo": "2rem"},
    "meridian": {"form_radius": "4px", "form_fill": "#faf8f3", "form_border": "#ddd5c4", "card_radius": "4px", "h1": "clamp(2.5rem, 1.6rem + 3vw, 4rem)", "h2": "clamp(1.9rem, 1.4rem + 1.8vw, 2.8rem)", "heading_weight": "500", "heading_tracking": "-0.01em", "logo": "1.7rem"},
    "helix": {"form_radius": "14px", "form_fill": "#f6f4fd", "form_border": "#d9d2f3", "card_radius": "16px", "h1": "clamp(2.6rem, 1.6rem + 3.4vw, 4.4rem)", "heading_weight": "700", "heading_tracking": "-0.03em", "logo": "1.6rem"},
    "foundry": {"form_radius": "0px", "form_fill": "#f5f7f9", "form_border": "#c5ced6", "card_radius": "0px", "button_case": "uppercase", "h1": "clamp(2.7rem, 1.6rem + 3.8vw, 4.6rem)", "heading_weight": "700", "heading_tracking": "-0.02em", "logo": "1.7rem"},
    "atlas": {"form_radius": "0px", "form_fill": "#faf7f1", "form_border": "#d9d0c0", "card_radius": "0px", "h1": "clamp(2.8rem, 1.7rem + 3.8vw, 4.8rem)", "h2": "clamp(2rem, 1.5rem + 2vw, 3.1rem)", "heading_weight": "500", "heading_tracking": "-0.025em", "logo": "1.8rem"},
    "evermore": {"form_radius": "0px", "form_fill": "#faf6f1", "form_border": "#e7dccf", "button_case": "uppercase", "h1": "clamp(2.8rem, 1.7rem + 3.8vw, 4.75rem)", "h2": "clamp(2.2rem, 1.6rem + 2vw, 3.25rem)", "heading_weight": "500", "heading_tracking": "0", "logo": "2.1rem"},
}


def gallery_field():
    return f("gallery", "gallery", "content", "Gallery photos", help_="Leave empty to hide the gallery section.")


def social_fields(*nets):
    labels = {"instagram": "Instagram profile URL", "facebook": "Facebook page URL", "tiktok": "TikTok profile URL",
              "linkedin": "LinkedIn profile URL", "youtube": "YouTube channel URL"}
    home = {"instagram": "https://www.instagram.com/", "facebook": "https://www.facebook.com/", "tiktok": "https://www.tiktok.com/",
            "linkedin": "https://www.linkedin.com/", "youtube": "https://www.youtube.com/"}
    out = [f(n + "_url", "url", "content", labels[n], home[n]) for n in nets]
    out[0]["help"] = "Replace with the link to your own profile. Leave a link empty to hide that icon."
    return out


def pdf_field(label, key="pdf_url"):
    return f(key, "url", "content", label, help_="Address of a PDF file from the media library. Leave empty to hide it.")


def extras(notice=None, notice_btn="", notice_link="#contact", chat=True, **more):
    """Settings of add-ons that work on the whole site (see Addons.php): the skin's colours and contact details."""
    out = {"scroll": {"top": True, "ring": True, "bg": "{{color_accent}}", "color": "#ffffff"},
           "cookies": {"enabled": True, "color_btn": "{{color_accent}}", "color_text": "{{color_dark}}", "layout": "left"}}
    if chat:
        out["chat"] = {"enabled": True, "phone": "{{phone}}", "email": "{{email}}", "color": "{{color_accent}}", "position": "right"}
    if notice:
        out["notice"] = {"enabled": True, "text": notice, "button": notice_btn, "link": notice_link, "bg": "{{color_dark}}", "color": "#ffffff",
                         "btn_bg": "#ffffff", "btn_text": "{{color_dark}}", "close": True}
    out.update(more)
    return out


def form_field(label="Form shortcode", default='[contact-form-7 id="1" title="Contact form"]'):
    return f("form_shortcode", "textarea", "contact", label, default, "Leave empty for the built-in form (HexaAddOns). To use another one, e.g. from Contact Form 7, paste its shortcode here.")


# Font pair of every skin: ids from fonts/fonts.json (tools/fonts/build-fonts.py).
FONT_PAIRS = {
    "apexcraft": ("manrope", "inter"), "emberoak": ("fraunces", "dm-sans"), "vitalis": ("figtree", "nunito-sans"),
    "velvet": ("cormorant-garamond", "jost"), "lumen": ("space-grotesk", "inter"), "ledger": ("source-serif-4", "source-sans-3"),
    "haven": ("lora", "nunito-sans"), "torque": ("oswald", "barlow"), "evermore": ("playfair-display", "lato"),
    "verdant": ("lora", "figtree"), "roast": ("playfair-display", "jost"),
    "meridian": ("newsreader", "public-sans"), "helix": ("sora", "albert-sans"),
    "foundry": ("bricolage-grotesque", "libre-franklin"), "atlas": ("epilogue", "literata"),
}


def font_field(slug, pl):
    import os
    names = json.load(open(os.path.join(os.path.dirname(__file__), "..", "..", "fonts", "fonts.json"), encoding="utf-8"))
    h, b = (names[x]["name"] for x in FONT_PAIRS[slug])
    label = "Skin fonts: %s and %s" % (h, b)
    pl[label] = "Czcionki skórki: %s i %s" % (h, b)
    d = f("font_mode", "select", "style", "Fonts", "skin",
          "Skin fonts are bundled with the plugin (no Google requests). Choose theme fonts to use the fonts of your WordPress theme.")
    d["options"] = [{"value": "skin", "label": label}, {"value": "theme", "label": "Theme fonts"}]
    return d


def manifest(path, slug, name, description, fields, groups, pl, requires=None, extras=None):
    pl = dict(pl)
    if slug in FONT_PAIRS and not any(x["key"] == "font_mode" for x in fields):
        fields = list(fields) + [font_field(slug, pl)]
    used = {x["group"] for x in fields}
    m = {
        "slug": slug, "name": name, "version": "1.1.0", "description": description, "author": "HexaApp",
        "template": "canvas", "requires": requires or [],
        "groups": [{"id": g, "label": GROUPS[g]} for g in groups if g in used],
        "fields": fields,
    }
    if slug in FONT_PAIRS:
        m["fonts"] = {"heading": FONT_PAIRS[slug][0], "body": FONT_PAIRS[slug][1]}
    if slug in TYPE:
        m["type"] = TYPE[slug]
    if extras:
        m["extras"] = extras
    tr = dict(PL)
    tr.update(pl)
    needed = {name, description} | {g["label"] for g in m["groups"]} | {x["label"] for x in fields} | {x["help"] for x in fields if "help" in x} | {r["reason"] for r in m["requires"]} | {o["label"] for x in fields for o in x.get("options", [])}
    missing = needed - set(tr)
    assert not missing, (slug, missing)
    m["translations"] = {"pl_PL": {k: tr[k] for k in sorted(needed)}}
    with open(path, "w", encoding="utf-8") as fh:
        json.dump(m, fh, ensure_ascii=False, indent=1)
        fh.write("\n")
