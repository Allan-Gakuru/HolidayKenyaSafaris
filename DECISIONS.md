# Confirmed Decisions

## Three-day Christmas Amboseli date revision — 2026-12-10

The client changed only the three-day, two-night Christmas Amboseli Safari to **25–27 December 2026**. Its KSh 44,500 starting price and 20 December booking deadline remain. The four-day Christmas offer stays 24–27 December. A one-time administrator migration updates the existing three-day campaign departure; new setups use the revised date. The page, share metadata, itinerary, FAQ references and new booking inquiries derive their dates from this field.

## Four-day Amboseli holiday campaigns — 2026-12-10

The client subsequently requested **Game Drives** without a fixed count on both four-day, three-night campaigns only. Their hero, facts, itinerary introduction and inclusions omit the earlier two-drive count. The three-day campaigns retain their existing two-game-drive wording.

The client requested additional standalone **4-Day Christmas Amboseli Safari** and **4-Day New Year’s Amboseli Safari** pages, each for four days and three nights from KSh 49,500 per person. Christmas runs 24–27 December 2026. The client corrected the New Year dates to **31 December 2026–3 January 2027**. The existing 20 December and 28 December booking deadlines are reused respectively. The same properties, full-board meals, two game drives, park entry, daily bottled water, Maasai village visit and exclusions apply, with transport and accommodation extended to four days and three nights. The older campaigns’ FAQs link to the published alternatives, including departures on the same date or beginning on New Year’s Eve. The three-day campaigns retain their own dates and prices. See [setup and verification](docs/CHRISTMAS-AMBOSELI-CAMPAIGN.md).

## Children in every quote request — 2026-12-09

Every shared quote form now includes one optional child count and asks for each child's age on departure when children are entered. This applies to Tours, Campaigns, article quote dialogs and Group Travel. Ages accept whole years from 0 to 17, using 0 for infants. These are inquiry answers, not child-pricing rules. Counts and ages appear in the reviewed message, private inquiry and team notification. The Christmas coast Campaign's separate required **Number of children (under 13)** field is removed and replaced by the same shared optional count and ages; its adult count remains required. No new script bundle, library or network request is added.

## Amboseli campaign loading — 2026-12-09

The three standalone Amboseli pages preload their responsive hero and local Montserrat font. Their small page and inquiry stylesheets use WordPress's native bounded CSS inlining. Only these templates omit unused core block-library and emoji assets, while retaining global typography, form styles and all conversion tracking. The property cards offer additional 560-pixel WebP images without replacing the existing larger images. See [live measurements and release checks](docs/AMBOSELI-PERFORMANCE.md).

## New Year’s Amboseli campaign — 2026-12-07

New Year’s Amboseli Safari uses the standalone Christmas Amboseli layout, photos, itinerary and booking form. The joining safari starts from KSh 44,500 per person for 1–3 January 2027, with an advertised deadline of 28 December 2026. The first administrator visit after deployment creates a separate draft with no linked Tour. All Amboseli campaign forms accept requests while their campaign is published, including after the displayed deadline. See [Amboseli holiday campaign setup](docs/CHRISTMAS-AMBOSELI-CAMPAIGN.md).

## Christmas Amboseli campaign — 2026-12-07

Christmas Amboseli Safari uses the same standalone campaign layout, property photos, itinerary structure and booking flow as Jamhuri. The client confirmed 24–26 December 2026, a 20 December booking deadline and a joining safari from KSh 44,500 per person. The first administrator visit creates the separate draft with those details and no linked Tour. See [Christmas Amboseli setup](docs/CHRISTMAS-AMBOSELI-CAMPAIGN.md).

## Jamhuri Day Amboseli campaign — 2026-12-07

The Jamhuri Day Amboseli Safari is a standalone Campaign with no linked Tour. Its full-width sales page has a sticky booking button, an accommodation jump link, scrollable property cards and an inline booking form. The joining safari starts at KSh 44,500 per person. The fixed trip runs 11–13 December 2026, with bookings closing on 10 December in Nairobi time. The form collects the visitor’s choice of stay and joining or private safari, plus an optional child count and one age for each child entered. See [setup and photo sources](docs/JAMHURI-AMBOSELI-CAMPAIGN.md).

