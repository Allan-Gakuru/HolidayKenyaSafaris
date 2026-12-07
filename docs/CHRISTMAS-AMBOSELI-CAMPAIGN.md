# Christmas and New Year’s Amboseli safaris

The first administrator visit after deployment creates **Christmas Amboseli Safari** as a draft under **Tours → Campaigns**. Its public path after publication is `/campaigns/christmas-amboseli-safari/`. It uses the same full-width page, camp photography, property carousel, illustrated itinerary and booking form as Jamhuri. The two campaigns use separate Campaign IDs and their own offer details.

Christmas is prefilled for **24–26 December 2026**, with bookings closing on **20 December 2026** and a joining safari from **KSh 44,500 per person**.

The same administrator visit creates **New Year’s Amboseli Safari** as a separate draft at `/campaigns/new-years-amboseli-safari/`. It is prefilled for **1–3 January 2027**, with bookings closing on **28 December 2026** and a joining safari from **KSh 44,500 per person**.

Editors can update each campaign’s departure and booking deadline under **Amboseli travel dates**, and its rate in **From price per person (KSh)**. The page and booking request show a return two days after departure. The booking deadline is displayed on the page. Published campaigns continue to accept booking requests until an editor takes them offline. Both campaigns require a departure date before publication.

The form collects the lead traveller’s contact information, party size, optional child count and ages, preferred lodging and joining or private safari. The visitor reviews a booking message for their chosen safari before opening WhatsApp or email. The fixed trip dates are saved with the private inquiry and included in the background notification. A successful save uses the same Meta Lead event with the corresponding Campaign ID.

The same [Amboseli property and itinerary image sources](JAMHURI-AMBOSELI-CAMPAIGN.md#images) apply. Confirm property photo reuse before publication.

Run `php -f tools/test_jamhuri_amboseli_wp.php <local wp-load.php>` against the isolated WordPress fixture to verify the three booking routes and their separate dates, prices and publication rules.
