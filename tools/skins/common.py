"""Shared manifest pieces (fields, groups, Polish labels) for HexaThemes skins."""
import json


def f(key, type_, group, label, default=None, help_=None):
    d = {"key": key, "type": type_, "group": group, "label": label}
    if default is not None:
        d["default"] = default
    if help_:
        d["help"] = help_
    return d


def brand(short, company, cta):
    return [
        f("logo", "image", "brand", "Logo", help_="Leave empty to show the company name as a text logo."),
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
        f("address", "text", "contact", "Address", address),
        f("hours", "text", "contact", "Opening hours", hours),
        f("map_lat", "text", "contact", "Map latitude", lat, "Decimal degrees, e.g. 52.2297."),
        f("map_lon", "text", "contact", "Map longitude", lon),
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
    "Dark colour (text, dark sections)": "Kolor ciemny (tekst, ciemne sekcje)",
    "Accent colour (highlights, photo frames)": "Kolor akcentu (wyróżnienia, tła zdjęć)",
    "Gallery photos": "Zdjęcia do galerii",
    "Leave empty to hide the gallery section.": "Zostaw puste, aby ukryć sekcję galerii.",
    "Instagram profile URL": "Adres profilu na Instagramie", "Facebook page URL": "Adres strony na Facebooku",
    "TikTok profile URL": "Adres profilu na TikToku", "LinkedIn profile URL": "Adres profilu na LinkedInie",
    "YouTube channel URL": "Adres kanału na YouTube",
    "Leave a link empty to hide that icon.": "Zostaw link pusty, aby ukryć tę ikonę.",
    "Form shortcode": "Shortcode formularza",
    "Create a form in Contact Form 7 and paste its shortcode here.": "Utwórz formularz w Contact Form 7 i wklej tutaj jego shortcode.",
}


def gallery_field():
    return f("gallery", "gallery", "content", "Gallery photos", help_="Leave empty to hide the gallery section.")


def social_fields(*nets):
    labels = {"instagram": "Instagram profile URL", "facebook": "Facebook page URL", "tiktok": "TikTok profile URL",
              "linkedin": "LinkedIn profile URL", "youtube": "YouTube channel URL"}
    out = [f(n + "_url", "url", "content", labels[n]) for n in nets]
    out[0]["help"] = "Leave a link empty to hide that icon."
    return out


def form_field(label="Form shortcode", default='[contact-form-7 id="1" title="Contact form"]'):
    return f("form_shortcode", "textarea", "contact", label, default, "Create a form in Contact Form 7 and paste its shortcode here.")


# Font pair of every skin: ids from fonts/fonts.json (tools/fonts/build-fonts.py).
FONT_PAIRS = {
    "apexcraft": ("manrope", "inter"), "emberoak": ("fraunces", "dm-sans"), "vitalis": ("figtree", "nunito-sans"),
    "velvet": ("cormorant-garamond", "jost"), "lumen": ("space-grotesk", "inter"), "ledger": ("source-serif-4", "source-sans-3"),
    "haven": ("lora", "nunito-sans"), "torque": ("oswald", "barlow"), "evermore": ("playfair-display", "lato"),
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


def manifest(path, slug, name, description, fields, groups, pl, requires=None):
    pl = dict(pl)
    if slug in FONT_PAIRS and not any(x["key"] == "font_mode" for x in fields):
        fields = list(fields) + [font_field(slug, pl)]
    used = {x["group"] for x in fields}
    m = {
        "slug": slug, "name": name, "version": "1.0.0", "description": description, "author": "HexaApp",
        "template": "canvas", "requires": requires or [],
        "groups": [{"id": g, "label": GROUPS[g]} for g in groups if g in used],
        "fields": fields,
    }
    if slug in FONT_PAIRS:
        m["fonts"] = {"heading": FONT_PAIRS[slug][0], "body": FONT_PAIRS[slug][1]}
    tr = dict(PL)
    tr.update(pl)
    needed = {name, description} | {g["label"] for g in m["groups"]} | {x["label"] for x in fields} | {x["help"] for x in fields if "help" in x} | {r["reason"] for r in m["requires"]} | {o["label"] for x in fields for o in x.get("options", [])}
    missing = needed - set(tr)
    assert not missing, (slug, missing)
    m["translations"] = {"pl_PL": {k: tr[k] for k in sorted(needed)}}
    with open(path, "w", encoding="utf-8") as fh:
        json.dump(m, fh, ensure_ascii=False, indent=1)
        fh.write("\n")
