# Christmas and New Year’s Amboseli safaris

## Four-day alternatives — 10 December 2026

The next administrator visit after deploying the code also creates two independent drafts under **Tours → Campaigns**:

| Campaign | Public path after publication | Travel dates | Starting price per person | Booking deadline |
| --- | --- | --- | --- | --- |
| 4-Day Christmas Amboseli Safari | `/campaigns/christmas-amboseli-safari-4-days/` | 24–27 December 2026 | KSh 49,500 | 20 December 2026 |
| 4-Day New Year’s Amboseli Safari | `/campaigns/new-years-amboseli-safari-4-days/` | 31 December 2026–3 January 2027 | KSh 49,500 | 28 December 2026 |

The client corrected New Year to start on **31 December**, rather than 1 January. Each new campaign has its own editable starting price, departure and booking deadline. Its return is calculated three days after departure. The original three-day offers below remain independent and return two days after departure. Repeated setup preserves editorial changes.

The longer offers include four days of Nairobi-return Land Cruiser transport and three nights at the same three property options, with full-board meals, **Game Drives**, park entry, a complimentary Maasai village visit and one litre of bottled water per person per day. On 10 December the client removed the fixed two-drive count from both four-day campaigns only. The three-day campaigns retain their two-game-drive wording. The exclusions are unchanged. The added itinerary day describes time at the accommodation.

Both variants reuse the existing sticky header, hero, accommodation carousel and selection, children and ages, reviewed booking message, private inquiry and background notification. The campaign's own four-day dates and ID flow through the form, saved inquiry, team notification, WhatsApp/email handoff and share metadata. No Tour is created or linked.

After reviewing and publishing the two drafts, purge all five campaign page caches. Every older Amboseli campaign's **Good to know → Are there other Amboseli holiday options?** FAQ links to both longer offers. The links identify dates and duration, omit the current page, and exclude draft, password-protected or dateless alternatives. They include stays with the same departure date and New Year's Eve, which starts before the original 1 January trip.

The new pages use the same existing JavaScript files and optimized assets. The fourth itinerary image reuses the existing Kibo image and responsive size. Mobile itinerary images remain 88-pixel thumbnails; the four-day itinerary has two columns on tablet and four on wide desktop.

Run `php -f tools/test_amboseli_four_day_wp.php <isolated wp-load.php>` for seed identity, dates, prices, preservation of editor changes, publication rules, share metadata, private save, child ages, team notification and FAQ publication checks. The script restores original statuses and prices and removes its test inquiries. The existing three-day integration suite remains `tools/test_jamhuri_amboseli_wp.php`.

## Original three-day departures

The first administrator visit after deployment creates **Christmas Amboseli Safari** as a draft under **Tours → Campaigns**. Its public path after publication is `/campaigns/christmas-amboseli-safari/`. It uses the same full-width page, camp photography, property carousel, illustrated itinerary and booking form as Jamhuri. The two campaigns use separate Campaign IDs and their own offer details.

The three-day Christmas campaign runs **25–27 December 2026**, revised by the client on 10 December. Bookings still close on **20 December 2026**, with the joining safari from **KSh 44,500 per person**. The next administrator visit after deployment updates the existing three-day campaign's departure once, as well as supplying 25 December for new setups. Subsequent editor changes are preserved. Its page, itinerary, FAQ references, share preview and new booking requests derive the revised dates from that one field. Clear the campaign page caches after deployment. The four-day Christmas campaign remains **24–27 December**.

The same administrator visit creates **New Year’s Amboseli Safari** as a separate draft at `/campaigns/new-years-amboseli-safari/`. It is prefilled for **1–3 January 2027**, with bookings closing on **28 December 2026** and a joining safari from **KSh 44,500 per person**.

Editors can update each campaign’s departure and booking deadline under **Amboseli travel dates**, and its rate in **From price per person (KSh)**. The page and booking request show a return two days after departure. The booking deadline is displayed on the page. Published campaigns continue to accept booking requests until an editor takes them offline. Both campaigns require a departure date before publication.

The form collects the lead traveller’s contact information, party size, optional child count and ages, preferred lodging and joining or private safari. The visitor reviews a booking message for their chosen safari before opening WhatsApp or email. The fixed trip dates are saved with the private inquiry and included in the background notification. A successful save uses the same Meta Lead event with the corresponding Campaign ID.

The same [Amboseli property and itinerary image sources](JAMHURI-AMBOSELI-CAMPAIGN.md#images) apply. Confirm property photo reuse before publication.

Run `php -f tools/test_jamhuri_amboseli_wp.php <local wp-load.php>` against the isolated WordPress fixture to verify the three booking routes and their separate dates, prices and publication rules.
