import re, sys, os, glob
root = sys.argv[1]
plugins = {
    'mod_githubsubmission': ('mod/githubsubmission', ['githubsubmission', 'mod_githubsubmission']),
    'local_githubauth': ('local/githubauth', ['local_githubauth']),
}
def defined(path):
    s = open(path, encoding='utf-8').read()
    return set(re.findall(r"^\$string\['([^']+)'\]", s, re.M))
ok = True
for comp, (d, names) in plugins.items():
    used = set()
    for f in glob.glob(os.path.join(root, '**/*.php'), recursive=True):
        src = open(f, encoding='utf-8').read()
        for m in re.finditer(r"get_string\(\s*'([^']+)'\s*,\s*'([^']+)'", src):
            if m.group(2) in names:
                used.add(m.group(1))
        # moodle_exception('code', 'component')
        for m in re.finditer(r"moodle_exception\(\s*(?:\$e->errorcode|'([^']+)')\s*,\s*'([^']+)'", src):
            if m.group(1) and m.group(2) in names:
                used.add(m.group(1))
        # Error codes returned by helpers and thrown later as moodle_exception.
        if f.startswith(os.path.join(root, d)):
            for m in re.finditer(r"'((?:error|configcheck):[a-z:]+)'", src):
                used.add(m.group(1))
        # Strings referenced by convention (help buttons, privacy metadata, capabilities).
        for m in re.finditer(r"addHelpButton\(\s*'[^']+'\s*,\s*'([^']+)'\s*,\s*'([^']+)'", src):
            if m.group(2) in names:
                used.add(m.group(1)); used.add(m.group(1) + '_help')
        if f.startswith(os.path.join(root, d)):
            for m in re.finditer(r"'(privacy:metadata:[^']+)'", src):
                used.add(m.group(1))
    for lang in ('en', 'fr'):
        langfile = glob.glob(os.path.join(root, d, 'lang', lang, '*.php'))[0]
        have = defined(langfile)
        missing = sorted(used - have)
        if missing:
            ok = False
            print(f'{comp} [{lang}] MISSING:', ', '.join(missing))
    en = defined(glob.glob(os.path.join(root, d, 'lang', 'en', '*.php'))[0])
    fr = defined(glob.glob(os.path.join(root, d, 'lang', 'fr', '*.php'))[0])
    if en ^ fr:
        ok = False
        print(f'{comp} en/fr key mismatch:', sorted(en ^ fr))
    unused = sorted(en - used)
    print(f'{comp}: {len(used)} used, {len(en)} defined; not referenced in PHP: {", ".join(unused)}')
sys.exit(0 if ok else 1)
