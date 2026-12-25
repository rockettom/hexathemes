"""Headers and footers of the skins (0.7.0): one different design per skin, so no two skins look built on one template.

Every header has the logo (text or image with the width from the panel, linked to logo_link or the home page),
the menu (class hxt-nav, sized by the skin's type scale) and a call to action. Footers differ in structure:
columns, centred, call-to-action band, big statement, split, quote.
"""
from dsl import *  # noqa


def bar(children, justify="between", align="center", gap="20px", **props):
    return C(children, {"display": "flex", "direction": "row", "justify": justify, "align": align, "wrap": True, "gap": gap, **props})


def inner(children, gap="0"):
    return C(children, {"max_width": "1140px", "margin": "0 auto", "display": "flex", "direction": "column", "gap": gap})


def three(left, centre, right, gap="20px"):
    """Three columns with the middle one centred (logo in the middle)."""
    return C([
        C(left, {"display": "flex", "direction": "row", "align": "center", "gap": "14px", "wrap": True}),
        C(centre, {"display": "flex", "direction": "column", "align": "center"}),
        C(right, {"display": "flex", "direction": "row", "align": "center", "justify": "end", "gap": "14px", "wrap": True}),
    ], {"display": "grid", "columns": 3, "gap": gap, "align": "center"}, mobile={"columns": 1})


def btns(*b, justify="start"):
    return C(list(b), {"display": "flex", "direction": "row", "wrap": True, "gap": "10px", "justify": justify, "align": "center"})


def hdr(children, props, nav, bg, fg, cta="#contact"):
    """Header; on phones it is one bar in the colours of the main bar: the logo and a menu that also holds the button."""
    for c in children:
        c["props"]["hide_mobile"] = True
        for w in c.get("responsive", {}).values():
            w.pop("hide_mobile", None)
    phone = C([C([*logo(), burger(nav, cta=cta)], {"display": "flex", "direction": "row", "justify": "between", "align": "center", "gap": "16px"})],
              {"css_class": "hxt-mbar", "bg_color": bg, "text_color": fg, "padding": "12px 18px", "hide_desktop": True, "hide_tablet": True}, name="Phone header")
    return C(children + [phone], {"tag": "header", **props}, name="Header", mobile={"padding": "0"})


def ftr(children, props):
    return C(children, {"tag": "footer", **props}, name="Footer")


COPY = "<p>© {{year}} {{company_name}}. All rights reserved.</p>"


# ------------------------------------------------------------------ headers
def header_topbar(nav, cta="#contact", social=None):
    """ApexCraft: dark info strip (phone, hours, social) above a white bar with logo, menu and button."""
    return hdr([
        C([inner([bar([
            T('<p><a href="{{phone_href}}">{{phone}}</a> &nbsp;·&nbsp; {{hours}}</p>', props={"font_size": "14px"}),
            social,
        ], gap="12px")])], {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "8px 20px", "hide_mobile": True}),
        C([inner([bar([*logo(), nav_text(nav, hide_mobile=True), Btn("{{cta_text}}", cta, size="m")])])],
          {"bg_color": "#ffffff", "padding": "18px 20px", "border_width": "1px", "border_style": "solid", "border_color": "#e5e7eb"}),
    ], {"text_color": "{{color_dark}}"}, nav, "#ffffff", "{{color_dark}}", cta)


def header_centred(nav, cta="#visit"):
    """Ember & Oak: dark, logo in the middle, phone left, button right, menu on its own line underneath."""
    return hdr([inner([
        three([T('<p><a href="{{phone_href}}">{{phone}}</a></p>', props={"hide_mobile": True})], logo("center"),
              [Btn("{{cta_text}}", cta, size="s")]),
        Divider(props={"margin": "14px 0 10px", "opacity": 25}),
        nav_text(nav, "center", " &nbsp;&nbsp;·&nbsp;&nbsp; ", hide_mobile=True),
    ])], {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "20px 20px 12px"}, nav, "{{color_dark}}", "#ffffff", cta)


