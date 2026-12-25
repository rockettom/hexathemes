"""Which HexaAddOns modules each skin uses: read from its layouts and "extras", written as "addons" to skin.json.
The gallery lists them and importing the skin can switch them on (src/Addons.php). Run last, after the layouts.

Usage: python3 -I tools/skins/addons.py <plugin-root>
"""
import glob, json, os, sys

# Widget => module (HexaAddOns: Module::widgets()).
MODULES = {
    "contact-form": "forms", "headline": "headline", "price-list": "pricelist", "share": "share", "marquee": "marquee", "pdf": "pdf", "audio": "audio",
    "form-pro": "formspro", "newsletter": "newsletter", "loop": "loop", "post-field": "loop", "filters": "filters", "live-search": "search",
    "archive-title": "templates", "nav-menu": "header", "site-logo": "header", "products": "woo", "product": "woo", "product-categories": "woo",
    "mini-cart": "woo", "product-gallery": "woo", "product-details": "woo", "shop-products": "woo", "gallery": "gallery", "map": "map",
    "reviews": "reviews", "field": "fields", "field-rows": "fields", "wishlist": "shoplists", "compare": "shoplists", "shop-icon": "shoplists",
    "product-actions": "shoplists", "shipping-bar": "sidecart", "flip": "flip", "lottie": "lottie", "events": "events", "event-details": "events",
    "pay": "payments", "dark-switch": "darkmode",
}
PARTS = {"header": "header", "footer": "header", "card": "loop", "post_single": "templates", "post_archive": "templates", "not_found": "templates",
         "shop_product": "woo", "shop_archive": "woo"}


def used(node, out):
    if isinstance(node, list):
        for n in node:
            used(n, out)
        return
    w = node.get("widget", "")
    if w.startswith("hxa/"):
        out.add(MODULES[w[4:]])
    if node.get("animbg"):
        out.add("backgrounds")
    if node.get("carousel"):
        out.add("carousel")
    used(node.get("children", []), out)


def main(root):
    for path in sorted(glob.glob(os.path.join(root, "skins*", "*", "skin.json"))):
        d = os.path.dirname(path)
        with open(path, encoding="utf-8") as fh:
            m = json.load(fh)
        found = set(m.get("extras", {})) | {PARTS[p["type"]] for p in m.get("parts", [])}
        for f in [os.path.join(d, "layout.json")] + glob.glob(os.path.join(d, "p*", "*.json")):
            with open(f, encoding="utf-8") as fh:
                used(json.load(fh)["root"], found)
        m["addons"] = sorted(found)
        with open(path, "w", encoding="utf-8") as fh:
            json.dump(m, fh, ensure_ascii=False, indent=1)
            fh.write("\n")
        print("add-ons", m["slug"], len(found), " ".join(sorted(found)))


main(sys.argv[1] if len(sys.argv) > 1 else ".")
