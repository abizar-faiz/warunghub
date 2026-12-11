# Warunghub Design System

Register: product (explore surface: public directory + budget recommendations; admin/pemilik tools share the same tokens).

## Color system

Palette strategy: whisper. Warm neutral canvas carries the surface; one marigold accent carries actions, selection, and labels. Status colors stay reserved for availability, warnings, and errors.

### Canvas, surfaces, text

| Token | Light | Dark | Role |
|---|---|---|---|
| `--paper` | `#f7f6f1` · oklch(0.973 0.007 97) | `#15140f` · oklch(0.191 0.010 98) | Page canvas |
| `--paper-deep` | `#efede5` · oklch(0.945 0.011 95) | `#1b1913` · oklch(0.214 0.012 92) | Footer, inset canvas |
| `--surface` | `#ffffff` · oklch(1.000 0.000 90) | `#1e1b15` · oklch(0.223 0.012 85) | Cards, panels, inputs |
| `--surface-muted` | `#f2f0e8` · oklch(0.954 0.011 95) | `#282419` · oklch(0.261 0.020 90) | Hover fill, secondary fill |
| `--ink` | `#1b1a15` · oklch(0.217 0.010 98) | `#f4f0e3` · oklch(0.955 0.018 93) | Primary text, focus ring |
| `--ink-soft` | `#555147` · oklch(0.436 0.017 89) | `#cbc4b2` · oklch(0.821 0.026 89) | Secondary text |
| `--ink-faint` | `#6f6a60` · oklch(0.526 0.017 85) | `#a09a89` · oklch(0.687 0.025 91) | Meta text, placeholders |
| `--line` | `#e4e1d6` · oklch(0.909 0.015 94) | `#332f25` · oklch(0.306 0.018 89) | Hairline borders, dividers |
| `--line-strong` | `#c6c2b5` · oklch(0.814 0.018 93) | `#4b4536` · oklch(0.392 0.025 89) | Control borders, ghost buttons |

### Accent and status

| Token | Light | Dark | Role |
|---|---|---|---|
| `--accent` | `#e0a411` · oklch(0.756 0.153 82) | `#f2c94c` · oklch(0.850 0.146 90) | Primary action fill, active chip |
| `--accent-strong` | `#c48c06` · oklch(0.678 0.139 80) | `#ffd968` · oklch(0.896 0.138 91) | Primary action hover |
| `--accent-text` | `#8a5c07` · oklch(0.512 0.106 74) | `#f2c94c` · oklch(0.850 0.146 90) | Accent-colored text, eyebrow, links |
| `--accent-ink` | `#100c02` · oklch(0.156 0.025 93) | `#1f1808` · oklch(0.213 0.030 86) | Text on accent fill |
| `--accent-soft` | `#faf0cf` · oklch(0.955 0.044 93) | `#2c2616` · oklch(0.271 0.029 90) | Selection background, soft highlight |
| `--ok` / `--ok-soft` | `#1f6b3d` · oklch(0.469 0.104 153) / `#e4f2e7` · oklch(0.948 0.021 152) | `#8fd0a2` · oklch(0.801 0.093 153) / `#1b2b1f` · oklch(0.271 0.031 152) | Open / available status |
| `--warn` / `--warn-soft` | `#8f4f08` · oklch(0.494 0.113 60) / `#f7e8d2` · oklch(0.937 0.033 78) | `#e7bd72` · oklch(0.820 0.105 81) / `#2c2413` · oklch(0.265 0.031 85) | Needs confirmation, delivery closed |
| `--bad` / `--bad-soft` | `#a13a2a` · oklch(0.492 0.140 31) / `#f9e5df` · oklch(0.936 0.023 37) | `#f0988a` · oklch(0.766 0.109 30) / `#2e1e17` · oklch(0.253 0.028 45) | Closed, sold out, destructive |

Dark mode is authored separately: surfaces step up in lightness, the accent gains lightness instead of flipping hue, and every text pair was rechecked. Contrast: `design check` reports 0 FAIL / 0 WARN (WCAG + APCA).

## Typography

Fonts load from Google Fonts via `@import` in `resources/css/app.css`.

- Display (`h1`–`h3`, `.display`, `.wordmark`, prices): **Bricolage Grotesque**, variable 400–800, letter-spacing `-0.035em` on display, line-height `1.03`.
- Body: **Instrument Sans**, 400–700.
- Numerals in prices and meta use `font-variant-numeric: tabular-nums`.

Not yet tokenized: type scale (Tailwind utility classes `text-3xl`/`text-[2.5rem]` etc.), individual weights, and `.eyebrow` label size (`0.6875rem`, tracking `0.16em`).

## Spacing and shape

- Spacing follows Tailwind’s default scale; page container `.wrap` is `max-width: 76rem` with `1rem`/`1.5rem` inline padding.
- Radius tokens: `--radius-xl: 22px` (panels, list rows), `--radius-lg: 16px` (thumbnails, cards), `--radius-md: 12px` (fields, notices), `--radius-pill: 999px` (buttons, chips, tags).
- Shadow tokens: `--shadow-soft` (resting panels) and `--shadow-lift` (search deck, hovered rows); both tinted toward the warm neutral, never pure black.

## Focus

`:focus-visible` draws a 2px `var(--ink)` outline with 2px offset. Fields switch their border to `var(--accent-text)` with a soft ring. Focus never relies on `--accent` alone.

## Buttons

- `.btn-primary`: `--accent` fill, `--accent-ink` text, pill radius, soft accent shadow; hover `--accent-strong` + 1px lift; active settles back.
- `.btn-ghost`: transparent, `--line-strong` border, hover `--surface-muted` + `--ink-faint` border.
- `.btn-quiet`: borderless, `--ink-soft` text; hover `--accent-text` on `--accent-soft`.
- Disabled: 55% opacity, pointer events off.

## Status and data language

- Availability: `.tag-ok`, `.tag-warn`, `.tag-bad`; never color alone, always a label (“Buka sekarang”, “Batas antar tutup”, “Habis”).
- Prices use `.money` / `.warung-price` with tabular figures; “Total estimasi”, never “harga final”.

Not yet tokenized: motion durations/easing (literal `120ms–200ms ease` transitions), chart/analytics colors (none defined yet).

## Anti-references

- No cream-plus-green “eco/healthy” palette, no terracotta heritage mimicry.
- No purple/blue AI gradients, glassmorphism, or neon accents.
- No pure black or pure white as the brand surface; neutrals carry a trace of the warm brand hue.
- No decorative color without a semantic role.
