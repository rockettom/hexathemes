#!/usr/bin/env python3
"""Check every skin before it ships (run in CI and before a release).

    python3 -I tools/validate-skins.py <plugin-folder> [--builder <hexabuilder-folder>]

Checks each skins/<slug>/ and skins-pro/<slug>/ folder:
  - skin.json and layout.json are valid JSON with the expected structure
  - field keys are unique, field types and groups are known, selects have options
  - every {{token}} and every "$if" / "$unless" in the layout names a field or a built-in token
  - node ids are unique, nodes are containers or widgets
  - sample photos, the thumbnail and CREDITS.txt exist; fonts exist in fonts/
  - with --builder: every widget exists in HexaBuilder (Free skins: Free widgets only)
    and every icon exists in HexaBuilder's icon sets (built-in and Lucide)

Exits with 1 and a list of problems if anything is wrong. Warnings do not fail the run.
"""
import json
import os
import re
import sys

FIELD_TYPES = {'text', 'textarea', 'image', 'gallery', 'color', 'url', 'number', 'select', 'email', 'tel'}
# Built-in tokens, see src/Builder.php values().
BUILTIN_TOKENS = {'year', 'phone_href', 'home_url', 'logo_href', 'address_q', 'color_accent_light'}
TOKEN = re.compile(r'\{\{([a-z0-9_]+)\}\}')
LAYOUT_TOKEN_CHARS = re.compile(r'\{\{(?![a-z0-9_]+\}\})')  # "{{" that does not start a valid token


def load_json(path, problems):
    try:
        with open(path, encoding='utf-8') as f:
            return json.load(f)
    except FileNotFoundError:
        problems.append(f'missing {path}')
    except json.JSONDecodeError as e:
        problems.append(f'{path}: invalid JSON ({e})')
    return None


def builder_catalog(builder):
    """Widget ids (free / pro) and icon keys from a HexaBuilder folder."""
    widgets = {'free': set(), 'pro': set()}
    for tier, sub in (('free', 'Free'), ('pro', 'Pro')):
        folder = os.path.join(builder, 'src', 'Widgets', sub)
        if not os.path.isdir(folder):
            continue
        for name in sorted(os.listdir(folder)):
            if name.endswith('.php'):
                with open(os.path.join(folder, name), encoding='utf-8') as f:
                    m = re.search(r"function id\(\)\s*:\s*string\s*\{\s*return\s*'([^']+)'", f.read())
                if m:
                    widgets[tier].add(m.group(1))
    icons = set()
    with open(os.path.join(builder, 'src', 'Widgets', 'Icons.php'), encoding='utf-8') as f:
        src = f.read()
    block = re.search(r'const PATHS = array\((.*?)\n\t\);', src, re.S)
    if block:
        icons |= set(re.findall(r"^\t\t'([a-z0-9-]+)'\s*=>", block.group(1), re.M))
    lucide = os.path.join(builder, 'assets', 'icons', 'lucide.php')
    if os.path.isfile(lucide):
        with open(lucide, encoding='utf-8') as f:
            icons |= {'lucide:' + k for k in re.findall(r"^\t'([a-z0-9-]+)'\s*=>", f.read(), re.M)}
    return widgets, icons


def walk(nodes, visit, path='root'):
    for i, node in enumerate(nodes if isinstance(nodes, list) else []):
        here = f'{path}[{i}]'
        visit(node, here)
        if isinstance(node, dict):
            walk(node.get('children', []), visit, here + '.children')


def strings(value):
    if isinstance(value, str):
        yield value
    elif isinstance(value, dict):
        for v in value.values():
            yield from strings(v)
    elif isinstance(value, list):
        for v in value:
            yield from strings(v)


def icon_values(value):
    """Values of "icon" keys anywhere in widget data (icon widget, icon list items, ...)."""
    if isinstance(value, dict):
        for k, v in value.items():
            if k == 'icon' and isinstance(v, str):
                yield v
            else:
                yield from icon_values(v)
    elif isinstance(value, list):
        for v in value:
            yield from icon_values(v)


