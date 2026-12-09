"""Sample photos for the skins: adds "samples" to each skin.json and writes skins/<slug>/CREDITS.txt.

Usage: python3 tools/skins/samples.py <repo> [<folder with cropped webp files>]
Run it after skins.py (which rewrites skin.json without the samples).
With a source folder (<src>/<slug>/<key>.webp, see SAMPLES) the files are copied to skins/<slug>/images/.
All photos are CC0 from StockSnap.io (https://stocksnap.io/license): free for commercial use and redistribution,
no attribution required. Credits are kept anyway.
"""
import json, os, shutil, sys

# slug -> field -> list of (file key, StockSnap id, alt text)
SAMPLES = {
    "apexcraft": {
        "hero_image": [("hero", "construction-worker_26F4EL6HIG", "Construction worker on site")],
        "about_image": [("about", "house-interior_APBDJIC32G", "Finished kitchen interior")],
    },
    "emberoak": {
        "hero_image": [("hero", "pizza-wine_IJESKJTYB6", "Wood-fired pizzas and red wine")],
        "about_image": [("about", "food-chef_70RXKSHZDO", "Chef plating dishes in the kitchen")],
        "gallery": [
            ("gallery-1", "restaurant-bar_KI4IDLRWIJ", "Cafe counter in the evening"),
            ("gallery-2", "cheese-board_AOUHXQUXDO", "Cheese and charcuterie board"),
            ("gallery-3", "barista-latte_JTML1ADOPE", "Latte with latte art"),
            ("gallery-4", "brunch-breakfast_GPNAYQCHQV", "Brunch being served"),
            ("gallery-5", "places-restaurant_P8Q51D175I", "Restaurant table set for dinner"),
            ("gallery-6", "bread-tomatoes_MWXADD0GIB", "Fresh bread, tomatoes and olives"),
        ],
    },
    "vitalis": {
        "hero_image": [("hero", "woman-massage_XVEZDYZASS", "Relaxing back massage")],
        "team1_photo": [("team-1", "female-doctor_1IJGVZGUH3", "Doctor talking with a patient")],
        "team2_photo": [("team-2", "medical-staff_YG98MVAAAF", "Medical team at work")],
        "team3_photo": [("team-3", "doctor-patient_7NQJS4WWQW", "Doctor during a consultation")],
    },
    "velvet": {
        "hero_image": [("hero", "beauty-salon_0AA03E91E8", "Modern beauty salon interior")],
        "gallery": [
            ("gallery-1", "hair-cut_ASMG0XOU6M", "Haircut in progress"),
            ("gallery-2", "people-hands_XX356Q6EI4", "Manicured nails"),
            ("gallery-3", "hairdresser-cut_S7UEWWIRTD", "Hairdresser cutting hair"),
            ("gallery-4", "nailpolish-nailvarnish_V2JTH0ST4Y", "Nail polish bottle"),
            ("gallery-5", "female-nails_CDE7ZLPS70", "Nail art being painted"),
            ("gallery-6", "woman-makeup_2XXA0XX9G0", "Make-up brushes"),
        ],
    },
    "lumen": {
        "hero_image": [("hero", "female-photographer_JMV8OP7OGI", "Photographer with a camera")],
        "about_image": [("about", "helios-analog_ZCIZ1AWXTC", "Camera on a desk")],
        "gallery": [
            ("gallery-1", "waterfall-iceland_AF9QPX5P5T", "Waterfall in Iceland"),
            ("gallery-2", "lake-mountains_VZBJUVPO25", "Mountain lake"),
            ("gallery-3", "green-field_MXY858BLDH", "Country road at sunset"),
            ("gallery-4", "fog-mountain_EKOXS3TONG", "Mountains in the fog"),
            ("gallery-5", "mountain-landscape_T9HYV1TU5R", "Fjord between mountains"),
            ("gallery-6", "landscape-rock_4EZIPYRDH0", "Rocky coast at sea"),
        ],
    },
    "ledger": {
        "about_image": [("about", "business-meeting_SSKSJIBMMP", "Advisors in a meeting")],
    },
    "haven": {
        "hero_image": [("hero", "house-cottage_1ZNKBBEU4O", "Red house by a lake")],
        "about_image": [("about", "vacation-room_YHCYOQUUSM", "Room with a fireplace and lake view")],
        "room1_photo": [("room-1", "hotel-bed_XVTMPEYKEE", "Double room with a balcony")],
        "room2_photo": [("room-2", "bed-bedroom_NNZ04PGNFD", "Cosy bedroom with wooden walls")],
        "room3_photo": [("room-3", "room-interior_WKMVXACB6C", "Room with a sofa and balcony")],
        "gallery": [
            ("gallery-1", "balcony-apartment_UM8CIPCXHR", "Balcony with a mountain view"),
            ("gallery-2", "picnic-wine_QRAL4FD36P", "Picnic by the lake"),
            ("gallery-3", "lake-landscape_XDKGOZGXVY", "Lake in the mountains"),
            ("gallery-4", "breakfast-fruit_UHZV3F1OZH", "Breakfast with fruit and waffles"),
            ("gallery-5", "log-cabin_T0BHAFEFFR", "Wooden cabin in the evening"),
            ("gallery-6", "boats-docks_E5687272AA", "Boats at a jetty"),
        ],
    },
    "torque": {
        "hero_image": [("hero", "car-classic_NPWDQMBSP2", "Classic car with an open engine")],
        "about_image": [("about", "wrench-sockets_M07SV6AMBD", "Socket wrench set")],
        "gallery": [
            ("gallery-1", "engine-block_739D74EEB8", "Engine valves close up"),
            ("gallery-2", "jumpercables-battery_T7T37KWY8G", "Jump cables on a car battery"),
            ("gallery-3", "tire-thread_MUVDMYQQXF", "Tyre tread"),
            ("gallery-4", "wrench-tools_F91K0WLE2D", "Spanners"),
            ("gallery-5", "car-vehicle_ZDGON8V7J3", "Red car after service"),
            ("gallery-6", "engine-automotive_41DBNYWJEJ", "Cylinder head of an engine"),
        ],
    },
    "evermore": {
        "hero_image": [("hero", "marriage-wedding_JB4CPU0LCU", "Newlyweds on a bench at sunset")],
        "hero_image_2": [("hero-2", "weddingflowers-bouquet_KXCXWFPPXT", "Wedding bouquet on a chair")],
        "hero_image_3": [("hero-3", "cakecut-wedding_TLBIHPDMKL", "Cutting the wedding cake")],
        "about_image": [("about", "weddingchairs-wedding_SEQ6XOMRLL", "Ceremony chairs with ribbons")],
        "detail_image": [("detail", "wedding-rings_C1ZAW5IMSC", "Wedding rings")],
        "gallery": [
            ("gallery-1", "wedding-couple_YJHZWANTEG", "Exchanging rings"),
            ("gallery-2", "couple-wedding_MMHT9YFRTF", "Couple embracing in a park"),
            ("gallery-3", "wedding-flowers_GJQGLWOMOY", "Bride holding flowers"),
            ("gallery-4", "bride-groom_ZSG4QPA1QE", "Couple dancing in a garden"),
        ],
    },
}