## Christmas coast advance saver Campaign — 2026-10-27

The client requested a new coast Tour and linked Christmas Campaign using the existing Tour/Campaign composition, with an advance booking payment instead of a full holiday price and no travel-date question on this Campaign only. The exception is bound to the generated Campaign ID; all other Tour and Campaign pricing and date requirements remain unchanged. Code deployment creates drafts on the next administrator visit and does not publish incomplete content. No hotel, itinerary, amount, payment basis or payment terms were confirmed for this new offer; the earlier Diani webinar amount must not be reused automatically.

This Campaign's scoped payment controls render a clearly labelled advance booking payment, its basis and optional confirmed details. They never inherit a Tour full price. Its form, server validation and WhatsApp message omit dates, while private inquiry storage and queued team notification retain the shared flow. Details and completion steps: [Christmas coast Campaign](docs/CHRISTMAS-COAST-CAMPAIGN.md).

The client subsequently approved replacing this Campaign's “No booking commitment required” reassurance with two bullets: “Save upto 6000 per person” and “Offer Expires in 2 days”. These are fixed Campaign-only copy; the expiry wording does not introduce a countdown or automatic expiry. Other Tours and Campaigns retain their existing reassurance.

On 30 October 2026, the client confirmed this Campaign's first bullet as “SGR return ticket, Hotel Transfer, All Inclusive Meals,”, replacing “Inclusions and exclusions clarified”.

On 4 November 2026, the client revised the savings to “Save upto 4500 per person” and deadline to “Offer expires November 10th”, confirmed the KSh 60,000 advance as per family, and requested a 50% larger title using the full title-band width with natural wrapping. Mobile quote navigation scrolls to the quote panel; its own button opens the shared intake. A one-time administrator migration updates the stored payment basis and replaces the headline's existing “6000 per person” with “4500 per person”, preserving later editorial changes. This revision is delivered as a new Git commit for cPanel deployment.

The client subsequently removed the site header, including the top logo strip, and then the breadcrumbs from this Christmas Campaign on desktop and mobile. Both are omitted only for the identified Campaign; the page begins directly with its headline.

On 19 November 2026, the client extended this Campaign's expiry bullet to “Offer expires November 30th”. This supersedes the November 10th deadline and remains fixed copy without automatic expiry.

The client then approved replacing this Campaign's traveler-count question with required **Number of adults** and **Number of children (under 13)** (enter 0 if none), plus optional **Family activities** with the prompt “What activities would you like planned for your family?”. The server derives total travelers from the two counts. The reviewed WhatsApp message, private inquiry and queued team notification retain the counts, age band and requested activities. Other Tour and Campaign forms keep their existing questions.

## Diani presentation registration — 2026-09-30

The client approved a dedicated short webinar landing Page and matching thank-you Page at `/diani-christmas-presentation/` and `/diani-christmas-presentation/thank-you/`. This is an explicit exception to the Tour/Campaign quote flow: register for the presentation, then add it to a calendar. It neither books the holiday nor collects a payment.

The four visible answers are required name, required email, required booking-payment band and optional family priority. The client removed KES 50,000–59,999; the remaining choices are KES 60,000–79,999, KES 80,000–99,999 and KES 100,000 or more. KES 60,000 is the planned family booking payment and counts toward the holiday total. An answer is not a commitment and a higher band does not increase the holiday price. Actual holiday capacity is limited and may fill during the presentation, so visitors should come prepared to book if it suits them; no invented availability count or deadline is permitted.

The client subsequently requested the speaker description “Senior tour consultant and holiday expert.” and removal of the “Holiday example” family-price block from the form. The booking-payment question retains its KES 60,000 context and credit toward the holiday total. The header logo is a non-clickable image on both webinar Pages.

Registrations are private WordPress records with an administrator list and CSV export. Confirmation email is queued in the background through `wp_mail` and the existing FluentSMTP transport, with calendar links. The thank-you requires a signed receipt from a stored registration. One event configuration supplies Africa/Nairobi timing and the joining URL to both Pages, email, Google Calendar and ICS. Personal answers never enter URLs or analytics.

