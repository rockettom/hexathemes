"""Generates the five free HexaThemes skins. Usage: python3 -I skins.py <plugin-root>"""
import os, sys
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from dsl import *  # noqa
from common import *  # noqa
from parts import *  # noqa

ROOT = sys.argv[1]
ALL_GROUPS = ["brand", "hero", "content", "team", "contact", "style"]


def out(slug):
    d = os.path.join(ROOT, "skins", slug)
    os.makedirs(d, exist_ok=True)
    return d


def call_btn(style="outline"):
    return Btn("Call {{phone}}", "{{phone_href}}", style)


# =========================================================================
# 1. Ember & Oak - restaurant / cafe
# =========================================================================
def emberoak():
    reset()
    slug = "emberoak"
    light = "#fdf8f3"
    nav = [("menu", "Menu"), ("about", "Our story"), ("gallery", "Gallery"), ("visit", "Visit us")]

    def dish(name, price, desc):
        return f"<p><strong>{name}</strong> &nbsp;—&nbsp; {price}<br>{desc}</p>"

    def menu_card(title, icon, dishes):
        return card([Icon(icon, "m"), H(title, "h3"), Prices(dishes, "dots", tag="h4"), T("".join(dish(*d) for d in dishes), lacks="hxa/price-list")])

    social = Social([("instagram", "instagram_url"), ("facebook", "facebook_url")], "circle", "mono", "center")
    root = [
        header_centred(nav, "#visit"),
        section("Hero", [row([
            col([
                T("<p><strong>Seasonal kitchen · Wood-fired oven · Specialty coffee</strong></p>", props={"text_color": "{{color_accent}}"}),
                H("{{hero_title}}", "h1"),
                T("<p>{{hero_text}}</p>"),
                C([Btn("See the menu", "#menu"), Btn("Book a table: {{phone}}", "{{phone_href}}", "outline")],
                  {"display": "flex", "direction": "row", "wrap": True, "gap": "12px"}),
                Rating("4.8", "4.8 out of 5 from 600+ guest reviews"),
            ], "460px", "20px"),
            *photo("hero_image", "Dishes from our seasonal menu", "#44403c", "{{color_accent}}", "420px"),
        ])], "{{color_dark}}", "#ffffff", padding="96px 20px"),
        strip_band(["Wood-fired oven", "Fresh bread every morning", "Local farms", "Natural wines", "Specialty coffee"], "{{color_accent}}", "#ffffff", speed="60", sep="star"),
        section("Our story", [row([
            *photo("about_image", "Our chef preparing food in the open kitchen", "{{color_accent}}", "#78350f", "380px"),
            col([
                intro("Our story", "Cooked with fire, served with heart"),
                Rotate("Today from the oven:", ["sourdough bread", "roasted vegetables", "flatbread with rosemary", "baked cheesecake"], effect="fade", props={"font_size": "1.25rem"}),
                T("<p>We opened our doors with a simple idea: honest food made from local ingredients, cooked over real wood and served without fuss. Our menu follows the seasons, our bread is baked every morning and our coffee is roasted a few streets away.</p>"),
                IL([("check", "Local farmers and producers"), ("heart", "Vegetarian and gluten-free options every day"), ("star", "Fresh bread and pastries baked in-house")]),
                Stats([("12", "Years by the fire"), ("600+", "Guest reviews"), ("40", "Seats in the back room")], "3"),
                Video(),
            ], "440px"),
        ])], light, "{{color_dark}}", "about"),
        section("Menu", [
            intro("Menu", "Something for every appetite", "A taste of what we serve. Prices include VAT; ask our team about allergens.", "center"),
            grid([
                menu_card("Starters", "star", [("Wood-fired flatbread", "$9", "Garlic butter, rosemary, sea salt"), ("Burrata & tomatoes", "$13", "Heirloom tomatoes, basil oil, sourdough"), ("Soup of the day", "$8", "Ask your server about today's choice")]),
                menu_card("Mains", "bolt", [("Oak-grilled steak", "$29", "Hand-cut fries, herb butter, green salad"), ("Roasted cauliflower", "$19", "Tahini, pomegranate, toasted almonds"), ("Catch of the day", "$26", "Seasonal vegetables, lemon beurre blanc")]),
                menu_card("Desserts & coffee", "heart", [("Burnt Basque cheesecake", "$8", "Seasonal fruit compote"), ("Chocolate fondant", "$9", "Vanilla ice cream"), ("Flat white or espresso", "$4", "Beans from our local roaster")]),
            ], 3),
            Pdf("pdf_url", "Our menu", "full", "640"),
            Notice("Private dining and events", "Birthday, business dinner or small wedding? We host groups of up to 40 guests. Call us to plan your menu."),
        ], "#ffffff", "{{color_dark}}", "menu"),
        C([wrap([intro("Gallery", "A look inside", None, "center"), Gallery("gallery", "3", "4x3")])],
          {"tag": "section", "bg_color": light, "text_color": "{{color_dark}}", "padding": "88px 20px", "html_id": "gallery"},
          name="Gallery", mobile={"padding": "56px 18px"}, cond="gallery"),
        section("Reviews", [
            intro("Guest reviews", "What our guests say", None, "center"),
            grid([
                card([Rating("5", ""), Quote("The best brunch in town. Friendly staff, great coffee and the pastries are unreal. Sample review: replace with your own.", "Sample guest")]),
                card([Rating("5", ""), Quote("We booked the back room for a birthday dinner and everything was perfect, from the menu to the service. Sample review.", "Sample guest")]),
                card([Rating("5", ""), Quote("You can taste the wood fire in every dish. The steak and the cheesecake are a must. Sample review.", "Sample guest")]),
            ], 3),
        ], "#ffffff", "{{color_dark}}", "reviews"),
        section("Visit us", [row([
            col([
                intro("Visit us", "Come hungry, leave happy"),
                T(contact_lines()),
                C([Btn("Book a table", "{{phone_href}}"), Btn("Get directions", DIRECTIONS, "outline")],
                  {"display": "flex", "direction": "row", "wrap": True, "gap": "12px"}),
                Map("Find us", "s", has="hxa/contact-form"),
            ], "380px"),
            card([H("Ask for a table", "h3"), T("<p>Tell us the day, the time and the number of guests. We will confirm by phone or email.</p>"),
                  Form(NAME_MAIL + [("Phone", "tel", "yes", "half"), ("Number of guests", "select", "yes", "half", "2\n3-4\n5-8\nMore than 8"),
                                    ("Day and time", "text", "yes", "full", "", "e.g. Friday, 19:00"), ("Notes", "textarea", "no", "full")],
                       "Send the request", "Table request", "Thank you! We will confirm your table shortly.")],
                 grow=1, basis="420px") | {"$has": "hxa/contact-form"},
            C([Map("Find us")], {"display": "flex", "direction": "column", "grow": 1, "basis": "460px"}, mobile={"basis": "100%", "grow": 0}, lacks="hxa/contact-form"),
        ], align="start")], light, "{{color_dark}}", "visit"),
        footer_centred("Seasonal food, wood-fired flavour and great coffee in the heart of the neighbourhood.",
                       "<p><strong>Opening hours</strong><br>{{hours}}<br>Kitchen closes 30 minutes before closing time.</p>", social),
    ]
    d = out(slug)
    write(os.path.join(d, "layout.json"), root)
    fields = (brand("Ember & Oak", "Ember & Oak Kitchen", "Book a Table", 200)
              + hero("Seasonal food from a wood-fired kitchen", "Fresh, local ingredients cooked over real fire. Breakfast, lunch and dinner, with specialty coffee all day.")
              + [f("about_image", "image", "hero", "\"Our story\" photo"), gallery_field(), video_field(), pdf_field("Menu as a PDF file")] + social_fields("instagram", "facebook")
              + contact("(555) 410-2290", "hello@emberoak.example", "48 Market Square, Your City", "Tue-Sun, 8:00-22:00")
              + colours("#1c1917", "#b45309"))
    manifest(os.path.join(d, "skin.json"), slug, "Ember & Oak - Restaurant & Cafe",
             "One-page website for a restaurant, bistro or cafe: menu with prices, story, gallery, guest reviews, opening hours and map.",
             fields, ALL_GROUPS, {
                 "Ember & Oak - Restaurant & Cafe": "Ember & Oak - restauracja i kawiarnia",
                 "One-page website for a restaurant, bistro or cafe: menu with prices, story, gallery, guest reviews, opening hours and map.": "Jednostronicowa strona dla restauracji, bistro lub kawiarni: menu z cenami, historia lokalu, galeria, opinie gości, godziny otwarcia i mapa.",
                 "\"Our story\" photo": "Zdjęcie w sekcji „Nasza historia”", "Menu as a PDF file": "Menu w pliku PDF",
             }, extras=extras("New season, new menu: come and taste it.", "See the menu", "#menu"))


