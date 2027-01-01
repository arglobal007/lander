#!/usr/bin/env python3
"""Regenerate assets/css/tailwind.katha.t2.css (mistyrani tenant-2 katha landing).

The subset contains, byte-for-byte, only the rules of
assets/css/tailwind.prod.css (219KB render-blocking) whose class
selectors can occur on landing/misty-10pcs-katha-1500.php plus every
component/JS file that page renders (details section, checkout
section + its four components, checkout state helper, and all JS the
checkout/page loads), plus all class-less preflight rules and the
@keyframes those rules reference.

Candidate extraction is deliberately a SUPERSET: every whitespace /
quote-delimited token in every source file is a candidate, not just
class="..." attributes. That covers PHP variables holding class lists
($gridClass, $cardBorder, $premSelected, badge_class), JS innerHTML
templates (size/color swatch options, bump summary lines), classList
toggles (selected, hidden, opacity-0, scale-95, translate-y-full,
error rings) and className assignments (phone feedback). A token only
keeps a rule if tailwind.prod.css actually has that class selector,
so false positives cost a few bytes, never a missing style.

The landing links the subset as an external stylesheet whose href
contains "tailwind" on purpose: checkout_section.php injects the
full tailwind.prod.css at runtime if no link[href*="tailwind"]
exists, which would undo the subset. If the subset file is missing
or looks wrong, the landing falls back to the full sheet link.

REGENERATE (python3 tools/generate_katha_tailwind_subset.py) whenever
a class is added/removed in any source file below, or
tailwind.prod.css is rebuilt. A class missing from the subset simply
gets no Tailwind rule on this page (same as a class missing from
tailwind.prod.css itself, e.g. shadow-xs / font-heading today).

EXTRA_RULES below are the exception: utilities this page uses that
tailwind.prod.css never contained (audit 2027-01-01: 511 class
tokens across the sources, 405 with a rule in the subset, 0 with a
rule in the full sheet but missing from the subset, the rest absent
from the full sheet too — arbitrary hex colours like bg-[#E11D48],
gradient stops, shadow-xs, aspect-[4/3], even pb-14). Whether the
live sheet is this same file (those utilities simply do nothing
today) or a fuller build that was never committed, appending the
exact Tailwind v3 values the class names specify renders the page
as designed either way; palette values were verified against
tailwind.prod.css itself. font-heading and xs:inline are left
alone (no deterministic value), as are fa-* (inline Font Awesome
subset) and the page's own custom classes. If tailwind.prod.css is
ever rebuilt with these utilities, drop them from EXTRA_RULES.
"""
import gzip
import pathlib
import re

