#!/usr/bin/env python3
"""Regenerate assets/css/tailwind.offers.t2.css (mistyrani tenant-2 offers).

The subset contains, byte-for-byte, only the rules of
assets/css/tailwind.prod.css whose class selectors are actually used by
offers.php plus the components/JS it renders (header, footer, mobile nav,
lang switcher, WhatsApp widget, storefront.js, i18n.js), plus all
class-less preflight rules and the @keyframes those rules reference.
offers.php inlines it for tenant 2 only and falls back to the full
tailwind.prod.css link if the subset file is missing or looks wrong.

REGENERATE (python3 tools/generate_offers_tailwind_subset.py) whenever a
class is added/removed in any source file below, or tailwind.prod.css is
rebuilt. A class missing from the subset simply gets no Tailwind rule on
the tenant-2 offers page (same as a class missing from tailwind.prod.css
itself, e.g. shadow-xs today).

EXTRA_RULES below are the exception: utilities the offers markup uses
that tailwind.prod.css never contained, appended verbatim so the
tenant-2 page renders as designed. from/via/to-neutral-* are the hero
gradient stops — without them bg-gradient-to-r references an undefined
--tw-gradient-stops, the hero background is transparent and its white
text is unreadable (this predates the subset; the full sheet has the
same hole, so other tenants are unchanged by design). aspect-[4/3]
pins the card image box ratio before the photo loads. Values are the
standard Tailwind neutral palette (800 #262626, 900 #171717, matching
text-neutral-800/900 in tailwind.prod.css) in the same variable shape
the sheet's other from/via/to rules use. If tailwind.prod.css is ever
rebuilt with these utilities, drop them from EXTRA_RULES.
"""
import gzip
import pathlib
import re

ROOT = pathlib.Path(__file__).resolve().parent.parent
SOURCES = [
    "offers.php",
    "includes/components/header.php",
    "includes/components/footer.php",
    "includes/components/mobile_nav.php",
    "includes/components/lang_switcher.php",
    "includes/components/whatsapp_floating_widget.php",
    "assets/js/storefront.js",
    "assets/js/i18n.js",
    "assets/js/anti_fraud.js",
]
# JS-toggled classes whose elements may not render on offers (cart drawer):
SAFELIST = {"hidden", "translate-x-full", "block"}
# Used by offers markup but absent from tailwind.prod.css (see docstring):
EXTRA_RULES = (
    ".from-neutral-900{--tw-gradient-from:#171717;--tw-gradient-to:rgb(23 23 23/0);"
    "--tw-gradient-stops:var(--tw-gradient-from),var(--tw-gradient-to)}"
    ".via-neutral-800{--tw-gradient-to:rgb(38 38 38/0);"
    "--tw-gradient-stops:var(--tw-gradient-from),#262626 var(--tw-gradient-via-position),var(--tw-gradient-to)}"
    ".to-neutral-900{--tw-gradient-to:#171717}"
    ".aspect-\\[4\\/3\\]{aspect-ratio:4/3}"
)


def used_classes() -> set:
    classes = set(SAFELIST)
    for rel in SOURCES:
        text = (ROOT / rel).read_text(errors="ignore")
        for m in re.finditer(r'class(?:Name)?\s*=\s*(["\'`])(.*?)\1', text, re.S):
            body = m.group(2)
            # Quoted strings inside PHP/JS ternaries embedded in the attr:
            for q in re.findall(r"'([^']+)'", body):
                classes.update(q.split())
            body = re.sub(r"<\?.*?\?>", " ", body, flags=re.S)
            body = re.sub(r"\$\{[^}]*\}", " ", body)
            for tok in body.split():
                if tok and not tok.startswith("$"):
                    classes.add(tok)
        for m in re.finditer(r"classList\.(?:toggle|add|remove)\('([^']+)'", text):
            classes.add(m.group(1))
        for line in text.splitlines():
            if "className" in line:
                for q in re.findall(r"'([^']+)'", line):
                    classes.update(q.split())
    return classes


def parse_rules(css: str):
    rules, i, n = [], 0, len(css)
    while i < n:
        j = css.find("{", i)
        if j < 0:
            break
        pre = css[i:j].strip()
        depth, k = 1, j + 1
        while k < n and depth:
            if css[k] == "{":
                depth += 1
            elif css[k] == "}":
                depth -= 1
            k += 1
        rules.append((pre, css[j + 1 : k - 1], css[i:k]))
        i = k
    return rules


def escape(cls: str) -> str:
    return "." + re.sub(r"([^a-zA-Z0-9_-])", r"\\\1", cls)


def main() -> None:
    css = (ROOT / "assets/css/tailwind.prod.css").read_text()
    classes = used_classes()
    escaped = {escape(c): c for c in classes}
    kept_classes = set()
    keyframes = {}

    def process(rules):
        out = []
        for pre, body, raw in rules:
            if pre.startswith(("@media", "@supports")):
                inner = process(parse_rules(body))
                if inner:
                    out.append(pre + "{" + "".join(inner) + "}")
            elif pre.startswith("@keyframes"):
                keyframes[pre.split()[-1]] = raw
            elif pre.startswith("@"):
                out.append(raw)
            else:
                sels, depth, cur = [], 0, ""
                for ch in pre:
                    if ch in "([":
                        depth += 1
                    elif ch in ")]":
                        depth -= 1
                    if ch == "," and depth == 0:
                        sels.append(cur)
                        cur = ""
                    else:
                        cur += ch
                sels.append(cur)
                keep = []
                for sel in sels:
                    sel = sel.strip()
                    toks = re.findall(r"\.(?:\\.|[a-zA-Z0-9_-])+", sel)
                    if not toks:
                        keep.append(sel)  # preflight / element rules
                    elif all(t in escaped for t in toks):
                        keep.append(sel)
                        kept_classes.update(escaped[t] for t in toks)
                if keep:
                    out.append(",".join(keep) + "{" + body + "}")
        return out

    subset = "".join(process(parse_rules(css))) + EXTRA_RULES
    # Only the @keyframes actually referenced by kept rules:
    for name, raw in keyframes.items():
        if re.search(r"animation:[^;}]*\b" + re.escape(name) + r"\b", subset):
            subset += raw
    header = (
        "/* GENERATED by tools/generate_offers_tailwind_subset.py — do not edit.\n"
        "   Tenant-2 offers subset of tailwind.prod.css (used classes only +\n"
        "   preflight). Regenerate when offers/header/footer/mobile-nav/\n"
        "   lang-switcher/whatsapp-widget/storefront.js/i18n.js classes change. */\n"
    )
    out_path = ROOT / "assets/css/tailwind.offers.t2.css"
    out_path.write_text(header + subset)
    extra_covered = {"from-neutral-900", "via-neutral-800", "to-neutral-900", "aspect-[4/3]"}
    missing = sorted(classes - kept_classes - extra_covered)
    print(f"classes used: {len(classes)}, with rules kept: {len(kept_classes)}")
    print(f"subset: {len(header + subset)} bytes, gzip {len(gzip.compress((header + subset).encode()))}")
    print(f"full:   {len(css)} bytes, gzip {len(gzip.compress(css.encode()))}")
    print("used but no rule in tailwind.prod.css (unchanged behaviour):", missing)


if __name__ == "__main__":
    main()