# =========================================================================
# 2. Vitalis - clinic / physiotherapy / dental
# =========================================================================
def vitalis():
    reset()
    slug = "vitalis"
    light = "#f0fdfa"
    nav = [("services", "Services"), ("team", "Team"), ("visit", "Your visit"), ("contact", "Book")]

    def service(icon, title, text):
        return card([Icon(icon), H(title, "h3"), T(f"<p>{text}</p>")])

    def member(i):
        return card([Img(f"team{i}_photo", f"{{{{team{i}_name}}}}", "medium_large"),
                     C([], {"radius": "12px", "min_height": "220px", "bg_grad_from": "{{color_accent}}", "bg_grad_to": "{{color_dark}}", "bg_grad_angle": 160}, unless=f"team{i}_photo"),
                     H(f"{{{{team{i}_name}}}}", "h3"), T(f"<p>{{{{team{i}_role}}}}</p>")], padding="18px")

    def step(n, title, text):
        return stack([H(n, "h3", props={"text_color": "{{color_accent}}"}), H(title, "h3"), T(f"<p>{text}</p>")], "8px")

    social = Social([("facebook", "facebook_url"), ("instagram", "instagram_url")], "circle", "mono")
    root = [
        header_two_buttons(nav, light),
        section("Hero", [row([
            col([
                H("{{hero_title}}", "h1"),
                T("<p>{{hero_text}}</p>"),
                C([Btn("Book a visit", "#contact"), call_btn()], {"display": "flex", "direction": "row", "wrap": True, "gap": "12px"}),
                Rotate("We help with", ["back pain", "sports injuries", "recovery after surgery", "headaches and tension"], effect="slide", props={"font_size": "1.25rem"}),
                IL([("clock", "Appointments within the same week"), ("shield", "Certified, experienced specialists"), ("heart", "A calm, friendly place to get better")]),
            ], "460px", "20px"),
            *photo("hero_image", "Our clinic's treatment room", "{{color_accent}}", "{{color_dark}}", "420px"),
        ])], light, "{{color_dark}}", padding="96px 20px"),
        section("Key numbers", [Stats([("12+", "Years of practice"), ("8,000+", "Patients treated"), ("4.9/5", "Patient rating"), ("6", "Specialists")])],
                "{{color_dark}}", "#ffffff", padding="44px 20px"),
        section("Services", [
            intro("Services", "Care that fits your needs", "From a first consultation to full recovery, everything happens under one roof.", "center"),
            grid([
                service("heart", "Physiotherapy", "Individual treatment plans for back pain, injuries and post-operative recovery."),
                service("bolt", "Sports rehabilitation", "Get back to training safely with exercises tailored to your sport."),
                service("plus", "Manual therapy", "Hands-on techniques that relieve pain and restore movement."),
                service("star", "Massage", "Therapeutic and relaxing massage to release tension and speed up healing."),
                service("shield", "Posture & prevention", "Assessment and simple daily habits that keep problems from coming back."),
                service("check", "Consultations", "A thorough first visit with diagnosis and a clear treatment plan."),
            ], 3),
            C([stack([H("Prices of visits", "h3", "center"),
                      Prices([("First consultation", "$60", "50 minutes, with a written plan"), ("Physiotherapy session", "$45", "Individual work with a therapist"),
                              ("Sports rehabilitation", "$50", "Exercises matched to your sport"), ("Therapeutic massage", "$40", "45 minutes")],
                             "rows", "2", "Packages of 5 and 10 sessions cost less: ask at the reception.", "h4")], "20px")],
              {"bg_color": light, "padding": "36px 32px", "radius": "18px"}, mobile={"padding": "28px 20px"}, has="hxa/price-list"),
        ], "#ffffff", "{{color_dark}}", "services"),
        section("Team", [
            intro("Our team", "Meet your specialists", None, "center"),
            grid([member(1), member(2), member(3)], 3),
        ], light, "{{color_dark}}", "team"),
        section("Your visit", [
            intro("Your visit", "How it works", None, "center"),
            grid([
                step("01", "Book", "Choose a time online or call us. Most patients are seen the same week."),
                step("02", "Consultation", "We listen, examine and explain what is going on, in plain language."),
                step("03", "Treatment", "Sessions follow a written plan, adjusted as you improve."),
                step("04", "Follow-up", "Exercises for home and a check-up to make sure the results last."),
            ], 4),
            Notice("Bring with you", "Any recent test results, scans or referrals, and comfortable clothes for your session."),
            C([Video()], {"max_width": "860px", "margin": "0 auto", "width": "100%"}, cond="video_url"),
        ], "#ffffff", "{{color_dark}}", "visit"),
        C([wrap([intro("Our clinic", "A calm place to get better", None, "center"), Gallery("gallery", "4", "1x1")])],
          {"tag": "section", "bg_color": light, "text_color": "{{color_dark}}", "padding": "88px 20px"},
          name="Gallery", mobile={"padding": "56px 18px"}, cond="gallery"),
        section("Reviews", [
            intro("Patient reviews", "Kind words from our patients", None, "center"),
            grid([
                card([Rating("5", ""), Quote("After months of back pain I finally sleep through the night. Thank you for the patience and the clear plan. Sample review: replace with your own.", "Sample patient")]),
                card([Rating("5", ""), Quote("Professional, punctual and genuinely caring. I was back to running in six weeks. Sample review.", "Sample patient")]),
                card([Rating("5", ""), Quote("Modern clinic, friendly reception and specialists who really explain things. Sample review.", "Sample patient")]),
            ], 3),
        ], light, "{{color_dark}}", "reviews"),
        section("Contact", [row([
            col([intro("Book a visit", "Request an appointment", "Send the form and we will call you back to confirm a time."),
                 Shortcode(form=Form(NAME_MAIL + [("Phone", "tel", "yes", "half"), ("What do you need?", "select", "yes", "half", "Physiotherapy\nSports rehabilitation\nMassage\nConsultation"),
                                                  ("Preferred days", "text", "no", "full"), ("Describe the problem in a few words", "textarea", "no", "full")],
                                     "Request a visit", "Appointment request", "Thank you! We will call you to confirm the time."))], "460px"),
            col([card([H("Contact", "h3"), T(contact_lines()), call_btn("primary")]), Map("Our clinic")], "380px"),
        ], align="start")], "#ffffff", "{{color_dark}}", "contact"),
        footer_cta("Physiotherapy, rehabilitation and manual therapy. Caring for your health since day one.", nav,
                   "Ready for your first visit?", "Book a visit", "#contact", social),
    ]
    d = out(slug)
    write(os.path.join(d, "layout.json"), root)
    team = []
    for i, (n, r) in enumerate([("Dr. Anna Example", "Physiotherapist, clinic founder"), ("Mark Sample", "Sports rehabilitation specialist"), ("Eva Placeholder", "Manual therapist")], 1):
        team += [f(f"team{i}_photo", "image", "team", f"Specialist {i}: photo"), f(f"team{i}_name", "text", "team", f"Specialist {i}: name", n), f(f"team{i}_role", "text", "team", f"Specialist {i}: role", r)]
    fields = (brand("Vitalis", "Vitalis Clinic", "Book a Visit")
              + hero("Feel better, move freely, live without pain", "Physiotherapy, rehabilitation and manual therapy in a modern clinic. Clear diagnosis, a personal plan and specialists who listen.")
              + team
              + [gallery_field(), video_field()] + social_fields("facebook", "instagram")
              + contact("(555) 300-1200", "contact@vitalis.example", "12 Health Avenue, Your City", "Mon-Fri, 8:00-20:00, Sat 9:00-14:00")
              + [form_field("Booking form shortcode", '[contact-form-7 id="1" title="Appointment request"]')]
              + colours("#0b3b4a", "#0e7e72"))
    pl = {
        "Vitalis - Clinic & Physiotherapy": "Vitalis - klinika i fizjoterapia",
        "One-page website for a clinic, physiotherapy or dental practice: services, team, visit steps, patient reviews and a booking form.": "Jednostronicowa strona dla przychodni, gabinetu fizjoterapii lub stomatologii: usługi, zespół, przebieg wizyty, opinie pacjentów i formularz rezerwacji.",
        "Powers the appointment request form in the Book section.": "Obsługuje formularz rezerwacji wizyty w sekcji „Umów wizytę”.",
        "Booking form shortcode": "Shortcode formularza rezerwacji",
    }
    for i in (1, 2, 3):
        pl[f"Specialist {i}: photo"] = f"Specjalista {i}: zdjęcie"
        pl[f"Specialist {i}: name"] = f"Specjalista {i}: imię i nazwisko"
        pl[f"Specialist {i}: role"] = f"Specjalista {i}: funkcja"
    manifest(os.path.join(d, "skin.json"), slug, "Vitalis - Clinic & Physiotherapy",
             "One-page website for a clinic, physiotherapy or dental practice: services, team, visit steps, patient reviews and a booking form.",
             fields, ALL_GROUPS, pl, extras=extras(), requires=[dict(CF7, reason="Powers the appointment request form in the Book section.")])


