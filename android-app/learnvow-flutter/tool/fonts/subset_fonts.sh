#!/usr/bin/env bash
# Rebuilds the subset fonts in assets/fonts/. See README.md for why and from where.
#
# Usage:  ./subset_fonts.sh [path-to-upstream-Inter-ttf-dir]
#
# Without an argument the upstream Inter release is downloaded to a temp dir. JetBrains Mono
# is subset from the copy already in assets/fonts/, which is an unmodified upstream build.
set -euo pipefail

here="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
app="$(cd "$here/../.." && pwd)"
fonts="$app/assets/fonts"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT

INTER_VERSION="4.1"

# Latin, punctuation, currency, arrows and the rating star. No Bengali: Noto renders that.
INTER_RANGES="U+0020-007E,U+00A0-00FF,U+0100-017F,U+2000-206F,U+20A0-20CF,U+2190-2193,U+2212,U+2605-2606,U+25CF,U+FEFF"
# Identifiers only — TrxIDs, order numbers, gift codes, account numbers.
MONO_RANGES="U+0020-007E,U+00A0-00FF,U+2010-2015,U+2018-201F,U+2022,U+2026,U+2212,U+FEFF"

python="${PYTHON:-python3}"
if ! command -v "$python" >/dev/null 2>&1; then python=py; fi

echo "==> installing fonttools into a throwaway venv"
"$python" -m venv "$work/venv"
venv_py="$work/venv/Scripts/python.exe"
[ -x "$venv_py" ] || venv_py="$work/venv/bin/python"
"$venv_py" -m pip install --quiet fonttools brotli

if [ $# -ge 1 ]; then
    inter_src="$1"
else
    echo "==> downloading Inter $INTER_VERSION"
    url="https://github.com/rsms/inter/releases/download/v$INTER_VERSION/Inter-$INTER_VERSION.zip"
    curl -sSL -H 'User-Agent: learnvow-font-build' "$url" -o "$work/inter.zip"
    # Reject an HTML error page before it can become a .ttf, the way it did once before.
    case "$(head -c 4 "$work/inter.zip" | od -An -tx1 | tr -d ' \n')" in
        504b0304) : ;;
        *) echo "FATAL: $url did not return a zip. Refusing to continue." >&2; exit 1 ;;
    esac
    "$venv_py" -c "
import zipfile, sys
with zipfile.ZipFile(sys.argv[1]) as z:
    z.extractall(sys.argv[2], [n for n in z.namelist() if n.startswith('extras/ttf/Inter-') or n == 'LICENSE.txt'])
" "$work/inter.zip" "$work/inter"
    inter_src="$work/inter/extras/ttf"
    cp "$work/inter/LICENSE.txt" "$work/OFL-Inter.txt"
fi

echo "==> subsetting"
mkdir -p "$work/out"
for weight in Regular Medium SemiBold Bold; do
    "$venv_py" -I -m fontTools.subset "$inter_src/Inter-$weight.ttf" \
        --unicodes="$INTER_RANGES" \
        --layout-features='kern,liga,calt,tnum,lnum,case,ccmp,mark,mkmk' \
        --name-IDs='*' --name-legacy --notdef-outline \
        --output-file="$work/out/Inter-$weight.ttf"
done
"$venv_py" -I -m fontTools.subset "$fonts/JetBrainsMono-Regular.ttf" \
    --unicodes="$MONO_RANGES" \
    --layout-features='kern,liga,calt,tnum,ccmp' \
    --name-IDs='*' --name-legacy --notdef-outline \
    --output-file="$work/out/JetBrainsMono-Regular.ttf"

echo "==> verifying coverage against the app's own strings"
cd "$app"
"$venv_py" -I "$here/verify_coverage.py" --profile ui "$work"/out/Inter-*.ttf
"$venv_py" -I "$here/verify_coverage.py" --profile mono "$work/out/JetBrainsMono-Regular.ttf"

echo "==> installing"
cp "$work/out/"*.ttf "$fonts/"
[ -f "$work/OFL-Inter.txt" ] && cp "$work/OFL-Inter.txt" "$fonts/OFL-Inter.txt"
ls -l "$fonts" | awk 'NR>1 {printf "%8.1f KB  %s\n", $5/1024, $NF}'
echo "Done. Run: flutter test test/font_assets_test.dart"
