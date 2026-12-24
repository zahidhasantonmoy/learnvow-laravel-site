# Bundled fonts

Every `.ttf` under `assets/fonts/` is checked in, so it is a binary with no build step to
explain it. This file is that explanation. Regenerate from here rather than downloading a
font by hand.

## Why this file exists

Four of these files were once GitHub HTML error pages saved with a `.ttf` extension — a
`curl` of a *blob* page instead of the *raw* file. They were 220 KB each, they were
committed, and they shipped in every APK. Nothing failed loudly: Flutter silently fell back
to the next family in `fontFamilyFallback`, so the English UI just quietly was not Inter.
`test/font_assets_test.dart` now fails the build on a font that is not a font, and this file
makes the real one reproducible.

## Sources

| Family | Version | Source | Licence |
| --- | --- | --- | --- |
| Inter | 4.1 | `https://github.com/rsms/inter/releases/download/v4.1/Inter-4.1.zip`, from `extras/ttf/` | SIL OFL 1.1 — `assets/fonts/OFL-Inter.txt` |
| JetBrains Mono | bundled upstream build, subset in place | https://github.com/JetBrains/JetBrainsMono | SIL OFL 1.1 |
| Noto Sans Bengali | 2025 Noto build | https://github.com/notofonts/bengali | SIL OFL 1.1 |
| Noto Serif Bengali | 2025 Noto build | https://github.com/notofonts/bengali | SIL OFL 1.1 |

Download the **raw** asset. A GitHub page URL returns HTML with a 200, which is exactly how
the broken files got here.

## Subsetting

Inter and JetBrains Mono are subset; the Noto Bengali faces are shipped whole.

Upstream Inter is ~410 KB per weight, and four weights would be 1.6 MB of an APK whose
readers are on metered data. The app only needs Inter for Latin: Bengali — the content
language — is rendered by Noto Sans Bengali through `fontFamilyFallback`, and Inter has no
Bengali glyphs at all. Subsetting to Latin plus punctuation takes each weight to ~81 KB with
nothing lost on screen.

The ranges keep Basic Latin, Latin-1 Supplement and Latin Extended-A, so a European name in
a book title or a review still renders, plus punctuation, currency, arrows and the rating
star. JetBrains Mono is narrower still: it is used only for TrxIDs, order numbers, gift codes
and account numbers, which are ASCII.

Two characters deliberately fall through to Noto: the taka sign `৳` (U+09F3) and the Bengali
danda `।` (U+0964). Neither Inter nor JetBrains Mono carries them — upstream Inter does not
either — and both appear only beside Bengali text.

Run `./subset_fonts.sh` from this directory. It needs Python 3 and writes nothing until every
output font has been verified to cover every non-Bengali character the app can render.
