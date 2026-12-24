"""Fails if a bundled font is missing a character it is responsible for rendering.

Reads every localized string in the ARB files and every string literal in lib/, then checks
each character against the font's cmap.

Usage:
    verify_coverage.py --profile ui   assets/fonts/Inter-*.ttf
    verify_coverage.py --profile mono assets/fonts/JetBrainsMono-Regular.ttf

Two profiles, because the two families do different jobs:

  ui    Every non-Bengali character the app can render. Inter is the UI face, so anything
        Latin that reaches the screen has to be in it.
  mono  ASCII only. JetBrains Mono is used solely for TrxIDs, order numbers, gift codes and
        account numbers; it has never carried symbols such as the rating star, and nothing
        asks it to.

Bengali is excluded from both. Neither family has Bengali glyphs — Noto Sans Bengali and Noto
Serif Bengali serve it through fontFamilyFallback, which is the intended design.
"""

import glob
import json
import re
import sys

from fontTools.ttLib import TTFont

# Not in Inter or JetBrains Mono, upstream builds included. Both appear only beside Bengali
# text, where Noto renders them.
ALLOWED_FALLBACKS = {0x0964, 0x09F3}


def app_characters() -> set[str]:
    chars: set[str] = set()
    for arb in glob.glob("lib/core/l10n/*.arb"):
        with open(arb, encoding="utf-8") as handle:
            for key, value in json.load(handle).items():
                if not key.startswith("@") and isinstance(value, str):
                    chars |= set(value)
    for source in glob.glob("lib/**/*.dart", recursive=True):
        with open(source, encoding="utf-8") as handle:
            body = handle.read()
        for match in re.findall(r"'([^'\\\n]*)'|\"([^\"\\\n]*)\"", body):
            chars |= set(match[0] or match[1])
    return chars


def required_for(profile: str) -> set[str]:
    chars = {
        char
        for char in app_characters()
        if ord(char) >= 0x20
        and not 0x0980 <= ord(char) <= 0x09FF
        and ord(char) not in ALLOWED_FALLBACKS
    }
    if profile == "mono":
        return {char for char in chars if ord(char) <= 0x7E}
    return chars


def main(argv: list[str]) -> int:
    profile = "ui"
    paths: list[str] = []
    index = 0
    while index < len(argv):
        if argv[index] == "--profile":
            profile = argv[index + 1]
            index += 2
            continue
        paths.append(argv[index])
        index += 1

    if profile not in {"ui", "mono"}:
        print(f"unknown profile {profile!r}; expected ui or mono")
        return 2

    required = required_for(profile)

    failed = False
    for path in paths:
        font = TTFont(path, lazy=True)
        available: set[int] = set()
        for table in font["cmap"].tables:
            available |= set(table.cmap.keys())

        missing = sorted(c for c in required if ord(c) not in available)
        name = path.replace("\\", "/").rsplit("/", 1)[-1]
        if missing:
            failed = True
            detail = " ".join(f"U+{ord(c):04X}({c})" for c in missing)
            print(f"FAIL {name}: missing {len(missing)} of {len(required)} -> {detail}")
        else:
            print(
                f"OK   {name}: covers all {len(required)} '{profile}' characters "
                f"({len(available)} glyphs)"
            )

    return 1 if failed else 0


if __name__ == "__main__":
    raise SystemExit(main(sys.argv[1:]))
