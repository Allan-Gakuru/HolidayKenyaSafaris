# Amboseli campaign performance

Measured on 9 December 2026 against the ordinary public HTTPS URLs, with no login cookies or cache-busting parameters. These are pre-release lab measurements of production, not measurements of a local preview or real-user percentile data.

| Mobile PageSpeed report | Performance | FCP | LCP | Blocking time |
| --- | ---: | ---: | ---: | ---: |
| [Jamhuri](https://pagespeed.web.dev/analysis/https-holidaykenyasafaris-ke-campaigns-jamhuri-day-amboseli-safari/u3sqj1rniiyu4ago5eqy7y?form_factor=mobile) | 97 | 1.4 s | 1.9 s | 180 ms |
| [Christmas](https://pagespeed.web.dev/analysis/https-holidaykenyasafaris-ke-campaigns-christmas-amboseli-safari/fto7ev1toysa4q629ilef8?form_factor=mobile) | 92 | 1.4 s | 1.9 s | 330 ms |
| [New Year](https://pagespeed.web.dev/analysis/https-holidaykenyasafaris-ke-campaigns-new-years-amboseli-safari/i92rik4gdypqffaghvkd83?form_factor=mobile) | 99 | 1.4 s | 1.9 s | 40 ms |

Google ran these with an emulated Moto G Power, slow 4G and Lighthouse 13.7.0. There was no CrUX field data for these URLs. A separate Chromium run on the development computer measured 4.3–4.8 s LCP, but its requests contained injected Kaspersky scripts. Do not use that environment to claim a production before/after gain.

The independent reports identify 430–460 ms of estimated savings from the two render-blocking HKS stylesheets, around 43 KiB of oversized property images, and 450–490 ms of estimated savings from modern HTTP. These estimates overlap and must not be added together or reported as achieved improvements.

## Implemented

- Give the two small campaign stylesheets their local `path` metadata so WordPress can inline them under its native size limit. Keep their handles, dependency order and external-file fallback. WordPress also rewrites the relative font URL correctly.
- Preload the exact responsive hero candidate, using mutually exclusive media conditions. An editor-selected lead image retains its responsive source set and existing sizes.
- Preload the local Montserrat Latin WOFF2 file, preserving `font-display: swap`.
- Dequeue unused core block-library and emoji assets only on the three standalone templates. Retain global styles because they supply the existing typography and form colour tokens.
- Add 560 × 350 versions of the existing property photographs, with responsive `srcset`/`sizes`. Together they use 61,164 bytes versus 109,152 bytes for the originals, a 44% reduction when selected. Keep the 720-pixel versions for displays that need them, the existing lazy loading, dimensions and alt text. The smaller versions were derived from the approved WebPs with Sharp/libwebp, width 560, quality 84 and effort 6. Photo provenance remains in `JAMHURI-AMBOSELI-CAMPAIGN.md`.

No rate, date, copy, inquiry validation, save logic, notification, consent, Google Analytics or Meta event code changes are included.

## Verification and deployment

Correctness checks use the isolated WordPress fixture, without timing it for performance claims. Verify one hero download and one font download at 390, 720, 721 and 1440 pixels, both stylesheet bodies present inline, loaded property images, no horizontal overflow, and unchanged catalogue assets. Booking regression checks cover all three campaigns, keyboard and touch stay selection, retained answers, WhatsApp review, validation and the mobile scroll fix.

GitHub push does not deploy this site's cPanel pull repository. Apply the commit through the existing cPanel deployment flow, purge the three page caches, and rerun these same public PageSpeed URLs to obtain post-release measurements. At preparation time the available WordPress browser session was signed out, so no post-release speed gain has been verified.

The origin serves these pages and assets over HTTP/1.1 in Google's test. HTTP/2 or HTTP/3 requires a hosting or CDN configuration change outside the deployed theme/plugin files. Keep page-cache lifetimes within the one-day form-token lifetime. Do not strip analytics, extend form-token validity, or disable security protections to improve a score.

A 100× improvement has not been established. The pre-release LCP is already approximately 1.9 seconds, so a 100× claim would imply roughly 19 ms for a public mobile navigation.
