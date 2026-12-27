# Image credits

The demo listing photos are from [Pexels](https://www.pexels.com), free to use under the
[Pexels License](https://www.pexels.com/license/) (no permission or attribution required; credited here anyway).
Downloaded 2026-12-13 at 800×450 (cropped by Pexels' resizer).

## Cause illustrations (`public/images/categories/{slug}.jpg`)
Used as the card cover when a listing has no `image_url` of its own.
Drawn for this project on 2026-12-27 (made with Claude) to match design.md; they replace the earlier Pexels photos.
1600×900 JPG; the editable SVG sources are in `docs/category-images/`.

## Demo listing photos (`public/images/opportunities/`)
Set as `image_url` on three seeded listings, to show a listing's own photo winning over the cause photo.

| File | Pexels photo |
|---|---|
| outdoor-reading.jpg | https://www.pexels.com/photo/8922405/ |
| park-cleanup.jpg | https://www.pexels.com/photo/39038090/ |
| food-packing.jpg | https://www.pexels.com/photo/6646952/ |

Scraped listings (later) will store the organiser's `og:image` URL and show it from their site, not copy it.