# Polish alt texts (added to the skin's translations map).
PL = {
    'Red house by a lake': 'Czerwony dom nad jeziorem',
    'Room with a fireplace and lake view': 'Pokój z kominkiem i widokiem na jezioro',
    'Double room with a balcony': 'Pokój dwuosobowy z balkonem',
    'Cosy bedroom with wooden walls': 'Przytulna sypialnia z drewnianymi ścianami',
    'Room with a sofa and balcony': 'Pokój z sofą i balkonem',
    'Balcony with a mountain view': 'Balkon z widokiem na góry',
    'Picnic by the lake': 'Piknik nad jeziorem',
    'Lake in the mountains': 'Jezioro w górach',
    'Breakfast with fruit and waffles': 'Śniadanie z owocami i goframi',
    'Wooden cabin in the evening': 'Drewniany domek wieczorem',
    'Boats at a jetty': 'Łodzie przy pomoście',
    'Classic car with an open engine': 'Klasyczne auto z odkrytym silnikiem',
    'Socket wrench set': 'Zestaw kluczy nasadowych',
    'Engine valves close up': 'Zawory silnika z bliska',
    'Jump cables on a car battery': 'Kable rozruchowe na akumulatorze',
    'Tyre tread': 'Bieżnik opony',
    'Spanners': 'Klucze płaskie',
    'Red car after service': 'Czerwone auto po serwisie',
    'Cylinder head of an engine': 'Głowica silnika',
    'Newlyweds on a bench at sunset': 'Nowożeńcy na ławce o zachodzie słońca',
    'Wedding bouquet on a chair': 'Bukiet ślubny na krześle',
    'Cutting the wedding cake': 'Krojenie tortu weselnego',
    'Ceremony chairs with ribbons': 'Krzesła na ceremonię ze wstążkami',
    'Wedding rings': 'Obrączki',
    'Exchanging rings': 'Wymiana obrączek',
    'Couple embracing in a park': 'Para w objęciach w parku',
    'Bride holding flowers': 'Panna młoda z kwiatami',
    'Couple dancing in a garden': 'Para tańcząca w ogrodzie',
    'Construction worker on site': 'Pracownik budowlany na budowie',
    'Finished kitchen interior': 'Wykończone wnętrze kuchni',
    'Wood-fired pizzas and red wine': 'Pizza z pieca opalanego drewnem i czerwone wino',
    'Chef plating dishes in the kitchen': 'Szef kuchni wydaje dania',
    'Cafe counter in the evening': 'Bar kawiarni wieczorem',
    'Cheese and charcuterie board': 'Deska serów i wędlin',
    'Latte with latte art': 'Latte ze wzorem z mleka',
    'Brunch being served': 'Podawanie brunchu',
    'Restaurant table set for dinner': 'Stół w restauracji nakryty do kolacji',
    'Fresh bread, tomatoes and olives': 'Świeże pieczywo, pomidory i oliwki',
    'Relaxing back massage': 'Relaksujący masaż pleców',
    'Doctor talking with a patient': 'Lekarz rozmawia z pacjentem',
    'Medical team at work': 'Zespół medyczny przy pracy',
    'Doctor during a consultation': 'Lekarz podczas konsultacji',
    'Modern beauty salon interior': 'Nowoczesne wnętrze salonu urody',
    'Haircut in progress': 'Strzyżenie włosów',
    'Manicured nails': 'Paznokcie po manicure',
    'Hairdresser cutting hair': 'Fryzjer strzyże włosy',
    'Nail polish bottle': 'Buteleczka lakieru do paznokci',
    'Nail art being painted': 'Malowanie wzorów na paznokciach',
    'Make-up brushes': 'Pędzle do makijażu',
    'Photographer with a camera': 'Fotografka z aparatem',
    'Camera on a desk': 'Aparat na biurku',
    'Waterfall in Iceland': 'Wodospad na Islandii',
    'Mountain lake': 'Górskie jezioro',
    'Country road at sunset': 'Polna droga o zachodzie słońca',
    'Mountains in the fog': 'Góry we mgle',
    'Fjord between mountains': 'Fiord między górami',
    'Rocky coast at sea': 'Skaliste wybrzeże morza',
    'Advisors in a meeting': 'Doradcy podczas spotkania'}