# =========================================================================
# 3. Velvet - beauty salon / hairdresser
# =========================================================================
def velvet():
    reset()
    slug = "velvet"
    light = "#fdf2f8"
    nav = [("prices", "Prices"), ("gallery", "Our work"), ("reviews", "Reviews"), ("visit", "Visit")]

    def price_card(title, icon, items):
        rows = "".join(f"<p><strong>{a}</strong> &nbsp;—&nbsp; {b}</p>" for a, b in items)
        return card([Icon(icon, "m"), H(title, "h3"), Prices(items, "dots", tag="h4"), T(rows, lacks="hxa/price-list")])

    def book_buttons(primary_style="primary"):
        return C([
            Btn("Book online", "{{booking_url}}", primary_style, cond="booking_url"),
            Btn("Book: {{phone}}", "{{phone_href}}", primary_style, unless="booking_url"),
            Btn("See prices", "#prices", "outline"),
        ], {"display": "flex", "direction": "row", "wrap": True, "gap": "12px", "justify": "center"})

    social = Social([("instagram", "instagram_url"), ("facebook", "facebook_url"), ("tiktok", "tiktok_url")], "circle", "accent", "center")
    social_s = Social([("instagram", "instagram_url"), ("facebook", "facebook_url"), ("tiktok", "tiktok_url")], "plain", "mono", "right", "s", props={"hide_mobile": True})
    root = [
        header_split(nav, social_s),
        section("Hero", [
            stack([
                T("<p><strong>Hair · Nails · Beauty</strong></p>", "center", props={"text_color": "{{color_accent}}"}),
                H("{{hero_title}}", "h1", "center"),
                T("<p>{{hero_text}}</p>", "center"),
                Rotate("Today is a good day for", ["a new colour", "a fresh cut", "perfect nails", "an hour for yourself"], effect="blur", align="center", props={"font_size": "1.35rem"}),
                book_buttons(),
                Rating("4.9", "4.9 out of 5 from 350+ happy clients", "center"),
            ], "20px", max_width="760px", margin="0 auto"),
            C([Img("hero_image", "Our salon interior")], {"radius": "18px", "max_width": "960px", "margin": "0 auto"}, cond="hero_image"),
        ], light, "{{color_dark}}", padding="104px 20px", gap="48px"),
        section("Numbers", [Stats([("12", "Stylists and therapists"), ("350+", "Five-star reviews"), ("9", "Years in town"), ("100%", "Cruelty-free products")])],
                "{{color_dark}}", "#ffffff", padding="44px 20px"),
        strip_band(["Cut", "Colour", "Balayage", "Manicure", "Brows", "Make-up"], "#ffffff", "{{color_dark}}", "36px 0 0", size="xl", stroke=True, sep="none", gap="72", speed="100"),
        section("Prices", [
            intro("Price list", "Treatments and prices", "Prices are a guide; the final price depends on hair length and the products used.", "center"),
            grid([
                price_card("Hair", "star", [("Women's cut & style", "from $55"), ("Men's cut", "$30"), ("Colour, roots", "from $70"), ("Balayage", "from $160")]),
                price_card("Nails", "heart", [("Classic manicure", "$30"), ("Gel manicure", "$45"), ("Pedicure", "$50"), ("Nail art", "from $10")]),
                price_card("Beauty", "bolt", [("Brow shaping & tint", "$25"), ("Lash lift", "$60"), ("Facial, 60 min", "$80"), ("Make-up", "from $65")]),
            ], 3),
            Notice("Gift vouchers", "Treat someone special: vouchers for any amount or treatment, available at the reception."),
        ], "#ffffff", "{{color_dark}}", "prices"),
        C([wrap([intro("Our work", "Fresh from the chair", None, "center"), Gallery("gallery", "3", "3x4")])],
          {"tag": "section", "bg_color": light, "text_color": "{{color_dark}}", "padding": "88px 20px", "html_id": "gallery"},
          name="Gallery", mobile={"padding": "56px 18px"}, cond="gallery"),
        section("Why us", [grid([
            stack([Icon("star", "l", "circle", "primary", "center"), H("Experienced stylists", "h3", "center"), T("<p>Our team trains every season to bring you the latest cuts and techniques.</p>", "center")]),
            stack([Icon("shield", "l", "circle", "primary", "center"), H("Premium products", "h3", "center"), T("<p>We use professional, cruelty-free products that are kind to hair and skin.</p>", "center")]),
            stack([Icon("clock", "l", "circle", "primary", "center"), H("On time, every time", "h3", "center"), T("<p>Your appointment starts when it should. Relax, we take care of the rest.</p>", "center")]),
        ], 3, "36px")], "#ffffff", "{{color_dark}}", "about"),
        section("Reviews", [
            intro("Reviews", "Our clients love the results", None, "center"),
            grid([
                card([Rating("5", ""), Quote("Best colour I have ever had, and the team made me feel so welcome. Sample review: replace with your own.", "Sample client")]),
                card([Rating("5", ""), Quote("My gel nails lasted three weeks without a single chip. Booking again! Sample review.", "Sample client")]),
                card([Rating("5", ""), Quote("Beautiful salon, lovely people and a perfect cut. Highly recommended. Sample review.", "Sample client")]),
            ], 3),
        ], light, "{{color_dark}}", "reviews"),
        section("Visit", [row([
            col([intro("Visit us", "Book your appointment"), T(contact_lines()),
                 IL([("heart", "Coffee, tea and Wi-Fi while you wait"), ("check", "Card and contactless payments"), ("star", "Gift vouchers at the reception")]),
                 book_buttons(), Video(), Map("Our salon", "s", has="hxa/contact-form")], "380px"),
            C([card([H("Ask about a free slot", "h3"), Form(
                NAME_MAIL + [("Phone", "tel", "yes", "half"), ("Treatment", "select", "yes", "half", "Hair\nNails\nBrows and lashes\nMake-up"), ("When would you like to come?", "text", "no", "full")],
                "Ask for a slot", "Salon booking", "Thank you! We will write back with free times.")], light)],
              {"grow": 1, "basis": "420px"}, mobile={"basis": "100%", "grow": 0}, has="hxa/contact-form"),
            C([Map("Our salon")], {"grow": 1, "basis": "460px"}, mobile={"basis": "100%", "grow": 0}, lacks="hxa/contact-form"),
        ], align="start")], "#ffffff", "{{color_dark}}", "visit"),
        footer_light(nav, social, light, "4.9 out of 5 from 350+ happy clients"),
    ]
    d = out(slug)
    write(os.path.join(d, "layout.json"), root)
    fields = (brand("Velvet", "Velvet Beauty Studio", "Book Now", 200)
              + hero("Look good, feel even better", "Hair, nails and beauty treatments by an experienced team, in a calm space where you can truly relax.")
              + [f("booking_url", "url", "content", "Online booking link", help_="Link to your booking system (e.g. Booksy). Leave empty to show a phone button instead."), gallery_field(), video_field()]
              + social_fields("instagram", "facebook", "tiktok")
              + contact("(555) 720-4455", "hello@velvet.example", "7 Rose Street, Your City", "Mon-Fri 9:00-20:00, Sat 9:00-16:00")
              + colours("#2d1b2e", "#d02370"))
    manifest(os.path.join(d, "skin.json"), slug, "Velvet - Beauty Salon",
             "One-page website for a beauty or hair salon: price list, gallery of your work, reviews, online booking link, social media and map.",
             fields, ALL_GROUPS, {
                 "Velvet - Beauty Salon": "Velvet - salon urody",
                 "One-page website for a beauty or hair salon: price list, gallery of your work, reviews, online booking link, social media and map.": "Jednostronicowa strona dla salonu urody lub fryzjera: cennik, galeria realizacji, opinie, link do rezerwacji online, media społecznościowe i mapa.",
                 "Online booking link": "Link do rezerwacji online",
                 "Link to your booking system (e.g. Booksy). Leave empty to show a phone button instead.": "Link do systemu rezerwacji (np. Booksy). Zostaw puste, aby zamiast tego pokazać przycisk z telefonem.",
             }, extras=extras("First visit? You get 15% off any treatment.", "Book now", "#visit"))


