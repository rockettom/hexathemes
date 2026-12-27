"""Skin studio files from WordPress (HexaStudio > Skórki > Pobierz zmiany) into the repository.

    python3 tools/skins/studio.py import <hexathemes-studio-....json>   # split into tools/skins/overrides/
    python3 tools/skins/skins.py .                                      # regenerate (applies the overrides)

overrides/<slug>.json         saved page layout (HexaStudio: default version of the skin), used by dsl.write()
overrides/<slug>.studio.json  studio settings, applied by apply() after the skins are generated
                              (mirror of HexaStudio\\Patch::apply() / apply_layout() in PHP)
overrides/<slug>/pages/*.json, overrides/<slug>/parts/*.json  saved other pages, header, footer, templates (apply())
"""
import json, os, sys

HERE = os.path.dirname(os.path.abspath(__file__))
OVERRIDES = os.path.join(HERE, "overrides")


def _load(path):
    with open(path, encoding="utf-8") as f:
        return json.load(f)


def _dump(path, data):
    with open(path, "w", encoding="utf-8") as f:
        json.dump(data, f, ensure_ascii=False, indent=1)
        f.write("\n")


def section_name(n, i):
    name = (n.get("name") or "").strip() if isinstance(n, dict) else ""
    return name or f"#{i + 1}"


def apply_manifest(m, patch):
    p = patch.get("skin") or {}
    tr = dict((m.get("translations") or {}).get("pl_PL") or {})
    for k in ("name", "description", "version", "tier", "template", "page_type"):
        if isinstance(p.get(k), str) and p[k]:
            m[k] = p[k]
    for k in ("name", "description"):
        if p.get(k + "_pl"):
            tr[m[k]] = p[k + "_pl"]
    if isinstance(p.get("requires"), list):
        m["requires"] = []
        for r in p["requires"]:
            m["requires"].append({"name": r.get("name", ""), "slug": r.get("slug", ""), "file": r.get("file", ""),
                                  "required": r.get("level") == "required", "level": r.get("level", "recommended"),
                                  "reason": r.get("reason", "")})
            if r.get("reason_pl") and r.get("reason"):
                tr[r["reason"]] = r["reason_pl"]
    for k in ("fonts", "type"):
        if isinstance(p.get(k), dict):
            m[k] = p[k]
    for key, val in (p.get("defaults") or {}).items():
        for f in m.get("fields", []):
            if f.get("key") == key:
                f["default"] = str(val)
    if tr:
        m.setdefault("translations", {})["pl_PL"] = dict(sorted(tr.items()))
    return m


def apply_layout(layout, patch):
    s = patch.get("sections")
    if not isinstance(s, dict):
        return layout
    order = [str(x) for x in s.get("order") or []]
    hidden = {str(x) for x in s.get("hidden") or []}
    nodes = []
    for i, n in enumerate(layout["root"]):
        name = section_name(n, i)
        if name not in hidden:
            nodes.append((order.index(name) if name in order else 1000 + i, i, n))
    layout["root"] = [n for _, _, n in sorted(nodes, key=lambda t: (t[0], t[1]))]
    return layout


def apply(repo):
    """Apply overrides/<slug>.studio.json to the generated skins (a "pro" tier keeps the skin out of the Free ZIP)."""
    if not os.path.isdir(OVERRIDES):
        return
    for fn in sorted(os.listdir(OVERRIDES)):
        if not fn.endswith(".studio.json"):
            continue
        slug = fn[: -len(".studio.json")]
        patch = _load(os.path.join(OVERRIDES, fn))
        src = next((os.path.join(repo, d, slug) for d in ("skins", "skins-pro") if os.path.isdir(os.path.join(repo, d, slug))), None)
        assert src, ("no skin folder for", slug)
        m = apply_manifest(_load(os.path.join(src, "skin.json")), patch)
        _dump(os.path.join(src, "skin.json"), m)
        _dump(os.path.join(src, "layout.json"), apply_layout(_load(os.path.join(src, "layout.json")), patch))
        print("studio", slug, m.get("tier", "free"))
    # Saved versions of other pages and parts (overrides/<slug>/pages/<name>.json, overrides/<slug>/parts/<name>.json).
    for slug in sorted(os.listdir(OVERRIDES)):
        own = os.path.join(OVERRIDES, slug)
        if not os.path.isdir(own):
            continue
        src = next((os.path.join(repo, d, slug) for d in ("skins", "skins-pro") if os.path.isdir(os.path.join(repo, d, slug))), None)
        if not src:
            continue  # a PRO skin in the Free repository
        for sub in ("pages", "parts"):
            for fn in sorted(os.listdir(os.path.join(own, sub))) if os.path.isdir(os.path.join(own, sub)) else []:
                target = os.path.join(src, sub, fn)
                assert os.path.exists(target), ("no such file in the skin", slug, sub, fn)
                data = _load(os.path.join(own, sub, fn))
                _dump(target, {"version": data.get("version", 2), "root": data["root"]})
                print("override", slug, sub + "/" + fn)


def import_file(path):
    data = _load(path)
    assert data.get("hexathemes_studio") == 1, "not a HexaThemes skin studio file"
    os.makedirs(OVERRIDES, exist_ok=True)
    for slug, entry in (data.get("skins") or {}).items():
        assert slug.replace("-", "").isalnum(), slug
        if entry.get("patch"):
            _dump(os.path.join(OVERRIDES, slug + ".studio.json"), entry["patch"])
            print("settings", slug)
        if entry.get("layout"):
            _dump(os.path.join(OVERRIDES, slug + ".json"), {"version": entry["layout"].get("version", 2), "root": entry["layout"]["root"]})
            print("layout  ", slug)
        for name, layout in (entry.get("files") or {}).items():
            sub, _, fn = name.partition("/")
            assert sub in ("pages", "parts") and fn.endswith(".json") and fn[:-5].replace("-", "").isalnum(), name
            os.makedirs(os.path.join(OVERRIDES, slug, sub), exist_ok=True)
            _dump(os.path.join(OVERRIDES, slug, sub, fn), {"version": layout.get("version", 2), "root": layout["root"]})
            print("layout  ", slug, name)


if __name__ == "__main__":
    if len(sys.argv) == 3 and sys.argv[1] == "import":
        import_file(sys.argv[2])
    else:
        print(__doc__)
