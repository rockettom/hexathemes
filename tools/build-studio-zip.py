#!/usr/bin/env python3
"""Build hexastudio-<version>.zip (the private HexaStudio plugin, folder hexastudio/) into the given folder."""
import os, re, sys, zipfile

ROOT = os.path.join(os.path.dirname(os.path.dirname(os.path.abspath(__file__))), 'hexastudio')
OUT = os.path.abspath(sys.argv[1]) if len(sys.argv) > 1 else os.getcwd()
header = open(os.path.join(ROOT, 'hexastudio.php'), encoding='utf-8').read()
version = re.search(r'^\s*\*\s*Version:\s*(\S+)', header, re.M).group(1)
const = re.search(r"define\(\s*'HEXASTUDIO_VERSION',\s*'([^']+)'", header).group(1)
if version != const:
    sys.exit(f'Version mismatch: header {version}, HEXASTUDIO_VERSION {const}')
target = os.path.join(OUT, f'hexastudio-{version}.zip')
with zipfile.ZipFile(target, 'w', zipfile.ZIP_DEFLATED) as z:
    for d, dirs, files in os.walk(ROOT):
        dirs[:] = sorted(x for x in dirs if not x.startswith('.'))
        for f in sorted(files):
            if not f.startswith('.'):
                p = os.path.join(d, f)
                z.write(p, os.path.join('hexastudio', os.path.relpath(p, ROOT)))
print(f'OK  {target}  ({len(zipfile.ZipFile(target).namelist())} files, HexaStudio {version})')
