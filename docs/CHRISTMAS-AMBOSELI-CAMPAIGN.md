# Christmas Amboseli Safari

The first administrator visit after deployment creates **Christmas Amboseli Safari** as a draft under **Tours → Campaigns**. Its public path after publication is `/campaigns/christmas-amboseli-safari/`. It uses the same full-width page, camp photography, property carousel, illustrated itinerary and booking form as Jamhuri. The two campaigns use separate Campaign IDs and their own offer details.

The draft is prefilled for **24–26 December 2026**, with bookings closing on **20 December** and a joining safari from **KSh 44,500 per person**. Editors can update the departure and booking deadline under **Christmas Amboseli travel dates**, and the starting rate in **From price per person (KSh)**. The page and booking request show a return two days after departure. With no deadline entered, new requests close when the departure day starts in Nairobi. This campaign requires a departure date before publication.

The form collects the lead traveller’s contact information, party size, optional child count and ages, preferred lodging and joining or private safari. The visitor reviews a Christmas-specific booking message before choosing WhatsApp or email. The fixed trip dates are saved with the private inquiry and included in the background notification. A successful save uses the same Meta Lead event with the Christmas Campaign ID.

The same [Amboseli property and itinerary image sources](JAMHURI-AMBOSELI-CAMPAIGN.md#images) apply. Confirm property photo reuse before publication.

Run `php -f tools/test_jamhuri_amboseli_wp.php <local wp-load.php>` against the isolated WordPress fixture to verify the two booking routes and their separate dates, prices and publication rules.
