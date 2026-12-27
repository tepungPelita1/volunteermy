# VolunteerMY design (Phase 0, v2)

Source of truth for the look. Blade + Tailwind (Breeze) must follow this file.
Mockup canvas: https://claude.ai/artifact/VmPH26ATBjZhR6Xkx9XZd4
Field research: [research/volunteer-platform-fields.md](research/volunteer-platform-fields.md)

**Status: APPROVED by the user on 2026-12-12 (Phase 0 done).** Phases 1-6 build the Blade views to match this file and the canvas.

v2 (2026-12-12): white background, Swiss-minimal base. v1's cream background, serif, handwritten font and doodles were dropped because they looked generic ("AI-ish").

## Direction (from the UI/UX Pro Max skill)

- **Base style: Minimalism & Swiss.** White, high-contrast black text, one sans font, grid layout, 1px borders, no shadows or gradients.
- **Accent style: Vibrant & Block-based.** The colours from the hand-print reference show up only as **flat colour blocks**: category "covers" on opportunity cards, the landing square-grid map, the register panel, and the cause tiles. The 4-square logo and favicon use Jalur Gemilang colours instead (blue `#010066`, yellow `#FFCC00`, red `#CC0001`, and a white square with a black outline), changed 2026-12-13.

| Reference | What we take |
|---|---|
| 1. Colourful-hands sign-up | Split-screen register page, the multi-colour set (as blocks) |
| 2. Belle portfolio | Big confident headline with a muted subline, a single dark CTA, lots of white space |
| 3. Oku app | Left sidebar with thin-line icons and an "Account" group, underline tabs with a black count badge, card grid where each card has a coloured "cover" (Oku's book covers become our category covers), round outline back button |

## Colour tokens

| Token | Hex | Use |
|---|---|---|
| `white` | `#FFFFFF` | Page background, cards |
| `ink` | `#111111` | Text, primary button, active tab, badges |
| `muted` | `#5F5F5F` | Secondary text (6.4:1 on white) |
| `line` | `#E6E6E3` | Card borders; `#ECECE9` for dividers |
| `field` | `#D6D6D2` | Input and outline-button borders |
| `subtle` | `#F7F7F5` | Section band, read-only inputs, table header |
| Category blocks | green `#2FB58F`, blue `#1D7CF2`, yellow `#FFC93C`, orange `#F28C28`, pink `#E8336B`, purple `#9B6BD8` | Covers, tiles, dots only, never as text colour |
| `danger` | `#C2410C` | Reject, errors |

Status chips: pending `#FFF4CC`/`#7A5B00`, approved `#E3F7E9`/`#1F7A45`, rejected `#FDE7E1`/`#9A3412`.

## Typography

- **Hanken Grotesk** (Google Fonts, 400/500/600/700) for everything.
- Headings 700 with tight tracking (`tracking-tight`, about -0.03em): hero 64, page title 34, section 36, card title 18.
- Body 15-16, line height 1.5-1.6. Small labels 13-14.

## Shape and spacing

- Buttons, inputs and toggle chips are rectangles with small corners (`rounded-md`, 6px); changed from pills on 2026-12-12 at the user's request. Small count badges and avatars stay round. Cards `rounded-xl` (14px), colour tiles `rounded-2xl` (16px).
- Borders, not shadows. Card hover only darkens the border.
- 8px grid; page padding 32-44px; touch targets ≥ 44px; visible 2px black focus ring.
- Icons: Heroicons outline, stroke 1.5. No emoji, no doodles, no handwritten fonts.

## Pages

1. **Landing:** nav with a bottom border; hero split 5/12 (headline + CTA + live numbers) and 7/12 (square-grid map of Malaysia, `public/images/malaysia-map.svg`, sharp squares coloured by state, KL in black, no panel behind it, bleeds 32px past the right edge at lg and 96px at xl) with a 32px-tall sharp black-and-white tag pinned to KL (black block with white dot + white label with ink text and ink border). Decoration: a light grey square grid as the sea (same grid, fades out at the edges), small uppercase region labels (Peninsular, Sarawak, Sabah) and a legend under the map. On lg+ the hero fills one screen under the header (`min-h-[calc(100svh-85px)]`, content lifted a little above centre with `pt-6 pb-24`) so nothing is cut at 100% zoom. On xl+ the public pages use a wider `max-w-7xl` container and the hero scales up (headline 72px, body 20px, 56px button, 36px numbers, 36px tag). Changed 2026-12-13; a "How it works" band (`subtle` background, 3 columns split by thin rules); cause tiles with a flat illustration in the category colour, colour band with white text on every colour (user's choice, 2026-12-27), listing count and a link to the filter; footer.
2. **Register:** left half is a colour-block mosaic with a "Volunteering is awesome!" pill; right half is the logo, "Already a member? Log in", and a form with rectangular inputs and a black submit.
3. **Volunteer dashboard:** Oku shell. Title "Top 10 near you" with a one-line preference summary, tabs (Top 10 · All nearby · Past), cards with a category cover, rank badge, title, organiser, date · **distance** · area, match bar, outline "View details".
4. **Preferences:** Swiss two-column rows (label + hint on the left, control on the right): Location (address, lat/lng read-only, "Use my location"), Travel radius (slider 5-50 km), Causes (toggle chips), Free days (Mon-Sun). Save on the right.
5. **Admin review:** same shell with admin nav (Review, Sources, Scrape logs (with the statistics cards on top), Users); status tabs with counts; search + source + category filters; plain table with Edit / Approve / Reject.

## Tailwind mapping (for Phase 1+)

```js
// tailwind.config.js -> theme.extend
colors: {
  ink: '#111111', muted: '#5F5F5F', line: '#E6E6E3', field: '#D6D6D2', subtle: '#F7F7F5', danger: '#C2410C',
  cat: { green: '#2FB58F', blue: '#1D7CF2', yellow: '#FFC93C', orange: '#F28C28', pink: '#E8336B', purple: '#9B6BD8' },
},
fontFamily: { sans: ['"Hanken Grotesk"', ...defaultTheme.fontFamily.sans] },
```

Load the font with one Google Fonts `<link>` in `layouts/app.blade.php` and `layouts/guest.blade.php` (Breeze already loads a font there; swap it).

## Categories (from the research)

The research recommends 10 categories plus 2 optional ones (see the research file, Synthesis). The mockup still shows the draft 7; switch to this list in Phase 2's seeder:

| Category | Block colour |
|---|---|
| Community & welfare | orange |
| Education | blue |
| Children & youth | yellow |
| Elderly | purple |
| Food & hunger | orange (lighter tint) |
| Health & medical | pink |
| Disaster relief | ink |
| Environment | green |
| Animal welfare | yellow (darker shape) |
| Disability & inclusion | blue (lighter tint) |
| (optional) Events, Other | grey `#8A8A85` |