This is a scoped extension of the existing Wayfinder identity, using the client-pinned layout and copy brief. There is no replacement visual-world decision, concept roll or generated comp. Code delivery creates drafts; the unconfirmed event details remain blank until an editor supplies them.

## Inquiry date format — 2026-09-09

New quote inquiries require a full preferred travel date in `DD-MM-YYYY` format. The calendar selects days only; month-only entry is removed. Browser and server validation reject past dates and other formats. This supersedes earlier date-or-month inquiry requirements. Existing stored inquiries remain unchanged.

## Quote handoff update — 2026-09-09

The client replaced the visitor email handoff with WhatsApp only. The review ends with one **Send inquiry on Whatsapp** button and an inline WhatsApp icon. A compact **Edit message** button sits at the top right of the message preview and returns to the existing form with answers preserved. Remove unused visitor email-link construction, event handlers, and styles. Required email collection, private inquiry storage, background team email notifications, validation, and WhatsApp launch tracking remain unchanged. This decision supersedes earlier references to choosing WhatsApp or email in the quote flow.

## Business

| Item | Decision |
|---|---|
| Exact brand name | Holiday Kenya Safaris |
| Parent/operator relationship | Disclose discreetly that it is operated by Ashford Tours & Travel |
| Primary market | Local Kenyan travelers and local organizations |
| Positioning | Attainable-premium: better planned and more trustworthy than bargain poster sellers, warmer and more reachable than formal luxury operators |
| Initial commercial goal | Qualified quote inquiries generated from Facebook ads and high-intent website visits, handed off through WhatsApp or email |
| Checkout | Not part of the initial build |

## Product Scope

Include:

- Domestic road and flying safaris.
- Nairobi and regional excursions.
- Coast trips and relevant Mombasa experiences.
- Staycations.
- Couple, family, friend-group, chama, church, SACCO, school, youth, corporate, and other group packages.
- Mount Kenya, hiking, photography, conservation, and other suitable special-interest products.
- International holidays published by Ashford Tours & Travel that can be accurately offered to HKS customers.

Exclude by default:

- Visa services.
- Standalone airport or hotel transfers.
- Any product with implausible or unverified public information until reviewed.

## Content

- Retain factual itinerary, route, inclusion, exclusion, duration, and accommodation information from approved Ashford sources.
- Rewrite marketing copy around local identities, occasions, problems, desires, objections, and objectives.
- Do not restrict the whole website to Mercy. Support avatar-specific campaign pages and tour-page variants.
- Use native WordPress Posts for the public **Travel Guides** section. Posts are public editorial pages, not a private classification system.
- Give Posts two public discovery relationships through Secure Custom Fields: the shared Destination taxonomy and the Post-only Article Topic taxonomy.
- Seed Article Topics for Destination Guides, Planning & FAQs, Travel Inspiration, Comparisons, and Holiday Kenya Safaris News. Comparisons cover useful travel choices and trip formats.
- Support a reading-first Standard Guide and a conversion-focused Advertorial. A Standard Guide may link one Primary Tour; an Advertorial must link one published Primary Tour.
- Advertorial heroes place a fully expanded **What we’ll cover** outline immediately below the excerpt and before the opening quote action. It links every rendered body H2 and H3, nests H3 links beneath the preceding H2, assigns deterministic unique IDs where needed, and remains a simple non-sticky article aid with no active-section state.
- On desktop, the Advertorial breadcrumbs, context and H1 span the full hero width. The excerpt, outline and opening quote action sit beneath them beside a fixed 4:3 featured image. On mobile, the image remains hidden and the heading precedes the article-aid content in one column.
- Show no author name on Travel Guides pages, cards, archives, or related-guide modules. Featured images remain optional and missing imagery must produce an intentional text-led design.
- Related reading contains blog posts only: up to three editor-selected Posts first, then Posts sharing the Destination, then Posts sharing the Article Topic.
- Treat photographs uploaded or assigned by an authorized editor and used on published content as approved for the website.
- Use clear Kenyan English and KSh pricing.
- Any unavailable company information may be taken from Ashford's current website if relevant and verifiable; otherwise request it.

## Pricing

