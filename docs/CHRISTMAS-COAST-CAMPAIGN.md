# Christmas coast advance saver campaign

Approved scope: 27 October 2026. The client requested a Christmas coast Campaign using the existing Tour layout, showing an advance saver booking payment rather than a full holiday price. Only this Campaign omits the travel-date question. Existing Tour and Campaign structure is retained.

## After code deployment

The next administrator visit creates two **drafts** once:

- Tour: **Christmas Coast Holiday**, slug `christmas-coast-holiday`.
- Campaign: **Christmas at the coast**, slug `christmas-coast-advance-saver`, linked to that Tour.

The installation stores their generated IDs privately in `hks_christmas_coast_drafts`. The exception checks the Campaign ID, post type and private creation marker. Renaming the Campaign does not remove the exception. Copying it does not give another Campaign the exception. Setup preserves existing independent records on either route, never overwrites editorial changes, and does not recreate deleted drafts after successful setup.

Complete the Tour with confirmed destination/resort, duration, route and transport, itinerary, inclusions, exclusions, and deliberately assigned photographs. The normal Tour starting-price field remains a **full per-person starting price**; leave it blank if unknown. No source package, price, resort, photograph or itinerary has been assumed for this draft.

The new Campaign alone receives **Christmas coast booking payment** editor fields:

- Advance booking payment in whole KSh.
- Whether that payment is per person, per family or per booking.
- Optional confirmed payment details, such as credit toward the final total.

The previously discussed KSh 60,000 Diani family payment has **not** been copied into this new offer. Neither its amount nor the hotel has been confirmed for this campaign.

Publish the completed Tour first, then the Campaign. The Campaign publication guard requires a published linked Tour and a positive payment amount with its basis. Draft preview is available to editors even while the linked Tour remains draft; submitting a draft preview cannot create an inquiry. The normal Campaign From-price field is ignored on this Campaign, including when the advance amount is blank. All other Campaigns preserve their existing override/inheritance behaviour.

## Visitor behaviour

The existing title band, gallery, facts, tabs, itinerary, related Tours, responsive layout and quote buttons are reused. The payment panel says **Advance saver booking payment**, identifies its basis, and explicitly states that this is not the full holiday price. No checkout, confirmed availability, payment commitment or refund promise is introduced.

On 27 October 2026, the client requested two quote-panel bullets, **Save upto 6000 per person** and **Offer Expires in 2 days**, replacing **No booking commitment required** on this Campaign only. The expiry wording is fixed copy, with no countdown or automatic expiry. All other Tours and Campaigns keep their original reassurance.

On 30 October 2026, the client replaced this Campaign's first bullet, **Inclusions and exclusions clarified**, with **SGR return ticket, Hotel Transfer, All Inclusive Meals,**.

The quote form retains name, phone, email and package. **Number of adults** is required. On 9 December 2026, the client removed the separate required **Number of children (under 13)** field. This Campaign now uses the site-wide **Number of children (optional)** control and one departure-age input for each child entered, accepting whole ages from 0 to 17. Blank or zero children needs no ages. Optional **Family activities** asks “What activities would you like planned for your family?” (up to 300 characters). The server validates whole counts and derives the total, bounded to 99 people. Duplicate adult/child questions from the linked Tour are omitted. Other Tour-specific optional questions remain. Counts, actual ages and activities appear in the reviewed WhatsApp message, private inquiry detail and background team notification; only the total's existing count bucket enters analytics.

This Campaign has no date input or calendar. Both browser payload and reviewed WhatsApp message omit the date. The server derives the exemption and family-intake scope from the signed Campaign identity and discards unexpected date values. The internal family-intake marker identifies the adult-based total calculation; it no longer indicates an under-13 band. Existing stored inquiries are not migrated. Purge the affected page caches after deploying so visitors receive the current form and versioned assets together.

Private inquiry storage, reference generation, idempotent retries, background team notification and the visitor-controlled WhatsApp launch remain the shared flow. Team email identifies the advance saver offer and omits the blank date line. Stale forms cannot save new inquiries after the payment is cleared. No personal answers enter analytics.

## Verification

### 4 November offer revision

Deploy both the theme and plugin from the new commit, then visit WordPress as an administrator once. The Campaign-only migration changes the existing payment basis to **per family** and updates any headline reference to **6000 per person** to **4500 per person**. It leaves the entered amount intact and runs once, preserving later editor changes. The quote-panel bullets now read **Save upto 4500 per person** and **Offer expires November 10th**; this remains fixed copy, with no automatic expiry. The title is 50% larger and uses the full available title-band width with natural line wrapping. On mobile, the floating quote link and other quote navigation controls scroll to the quote panel, where its own button opens the intake.

After deployment and the administrator visit, purge the Campaign page through **Delete Cache** and verify the ordinary public URL without login cookies. This release is intended for the cPanel deployment test; do not replace the live theme through WordPress as part of delivery.

The subsequent header revision omits the entire header template part, including its logo strip, on this Campaign only at all screen widths. The client also removed this Campaign's breadcrumbs, so the headline becomes the start of the page. Other pages retain the shared header and breadcrumbs.

On 19 November 2026, the client extended the expiry bullet to **Offer expires November 30th**, superseding the November 10th deadline above. Deploy the theme change and purge the Campaign page cache; no database update is required for this copy change.

Run `node tools/test_christmas_campaign.mjs`, the existing PHP/JS inquiry validation suites, and `tools/test_christmas_campaign_wp.php` against the isolated local WordPress fixture with SCF and HKS active. The integration test requires `HKS_WEBINAR_TESTING=true` and environment `local`, intercepts mail, and restores the two drafts with no test price. It covers ID isolation, publication, malformed amounts, normal price inheritance/overrides, absent dates, malicious client flags, signed-context tampering, saved inquiries and notification deduplication.

Pushing code to GitHub does not deploy cPanel or publish WordPress content. Use the existing code deployment procedure, then complete the drafts in WordPress.

Review on 27 October 2026: 41 isolated WordPress integration checks, 7 message/payload checks, 61 server and 58 browser validation checks passed, together with PHP lint and content/conversion/template checks. Desktop and mobile draft/form layouts were inspected. The independent review agent could not run because of the account usage limit; a direct code and visual review was substituted. Its disposition is **ship the draft-capable code**, not approve the incomplete Campaign for public launch. Gallery, itinerary and payment amount remain intentionally unpopulated pending confirmed content. The design detector ran only in its degraded regex mode; it did not measure computed contrast.
