# Signage

Reference canvas: 1920×1080 landscape, scaled to the window. At 4K the scale is exactly 2×, so text and SVG stay sharp.

Normal states:
- Food 34% / Story 32% / Today 34%
- Promotion 66% / Today 34%. A `promotion` slide on the left widens it over the centre while it is on air.
- Food feature 66% / Today 34%

The Today panel remains the information anchor.

The Pi loads localhost, not a remote page. The local agent downloads a manifest
and all required assets into a staging version, validates hashes, then atomically
switches `current`. Keep at least two valid versions.

Never expose browser/network errors on the TV.

## Renderer (direção A)

`App\Domain\Signage\SignageRenderer` with the view `resources/views/signage/screen.blade.php` is the only TV page.
Its visual reference is `docs/mockups/40-tv`.

**Where it is used**
- The device bundle: `GET /api/signage/manifest/{device}`, with relative paths.
- The release endpoint, with absolute URLs.
- The operator preview at `/operacao/preview/tv`, which iframes `/operacao/preview-tv/ecra` and renders today's draft.

**Zones**
- Left: `food`, `promotion` and `service` slides, plus the photos of today's dishes.
- Centre: `bulgaria` and `mariana` slides.
- Brand cards fill an empty zone, so no zone is ever blank (§39).

**Rotation**
- 700 ms crossfade and a slow Ken Burns zoom on photos.
- The centre starts half a slide later, so the two zones never change together.
- A missing image turns its slide into a brand card, never a broken-image icon.

**Today panel**
- Text is at least 40 px.
- Long names first drop from 44 px to 40 px. If they still do not fit, the take away line is removed.
- The "Menu do dia" inclusions come from the `daily_menu_note` setting in Definições, and only appear when it is set.

**When there is no menu**
- With no publication, the panel shows «Pergunte-nos pelos pratos de hoje», plus the opening hours and phone.
- With a publication where every dish is unavailable, it shows «Pergunte-nos pelos pratos disponíveis».
- Unavailable dishes are hidden. Whether to show them struck through is an open decision (see `docs/mockups`).

**Old menu after midnight.** The page carries `data-date`. If the Pi's local date differs, for example because the Pi stayed offline after midnight, the panel switches to the fallback instead of showing yesterday as «Hoje».

**Bundle contents.** Every bundle ships the brand fonts, logo and icons (`SignageRenderer::STATIC_ASSETS`, about 300 KB), so the Pi renders the brand with no network.

**No publication.** The server still returns a full branded bundle with `layout: fallback`, never an empty release.

## Health

`Screen::health()` returns one of:
- `online`
- `stale`: answers heartbeats but its `content_version` is not the version the manifest handed out (`meta.expected_version`) for more than 10 minutes
- `warning`: sync error
- `offline`: no heartbeat for 10 minutes

`EvaluateScreenHealth` raises and resolves `screen_offline` and `screen_stale` operational events. Both show on the operator dashboard.

The agent (≥ 1.3) adds optional telemetry to the heartbeat: hostname, IP, free and total disk, CPU temperature and uptime. It is stored in `screens.meta.telemetry` and shown on the screen detail page.

## Screen management

Owners and admins use `/operacao/ecras`:
- list with health;
- register a screen, after which the `device.json` is shown once and only the SHA-256 of the token is stored;
- rotate the token;
- enable or disable the screen;
- detail page with telemetry and the steps to follow when a screen is offline.

Operators cannot see this (§20). `php artisan cantinho:create-screen` still works for provisioning from the console.

## Before the first sync

Before the first sync the agent serves a built-in branded page with the same fallback message (`device/agent/app/main.py`).
