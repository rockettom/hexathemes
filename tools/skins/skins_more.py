"""Three more free skins (0.5.0): Haven (guesthouse), Torque (car repair), Evermore (weddings & events).
Each one uses a different page structure from the others and from the first six skins."""
import os
from dsl import *  # noqa
from common import *  # noqa
from parts import *  # noqa


def _call_btn(style="outline"):
    return Btn("Call {{phone}}", "{{phone_href}}", style)


# =========================================================================
# 7. Haven - guesthouse / B&B. Photo-left hero with a booking card, rooms on a dark band,
#    single big review, accent call-to-action band, map left / contact right.
# =========================================================================
def haven(out, all_groups):
    reset()
    slug = "haven"
    light = "#f7f3ec"
    nav = [("rooms", "Rooms"), ("about", "The house"), ("area", "Around us"), ("book", "Book")]

    def book_btns(style="primary", justify="start"):
        return C([
            Btn("Check availability", "{{booking_url}}", style, cond="booking_url"),
            Btn("Book: {{phone}}", "{{phone_href}}", style, unless="booking_url"),
            Btn("Email us", "mailto:{{email}}", "outline"),
        ], {"display": "flex", "direction": "row", "wrap": True, "gap": "12px", "justify": justify})

    def room(i, text, items):
        return card([
            Img(f"room{i}_photo", f"{{{{room{i}_name}}}}", "medium_large"),
            C([], {"radius": "10px", "min_height": "200px", "bg_grad_from": "{{color_accent}}", "bg_grad_to": "#78350f", "bg_grad_angle": 150}, unless=f"room{i}_photo"),
            H(f"{{{{room{i}_name}}}}", "h3"),
            T(f"<p>{text}</p>"),
            IL([("check", t) for t in items]),
            T(f"<p><strong>{{{{room{i}_price}}}}</strong></p>", props={"text_color": "{{color_accent}}"}),
        ], padding="16px 16px 24px", gap="14px")

    def feature(icon, title, text):
        return stack([Icon(icon, "m", "circle", "primary", "center"), H(title, "h2", "center", props={"font_size": "1.375rem"}), T(f"<p>{text}</p>", "center")], "8px")

    def place(title, dist, text):
        return card([T(f"<p><strong>{dist}</strong></p>", props={"text_color": "{{color_accent}}"}), H(title, "h3"), T(f"<p>{text}</p>")], gap="6px")

    social = Social([("instagram", "instagram_url"), ("facebook", "facebook_url")], "circle", "mono")
    root = [
        header_card(nav, light),
        C([wrap([row([
            *photo("hero_image", "Our guesthouse", "{{color_dark}}", "{{color_accent}}", "460px", "560px"),
            card([
                T("<p><strong>Guesthouse · B&amp;B</strong></p>", props={"text_color": "{{color_accent}}"}),
                H("{{hero_title}}", "h1"),
                T("<p>{{hero_text}}</p>"),
                Rotate("Come for", ["a quiet weekend", "a week by the lake", "long breakfasts", "evening campfires"], effect="fade", props={"font_size": "1.2rem"}),
                IL([("clock", "Check-in from 3 pm, check-out by 11 am"), ("heart", "Home-made breakfast included"), ("pin", "{{address}}")]),
                book_btns(),
            ], gap="16px", padding="32px", grow=1, basis="340px"),
        ], "32px")], "0")], {"tag": "section", "bg_color": light, "text_color": "{{color_dark}}", "padding": "40px 20px 72px"},
          name="Hero", mobile={"padding": "24px 16px 48px"}),
        section("Highlights", [grid([
            feature("pin", "200 m to the lake", "A short walk through the garden to the beach and jetty."),
            feature("heart", "Breakfast included", "Fresh bread, eggs from the farm next door and home-made jam."),
            feature("shield", "Free parking", "Safe parking on site, with a charger for electric cars."),
            feature("star", "Pets welcome", "Dogs are welcome in two of our rooms; just let us know."),
        ], 4, "28px")], "#ffffff", "{{color_dark}}", padding="56px 20px"),
        section("About", [row([
            col([intro("The house", "A quiet place to slow down"),
                 T("<p>Our family has looked after this house for three generations. We kept the old beams and the tiled stove, and added everything you need for a comfortable stay: good beds, fast Wi-Fi and a garden that is yours to enjoy.</p>"),
                 Quote("We want you to feel at home from the moment you arrive.", "The hosts"),
                 Stats([("6", "Rooms"), ("200 m", "To the lake"), ("9.6", "Guest rating")], "3"),
                 Video()], "420px"),
            *photo("about_image", "Our living room with a fireplace", "{{color_accent}}", "{{color_dark}}", "380px"),
        ])], light, "{{color_dark}}", "about"),
        section("Rooms", [
            intro("Rooms", "Choose your room", "All rooms have a private bathroom, Wi-Fi, towels and bed linen.", "center"),
            grid([
                room(1, "Our largest room, with a balcony overlooking the lake.", ["King-size bed", "Balcony", "Up to 3 guests"]),
                room(2, "Cosy and bright, under the old wooden beams.", ["Double bed", "Garden view", "Up to 2 guests"]),
                room(3, "Two connected rooms, ideal for families with children.", ["Double + 2 single beds", "Kitchenette", "Up to 4 guests"]),
            ], 3, "28px"),
            C([stack([H("Extras", "h3"), Prices([("Dinner from our kitchen", "$18", "Two courses, order by noon", "new"), ("Bike for a day", "$10"), ("Kayak for a day", "$15"), ("Dog in the room", "$8", "Bowl and bed included"),
                                                 ("Early check-in", "$12", "From 11 am, if the room is free"), ("Sauna in the garden", "$25", "Two hours for up to 4 people")], "dots", "2", tag="h4")], "20px")],
              {"bg_color": "#ffffff", "text_color": "{{color_dark}}", "padding": "32px", "radius": "14px"}, mobile={"padding": "24px 18px"}, has="hxa/price-list"),
            Notice("Longer stays", "Stay 7 nights or more and get 10% off. Just ask when you book."),
        ], "{{color_dark}}", "#ffffff", "rooms"),
        C([wrap([intro("Gallery", "Life at the house", None, "center"), Gallery("gallery", "3", "1x1")])],
          {"tag": "section", "bg_color": "#ffffff", "text_color": "{{color_dark}}", "padding": "88px 20px"},
          name="Gallery", mobile={"padding": "56px 18px"}, cond="gallery"),
        strip_band(["Lake 200 m away", "Home-made breakfast", "Garden and campfire", "Pets welcome", "Free parking"], "{{color_accent}}", "#ffffff", speed="100", dir="right"),
        section("Around us", [
            intro("Around us", "Things to do nearby"),
            grid([
                place("Lake beach", "200 m", "Swimming, kayaks and the best sunsets in the area."),
                place("Forest trails", "1 km", "Marked walking and cycling routes of every length."),
                place("Old town", "8 km", "Market square, museums and small cafes."),
            ], 3, "32px"),
            Pdf("pdf_url", "Guide to the area", "page", "640"),
        ], light, "{{color_dark}}", "area"),
        section("Review", [stack([
            Rating("5", "Rated 9.6 by our guests", "center"),
            Quote("Wonderful hosts, a spotless room and the best breakfast we have had on holiday. We are already planning to come back. Sample review: replace with your own.", "Sample guest", "center"),
        ], "20px", max_width="760px", margin="0 auto")], "#ffffff", "{{color_dark}}", padding="80px 20px"),
        section("Book", [stack([
            H("Plan your stay", "h2", "center"),
            T("<p>Write or call us with your dates; we usually answer within a few hours.</p>", "center"),
            book_btns("secondary", "center"),
            card([Form([("Your name", "text", "yes", "half"), ("Your email", "email", "yes", "half"), ("Arrival and departure", "text", "yes", "half", "", "e.g. 12-15 June"), ("Guests", "select", "yes", "half", "1\n2\n3\n4 or more"),
                        ("Your message", "textarea", "no", "full")], "Ask about free rooms", "Stay request", "Thank you! We will check the dates and write back soon.")], padding="28px") | {"$has": "hxa/contact-form"},
        ], "18px", max_width="680px", margin="0 auto")], "{{color_accent}}", "#ffffff", "book", padding="72px 20px"),
        section("Contact", [row([
            col([Map("Our guesthouse")], "460px"),
            col([H("How to find us", "h2"), T(contact_lines()), social, Share(("whatsapp", "facebook", "email", "copy"), "Send to a friend")], "340px"),
        ], align="start")], "#ffffff", "{{color_dark}}", "contact"),
        footer_split("A family-run guesthouse by the lake. Rooms, breakfast and a garden to relax in.",
                     ["Breakfast included", "Free parking and EV charger", "Pets welcome"], social),
    ]
    d = out(slug)
    write(os.path.join(d, "layout.json"), root)
    rooms = []
    for i, (n, p) in enumerate([("Lake Suite", "from $129 / night"), ("Attic Room", "from $89 / night"), ("Family Room", "from $149 / night")], 1):
        rooms += [f(f"room{i}_photo", "image", "rooms", f"Room {i}: photo"), f(f"room{i}_name", "text", "rooms", f"Room {i}: name", n), f(f"room{i}_price", "text", "rooms", f"Room {i}: price", p)]
    fields = (brand("Haven", "Haven Lake House", "Book a Room", 190)
              + hero("Your quiet home by the lake", "Six comfortable rooms in a family-run house, with a big garden, home-made breakfast and the lake just a short walk away.")
              + [f("about_image", "image", "hero", "\"The house\" photo")]
              + rooms
              + [f("booking_url", "url", "content", "Online booking link", help_="Link to your booking page (e.g. Booking.com). Leave empty to show a phone button instead."), gallery_field(), video_field(), pdf_field("Guide for guests as a PDF file")]
              + social_fields("instagram", "facebook")
              + contact("(555) 410-7780", "stay@haven.example", "3 Lakeside Lane, Your Village", "Every day, 8:00-21:00")
              + colours("#1f3a2e", "#c2410c"))
    pl = {
        "Haven - Guesthouse & B&B": "Haven - pensjonat i agroturystyka",
        "One-page website for a guesthouse, B&B or holiday home: rooms with prices, highlights, gallery, things to do nearby, a guest review and booking.": "Jednostronicowa strona dla pensjonatu, agroturystyki lub domu wakacyjnego: pokoje z cenami, atuty, galeria, atrakcje w okolicy, opinia gościa i rezerwacja.",
        "Guide for guests as a PDF file": "Przewodnik dla gości w pliku PDF",
        "Rooms": "Pokoje", "\"The house\" photo": "Zdjęcie w sekcji „Dom”",
        "Online booking link": "Link do rezerwacji online",
        "Link to your booking page (e.g. Booking.com). Leave empty to show a phone button instead.": "Link do strony rezerwacji (np. Booking.com). Zostaw puste, aby zamiast tego pokazać przycisk z telefonem.",
    }
    for i in (1, 2, 3):
        pl[f"Room {i}: photo"] = f"Pokój {i}: zdjęcie"
        pl[f"Room {i}: name"] = f"Pokój {i}: nazwa"
        pl[f"Room {i}: price"] = f"Pokój {i}: cena"
    manifest(os.path.join(d, "skin.json"), slug, "Haven - Guesthouse & B&B",
             "One-page website for a guesthouse, B&B or holiday home: rooms with prices, highlights, gallery, things to do nearby, a guest review and booking.",
             fields, ["brand", "hero", "rooms", "content", "contact", "style"], pl, extras=extras("Stay 7 nights, pay for 6: until the end of the season.", "Ask about dates", "#book"))