ROOT = pathlib.Path(__file__).resolve().parent.parent
SOURCES = [
    "landing/misty-10pcs-katha-1500.php",
    "landing/components/misty_10pcs_katha_details_section.php",
    "includes/sections/checkout_section.php",
    "includes/components/checkout/checkout_products_selector.php",
    "includes/components/checkout/checkout_order_bump_section.php",
    "includes/components/checkout/checkout_customer_form.php",
    "includes/components/checkout/checkout_order_summary.php",
    "includes/helpers/checkout_state_helper.php",
    "assets/js/checkout_calculator.js",
    "assets/js/phone_sanitizer.js",
    "assets/js/modules/checkout_pixel_tracker.js",
    "assets/js/abandoned_cart_beacon.js",
    "assets/js/anti_fraud.js",
    "assets/js/haptic_feedback_manager.js",
    "assets/js/crystal_audio_synthesizer.js",
    "assets/js/touch_ripple_engine.js",
    "assets/js/error_radar_beacon.js",
    "assets/js/brand_icon_engine.js",
]
# JS-toggled state classes (also present in sources; belt and braces):
SAFELIST = {
    "hidden", "block", "flex", "grid", "selected", "active",
    "translate-y-full", "opacity-0", "opacity-100", "scale-95",
    "pointer-events-none", "cursor-not-allowed",
}
# Used by the markup but absent from tailwind.prod.css (see docstring).
# Values are the standard Tailwind v3 ones the class names specify.
EXTRA_RULES = (
    ".aspect-\\[4\\/3\\]{aspect-ratio:4/3}"
    ".aspect-\\[3\\/4\\]{aspect-ratio:3/4}"
    # Arbitrary hex colours (brand rose / amber tints):
    ".bg-\\[\\#E11D48\\]{--tw-bg-opacity:1;background-color:rgb(225 29 72/var(--tw-bg-opacity,1))}"
    ".bg-\\[\\#F9FAFB\\]{--tw-bg-opacity:1;background-color:rgb(249 250 251/var(--tw-bg-opacity,1))}"
    ".bg-\\[\\#FEF3C7\\]{--tw-bg-opacity:1;background-color:rgb(254 243 199/var(--tw-bg-opacity,1))}"
    ".bg-\\[\\#FFFBEB\\]{--tw-bg-opacity:1;background-color:rgb(255 251 235/var(--tw-bg-opacity,1))}"
    ".bg-\\[\\#FFE4E6\\]{--tw-bg-opacity:1;background-color:rgb(255 228 230/var(--tw-bg-opacity,1))}"
    ".text-\\[\\#D97706\\]{--tw-text-opacity:1;color:rgb(217 119 6/var(--tw-text-opacity,1))}"
    ".text-\\[\\#E11D48\\]{--tw-text-opacity:1;color:rgb(225 29 72/var(--tw-text-opacity,1))}"
    ".border-\\[\\#E11D48\\]\\/20{border-color:rgba(225,29,72,.2)}"
    ".border-\\[\\#FDE68A\\]{--tw-border-opacity:1;border-color:rgb(253 230 138/var(--tw-border-opacity,1))}"
    ".border-\\[\\#FEF3C7\\]{--tw-border-opacity:1;border-color:rgb(254 243 199/var(--tw-border-opacity,1))}"
    # Palette colours with opacity / missing plain variants:
    ".bg-orange-100\\/90{background-color:rgba(255,237,213,.9)}"
    ".border-amber-400\\/90{border-color:rgba(251,191,36,.9)}"
    ".border-purple-200\\/90{border-color:rgba(233,213,255,.9)}"
    ".border-purple-400{--tw-border-opacity:1;border-color:rgb(192 132 252/var(--tw-border-opacity,1))}"
    ".border-purple-600{--tw-border-opacity:1;border-color:rgb(147 51 234/var(--tw-border-opacity,1))}"
    ".hover\\:bg-black\\/80:hover{background-color:rgba(0,0,0,.8)}"
    ".hover\\:bg-orange-200\\/90:hover{background-color:rgba(254,215,170,.9)}"
    ".hover\\:bg-orange-50\\/60:hover{background-color:rgba(255,247,237,.6)}"
    ".hover\\:border-purple-600:hover{--tw-border-opacity:1;border-color:rgb(147 51 234/var(--tw-border-opacity,1))}"
    ".hover\\:border-\\[var\\(--primary-color\\)\\]\\/60:hover{border-color:color-mix(in srgb,var(--primary-color) 60%,transparent)}"
    ".ring-purple-100{--tw-ring-opacity:1;--tw-ring-color:rgb(243 232 255/var(--tw-ring-opacity,1))}"
    ".ring-red-400{--tw-ring-opacity:1;--tw-ring-color:rgb(248 113 113/var(--tw-ring-opacity,1))}"
    ".accent-orange-500{accent-color:#f97316}"
    # Gradient stops the sheet lacks (same variable shape as its own):
    ".from-purple-50\\/90{--tw-gradient-from:rgba(250,245,255,.9);--tw-gradient-to:rgba(250,245,255,0);--tw-gradient-stops:var(--tw-gradient-from),var(--tw-gradient-to)}"
    ".via-indigo-50\\/50{--tw-gradient-to:rgba(238,242,255,0);--tw-gradient-stops:var(--tw-gradient-from),rgba(238,242,255,.5) var(--tw-gradient-via-position),var(--tw-gradient-to)}"
    ".via-orange-50\\/50{--tw-gradient-to:rgba(255,247,237,0);--tw-gradient-stops:var(--tw-gradient-from),rgba(255,247,237,.5) var(--tw-gradient-via-position),var(--tw-gradient-to)}"
    ".via-rose-50{--tw-gradient-to:rgba(255,241,242,0);--tw-gradient-stops:var(--tw-gradient-from),#fff1f2 var(--tw-gradient-via-position),var(--tw-gradient-to)}"
    ".to-amber-50\\/40{--tw-gradient-to:rgba(255,251,235,.4)}"
    ".to-amber-50\\/80{--tw-gradient-to:rgba(255,251,235,.8)}"
    ".from-purple-700{--tw-gradient-from:#7e22ce;--tw-gradient-to:rgba(126,34,206,0);--tw-gradient-stops:var(--tw-gradient-from),var(--tw-gradient-to)}"
    ".via-indigo-700{--tw-gradient-to:rgba(67,56,202,0);--tw-gradient-stops:var(--tw-gradient-from),#4338ca var(--tw-gradient-via-position),var(--tw-gradient-to)}"
    ".to-purple-800{--tw-gradient-to:#6b21a8}"
    # Spacing / sizing the sheet lacks:
    ".bottom-1{bottom:.25rem}.pb-14{padding-bottom:3.5rem}.pt-14{padding-top:3.5rem}"
    ".py-0\\.2{padding-top:.05rem;padding-bottom:.05rem}"
    ".w-18{width:4.5rem}.h-18{height:4.5rem}"
    ".min-w-\\[76px\\]{min-width:76px}.text-\\[8\\.5px\\]{font-size:8.5px}"
    # Effects:
    ".shadow-xs{--tw-shadow:0 1px 2px 0 rgba(0,0,0,.05);--tw-shadow-colored:0 1px 2px 0 var(--tw-shadow-color);box-shadow:var(--tw-ring-offset-shadow,0 0 #0000),var(--tw-ring-shadow,0 0 #0000),var(--tw-shadow)}"
    ".shadow-2xs{--tw-shadow:0 1px rgba(0,0,0,.05);--tw-shadow-colored:0 1px var(--tw-shadow-color);box-shadow:var(--tw-ring-offset-shadow,0 0 #0000),var(--tw-ring-shadow,0 0 #0000),var(--tw-shadow)}"
    ".shadow-\\[0_-5px_15px_rgba\\(0\\,0\\,0\\,0\\.1\\)\\]{--tw-shadow:0 -5px 15px rgba(0,0,0,.1);--tw-shadow-colored:0 -5px 15px var(--tw-shadow-color);box-shadow:var(--tw-ring-offset-shadow,0 0 #0000),var(--tw-ring-shadow,0 0 #0000),var(--tw-shadow)}"
    ".shadow-\\[0_8px_30px_rgb\\(0\\,0\\,0\\,0\\.08\\)\\]{--tw-shadow:0 8px 30px rgba(0,0,0,.08);--tw-shadow-colored:0 8px 30px var(--tw-shadow-color);box-shadow:var(--tw-ring-offset-shadow,0 0 #0000),var(--tw-ring-shadow,0 0 #0000),var(--tw-shadow)}"
    ".backdrop-blur-xs{-webkit-backdrop-filter:blur(4px);backdrop-filter:blur(4px)}"
    # State variants (JS-rendered size pills, form focus):
    ".has-\\[\\:checked\\]\\:bg-orange-500:has(:checked){--tw-bg-opacity:1;background-color:rgb(249 115 22/var(--tw-bg-opacity,1))}"
    ".has-\\[\\:checked\\]\\:border-orange-500:has(:checked){--tw-border-opacity:1;border-color:rgb(249 115 22/var(--tw-border-opacity,1))}"
    ".has-\\[\\:checked\\]\\:text-white:has(:checked){--tw-text-opacity:1;color:rgb(255 255 255/var(--tw-text-opacity,1))}"
    ".has-\\[\\:checked\\]\\:shadow-xs:has(:checked){--tw-shadow:0 1px 2px 0 rgba(0,0,0,.05);--tw-shadow-colored:0 1px 2px 0 var(--tw-shadow-color);box-shadow:var(--tw-ring-offset-shadow,0 0 #0000),var(--tw-ring-shadow,0 0 #0000),var(--tw-shadow)}"
    ".focus\\:ring-\\[var\\(--primary-color\\)\\]\\/30:focus{--tw-ring-color:color-mix(in srgb,var(--primary-color) 30%,transparent)}"
    # Responsive variants the sheet lacks:
    "@media (min-width:640px){.sm\\:w-20{width:5rem}.sm\\:w-28{width:7rem}.sm\\:h-28{height:7rem}"
    ".sm\\:pl-3{padding-left:.75rem}.sm\\:min-w-\\[96px\\]{min-width:96px}"
    ".sm\\:line-clamp-none{-webkit-line-clamp:none;-webkit-box-orient:horizontal;display:block;overflow:visible}}"
    "@media (min-width:768px){.md\\:w-2\\/5{width:40%}.md\\:w-3\\/5{width:60%}}"
)


