---
name: smoke
description: >-
  Fast 60-second zero-DB-write post-deploy health check for LearnVow (https://vynixcore.top)
  verifying public EN/BN pages, API health/auth/gateway HMAC, robots.txt AI crawler policy,
  sitemap, categories, dictionary, and Chrome 1280x800 & 375x812 console/overflow checks.
---

# `/smoke` — Fast Post-Deploy Health Check

Invoke as `/smoke` right after `/cpanel-deploy` (optional target URL, default `https://vynixcore.top`). **Zero DB writes, finishes in ~60 seconds.**

## Step 1 — Fast HTTP & API Probes (PowerShell `curl.exe`)
Run a single PowerShell command checking all critical live endpoints (use `curl.exe`, never the PowerShell `curl` alias):
```powershell
$base = "https://vynixcore.top"
$checks = @(
  @{ Name="Home EN";       Url="$base/";                          Expect="200" },
  @{ Name="Home BN";       Url="$base/bn";                        Expect="200" },
  @{ Name="API Health";    Url="$base/api/v1/health";             Expect="200" },
  @{ Name="Categories";    Url="$base/api/v1/categories";         Expect="200" },
  @{ Name="Dictionary";    Url="$base/api/v1/dictionary?word=book"; Expect="200" },
  @{ Name="API /me 401";   Url="$base/api/v1/me";                 Expect="401" },
  @{ Name="Gateway 401";   Url="$base/api/v1/gateway/ping";       Expect="401" },
  @{ Name="Admin Login";   Url="$base/admin/login";               Expect="200" },
  @{ Name="Partner Login"; Url="$base/print-partner/login";       Expect="200" },
  @{ Name="Author Redir";  Url="$base/author";                    Expect="302" },
  @{ Name="Sitemap XML";   Url="$base/sitemap.xml";               Expect="200" }
)
foreach ($c in $checks) {
  $code = & curl.exe -s -o NUL -w "%{http_code}" $c.Url
  $ok = if ($code -eq $c.Expect) { "PASS" } else { "FAIL" }
  Write-Host ("{0,-14} {1} (got {2}, want {3})" -f $c.Name, $ok, $code, $c.Expect)
}
Write-Host "--- robots.txt check ---"
& curl.exe -s "$base/robots.txt" | Select-String -Pattern "OAI-SearchBot|PerplexityBot|GPTBot|Sitemap"
Write-Host "--- API /me Content-Type check ---"
& curl.exe -s -I "$base/api/v1/me" | Select-String -Pattern "HTTP/|content-type"
```

Verify:
- Every check in `$checks` reports **`PASS`**.
- `robots.txt` allows `OAI-SearchBot`/`PerplexityBot`, blocks `GPTBot`, and has `Sitemap: https://vynixcore.top/sitemap.xml`.
- `/api/v1/me` without `Accept` header returns `401` with `content-type: application/json`.
- `/api/v1/categories` and `/api/v1/dictionary?word=book` return non-empty JSON payloads (spot-check with `curl.exe -s`).

## Step 2 — Quick Browser Health Check (Chrome `1280×800` & `375×812`)
Delegate to the `browser` subagent on `https://vynixcore.top/` and `https://vynixcore.top/bn`:
1. Confirm `HTTP 200`, `0` JS console errors, `0` failed network requests (`>= 400`), and `0` broken images (`img.complete && img.naturalWidth > 0`).
2. Confirm `document.documentElement.scrollWidth <= window.innerWidth` at BOTH `1280×800` and `375×812`.
3. Confirm category cards render (non-empty) and BN footer shows `এক্সএমএল সাইটম্যাপ`.

## Step 3 — Output Compact PASS / FAIL Table
Print a single scannable Bangla/English **Smoke Check Table** (`Check | Result | Detail`) and overall verdict:
- **ALL PASS ✅** — safe to proceed (or run `/retest` if verifying bug fixes).
- **FAIL ❌** — highlight exact failing endpoint/console error and link to `/cpanel-deploy` rollback steps.