def header_two_buttons(nav, light, cta="#contact"):
    """Vitalis: tinted bar, logo left, menu, then a call button and the booking button."""
    return hdr([inner([bar([
        *logo(),
        nav_text(nav, hide_mobile=True),
        btns(Btn("{{phone}}", "{{phone_href}}", "outline", "s", props={"hide_mobile": True}), Btn("{{cta_text}}", cta, size="s")),
    ])])], {"bg_color": light, "text_color": "{{color_dark}}", "padding": "16px 20px"}, nav, light, "{{color_dark}}", cta)


def header_split(nav, social, cta="#visit"):
    """Velvet: menu on the left, logo in the centre, social icons and the button on the right."""
    return hdr([inner([three([nav_text(nav, hide_mobile=True)], logo("center"), [social, Btn("{{cta_text}}", cta, size="s")])])],
               {"bg_color": "#ffffff", "text_color": "{{color_dark}}", "padding": "22px 20px"}, nav, "#ffffff", "{{color_dark}}", cta)


def header_minimal(nav, social, cta="#contact"):
    """Lumen: dark and minimal, menu, social icons and an outline button on the right."""
    return hdr([inner([bar([
        *logo(),
        bar([nav_text(nav, hide_mobile=True), social, Btn("{{cta_text}}", cta, "outline", "s")], "end", gap="22px"),
    ])])], {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "20px 20px"}, nav, "{{color_dark}}", "#ffffff", cta)


def header_corporate(nav, cta="#contact"):
    """Ledger: light contact strip on top, dark main bar with logo, menu and button."""
    return hdr([
        C([inner([bar([
            T('<p><a href="mailto:{{email}}">{{email}}</a> &nbsp;·&nbsp; <a href="{{phone_href}}">{{phone}}</a></p>', props={"font_size": "14px"}),
            T("<p>{{hours}}</p>", props={"font_size": "14px"}),
        ], gap="12px")])], {"bg_color": "#f1f5f9", "text_color": "{{color_dark}}", "padding": "8px 20px", "hide_mobile": True}),
        C([inner([bar([*logo(), nav_text(nav, hide_mobile=True), Btn("{{cta_text}}", cta, size="s")])])],
          {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "18px 20px"}),
    ], {"bg_color": "{{color_dark}}"}, nav, "{{color_dark}}", "#ffffff", cta)


def header_card(nav, light, cta="#book"):
    """Haven: address and rating line, then the menu in a floating white card."""
    return hdr([inner([
        bar([T("<p>{{address}}</p>", props={"font_size": "14px"}), Rating("5", "Rated 9.6 by our guests", props={"hide_mobile": True})], gap="12px"),
        C([bar([*logo(), nav_text(nav, hide_mobile=True), Btn("{{cta_text}}", cta, size="s")])],
          {"bg_color": "#ffffff", "padding": "14px 24px", "radius": "14px", "shadow": "md", "margin": "10px 0 0"}),
    ])], {"bg_color": light, "text_color": "{{color_dark}}", "padding": "12px 20px 8px"}, nav, light, "{{color_dark}}", cta)


def header_bold(nav, cta="#contact"):
    """Torque: black bar with a big phone number, red menu strip underneath."""
    return hdr([
        C([inner([bar([
            *logo(),
            bar([Icon("phone", "m", "circle", "primary"),
                 T('<p>Call the workshop<br><strong><a href="{{phone_href}}">{{phone}}</a></strong></p>', props={"hide_mobile": True}),
                 Btn("{{cta_text}}", cta, size="m")], "end", gap="14px"),
        ])])], {"bg_color": "#0b0f19", "text_color": "#ffffff", "padding": "16px 20px"}),
        C([inner([nav_text(nav, "center", " &nbsp;&nbsp;&nbsp; ", font_weight="semibold")])],
          {"bg_color": "{{color_accent}}", "text_color": "#ffffff", "padding": "10px 20px", "hide_mobile": True}),
    ], {"bg_color": "#0b0f19"}, nav, "#0b0f19", "#ffffff", cta)