# =========================================================================
# 8. Torque - car repair. Full-width photo hero (background), red numbers band, two-column price list,
#    numbered steps, photo + reasons, rating summary next to reviews, dark contact band with three cards.
# =========================================================================
def torque(out, all_groups):
    reset()
    slug = "torque"
    grey = "#f3f4f6"
    nav = [("services", "Services"), ("how", "How it works"), ("reviews", "Reviews"), ("contact", "Contact")]

    def hero_inner():
        return wrap([stack([
            T("<p><strong>CAR SERVICE · REPAIRS · DIAGNOSTICS</strong></p>", props={"text_color": "{{color_accent}}"}),
            H("{{hero_title}}", "h1"),
            T("<p>{{hero_text}}</p>"),
            Rotate("Trouble with", ["the brakes?", "the engine?", "the air conditioning?", "a warning light?"], effect="slide", color="text", props={"font_size": "1.5rem", "font_weight": "semibold"}),
            C([Btn("Book a service", "#contact"), _call_btn()], {"display": "flex", "direction": "row", "wrap": True, "gap": "12px"}),
            IL([("check", "Fixed price agreed before we start"), ("shield", "12-month warranty on parts and labour"), ("clock", "Most repairs done the same day")]),
        ], "20px", max_width="640px")])

    hero_base = {"tag": "section", "text_color": "#ffffff", "padding": "120px 20px", "min_height": "600px",
                 "display": "flex", "direction": "column", "justify": "center"}

    def svc(icon, title, text, price):
        return C([
            Icon(icon, "m", "square", "primary"),
            stack([H(title, "h3"), T(f"<p>{text}</p>")], "4px", grow=1, basis="200px"),
            T(f"<p><strong>{price}</strong></p>", "right", props={"text_color": "{{color_accent}}"}),
        ], {"display": "flex", "direction": "row", "align": "center", "gap": "16px", "padding": "16px 0"})

    def step(n, title, text):
        return stack([H(n, "h2", props={"text_color": "{{color_accent}}", "font_size": "48px"}), H(title, "h3"), T(f"<p>{text}</p>")], "8px")

    def info(icon, title, html):
        return card([Icon(icon, "m", "circle", "primary"), H(title, "h3"), T(html)], bg="#1f2937", text_color="#ffffff")

    social = Social([("facebook", "facebook_url"), ("instagram", "instagram_url")], "square", "brand")
    root = [
        header_bold(nav),
        C([hero_inner()], {**hero_base, "bg_image": "{{hero_image_url}}", "bg_size": "cover", "bg_position": "center",
                           "overlay_color": "#0b0f19", "overlay_opacity": 72},
          name="Hero", mobile={"padding": "72px 18px", "min_height": "480px"}, cond="hero_image"),
        C([hero_inner()], {**hero_base, "bg_color": "{{color_dark}}"}, name="Hero", mobile={"padding": "72px 18px", "min_height": "480px"}, unless="hero_image"),
        section("Numbers", [Stats([("25+", "Years in business"), ("18,000", "Cars repaired"), ("12 mo", "Repair warranty"), ("4.9/5", "Customer rating")])],
                "#1f2937", "#ffffff", padding="40px 20px"),
        section("Services", [
            intro("Services and prices", "Honest prices, no surprises", "Guide prices for a typical small car; we confirm the final price before any work starts."),
            Prices(["Service", ("Oil and filter change", "from $69", "Engine oil to the maker's spec, new filter, service reset."), ("Air conditioning", "from $89", "Refill, leak test and cabin filter."), ("Timing belt", "from $390", "Belt, tensioner and water pump replaced as a set."),
                    "Safety", ("Brakes", "from $119", "Pads, discs and brake fluid, with a free brake check."), ("Tyres", "from $59", "Fitting, balancing and seasonal storage."),
                    "Checks", ("Diagnostics", "$49", "Computer diagnostics and a clear report of what we found."), ("Pre-purchase inspection", "$99", "A 100-point check before you buy a used car.", "popular"), ("MOT / roadworthiness prep", "from $45", "We check and fix what would fail the test.")],
                   "dots", "2"),
            grid([
                stack([svc("check", "Oil and filter change", "Engine oil to the maker's spec, new filter, service reset.", "from $69"),
                       svc("shield", "Brakes", "Pads, discs and brake fluid, with a free brake check.", "from $119"),
                       svc("bolt", "Diagnostics", "Computer diagnostics and a clear report of what we found.", "$49"),
                       svc("clock", "Timing belt", "Belt, tensioner and water pump replaced as a set.", "from $390")], "0"),
                stack([svc("star", "Air conditioning", "Refill, leak test and cabin filter.", "from $89"),
                       svc("heart", "Tyres", "Fitting, balancing and seasonal storage.", "from $59"),
                       svc("plus", "Pre-purchase inspection", "A 100-point check before you buy a used car.", "$99"),
                       svc("arrow", "MOT / roadworthiness prep", "We check and fix what would fail the test.", "from $45")], "0"),
            ], 2, "48px") | {"$lacks": "hxa/price-list"},
        ], "#ffffff", "{{color_dark}}", "services"),
        strip_band(["Petrol", "Diesel", "Hybrid", "Electric", "Vans", "Classic cars"], "{{color_accent}}", "#ffffff", "14px 0", size="l", sep="slash", speed="40"),
        section("How it works", [
            intro("How it works", "Four steps to a fixed car", None, "center"),
            grid([
                step("01", "Book", "Call or send a message. We give you a time, often the same week."),
                step("02", "Check", "We inspect the car and call you with the price before we start."),
                step("03", "Repair", "Genuine or OE-quality parts, fitted by certified mechanics."),
                step("04", "Drive away", "We explain what we did and hand back the old parts if you wish."),
            ], 4, "32px"),
        ], grey, "{{color_dark}}", "how"),
        section("Why us", [row([
            *photo("about_image", "Our workshop", "{{color_dark}}", "{{color_accent}}", "380px"),
            col([intro("Why drivers choose us", "A workshop you can trust"),
                 T("<p>We are a family workshop with modern diagnostic equipment and mechanics trained on all major brands. You always talk to the person who works on your car.</p>"),
                 IL([("check", "All makes and models, petrol, diesel and hybrid"), ("check", "Courtesy car on request"), ("check", "Card payment and invoices for companies")]),
                 Notice("Courtesy car", "Need to keep moving? Ask for a courtesy car when you book."), Video()], "440px"),
        ])], "#ffffff", "{{color_dark}}", "about"),
        C([wrap([intro("Workshop", "Inside the workshop", None, "center"), Gallery("gallery", "3", "16x9")])],
          {"tag": "section", "bg_color": grey, "text_color": "{{color_dark}}", "padding": "88px 20px"},
          name="Gallery", mobile={"padding": "56px 18px"}, cond="gallery"),
        section("Reviews", [row([
            col([H("4.9 / 5", "h2", props={"font_size": "56px"}), Rating("5", "From 600+ customer reviews"), T("<p>Most of our customers come back, and bring their friends.</p>")], "260px"),
            C([
                card([Quote("Fixed price, done the same afternoon and they even washed the car. Sample review: replace with your own.", "Sample customer")], bg=grey),
                card([Quote("Clear explanation of what was wrong and no extra work I did not need. Sample review.", "Sample customer")], bg=grey),
            ], {"display": "grid", "columns": 2, "gap": "20px", "grow": 2, "basis": "520px"}, tablet={"columns": 1}, mobile={"columns": 1, "basis": "100%"}),
        ], align="start")], "#ffffff", "{{color_dark}}", "reviews"),
        section("Contact", [
            intro("Contact", "Book your car in", None, "center"),
            grid([
                info("phone", "Call us", '<p><a href="{{phone_href}}">{{phone}}</a><br><a href="mailto:{{email}}">{{email}}</a></p>'),
                info("pin", "Visit us", "<p>{{address}}</p>"),
                info("clock", "Opening hours", "<p>{{hours}}</p>"),
            ], 3),
            row([C([card([H("Send the details of your car", "h3"), Form(
                [("Your name", "text", "yes", "half"), ("Phone", "tel", "yes", "half"), ("Make, model and year", "text", "yes", "half"), ("What do you need?", "select", "yes", "half", "Service\nBrakes\nDiagnostics\nTyres\nSomething else"),
                 ("What is happening with the car?", "textarea", "no", "full")], "Book a visit", "Workshop booking", "Thank you! We will call you with a date and a price.")], padding="28px")],
                {"grow": 1, "basis": "460px"}, mobile={"basis": "100%", "grow": 0}, has="hxa/contact-form"),
                 col([Map("Our workshop")], "380px")], "28px", "stretch"),
        ], "{{color_dark}}", "#ffffff", "contact"),
        footer_hours("Independent car service and repairs. Fixed prices and a 12-month warranty.",
                     [("check", "Courtesy car on request"), ("shield", "12-month warranty on repairs")], social),
    ]
    d = out(slug)
    write(os.path.join(d, "layout.json"), root)
    fields = (brand("TORQUE", "Torque Auto Service", "Book a Service", 170)
              + hero("Car repairs done right, at a fair price", "Servicing, brakes, diagnostics and air conditioning for all makes. A fixed price before we start and a 12-month warranty on every repair.", "Hero background photo")
              + [f("about_image", "image", "hero", "\"Why us\" photo"), gallery_field(), video_field()]
              + social_fields("facebook", "instagram")
              + contact("(555) 880-2040", "service@torque.example", "18 Industrial Road, Your City", "Mon-Fri 7:30-18:00, Sat 8:00-13:00")
              + colours("#111827", "#d52222"))
    manifest(os.path.join(d, "skin.json"), slug, "Torque - Car Repair & Service",
             "One-page website for a car repair shop or tyre service: price list, how it works, workshop photos, reviews, contact cards and map.",
             fields, all_groups, {
                 "Torque - Car Repair & Service": "Torque - warsztat samochodowy",
                 "One-page website for a car repair shop or tyre service: price list, how it works, workshop photos, reviews, contact cards and map.": "Jednostronicowa strona dla warsztatu samochodowego lub serwisu opon: cennik, przebieg naprawy, zdjęcia warsztatu, opinie, karty kontaktowe i mapa.",
                 "Hero background photo": "Zdjęcie w tle sekcji głównej",
                 "\"Why us\" photo": "Zdjęcie w sekcji „Dlaczego my”",
             }, extras=extras("Winter check: brakes, battery and tyres in one visit.", "Book a visit"))


