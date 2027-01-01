#!/usr/bin/env python3
"""Regenerate assets/css/tailwind.jskids.t3.css (JS Kids Mart tenant-3 katha+pant landings).

The subset contains, byte-for-byte, only the rules of
assets/css/tailwind.prod.css whose class selectors are actually used by
the two landings plus components/JS they render (details, reviews,
skirt, hotline, checkout section+components, checkout JS), plus all
class-less preflight rules and the @keyframes those rules reference.
Both tenant-3 landings link it instead of the full sheet (the
link[href*=tailwind] checkout check still matches).

REGENERATE (python3 tools/generate_jskids_landing_tailwind_subset.py) whenever a
class is added/removed in any source file below, or tailwind.prod.css is
rebuilt. A class missing from the subset simply gets no Tailwind rule on
the tenant-3 landing pages (same as a class missing from tailwind.prod.css
itself, e.g. shadow-xs / aspect-[4/3] today).
"""
import gzip
import pathlib
import re

ROOT = pathlib.Path(__file__).resolve().parent.parent
SOURCES = [
    "landing/sukdeb-10pcs-katha-1500.php",
    "landing/jskidsmart-pant-diaper.php",
    "landing/components/sukdeb_10pcs_katha_details_section.php",
    "landing/components/misty_diaper_details_section.php",
    "landing/components/misty_diaper_hotline_cta.php",
    "landing/components/jskidsmart_skirt_diaper_section.php",
    "landing/components/diaper/reviews_slider.php",
    "landing/components/diaper/offer_block_helper.php",
    "includes/sections/checkout_section.php",
    "includes/components/checkout/checkout_products_selector.php",
    "includes/components/checkout/checkout_order_bump_section.php",
    "includes/components/checkout/checkout_customer_form.php",
    "includes/components/checkout/checkout_order_summary.php",
    "assets/js/checkout_calculator.js",
    "assets/js/phone_sanitizer.js",
    "assets/js/anti_fraud.js",
    "assets/js/haptic_feedback_manager.js",
    "assets/js/touch_ripple_engine.js",
    "assets/js/abandoned_cart_beacon.js",
]
# JS-toggled classes whose elements may not render on offers (cart drawer):
SAFELIST = {"hidden", "translate-x-full", "block", "selected", "active", "hide", "flex", "grid", "opacity-0", "opacity-100", "pointer-events-none"}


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

    subset = "".join(process(parse_rules(css)))
    # Only the @keyframes actually referenced by kept rules:
    for name, raw in keyframes.items():
        if re.search(r"animation:[^;}]*\b" + re.escape(name) + r"\b", subset):
            subset += raw
    header = (
        "/* GENERATED by tools/generate_jskids_landing_tailwind_subset.py — do not edit.\n"
        "   Tenant-3 katha+pant landing subset of tailwind.prod.css (used classes only +\n"
        "   preflight). Regenerate when offers/header/footer/mobile-nav/\n"
        "   lang-switcher/whatsapp-widget/storefront.js/i18n.js classes change. */\n"
    )
    out_path = ROOT / "assets/css/tailwind.jskids.t3.css"
    out_path.write_text(header + subset)
    missing = sorted(classes - kept_classes)
    print(f"classes used: {len(classes)}, with rules kept: {len(kept_classes)}")
    print(f"subset: {len(header + subset)} bytes, gzip {len(gzip.compress((header + subset).encode()))}")
    print(f"full:   {len(css)} bytes, gzip {len(gzip.compress(css.encode()))}")
    print("used but no rule in tailwind.prod.css (unchanged behaviour):", missing)


if __name__ == "__main__":
    main()