def header_elegant(nav, social, cream, cta="#contact"):
    """Evermore: social left, large centred logo, outline button right, menu between two thin lines."""
    return hdr([inner([
        three([social], logo("center"), [Btn("{{cta_text}}", cta, "outline", "s")]),
        Divider(props={"margin": "16px 0 8px"}),
        nav_text(nav, "center", " &nbsp;&nbsp;&nbsp;&nbsp; ", hide_mobile=True),
        Divider(props={"margin": "8px 0 0", "hide_mobile": True}),
    ])], {"bg_color": cream, "text_color": "{{color_dark}}", "padding": "22px 20px 14px"}, nav, cream, "{{color_dark}}", cta)


# ------------------------------------------------------------------ footers
def _links(nav):
    return T("<p>" + "<br>".join(f'<a href="#{a}">{b}</a>' for a, b in nav) + "</p>")


def _contact_list():
    return IL([("phone", "{{phone}}"), ("mail", "{{email}}"), ("pin", "{{address}}"), ("clock", "{{hours}}")])


def footer_columns(about, nav, services, social):
    """ApexCraft: four columns (about, services, links, contact) and a bottom line."""
    return ftr([inner([
        grid([
            stack([*logo(), T(f"<p>{about}</p>"), social], "12px"),
            stack([H("Services", "h3"), IL([("check", s) for s in services])], "12px"),
            stack([H("Quick links", "h3"), _links(nav)], "12px"),
            stack([H("Contact", "h3"), _contact_list()], "12px"),
        ], 4, "32px"),
        Divider(props={"margin": "36px 0 18px", "opacity": 30}),
        bar([T(COPY, props={"font_size": "14px"}), T('<p><a href="#">Privacy policy</a></p>', props={"font_size": "14px"})]),
    ])], {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "64px 20px 24px"})


def footer_centred(about, extra, social):
    """Ember & Oak: everything centred, logo, short text, hours and social icons."""
    return ftr([inner([stack([
        *logo("center"),
        T(f"<p>{about}</p>", "center"),
        T(extra, "center"),
        social,
        Divider(props={"margin": "18px 0 0", "opacity": 25}),
        T(COPY, "center", props={"font_size": "14px"}),
    ], "16px", max_width="680px", margin="0 auto")])], {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "64px 20px 28px"})


def footer_cta(about, nav, title, cta_text, cta_url, social):
    """Vitalis: accent call-to-action band, then three columns on dark."""
    return ftr([
        C([inner([bar([H(title, "h2"), btns(Btn(cta_text, cta_url, "secondary", "l"), Btn("Call {{phone}}", "{{phone_href}}", "outline", "l", props={"text_color": "#ffffff", "border_color": "#ffffff"}))], gap="24px")])],
          {"bg_color": "{{color_accent}}", "text_color": "#ffffff", "padding": "48px 20px"}),
        C([inner([
            grid([
                stack([*logo(), T(f"<p>{about}</p>"), social], "12px"),
                stack([H("Quick links", "h3"), _links(nav)], "12px"),
                stack([H("Opening hours", "h3"), T("<p>{{hours}}</p>"), T('<p><a href="{{phone_href}}">{{phone}}</a><br><a href="mailto:{{email}}">{{email}}</a></p>')], "12px"),
            ], 3, "32px"),
            Divider(props={"margin": "32px 0 16px", "opacity": 30}),
            T(COPY, props={"font_size": "14px"}),
        ])], {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "56px 20px 24px"}),
    ], {})