- Each Tour has one editable `From price per person (KSh)` field stored as `hks_from_price_ksh`.
- A positive Tour value displays as `From KSh X per person` on the Tour, its cards, catalogue and taxonomy archives, Destination pages, and related-Tour modules. Blank or zero produces no price output.
- For the client-authorized Ashford catalogue expansion, use the source low-season per-person amount, or a clearly credible published starting amount where no seasonal table exists, convert it with the live USD/KSh rate on the import date, and always round upward to the next KSh 500. Reject placeholder/deposit-like values.
- The repository import manifest records the original currency and amount, exchange-rate source, rate, conversion date, unrounded result, and published rounded KSh amount. These audit values do not become client editor fields.
- Campaigns retain their separate optional `From price per person (KSh)` field. A positive Campaign value overrides the linked Tour price on that Campaign; a blank Campaign value may inherit the linked Tour price.
- Prices do not have client-facing statuses, assumptions, checked dates, validity dates, seasonal rows, supplements, or automatic expiry. An authorized editor updates or removes the editable value manually.
- Campaign start and end dates do not automatically change the Campaign or Tour price or WordPress publication state.

## Editorial Approval and Field Economy

- Publishing is approval. An authorized editor's decision to publish public copy and assigned media is the client-confirmation signal.
- Any WordPress user who already has permission to publish the relevant content is treated as an authorized editor. This change does not alter roles, capabilities, or admin ownership.
- Draft content is not public. Blank optional fields are omitted with deliberate frontend fallbacks.
- Client-facing content forms contain only fields that display publicly or visibly control public discovery and placement.
- Tour date, source-audit, confirmation-status, rights-status, and price-assumption fields are removed from the client workflow.
- Campaigns are the only content records with start and end date fields. These dates are the explicit exception to the visible-output rule and serve campaign operations only. The preferred travel date or month in the inquiry form remains visitor input.
- Road safari, flying safari, coast experience, staycation, group package, and other product differences are expressed through Tour Type, Destination, Occasion, Travel Style, and the public itinerary—not pricing assumptions.
- Internal import notes may remain in repository source files. Stable IDs and legacy metadata may remain stored for backward compatibility but are not editable requirements and do not gate publication.
- Publishing does not permit invented prices, reviews, policies, availability, or operational claims. Imports normally remain drafts until an authorized editor reviews and publishes them; the dated Ashford expansion is the explicit client-authorized direct-publication exception, with unclear or unpriceable records retained as drafts.

## Conversion

- Official Holiday Kenya Safaris mobile and WhatsApp number: `+254 712 965 131`.
- Official public email: `info@holidaykenyasafaris.ke`.
- Official Instagram: `https://www.instagram.com/holidaykenyasafaris/`.
- Official Facebook: `https://www.facebook.com/people/Holiday-Kenya-Safaris/61591508593846/`.
- A global floating **Chat on WhatsApp** control opens the official number with a concise general reach-out message; on canonical Tour pages it adds the current Tour title and canonical link. It does not collect answers or create a WordPress inquiry record; structured quote actions continue to use the intake, recovery, review, and visitor-controlled launch flow.
- Every structured quote CTA opens an intake form before the visitor chooses WhatsApp or email.
- Required fields: name, phone, email, package, preferred travel date or month, and number of travelers.
- The form constructs one reviewed message that the visitor may open in WhatsApp or in an email addressed to `info@holidaykenyasafaris.ke`.
- Selecting `Review quote request` stores the validated inquiry privately in WordPress, creates its `HKS-######` reference, and queues the details for background delivery to the private repeatable notification-recipient list under **HKS Settings → Conversion**. The review step does not wait for SMTP. Identical retries are deduplicated; revised answers may trigger a new notification.
- A team-notification timestamp means WordPress handed the email to its configured mailer; Fluent SMTP logs remain the delivery record. WordPress records `WhatsApp opened` only after that launch click, analytics may record a non-sensitive `email_launch`, and neither visitor-controlled action may be described as proof that the reviewed message was sent.
- Campaign attribution and package context should be retained privately with the inquiry and in non-sensitive launch analytics. Campaign labels, Facebook/UTM source information, and the HKS destination number do not appear in the visitor-reviewed message.
- The canonical public CTA label is **Request a quote**.
- Canonical Tour pages use a persistent quote panel, not a permanently visible long booking form.
- The published Group Travel page uses the same intake, private recovery record, message review, and visitor-controlled WhatsApp/email handoff. It adds linked Destination and Tour choices, then uses the standard date/month and traveler-count fields.
- Group Travel Destination and Tour choices come from published catalogue records. The selected Destination is derived from the chosen Tour when the inquiry is stored; no duplicate client-maintained Group Travel fields are added.