def candidate_tokens() -> set:
    tokens = set(SAFELIST)
    for rel in SOURCES:
        text = (ROOT / rel).read_text(errors="ignore")
        for tok in re.findall(r"[^\s\"'`<>]+", text):
            tokens.add(tok)
            # Variants with surrounding PHP/JS punctuation stripped:
            tokens.add(tok.strip(".,;:!?(){}"))
            tokens.add(tok.strip(".,;:!?(){}").rstrip(")"))
            for part in re.split(r"[=;]", tok):
                tokens.add(part.strip(".,;:!?(){}"))
    return tokens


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
    tokens = candidate_tokens()
    escaped = {escape(t): t for t in tokens}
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
                    if ch in "([:":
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
        "/* GENERATED by tools/generate_katha_tailwind_subset.py — do not edit.\n"
        "   Tenant-2 misty katha landing subset of tailwind.prod.css (used classes\n"
        "   only + preflight). Regenerate when the landing/details/checkout/JS\n"
        "   classes change. */\n"
    )
    out_path = ROOT / "assets/css/tailwind.katha.t2.css"
    out_path.write_text(header + subset)
    print(f"candidate tokens: {len(tokens)}, classes with rules kept: {len(kept_classes)}")
    print(f"subset: {len(header + subset)} bytes, gzip {len(gzip.compress((header + subset).encode()))}")
    print(f"full:   {len(css)} bytes, gzip {len(gzip.compress(css.encode()))}")


if __name__ == "__main__":
    main()