def main(repo, src=None):
    for slug, fields in SAMPLES.items():
        d = os.path.join(repo, "skins", slug)
        path = os.path.join(d, "skin.json")
        with open(path, encoding="utf-8") as fh:
            m = json.load(fh)
        keys = {f["key"]: f["type"] for f in m["fields"]}
        samples, credits = {}, []
        for field, items in fields.items():
            assert keys.get(field) in ("image", "gallery"), (slug, field)
            entries = []
            for key, sid, alt in items:
                rel = f"images/{key}.webp"
                if src and os.path.isfile(os.path.join(src, slug, f"{key}.webp")):
                    os.makedirs(os.path.join(d, "images"), exist_ok=True)
                    shutil.copyfile(os.path.join(src, slug, f"{key}.webp"), os.path.join(d, rel))
                assert os.path.isfile(os.path.join(d, rel)), rel
                entries.append({"file": rel, "alt": alt})
                credits.append(f"{rel}\n  {alt}\n  https://stocksnap.io/photo/{sid.replace("_", "-")}\n")
            samples[field] = entries
        m["samples"] = samples
        tr = m.setdefault("translations", {}).setdefault("pl_PL", {})
        for items in fields.values():
            for _, _, alt in items:
                tr[alt] = PL[alt]
        m["translations"]["pl_PL"] = dict(sorted(tr.items()))
        with open(path, "w", encoding="utf-8") as fh:
            json.dump(m, fh, ensure_ascii=False, indent=1)
            fh.write("\n")
        with open(os.path.join(d, "CREDITS.txt"), "w", encoding="utf-8") as fh:
            fh.write("Sample photos in images/ come from StockSnap.io and are released under the CC0 licence\n"
                     "(https://stocksnap.io/license): free for personal and commercial use, no attribution required.\n"
                     "They were cropped and converted to WebP for this skin.\n\n" + "\n".join(credits))
        print("samples", slug, sum(len(v) for v in samples.values()))


if __name__ == "__main__":
    main(sys.argv[1], sys.argv[2] if len(sys.argv) > 2 else None)