## Website Scope

- Homepage.
- Tour catalogue.
- Destination pages.
- Tour/package detail pages.
- Travel Guides hub, Article Topic archives, Standard Guides, and Advertorials.
- About and trust page.
- Contact page.
- Reusable focused landing-page template for advertising.
- Future ability to add more campaign variations around the same tour.

## UI and UX Structure

- The approved catalogue contract governs the global navigation, image-led homepage, catalogue grids, and canonical Tour pages.
- The homepage is the only header exception: it omits the utility bar and overlays the existing logo and primary navigation directly on the hero using an almost-clear, lightly blurred Pale Mist surface. The header stays fixed at the top and changes to solid white after the visitor begins scrolling. Internal pages retain the two-level header.
- The homepage hero uses up to five published Featured Tours whose featured images are at least 1200 × 675 pixels. Hero eligibility does not depend on WordPress alt text; the repeated hero and preview images are decorative because the Tour title, destination, and labeled controls carry the same context. The active Tour title is the single H1, its CTA reads `Click here to book tour` and links to the canonical Tour, and portrait cards cycle every five seconds with minimal arrows, direct selection, swipe/drag, keyboard support, pause/resume, a synchronized progress line, and reduced-motion safeguards.
- Browse by destination appears directly below the hero, followed by the Featured Tours grid.
- Catalogue-mode implementation must keep the Wayfinder identity, HKS copy, shared conversion service, compact media treatment, clear package context, and accessible interactions.
- Standard website pages use light, browseable Catalogue mode.
- Focused paid-ad pages use the canonical Tour title-band, gallery, facts, quote-panel, tabs/disclosures, itinerary, related-Tour, and responsive structure. Campaigns preserve ad congruency through editable headline, supporting copy, first gallery image, price override, and navigation mode.
- Canonical Tour pages use a compact title and breadcrumb band followed by a desktop three-column composition: a vertical gallery rail capped at six visible thumbnails, one active image and a sticky quote panel. When more images exist, the sixth thumbnail shows a dark `+N more` overlay and opens the full gallery, preventing the rail from increasing the workspace row height. The active image has previous/next chevrons and advances every five seconds unless the visitor is interacting, the gallery is off-screen, the document is hidden or reduced motion is requested. Tour facts, accessible tabs, mobile disclosures, itinerary timeline, related Tours and the final quote prompt remain part of the canonical flow.
- A conventional booking sidebar is replaced by an HKS quote panel whose **Request a quote** button opens the approved intake, private recovery, message-review, and visitor-controlled WhatsApp/email handoff.
- Desktop navigation uses a utility bar plus product-led primary header. The utility bar carries a direct WhatsApp link with a prefilled, page-aware reach-out message; the primary header does not repeat it as a large button. Page-level quote actions still open the approved intake and recovery flow. Mobile uses a full-height accessible navigation drawer.
- Approved top-level navigation is Home, Safaris, Coast & Stays, Destinations, Travel Guides, Group Travel, About, and Contact. The mobile drawer retains a clear Request a quote action.
- Travel Guides appears between Destinations and Group Travel in the primary navigation. Its canonical hub is `/travel-guides/`.
- Header/mobile and footer links use native WordPress menu locations exposed as **Appearance > Site Menus**. One assigned two-level Primary menu drives both desktop dropdowns and mobile accordions; Footer has its own location. The prior catalogue-aware markup remains the fallback until an editor assigns a menu, preventing an empty header during rollout.
- Kenya and international Tours are separated by the public Tour Scope taxonomy. Destination remains the geographic taxonomy used beneath either scope.
- Destination is shared by Tours and native Posts so one place has one canonical Destination archive and one taxonomy sitemap entry. The Destination archive remains Tour-first: its main query, pagination, browse counts, and Tour navigation count published Tours only, while relevant Travel Guides appear in a separate section below the Tour catalogue.
- Standard Guides use a contextual **View this trip** link when a Primary Tour is assigned and have no persistent quote action. Advertorials use early and repeated **Request a quote** actions that open the shared intake and review flow, plus a desktop sticky Tour panel and a mobile sticky quote action after the opening CTA leaves view.
- Visa services, standalone transfers, and non-Tour service pages remain excluded.