def footer_light(nav, social, light, rating):
    """Velvet: light, centred: logo, menu in one line, social icons and the rating."""
    return ftr([inner([stack([
        *logo("center"),
        nav_text(nav, "center", " &nbsp;&nbsp;·&nbsp;&nbsp; "),
        social,
        Rating("5", rating, "center"),
        Divider(props={"margin": "12px 0 0"}),
        T(COPY + "<p>{{address}} &nbsp;·&nbsp; {{hours}}</p>", "center", props={"font_size": "14px"}),
    ], "18px")])], {"bg_color": light, "text_color": "{{color_dark}}", "padding": "64px 20px 28px"})


def footer_statement(nav, social, title):
    """Lumen: big statement with an email button, then copyright and menu on one line."""
    return ftr([inner([
        stack([H(title, "h2"), btns(Btn("{{email}}", "mailto:{{email}}", "primary", "l"), social)], "24px", max_width="760px", margin="0"),
        Divider(props={"margin": "48px 0 18px", "opacity": 25}),
        bar([T(COPY, props={"font_size": "14px"}), nav_text(nav)]),
    ])], {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "88px 20px 28px"})


def footer_corporate(about, nav, services, note):
    """Ledger: three columns, a small legal note and a bottom line."""
    return ftr([inner([
        grid([
            stack([*logo(), T(f"<p>{about}</p>")], "12px"),
            stack([H("Services", "h3"), T("<p>" + "<br>".join(services) + "</p>")], "12px"),
            stack([H("Office", "h3"), _contact_list()], "12px"),
        ], 3, "40px"),
        Divider(props={"margin": "36px 0 18px", "opacity": 30}),
        T(f"<p>{note}</p>", props={"font_size": "13px", "opacity": 75}),
        bar([T(COPY, props={"font_size": "14px"}), nav_text(nav)], gap="12px"),
    ], "12px")], {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "64px 20px 24px"})


def footer_split(about, items, social):
    """Haven: two halves (about with amenities, reception with call button and rating)."""
    return ftr([inner([
        row([
            col([*logo(), T(f"<p>{about}</p>"), IL([("check", x) for x in items])], "420px", "14px"),
            col([H("Reception", "h3"), T("<p>{{hours}}</p><p>{{address}}</p>"), btns(Btn("Call {{phone}}", "{{phone_href}}"), social),
                 Rating("5", "Rated 9.6 by our guests")], "320px", "14px"),
        ], "48px", "start"),
        Divider(props={"margin": "32px 0 16px", "opacity": 30}),
        T(COPY, "center", props={"font_size": "14px"}),
    ])], {"bg_color": "{{color_dark}}", "text_color": "#ffffff", "padding": "64px 20px 24px"})


def footer_hours(about, extra_items, social):
    """Torque: three dark columns with icon lists and a red copyright strip."""
    return ftr([
        C([inner([grid([
            stack([*logo(), T(f"<p>{about}</p>"), social], "12px"),
            stack([H("Opening hours", "h3"), IL([("clock", "{{hours}}")] + extra_items)], "12px"),
            stack([H("Contact", "h3"), IL([("phone", "{{phone}}"), ("mail", "{{email}}"), ("pin", "{{address}}")])], "12px"),
        ], 3, "40px")])], {"bg_color": "#0b0f19", "text_color": "#ffffff", "padding": "64px 20px 48px"}),
        C([inner([T(COPY, "center", props={"font_size": "14px"})])], {"bg_color": "{{color_accent}}", "text_color": "#ffffff", "padding": "14px 20px"}),
    ], {})


def footer_quote(nav, social, cream, quote, author):
    """Evermore: a quote, then logo, menu and social icons, all centred."""
    return ftr([inner([stack([
        Icon("heart", "m", "plain", "primary", "center"),
        Quote(quote, author, "center"),
        Divider(props={"margin": "12px 0"}),
        *logo("center"),
        nav_text(nav, "center", " &nbsp;&nbsp;&nbsp; "),
        social,
        T(COPY, "center", props={"font_size": "14px"}),
    ], "18px", max_width="760px", margin="0 auto")])], {"bg_color": cream, "text_color": "{{color_dark}}", "padding": "72px 20px 28px"})