# =========================================================================
# 9. Evermore - weddings & events. Centred hero with a three-photo triptych, zigzag services,
#    highlighted middle package, vertical timeline, dark testimonials, enquiry form without a map.
# =========================================================================
def evermore(out, all_groups):
    reset()
    slug = "evermore"
    cream = "#faf6f1"
    nav = [("services", "Services"), ("packages", "Packages"), ("stories", "Stories"), ("contact", "Enquire")]

    def tri(field, alt, grad):
        return C([Img(field, alt, "medium_large"),
                  C([], {"radius": "16px", "min_height": "320px", "bg_grad_from": grad, "bg_grad_to": "{{color_dark}}", "bg_grad_angle": 160}, unless=field)],
                 {"display": "flex", "direction": "column", "justify": "center"})

    def pkg(name, price, items, featured=False):
        bg = "{{color_accent}}" if featured else "#ffffff"
        fg = "#ffffff" if featured else "{{color_dark}}"
        return C([
            T("<p><strong>Most popular</strong></p>", "center") if featured else None,
            H(name, "h3", "center"),
            H(price, "h2", "center"),
            IL([("check", t) for t in items]),
            Btn("Ask about this package", "#contact", "secondary" if featured else "outline"),
        ], {"display": "flex", "direction": "column", "gap": "16px", "bg_color": bg, "text_color": fg, "padding": "36px 28px",
            "radius": "4px", "shadow": "md" if featured else "sm"})

    def moment(n, title, text):
        return C([
            H(n, "h3", props={"text_color": "{{color_accent}}"}),
            stack([H(title, "h3"), T(f"<p>{text}</p>")], "4px", grow=1, basis="240px"),
        ], {"display": "flex", "direction": "row", "gap": "24px", "align": "start"})

    social = Social([("instagram", "instagram_url"), ("facebook", "facebook_url"), ("tiktok", "tiktok_url")], "plain", "mono", "center")
    social_s = Social([("instagram", "instagram_url"), ("facebook", "facebook_url"), ("tiktok", "tiktok_url")], "plain", "mono", "left", "s", props={"hide_mobile": True})
    root = [
        header_elegant(nav, social_s, cream),
        C([wrap([
            stack([
                T("<p>WEDDING &amp; EVENT PLANNING</p>", "center", props={"text_color": "{{color_accent}}"}),
                H("{{hero_title}}", "h1", "center"),
                T("<p>{{hero_text}}</p>", "center"),
                Rotate("Weddings", ["in the garden", "by the lake", "in the city", "in an old barn"], effect="fade", align="center", pause="3", props={"font_size": "1.5rem"}),
                C([Btn("Plan your day with us", "#contact"), Btn("See packages", "#packages", "outline")],
                  {"display": "flex", "direction": "row", "wrap": True, "gap": "12px", "justify": "center"}),
            ], "20px", max_width="760px", margin="0 auto"),
            C([tri("hero_image_2", "Wedding bouquet", "#d6c2ad"), tri("hero_image", "A couple on their wedding day", "{{color_accent}}"), tri("hero_image_3", "Cutting the wedding cake", "#d6c2ad")],
              {"display": "grid", "columns": 3, "gap": "18px", "align": "center"}, mobile={"columns": 1}),
        ], "48px")], {"tag": "section", "bg_color": cream, "text_color": "{{color_dark}}", "padding": "88px 20px"},
          name="Hero", mobile={"padding": "56px 18px"}),
        section("Numbers", [Stats([("120+", "Weddings planned"), ("10", "Years of experience"), ("5.0", "Average rating"), ("40", "Trusted suppliers")])],
                "#ffffff", "{{color_dark}}", padding="48px 20px"),
        section("Services", [
            intro("What we do", "Every detail, taken care of", None, "center"),
            row([*photo("about_image", "Ceremony chairs ready for guests", "{{color_accent}}", "{{color_dark}}", "360px"),
                 col([Icon("heart", "m", "circle", "primary"), H("Full planning", "h3"), T("<p>From the first idea to the last dance: venue, suppliers, budget, schedule and design. You enjoy the engagement, we do the spreadsheets.</p>"),
                      IL([("check", "Venue search and visits"), ("check", "Trusted photographers, florists and bands"), ("check", "Budget and guest list tools")])], "420px")]),
            row([col([Icon("clock", "m", "circle", "primary"), H("Day-of coordination", "h3"), T("<p>Already planned everything? We take over a month before the day, confirm every supplier and run the schedule so you never have to look at your phone.</p>"),
                      IL([("check", "Timeline and supplier briefings"), ("check", "Two coordinators on the day"), ("check", "Rehearsal included")])], "420px"),
                 *photo("detail_image", "Wedding rings", "{{color_dark}}", "{{color_accent}}", "360px")]),
        ], "#ffffff", "{{color_dark}}", "services", gap="56px"),
        section("Packages", [
            intro("Packages", "Choose how much help you need", "Every wedding is different; these are starting points for our conversation.", "center"),
            grid([
                pkg("Coordination", "from $1,900", ["Day-of coordination", "Supplier briefings", "Rehearsal"]),
                pkg("Partial planning", "from $3,900", ["Everything in Coordination", "Venue and supplier search", "Design and styling plan"], True),
                pkg("Full planning", "from $6,900", ["Everything in Partial", "Unlimited meetings", "Guest travel and stay"]),
            ], 3, "20px"),
            C([stack([H("Small extras", "h3", "center"), Prices([("Styling of the ceremony", "from $450"), ("Guest list and invitations", "$280"), ("Welcome dinner the evening before", "from $390"), ("Children's corner with a carer", "$220")], "dots", "2", tag="h4")], "18px")],
              {"max_width": "900px", "margin": "0 auto", "width": "100%"}, has="hxa/price-list"),
            Notice("Planning a company event?", "We also organise company parties, anniversaries and conferences. Ask us for a custom quote."),
        ], cream, "{{color_dark}}", "packages"),
        section("Process", [stack([
            intro("How we work", "From hello to happily ever after", None, "center"),
            moment("I", "Meet us", "A relaxed first meeting, in person or online. Tell us about the day you imagine."),
            moment("II", "Plan together", "We send a plan and budget, and book the venue and suppliers with you."),
            moment("III", "Fine-tune", "Tastings, fittings and a detailed timeline for everyone involved."),
            moment("IV", "Celebrate", "On the day we run everything behind the scenes. You just enjoy it."),
        ], "22px", max_width="760px", margin="0 auto")], "#ffffff", "{{color_dark}}"),
        C([wrap([intro("Moments", "Recent celebrations", None, "center"), Gallery("gallery", "4", "3x4")])],
          {"tag": "section", "bg_color": cream, "text_color": "{{color_dark}}", "padding": "88px 20px", "html_id": "gallery"},
          name="Gallery", mobile={"padding": "56px 18px"}, cond="gallery"),
        strip_band(["Ceremony", "Flowers", "Music", "Dinner", "First dance", "Midnight cake"], cream, "{{color_accent}}", "8px 0 64px", size="xl", sep="star", speed="180", gap="72"),
        section("Stories", [
            intro("Love notes", "What our couples say", None, "center"),
            Rating("5", "Rated 5.0 by our couples", "center"),
            grid([
                Quote("They thought of everything, and we did not have to worry about a single thing on the day. Sample review: replace with your own.", "Sample couple", "center"),
                Quote("Calm, kind and incredibly organised. Our guests still talk about the evening. Sample review.", "Sample couple", "center"),
            ], 2, "48px"),
            C([Video()], {"max_width": "860px", "margin": "0 auto", "width": "100%"}, cond="video_url"),
            C([Audio("audio_url", "Listen to one of the evenings", "dark")], {"max_width": "640px", "margin": "0 auto", "width": "100%"}, cond="audio_url"),
        ], "{{color_dark}}", "#ffffff", "stories"),
        section("Contact", [stack([
            intro("Enquire", "Tell us about your day", "Send us the date, place and number of guests; we will reply within two working days.", "center"),
            Shortcode(form=Form([("Your names", "text", "yes", "half"), ("Your email", "email", "yes", "half"), ("Date of the wedding", "text", "no", "half"), ("Number of guests", "select", "no", "half", "Up to 40\n40-80\n80-150\nMore than 150"),
                                 ("How can we help?", "select", "yes", "full", "Full planning\nPartial planning\nDay-of coordination\nCompany event"), ("Tell us about your day", "textarea", "no", "full")],
                                "Send the enquiry", "Wedding enquiry", "Thank you! We will reply within two working days.")),
            T('<p><a href="{{phone_href}}">{{phone}}</a> &nbsp;·&nbsp; <a href="mailto:{{email}}">{{email}}</a><br>{{address}}</p>', "center"),
            Share(("facebook", "pinterest", "whatsapp", "copy"), "Show your partner", "plain", "center"),
            Map("Our studio", "s"),
        ], "22px", max_width="680px", margin="0 auto")], "#ffffff", "{{color_dark}}", "contact"),
        footer_quote(nav, social, cream, "The best decision we made for our wedding was letting them plan it. Sample review: replace with your own.", "Sample couple"),
    ]
    d = out(slug)
    write(os.path.join(d, "layout.json"), root)
    fields = (brand("Evermore", "Evermore Weddings & Events", "Enquire", 220)
              + hero("Your day, beautifully planned", "Wedding and event planning for couples who want to enjoy every moment: we take care of the venue, suppliers and schedule.", "Main photo (centre)")
              + [f("hero_image_2", "image", "hero", "Photo on the left"), f("hero_image_3", "image", "hero", "Photo on the right"),
                 f("about_image", "image", "content", "\"Full planning\" photo"), f("detail_image", "image", "content", "\"Day-of coordination\" photo"),
                 gallery_field(), video_field(), f("audio_url", "url", "content", "Audio file (MP3 address)", help_="A recording from an event, e.g. from the media library. Leave empty to hide the player.")]
              + social_fields("instagram", "facebook", "tiktok")
              + (contact("(555) 260-1414", "hello@evermore.example", "12 Garden Row, Your City", "Mon-Fri 10:00-18:00"))
              + [form_field("Enquiry form shortcode", '[contact-form-7 id="1" title="Wedding enquiry"]')]
              + colours("#3b2f2f", "#906647"))
    manifest(os.path.join(d, "skin.json"), slug, "Evermore - Weddings & Events",
             "One-page website for a wedding planner or event agency: services, packages, how you work, gallery, love notes and an enquiry form.",
             fields, all_groups, {
                 "Evermore - Weddings & Events": "Evermore - wesela i eventy",
                 "One-page website for a wedding planner or event agency: services, packages, how you work, gallery, love notes and an enquiry form.": "Jednostronicowa strona dla organizatora wesel lub agencji eventowej: usługi, pakiety, sposób pracy, galeria, opinie par i formularz zapytania.",
                 "Main photo (centre)": "Główne zdjęcie (środek)", "Photo on the left": "Zdjęcie po lewej", "Photo on the right": "Zdjęcie po prawej",
                 "\"Full planning\" photo": "Zdjęcie przy „Pełnej organizacji”", "\"Day-of coordination\" photo": "Zdjęcie przy „Koordynacji w dniu ślubu”",
                 "Audio file (MP3 address)": "Plik dźwiękowy (adres MP3)",
                 "A recording from an event, e.g. from the media library. Leave empty to hide the player.": "Nagranie z wydarzenia, np. z biblioteki mediów. Zostaw puste, aby ukryć odtwarzacz.",
                 "Enquiry form shortcode": "Shortcode formularza zapytania",
                 "Powers the enquiry form in the Enquire section.": "Obsługuje formularz zapytania w sekcji „Zapytaj”.",
             }, [dict(CF7, reason="Powers the enquiry form in the Enquire section.")], extras(chat=False))