# =========================================================================
# 4. Lumen - creative portfolio
# =========================================================================
def lumen():
    reset()
    slug = "lumen"
    light = "#f9fafb"
    nav = [("work", "Work"), ("about", "About"), ("services", "Services"), ("contact", "Contact")]
    social = Social([("instagram", "instagram_url"), ("linkedin", "linkedin_url"), ("youtube", "youtube_url")], "circle", "mono")
    social_s = Social([("instagram", "instagram_url"), ("linkedin", "linkedin_url"), ("youtube", "youtube_url")], "plain", "mono", "right", "s", props={"hide_mobile": True})
    root = [
        header_minimal(nav, social_s),
        section("Hero", [row([
            col([
                T("<p><strong>{{role}}</strong></p>", props={"text_color": "{{color_accent}}"}),
                H("{{hero_title}}", "h1"),
                Rotate("I work with", ["portraits", "products", "brands", "events"], effect="type", color="text", props={"font_size": "1.5rem", "text_color": "{{color_accent}}"}),
                T("<p>{{hero_text}}</p>"),
                C([Btn("See my work", "#work", cond="gallery"), Btn("Get in touch", "#contact", "outline")], {"display": "flex", "direction": "row", "wrap": True, "gap": "12px"}),
                social,
            ], "460px", "20px"),
            *photo("hero_image", "{{company_name}}", "{{color_accent}}", "#1f2937", "460px", "360px"),
        ])], "{{color_dark}}", "#ffffff", padding="104px 20px"),
        C([wrap([
            intro("Selected work", "Recent projects", "A few favourite projects. Click a picture to see it larger.", "center"),
            Gallery("gallery", "3", "4x3"),
            Share(("linkedin", "facebook", "pinterest", "copy"), "Share my work", "plain", "center"),
        ])], {"tag": "section", "bg_color": "#ffffff", "text_color": "{{color_dark}}", "padding": "88px 20px", "html_id": "work"},
          name="Work", mobile={"padding": "56px 18px"}, cond="gallery"),
        C([wrap([intro("Showreel", "Watch my work in motion", None, "center"), C([Video()], {"max_width": "900px", "margin": "0 auto"})])],
          {"tag": "section", "bg_color": light, "text_color": "{{color_dark}}", "padding": "88px 20px", "html_id": "showreel"},
          name="Showreel", mobile={"padding": "56px 18px"}, cond="video_url"),
        section("About", [row([
            *photo("about_image", "Portrait of {{company_name}}", "#374151", "{{color_accent}}", "400px", "360px"),
            col([
                intro("About me", "Hi, nice to meet you"),
                T("<p>{{about_text}}</p>"),
                IL([("star", "Portraits, products and events"), ("bolt", "Brand identities and print"), ("heart", "Monthly content for social media")]),
                Stats([("10+", "Years of experience"), ("250+", "Projects delivered"), ("90+", "Happy clients")], "3"),
            ], "460px"),
        ])], light, "{{color_dark}}", "about"),
        strip_band(["Portraits", "Branding", "Editorial", "Products", "Campaigns"], "{{color_dark}}", "#ffffff", "30px 0", size="xl", sep="slash", speed="100"),
        section("Services", [
            intro("Services", "How I can help", None, "center"),
            grid([
                card([Icon("star"), H("Photography", "h3"), T("<p>Portraits, products and events, shot and edited with care.</p>")]),
                card([Icon("bolt"), H("Branding & design", "h3"), T("<p>Logos, visual identities and print that make you stand out.</p>")]),
                card([Icon("heart"), H("Social content", "h3"), T("<p>Photos and short videos ready for your channels, every month.</p>")]),
            ], 3),
            C([Prices([("Portrait session", "from $180", "1.5 hours, 15 edited photos"), ("Product photos", "from $25", "Price for one product, white background"),
                       ("Brand identity", "from $900", "Logo, colours, type and a short guide", "popular"), ("Monthly content", "from $450", "Photos and short videos every month")],
                      "cards", "2")], {"width": "100%"}, has="hxa/price-list"),
            grid([
                card([Rating("5", ""), Quote("Working together was effortless. The results exceeded what we imagined. Sample review: replace with your own.", "Sample client, Company")], light),
                card([Rating("5", ""), Quote("Fast, creative and always on brief. Our new brand finally looks like us. Sample review.", "Sample client, Company")], light),
            ], 2),
        ], "#ffffff", "{{color_dark}}", "services"),
        section("Contact", [row([
            col([intro("Contact", "Let's work together", "Tell me about your project and I will reply within one working day."),
                 Shortcode(form=Form(NAME_MAIL + [("Type of project", "select", "yes", "half", "Photography\nBranding\nSocial content\nSomething else"), ("Budget", "select", "no", "half", "Up to $500\n$500-1500\nOver $1500\nNot sure yet"),
                                                  ("Tell me about the project", "textarea", "yes", "full")], "Send the brief", "Project brief"))], "460px"),
            col([card([H("Direct contact", "h3"), T('<p><strong>Email:</strong> <a href="mailto:{{email}}">{{email}}</a></p><p><strong>Phone:</strong> <a href="{{phone_href}}">{{phone}}</a></p><p><strong>Based in:</strong> {{address}}</p>'), social], light),
                 Notice("Availability", "{{hours}}"), Map("Studio", "s")], "340px"),
        ], align="start")], "#ffffff", "{{color_dark}}", "contact"),
        footer_statement(nav, social, "Have a project in mind? Let's make it happen."),
    ]
    d = out(slug)
    write(os.path.join(d, "layout.json"), root)
    fields = (brand("Lumen", "Alex Lumen", "Hire Me")
              + hero("Images that tell your story", "I help brands and people look their best through photography and design. Clean, honest and made to last.", "Portrait photo")
              + [f("role", "text", "hero", "Your profession", "Photographer & Designer"),
                 f("about_image", "image", "content", "\"About me\" photo"),
                 f("about_text", "textarea", "content", "About me text", "I am a photographer and designer with more than ten years of experience. I work with small businesses, agencies and individuals, from the first idea to the final file. I love natural light, simple design and clients who care about the details."),
                 gallery_field(),
                 f("video_url", "url", "content", "Showreel (YouTube or Vimeo link)", help_="Leave empty to hide the showreel section.")]
              + social_fields("instagram", "linkedin", "youtube")
              + [f("phone", "text", "contact", "Phone number", "(555) 880-1020"), f("email", "email", "contact", "Email address", "studio@lumen.example"),
                 f("address", "text", "contact", "Location", "Your City, working worldwide"), f("hours", "text", "contact", "Availability", "Booking projects from next month"),
                 form_field()]
              + colours("#111827", "#9e6506"))
    manifest(os.path.join(d, "skin.json"), slug, "Lumen - Creative Portfolio",
             "One-page portfolio for a photographer, designer or other freelancer: gallery, showreel video, about, services, testimonials and a contact form.",
             fields, ALL_GROUPS, {
                 "Lumen - Creative Portfolio": "Lumen - portfolio twórcy",
                 "One-page portfolio for a photographer, designer or other freelancer: gallery, showreel video, about, services, testimonials and a contact form.": "Jednostronicowe portfolio fotografa, grafika lub innego freelancera: galeria, film showreel, o mnie, usługi, opinie i formularz kontaktowy.",
                 "Powers the contact form in the Contact section.": "Obsługuje formularz w sekcji „Kontakt”.",
                 "Portrait photo": "Zdjęcie portretowe", "Your profession": "Twój zawód", "\"About me\" photo": "Zdjęcie w sekcji „O mnie”",
                 "About me text": "Tekst „O mnie”", "Showreel (YouTube or Vimeo link)": "Showreel (link do YouTube lub Vimeo)",
                 "Leave empty to hide the showreel section.": "Zostaw puste, aby ukryć sekcję showreel.", "Location": "Lokalizacja", "Availability": "Dostępność",
             }, [dict(CF7, reason="Powers the contact form in the Contact section.")], extras(chat=False))