## Brand

- Selected direction: The Wayfinder.
- Montserrat is the single website font for headings, body copy, navigation, forms, and controls; the outlined logo artwork remains unchanged.
- The website header and mobile navigation drawer use the same production lockup: `wp-content/themes/hks-wayfinder/assets/images/brand/holiday-kenya-safaris-logo.svg`. Browser icons and shared-link previews derive from this official artwork. The previous logo masters and exports are removed; retired web asset URLs redirect to official replacements.
- This lockup is approved for website identity, including browser icons and sharing images. Its existing reversed version serves dark surfaces. Special print and vehicle derivatives remain separate proofed production work.
- Use the classic raised-roof safari Defender mockup as an application reference, not as the main logo symbol.
- The brand does not need app-specific identity assets.

## Technology

- WordPress.
- Custom block theme with `theme.json`.
- Small site plugin for content models and business logic.
- Secure Custom Fields for structured fields, repeaters, relationships, and editor configuration.
- Version-controlled field definitions.
- No heavy page builder.
- No headless frontend in the initial release.

## Analytics

Prepare integrations for:

- Meta Pixel.
- Google Analytics 4.
- Optionally Google Tag Manager if selected during implementation.
- Quote CTA, inquiry, WhatsApp-launch, and email-launch events.
- UTM and campaign attribution.
- Consent and privacy controls appropriate to the final tracking setup.

Travel Guides use the minimal anonymous event set `view_article` and `article_primary_tour_click`, plus the existing `quote_cta_click`, `quote_form_complete`, and `whatsapp_launch` events when an Advertorial enters the quote flow. Article ID, format, Primary Tour ID, CTA location, public taxonomy slugs, and campaign attribution may be used; personal details and exact form answers may not.

Client IDs will be supplied later. Do not hard-code invented IDs.

## Phase 6 and 7 Delivery Decisions

- HKS Core `0.9.0` includes an idempotent, exact-match copy cleanup for previously seeded public Pages, Tours, and Campaign fields. It replaces only known implementation-facing seed phrases and does not overwrite independently edited wording or change publication status.
- Standard WordPress Pages use the Wayfinder title band and editorial content system; no new page builder or duplicate content model is introduced.
- About, Contact, Group Travel, and four legal routes were created through the existing guarded importer. Group Travel is published with a catalogue-driven quote planner; Contact and legal records stay in Draft until their missing project-level information is supplied.
- The 44 reviewed local Ashford candidates resolve to 40 Phase 7 draft imports: three already exist as MVP Tours and the generic `African-wildlife-safari` marketing page is excluded as non-quotable.
- Phase 7 is split into four operator-triggered batches: Road Safaris, Flying Safaris and Mount Kenya, Nairobi Excursions, and Mombasa Excursions.
- Catalogue migration preserves Ashford titles and source URLs, maps the four existing Tour taxonomies, and carries over source duration and route headings when available.
- The completed local migration assigned no automatic price. The new client-authorized Ashford expansion may assign source images, literal itinerary content, a converted low-season starting price, Tour Scope, Destinations, and other supported public Tour fields, then publish directly.
- Direct publication is limited to this client-authorized expansion. Contradictory, incomplete, or unpriceable products remain draft and are reported.
- Seeded records can be refreshed only while they remain Draft. Any record moved beyond Draft is protected from importer updates.
- Tour Type, Occasion/Audience, and Travel Style are public catalogue taxonomies, alongside Destination. Their canonical term routes use `/tour-types/`, `/occasions/`, and `/travel-styles/` respectively.
- Public taxonomy queries are constrained to published Tours. This is especially important for Occasion/Audience because Campaigns may share those terms without appearing in catalogue archives.
- Inquiry submission and WhatsApp launch testing is deferred until the client controls the destination number.