def check_skin(root, rel, catalog, fonts):
    problems, warnings = [], []
    folder = os.path.join(root, rel)
    slug = os.path.basename(rel)
    p = lambda msg: problems.append(f'{rel}: {msg}')  # noqa: E731
    w = lambda msg: warnings.append(f'{rel}: {msg}')  # noqa: E731

    skin = load_json(os.path.join(folder, 'skin.json'), problems)
    layout = load_json(os.path.join(folder, 'layout.json'), problems)
    if not isinstance(skin, dict) or not isinstance(layout, dict):
        return problems, warnings

    # Manifest.
    if skin.get('slug') != slug:
        p(f'skin.json slug "{skin.get("slug")}" does not match the folder name')
    for key in ('name', 'version', 'description'):
        if not str(skin.get(key, '')).strip():
            p(f'skin.json has no {key}')
    if skin.get('template', 'canvas') not in ('canvas', 'wide'):
        p(f'unknown template "{skin.get("template")}"')
    tier = 'pro' if skin.get('tier') == 'pro' or rel.startswith('skins-pro') else 'free'
    groups = {g.get('id') for g in skin.get('groups', []) if isinstance(g, dict)}

    fields = {}
    for f in skin.get('fields', []):
        key = f.get('key') if isinstance(f, dict) else None
        if not key or not re.fullmatch(r'[a-z0-9_]+', key):
            p(f'field with an invalid key: {f!r}'[:200])
            continue
        if key in fields:
            p(f'duplicate field key "{key}"')
        fields[key] = f
        if f.get('type') not in FIELD_TYPES:
            p(f'field "{key}": unknown type "{f.get("type")}"')
        if groups and f.get('group') not in groups:
            p(f'field "{key}": unknown group "{f.get("group")}"')
        if f.get('type') == 'select' and not f.get('options'):
            p(f'field "{key}": select without options')
        if not str(f.get('label', '')).strip():
            p(f'field "{key}": no label')

    for r in skin.get('requires', []):
        for k in ('name', 'slug', 'file'):
            if not r.get(k):
                p(f'requires entry without "{k}": {r!r}'[:200])

    # Layout.
    known = set(fields) | BUILTIN_TOKENS | {k + '_url' for k, f in fields.items() if f.get('type') == 'image'}
    if layout.get('version') != 2 or not isinstance(layout.get('root'), list) or not layout['root']:
        p('layout.json must have "version": 2 and a non-empty "root" list')
    ids = set()

    def visit(node, where):
        if not isinstance(node, dict):
            p(f'{where}: node is not an object')
            return
        nid = node.get('id')
        if not nid:
            p(f'{where}: node without id')
        elif nid in ids:
            p(f'{where}: duplicate node id "{nid}"')
        ids.add(nid)
        kind = node.get('type')
        for cond in ('$if', '$unless'):
            if cond in node and node[cond] not in known:
                p(f'{where} ({nid}): {cond} "{node[cond]}" is not a field')
        if kind == 'widget':
            wid = node.get('widget', '')
            if catalog:
                allowed = catalog[0]['free'] | (catalog[0]['pro'] if tier == 'pro' else set())
                if wid not in allowed:
                    where_from = 'HexaBuilder' if tier == 'pro' else 'HexaBuilder Free'
                    if tier == 'pro' and not catalog[0]['pro']:
                        w(f'{where} ({nid}): cannot check "{wid}" (no PRO widgets in --builder)')
                    else:
                        p(f'{where} ({nid}): widget "{wid}" does not exist in {where_from}')
                for icon in icon_values(node.get('data', {})):
                    if icon and not TOKEN.fullmatch(icon) and icon not in catalog[1]:
                        p(f'{where} ({nid}): unknown icon "{icon}"')
            if node.get('children'):
                p(f'{where} ({nid}): a widget cannot have children')
        elif kind != 'container':
            p(f'{where} ({nid}): unknown node type "{kind}"')
        for s in strings({k: v for k, v in node.items() if k != 'children'}):
            for token in TOKEN.findall(s):
                if token not in known:
                    p(f'{where} ({nid}): unknown token {{{{{token}}}}}')
            if LAYOUT_TOKEN_CHARS.search(s):
                p(f'{where} ({nid}): broken token in "{s[:60]}"')

    walk(layout.get('root', []), visit)

    # Files.
    if not any(os.path.isfile(os.path.join(folder, 'thumbnail.' + e)) for e in ('webp', 'jpg', 'png')):
        p('no thumbnail (thumbnail.webp / .jpg / .png)')
    samples = skin.get('samples', {})
    used = set()
    for key, items in samples.items():
        if key not in fields or fields[key].get('type') not in ('image', 'gallery'):
            p(f'samples: "{key}" is not an image or gallery field')
        for item in items:
            file = item.get('file', '')
            used.add(os.path.normpath(file))
            if not os.path.isfile(os.path.join(folder, file)):
                p(f'samples: missing file {file}')
            if not str(item.get('alt', '')).strip():
                p(f'samples: {file} has no alt text')
    if samples and not os.path.isfile(os.path.join(folder, 'CREDITS.txt')):
        p('sample photos without CREDITS.txt')
    images = os.path.join(folder, 'images')
    if os.path.isdir(images):
        for name in sorted(os.listdir(images)):
            if os.path.normpath(os.path.join('images', name)) not in used:
                w(f'images/{name} is not used in "samples"')
    for role, fid in (skin.get('fonts') or {}).items():
        if fid not in fonts:
            p(f'font {role} "{fid}" is not in fonts/fonts.json')
        elif not os.path.isfile(os.path.join(root, 'fonts', fid, 'font.css')):
            p(f'font {role} "{fid}": missing fonts/{fid}/font.css')
        else:
            for file in fonts[fid].get('preload', []):
                if not os.path.isfile(os.path.join(root, 'fonts', fid, file)):
                    p(f'font {role} "{fid}": missing fonts/{fid}/{file}')
    return problems, warnings


def main(argv):
    if len(argv) < 2:
        sys.exit(__doc__)
    root = argv[1]
    catalog = None
    if '--builder' in argv:
        catalog = builder_catalog(argv[argv.index('--builder') + 1])
        if not catalog[0]['free'] or not catalog[1]:
            sys.exit('--builder: no widgets or icons found, is it a HexaBuilder folder?')
    fonts = {}
    if os.path.isfile(os.path.join(root, 'fonts', 'fonts.json')):
        with open(os.path.join(root, 'fonts', 'fonts.json'), encoding='utf-8') as f:
            fonts = json.load(f)

    problems, warnings, count = [], [], 0
    for base in ('skins', 'skins-pro'):
        folder = os.path.join(root, base)
        if not os.path.isdir(folder):
            continue
        for slug in sorted(os.listdir(folder)):
            if os.path.isdir(os.path.join(folder, slug)):
                count += 1
                pr, wr = check_skin(root, f'{base}/{slug}', catalog, fonts)
                problems += pr
                warnings += wr

    for msg in warnings:
        print('WARNING ' + msg)
    if not count:
        problems.append('no skins found')
    if problems:
        print(f'FAILED: {len(problems)} problem(s) in {count} skin(s)')
        for msg in problems:
            print('  ' + msg)
        return 1
    note = '' if catalog else ' (widgets and icons not checked: no --builder)'
    print(f'OK  {count} skin(s) valid{note}')
    return 0


if __name__ == '__main__':
    sys.exit(main(sys.argv))