# =========================================================================
# 5. Ledger - accounting / law office
# =========================================================================
def ledger():
    reset()
    slug = "ledger"
    light = "#f8fafc"
    nav = [("services", "Services"), ("process", "How we work"), ("faq", "FAQ"), ("contact", "Contact")]

    def service(icon, title, text):
        return card([Icon(icon, "m", "square"), H(title, "h3"), T(f"<p>{text}</p>")], border_width="1px", border_style="solid", border_color="#e2e8f0")

    def step(n, title, text):
        return card([T(f'<p style="font-size:2.2rem;font-weight:700;line-height:1;margin:0;color:{{{{color_accent}}}}">{n}</p>'), H(title, "h3"), T(f"<p>{text}</p>")], light)

    def faq(q, a):
        return stack([H(q, "h3"), T(f"<p>{a}</p>")], "8px")

    social = Social([("linkedin", "linkedin_url"), ("facebook", "facebook_url")], "square", "mono")
    root = [
        header_corporate(nav),
        section("Hero", [row([
            col([
                H("{{hero_title}}", "h1"),
                T("<p>{{hero_text}}</p>"),
                Rotate("We take care of", ["your books", "your taxes", "your payroll", "your contracts"], effect="flip", color="text", props={"font_size": "1.35rem", "text_color": "{{color_accent}}"}),
                C([Btn("Book a free consultation", "#contact"), Btn("Call {{phone}}", "{{phone_href}}", "outline")], {"display": "flex", "direction": "row", "wrap": True, "gap": "12px"}),
            ], "520px", "22px"),
            col([card([
                H("First consultation free", "h2", props={"font_size": "1.375rem"}),
                T("<p>30 minutes with an advisor, in the office or online. No obligation.</p>"),
                IL([("check", "Transparent monthly fees"), ("shield", "Professional liability insurance"), ("clock", "Answers within one working day")]),
            ], "#ffffff", padding="32px")], "340px"),
        ])], "{{color_dark}}", "#ffffff", padding="104px 20px", extra={"bg_grad_from": "{{color_dark}}", "bg_grad_to": "#1e3a8a", "bg_grad_angle": 135}),
        section("Key numbers", [Stats([("20+", "Years in practice"), ("450+", "Clients served"), ("100%", "Deadlines met"), ("3", "Licensed advisors")])],
                light, "{{color_dark}}", padding="44px 20px"),
        section("Services", [
            intro("Services", "Everything your business needs", "We take care of the paperwork so you can focus on running your company.", "center"),
            grid([
                service("check", "Bookkeeping", "Full accounting, ledgers and monthly reports, done on time."),
                service("star", "Tax returns", "Personal and business tax returns, with every allowance you are entitled to."),
                service("plus", "Payroll & HR", "Salaries, contracts and contributions handled end to end."),
                service("shield", "Legal advice", "Contracts, company formation and everyday legal questions."),
                service("bolt", "Company setup", "Choosing the right legal form and registering your business."),
                service("arrow", "Audit support", "Preparation for inspections and representation before authorities."),
            ], 3),
        ], "#ffffff", "{{color_dark}}", "services"),
        section("How we work", [
            intro("How we work", "Simple from the first meeting", None, "center"),
            grid([
                step("1", "Free consultation", "We get to know your business and answer your questions."),
                step("2", "Clear offer", "A fixed monthly fee, in writing, with no hidden costs."),
                step("3", "Easy handover", "We take over your documents and deal with the previous office."),
                step("4", "Ongoing care", "A dedicated advisor and a monthly summary of your finances."),
            ], 4),
        ], "#ffffff", "{{color_dark}}", "process"),
        C([wrap([
            intro("Fees", "Fixed monthly packages", "The final price depends on the number of documents and employees."),
            Prices([("Sole trader", "from $120", "Simplified books, returns and e-mail support"), ("Small company", "from $290", "Full accounting, payroll for up to 5 people", "most popular"),
                    ("Growing company", "from $590", "Full accounting, payroll, legal advice and monthly reports"), "One-off services", ("Company registration", "$250"),
                    ("Annual tax return", "from $80"), ("Contract review", "from $150", "Within two working days")], "rows", "1", "Net prices. Sample price list: replace with your own."),
            Pdf("pdf_url", "Our offer", "link"),
        ])], {"tag": "section", "bg_color": light, "text_color": "{{color_dark}}", "padding": "88px 20px", "html_id": "fees"}, name="Fees", mobile={"padding": "56px 18px"}, has="hxa/price-list"),
        section("Why us", [row([
            *photo("about_image", "Our advisors in the office", "{{color_dark}}", "{{color_accent}}", "380px"),
            col([
                intro("Why us", "Experience you can count on"),
                T("<p>We are a team of accountants and lawyers who speak plain language. Every client has one dedicated advisor who knows the business and answers the phone.</p>"),
                IL([("check", "Licensed accountants and attorneys"), ("shield", "Insured for professional liability"), ("mail", "Online document exchange"), ("phone", "A dedicated advisor for every client")]),
                Video(),
            ], "440px"),
        ])], light, "{{color_dark}}", "about"),
        strip_band(["Retail", "Construction", "IT companies", "Medical practices", "Transport", "Restaurants", "Foundations"], "{{color_dark}}", "#ffffff", speed="100", sep="line"),
        section("Clients", [
            intro("Clients", "What our clients say", None, "center"),
            grid([
                card([Rating("5", ""), Quote("They took over our books mid-year and everything was in order within a month. Sample review: replace with your own.", "Sample client, Company")], border_width="1px", border_style="solid", border_color="#e2e8f0"),
                card([Rating("5", ""), Quote("One advisor who knows our company and always answers the phone. Exactly what we needed. Sample review.", "Sample client, Company")], border_width="1px", border_style="solid", border_color="#e2e8f0"),
                card([Rating("5", ""), Quote("Clear fees, no surprises and great advice when we opened a second location. Sample review.", "Sample client, Company")], border_width="1px", border_style="solid", border_color="#e2e8f0"),
            ], 3),
        ], "#ffffff", "{{color_dark}}", "clients"),
        C([wrap([intro("Our office", "Come and meet us", None, "center"), Gallery("gallery", "3", "4x3")])],
          {"tag": "section", "bg_color": light, "text_color": "{{color_dark}}", "padding": "88px 20px"},
          name="Gallery", mobile={"padding": "56px 18px"}, cond="gallery"),
        section("FAQ", [
            intro("FAQ", "Frequently asked questions", None, "center"),
            grid([
                faq("How much do your services cost?", "Most small businesses pay a fixed monthly fee that depends on the number of documents and employees. You get the exact price after the free consultation."),
                faq("Can I switch to you in the middle of the year?", "Yes. We take over your documents and records at any time and contact your previous office for you."),
                faq("Do I have to come to the office?", "No. You can send documents online and meet your advisor by video call. We are also happy to see you in person."),
                faq("Do you work with sole traders?", "Yes, as well as partnerships, limited companies and foundations of every size."),
            ], 2, "32px"),
            Notice("Not sure where to start?", "Book a free 30-minute consultation. We will look at your situation and tell you honestly what you need, and what you do not."),
        ], "#ffffff", "{{color_dark}}", "faq"),
        section("Contact", [row([
            col([intro("Contact", "Let's talk about your business"), T(contact_lines()),
                 C([Btn("Call us", "{{phone_href}}"), Btn("Send an email", "mailto:{{email}}", "outline")], {"display": "flex", "direction": "row", "wrap": True, "gap": "12px"}), social, Map("Our office", "s", has="hxa/contact-form")], "380px"),
            C([card([H("Book a free consultation", "h3"), Form(
                NAME_MAIL + [("Phone", "tel", "no", "half"), ("Company size", "select", "no", "half", "Sole trader\n1-5 people\n6-20 people\nMore than 20"),
                             ("What do you need help with?", "textarea", "yes", "full")], "Ask for a call", "Consultation request", "Thank you! An advisor will write back within one working day.")],
                    padding="32px")], {"grow": 1, "basis": "460px"}, mobile={"basis": "100%", "grow": 0}, has="hxa/contact-form"),
            C([Map("Our office")], {"grow": 1, "basis": "460px"}, mobile={"basis": "100%", "grow": 0}, lacks="hxa/contact-form"),
        ], align="start")], light, "{{color_dark}}", "contact"),
        footer_corporate("Accounting, tax and legal services for small and medium-sized businesses.", nav,
                         ["Bookkeeping", "Tax returns", "Payroll & HR", "Legal advice", "Company setup"],
                         "The information on this website is general and is not tax or legal advice. Sample text: replace it with the details of your office (registration number, licences, insurance)."),
    ]
    d = out(slug)
    write(os.path.join(d, "layout.json"), root)
    fields = (brand("Ledger & Co", "Ledger & Co Accounting and Law", "Free Consultation")
              + hero("Accounting and legal care for your business", "Bookkeeping, taxes, payroll and legal advice under one roof. Fixed monthly fees and one dedicated advisor who knows your company.")
              + [f("about_image", "image", "hero", "\"Why us\" photo"), gallery_field(), video_field(), pdf_field("Offer as a PDF file")]
              + social_fields("linkedin", "facebook")
              + contact("(555) 600-7788", "office@ledger.example", "200 Commerce Street, Suite 4, Your City", "Mon-Fri, 8:00-17:00")
              + colours("#172554", "#986803"))
    fields = [x for x in fields if x["key"] != "hero_image"]
    manifest(os.path.join(d, "skin.json"), slug, "Ledger - Accounting & Law Office",
             "One-page website for an accounting, tax or law office: services, how you work, key numbers, FAQ, contact details and map.",
             fields, ALL_GROUPS, {
                 "Ledger - Accounting & Law Office": "Ledger - biuro rachunkowe i kancelaria",
                 "One-page website for an accounting, tax or law office: services, how you work, key numbers, FAQ, contact details and map.": "Jednostronicowa strona dla biura rachunkowego, doradcy podatkowego lub kancelarii: usługi, sposób pracy, liczby, FAQ, dane kontaktowe i mapa.",
                 "\"Why us\" photo": "Zdjęcie w sekcji „Dlaczego my”", "Offer as a PDF file": "Oferta w pliku PDF",
             }, extras=extras())


for fn in (emberoak, vitalis, velvet, lumen, ledger):
    fn()
    print("ok", fn.__name__)

import skins_more  # noqa: E402
import apexcraft  # noqa: E402
for fn in (apexcraft.apexcraft, skins_more.haven, skins_more.torque, skins_more.evermore):
    fn(out, ALL_GROUPS)
    print("ok", fn.__name__)

# Sample photos (samples.py) live in skin.json too: put them back after rewriting the manifests.
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import samples  # noqa: E402
samples.main(sys.argv[1] if len(sys.argv) > 1 else ".")

# Skin studio settings from WordPress (tools/skins/overrides/<slug>.studio.json): last, over everything.
import studio  # noqa: E402
studio.apply(sys.argv[1] if len(sys.argv) > 1 else ".")

# The list of add-ons each skin uses (addons.py), read from the finished layouts.
import addons  # noqa: E402,F401

# Header and Footer tabs in the settings (panel.py).
import panel  # noqa: E402,F401

# Sample texts in other languages (content.py): after everything that changes texts.
import content  # noqa: E402,F401
