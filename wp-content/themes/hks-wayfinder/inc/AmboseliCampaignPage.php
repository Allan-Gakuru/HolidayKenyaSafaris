<?php
/** Focused, full-width layout for the standalone Amboseli campaigns. */
namespace HKS_Wayfinder;

use HolidayKenyaSafaris\Core\Campaigns\AmboseliCampaign;
use HolidayKenyaSafaris\Core\Conversion\QuoteBlock;

defined( 'ABSPATH' ) || exit;

final class AmboseliCampaignPage {

	public static function register(): void {
		register_block_type( 'hks-wayfinder/jamhuri-amboseli', array( 'api_version' => 3, 'render_callback' => array( self::class, 'render' ) ) );
		add_filter( 'single_template_hierarchy', array( self::class, 'template' ) );
		add_action( 'wp_enqueue_scripts', array( self::class, 'remove_unused_assets' ), 100 );
	}

	public static function is_current(): bool {
		return is_singular( 'hks_campaign' ) && class_exists( AmboseliCampaign::class ) && AmboseliCampaign::matches( get_queried_object_id() );
	}

	public static function template( array $templates ): array {
		if ( self::is_current() ) {
			array_unshift( $templates, 'single-jamhuri-amboseli.php' );
		}
		return $templates;
	}

	public static function enqueue(): void {
		$css = 'assets/css/jamhuri-amboseli.css';
		$js  = 'assets/js/jamhuri-amboseli.js';
		wp_enqueue_style( 'hks-inquiry' );
		wp_enqueue_style( 'hks-jamhuri-amboseli', get_theme_file_uri( $css ), array( 'hks-inquiry' ), (string) filemtime( get_theme_file_path( $css ) ) );
		// Let WordPress inline these small stylesheets within its size budget.
		// This avoids two render-blocking requests on a first mobile visit while
		// retaining dependency order, URL rewriting and the external-file fallback.
		wp_style_add_data( 'hks-inquiry', 'path', HKS_CORE_PATH . 'assets/css/inquiry.css' );
		wp_style_add_data( 'hks-jamhuri-amboseli', 'path', get_theme_file_path( $css ) );
		wp_enqueue_script( 'hks-jamhuri-amboseli', get_theme_file_uri( $js ), array(), (string) filemtime( get_theme_file_path( $js ) ), array( 'in_footer' => true, 'strategy' => 'defer' ) );
	}

	/** These standalone templates contain no core blocks or emoji artwork. */
	public static function remove_unused_assets(): void {
		if ( ! self::is_current() ) {
			return;
		}
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		wp_dequeue_style( 'wp-emoji-styles' );
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		// Keep global styles: they supply the existing typography and form tokens.
	}

	/** Discover the exact hero candidate and local font before parsing the page. */
	public static function preload_critical_assets(): void {
		$post_id = get_queried_object_id();
		if ( has_post_thumbnail( $post_id ) ) {
			$image_id = get_post_thumbnail_id( $post_id );
			$src = wp_get_attachment_image_url( $image_id, 'large' );
			$srcset = wp_get_attachment_image_srcset( $image_id, 'large' );
			if ( $src ) {
				?>
				<link rel="preload" as="image" href="<?php echo esc_url( $src ); ?>" fetchpriority="high"<?php if ( $srcset ) : ?> imagesrcset="<?php echo esc_attr( $srcset ); ?>" imagesizes="(min-width: 54rem) 57vw, 100vw"<?php endif; ?>>
				<?php
			}
		} else {
			// Mutually exclusive media queries match the <picture> source exactly.
			?>
			<link rel="preload" as="image" type="image/webp" href="<?php echo esc_url( self::media_url( 'hero-mobile' ) ); ?>" media="(max-width: 45rem)" fetchpriority="high">
			<link rel="preload" as="image" type="image/webp" href="<?php echo esc_url( self::media_url( 'hero-camp' ) ); ?>" media="not all and (max-width: 45rem)" fetchpriority="high">
			<?php
		}
		?>
		<link rel="preload" as="font" type="font/woff2" href="<?php echo esc_url( get_theme_file_uri( 'assets/fonts/montserrat-latin-variable.woff2' ) ); ?>" crossorigin>
		<?php
	}

	public static function sharing_metadata( int $post_id ): array {
		$offer = AmboseliCampaign::configuration( $post_id );
		$nights = 3 === $offer['nights'] ? __( 'three nights', 'hks-wayfinder' ) : __( 'two nights', 'hks-wayfinder' );
		$price = self::starting_price( $post_id );
		$title = get_the_title( $post_id );
		if ( $offer['dates_label'] ) {
			$title .= ' · ' . $offer['dates_label'];
		}
		return array(
			'title'       => $title,
			'description' => $price
				? sprintf( __( 'From KSh %1$s per person on the shared Land Cruiser safari. Nairobi return, %2$s and park entry included.', 'hks-wayfinder' ), number_format_i18n( $price ), $nights )
				: sprintf( __( 'Shared Land Cruiser safari with Nairobi return, %s and park entry included.', 'hks-wayfinder' ), $nights ),
			'image'       => set_url_scheme( get_theme_file_uri( 'assets/jamhuri-amboseli/amboseli-elephant-herd-share.jpg' ), 'https' ),
			'image_alt'   => __( 'A herd of African elephants in Amboseli National Park, Kenya', 'hks-wayfinder' ),
		);
	}

	public static function render(): string {
		if ( ! self::is_current() ) {
			return '';
		}
		$post_id = get_queried_object_id();
		$headline = get_post_meta( $post_id, 'hks_hero_headline', true ) ?: get_the_title( $post_id );
		$subhead = get_post_meta( $post_id, 'hks_supporting_copy', true );
		$price = self::starting_price( $post_id );
		$offer = AmboseliCampaign::configuration( $post_id );
		$occasion = $offer['occasion'];
		$deadline = $offer['deadline'];
		$dates_label = $offer['dates_label'];
		$other_departures = AmboseliCampaign::other_departures( $post_id );
		$four_day = 4 === $offer['days'];
		$days_word = $four_day ? 'four' : 'three';
		$nights_word = $four_day ? 'three' : 'two';
		$middle_day = $offer['departure'] ? $offer['departure']->modify( '+1 day' ) : null;
		$middle_heading = 'Jamhuri' === $occasion || ( $middle_day && '12-25' === $middle_day->format( 'm-d' ) )
			? $occasion . ' in elephant country' : 'A day in elephant country';
		$logo = get_theme_file_uri( 'assets/images/brand/holiday-kenya-safaris-logo.svg' );
		$days = array(
			array( 'Nairobi to Amboseli', 'Leave Nairobi in a Land Cruiser and settle into your camp or lodge in Amboseli.', 'day-arrival', 'The entrance to Amboseli National Park' ),
			array( $middle_heading, 'Spend ' . $occasion . ' in Amboseli, with the park’s open plains and a comfortable stay to come back to.', 'day-elephants', 'An elephant herd beneath Kilimanjaro in Amboseli' ),
		);
		if ( $four_day ) {
			$days[] = array( 'Time at your Amboseli stay', 'Take time to enjoy your camp or lodge, with full-board meals and a third night in Amboseli.', 'stay-kibo', 'Tented accommodation at Kibo Safari Camp' );
		}
		$days[] = array( 'Back to Nairobi', 'Check out after your ' . ( $four_day ? 'third' : 'second' ) . ' night and travel back to Nairobi in your Land Cruiser.', 'day-return', 'A dirt road across the Amboseli landscape' );
		$stays = array(
			'kilima' => array( 'Rooms or safari tents.', 'Take time out on a private veranda between drives, with places to sit out and take in the landscape.', 'A safari tent at Kilima Safari Camp' ),
			'sopa' => array( 'A classic lodge with a pool.', 'Settle into the foothills of Kilimanjaro and linger over a meal on the outdoor terrace.', 'A guest room at Amboseli Sopa Lodge' ),
			'kibo' => array( 'En-suite safari tents.', 'Sleep under canvas and wind down after a drive on the open-air dining terrace.', 'Tented accommodation at Kibo Safari Camp' ),
		);

		ob_start();
		?>
		<div class="hks-amboseli-campaign">
			<a class="skip-link" href="#main-content">Skip to content</a>
			<header class="site-header">
				<div class="shell header-inner">
					<img class="brand" src="<?php echo esc_url( $logo ); ?>" width="144" height="55" alt="Holiday Kenya Safaris">
					<?php self::book_link( $offer['cta_label'], 'header', 'header-cta' ); ?>
				</div>
			</header>
			<main id="main-content" tabindex="-1">
				<section class="hero" aria-labelledby="trip-title">
					<figure class="hero-photo">
						<?php if ( has_post_thumbnail( $post_id ) ) : ?>
							<?php echo wp_get_attachment_image( get_post_thumbnail_id( $post_id ), 'large', false, array( 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(min-width: 54rem) 57vw, 100vw' ) ); ?>
						<?php else : ?>
							<picture>
								<source media="(max-width: 45rem)" srcset="<?php echo esc_url( self::media_url( 'hero-mobile' ) ); ?>">
								<img src="<?php echo esc_url( self::media_url( 'hero-camp' ) ); ?>" width="1440" height="960" alt="Kibo Safari Camp’s tents in the Amboseli landscape beneath Kilimanjaro" fetchpriority="high">
							</picture>
							<figcaption>Kibo Safari Camp, Amboseli</figcaption>
						<?php endif; ?>
					</figure>
					<div class="hero-content">
						<div class="hero-inner">
							<h1 id="trip-title"><?php echo esc_html( $headline ); ?></h1>
							<?php if ( $subhead ) : ?><p class="hero-hook"><?php echo esc_html( $subhead ); ?></p><?php endif; ?>
							<p class="hero-description"><?php echo esc_html( ucfirst( $nights_word ) ); ?> nights away together, <?php echo $four_day ? 'game drives' : 'two game drives'; ?> and Nairobi return in a shared Land Cruiser.</p>
							<?php if ( $dates_label ) : ?><p class="trip-dates"><?php echo esc_html( $dates_label ); ?></p><?php endif; ?>
							<?php if ( $price ) : ?><?php self::price( $price ); ?><?php endif; ?>
							<div class="hero-actions">
								<?php self::book_link( $offer['cta_label'], 'hero' ); ?>
								<a class="button button-secondary" href="#accommodation">Where will I sleep?</a>
							</div>
							<?php if ( $deadline ) : ?>
								<p class="deadline">Bookings close <?php self::deadline( $deadline ); ?></p>
							<?php endif; ?>
						</div>
					</div>
				</section>

				<div class="trip-facts">
					<ul class="shell fact-list" aria-label="Trip highlights">
						<li><strong><?php echo esc_html( $offer['days'] ); ?> days</strong><span><?php echo esc_html( $offer['nights'] ); ?> nights in Amboseli</span></li>
						<li><strong>Nairobi return</strong><span>Land Cruiser transport</span></li>
						<li><strong><?php echo $four_day ? 'Game Drives' : '2 game drives'; ?></strong><span>Amboseli National Park</span></li>
						<li><strong>Park fees included</strong><span>Full-board meals</span></li>
					</ul>
				</div>

				<section class="section experience" aria-labelledby="experience-title">
					<div class="shell editorial-grid">
						<h2 id="experience-title">Spend <?php echo esc_html( $occasion ); ?> beneath Kilimanjaro.</h2>
						<div class="prose">
							<p>From the Land Cruiser, watch for elephants moving across the plains. When the clouds lift, Kilimanjaro can fill the skyline.</p>
							<p>After a day out, come back to dinner and a place to settle in together. The drive, the stay, meals and park entry are already part of the trip.</p>
						</div>
					</div>
				</section>

				<section class="section itinerary" aria-labelledby="itinerary-title">
					<div class="shell">
						<div class="section-heading">
							<h2 id="itinerary-title">Your <?php echo esc_html( $days_word ); ?> days in Amboseli</h2>
							<p><?php echo $four_day ? 'Game Drives' : 'Two game drives'; ?> and a complimentary Maasai village visit are included across the trip.</p>
						</div>
						<ol class="route<?php echo $four_day ? ' route-four-days' : ''; ?>">
							<?php foreach ( $days as $index => list( $heading, $description, $image, $alt ) ) : ?>
								<?php $day = $offer['departure'] ? $offer['departure']->modify( '+' . $index . ' days' ) : null; ?>
								<?php $stay_image = 'stay-kibo' === $image; ?>
								<li>
									<img src="<?php echo esc_url( self::media_url( $image ) ); ?>" srcset="<?php echo esc_url( self::media_url( $image . ( $stay_image ? '-560' : '-small' ) ) ); ?> <?php echo $stay_image ? '560w' : '240w'; ?>, <?php echo esc_url( self::media_url( $image ) ); ?> <?php echo $stay_image ? '720w' : '640w'; ?>" sizes="<?php echo $four_day ? '(max-width: 45.99rem) 88px, (min-width: 70rem) 24vw, 46vw' : '(max-width: 45.99rem) 88px, 32vw'; ?>" width="<?php echo $stay_image ? '720' : '640'; ?>" height="<?php echo $stay_image ? '450' : '400'; ?>" alt="<?php echo esc_attr( $alt ); ?>" loading="lazy" decoding="async">
									<div>
									<?php if ( $day ) : ?>
										<time datetime="<?php echo esc_attr( $day->format( 'Y-m-d' ) ); ?>"><?php echo esc_html( $day->format( 'l, j F' ) ); ?></time>
									<?php else : ?>
										<span class="route-day">Day <?php echo esc_html( $index + 1 ); ?></span>
									<?php endif; ?>
										<h3><?php echo esc_html( $heading ); ?></h3>
										<p><?php echo esc_html( $description ); ?></p>
									</div>
								</li>
							<?php endforeach; ?>
						</ol>
					</div>
				</section>

				<section id="accommodation" class="section accommodation" aria-labelledby="stay-title" tabindex="-1">
					<div class="shell" data-hks-stay-carousel>
						<div class="section-heading stay-heading">
							<div>
								<h2 id="stay-title">Where will I sleep?</h2>
								<p>Spend <?php echo esc_html( $nights_word ); ?> nights with full-board meals at one of these Amboseli stays.</p>
							</div>
							<div class="stay-controls" hidden>
								<span class="stay-browse"><?php esc_html_e( 'Browse all three stays', 'hks-wayfinder' ); ?></span>
								<button type="button" data-hks-stay-prev aria-controls="amboseli-stays" aria-label="Previous accommodation"><span aria-hidden="true"></span></button>
								<button type="button" data-hks-stay-next aria-controls="amboseli-stays" aria-label="Next accommodation"><span aria-hidden="true"></span></button>
							</div>
						</div>
						<div class="stays" id="amboseli-stays" role="region" aria-labelledby="stay-title" tabindex="0">
							<?php foreach ( AmboseliCampaign::accommodations() as $key => $name ) : ?>
								<?php list( $summary, $description, $alt ) = $stays[ $key ]; ?>
								<article class="stay">
									<img src="<?php echo esc_url( self::media_url( 'stay-' . $key ) ); ?>" srcset="<?php echo esc_url( self::media_url( 'stay-' . $key . '-560' ) ); ?> 560w, <?php echo esc_url( self::media_url( 'stay-' . $key ) ); ?> 720w" sizes="auto, (max-width: 45.99rem) min(86vw, 352px), 33vw" width="720" height="450" alt="<?php echo esc_attr( $alt ); ?>" loading="lazy" decoding="async">
									<div class="stay-copy">
										<h3><?php echo esc_html( $name ); ?></h3>
										<p class="stay-highlight"><?php echo esc_html( $summary ); ?></p>
										<p><?php echo esc_html( $description ); ?></p>
										<a class="button stay-request" href="#booking" data-hks-amboseli-book="accommodation" data-hks-stay="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'Request this stay at %s', 'hks-wayfinder' ), $name ) ); ?>"><?php esc_html_e( 'Request this stay', 'hks-wayfinder' ); ?></a>
									</div>
								</article>
							<?php endforeach; ?>
						</div>
						<p class="stay-note">Tell us which stay you prefer. We’ll confirm the property, room type and total before you pay.</p>
					</div>
				</section>

				<section class="section offer" aria-labelledby="offer-title">
					<div class="shell editorial-grid offer-grid">
						<div>
							<h2 id="offer-title">What your safari includes</h2>
							<?php if ( $price ) : ?><?php self::price( $price ); ?><?php endif; ?>
							<p class="price-note"><?php if ( $price ) : ?>The starting price is for the joining safari. <?php endif; ?>Choose a private safari in the form if you’d prefer a Land Cruiser for your party. We’ll confirm its price separately.</p>
							<?php self::book_link( $offer['cta_label'], 'offer' ); ?>
						</div>
						<div class="offer-details">
							<ul class="inclusions">
								<li><?php echo esc_html( ucfirst( $days_word ) ); ?> days of Land Cruiser transport, Nairobi return</li>
								<li><?php echo esc_html( ucfirst( $nights_word ) ); ?> nights at Kilima Safari Camp, Amboseli Sopa Lodge or Kibo Safari Camp</li>
								<li>Full-board meals</li>
								<li><?php echo $four_day ? 'Game Drives' : 'Two game drives'; ?> in Amboseli National Park</li>
								<li>Amboseli National Park entry fees</li>
								<li>Complimentary Maasai village visit</li>
								<li>One litre of bottled mineral water per person, per day</li>
							</ul>
							<div class="exclusions"><h3>Exclusions</h3><p>Balloon safari, driver tips, personal expenses and anything outside the inclusions above.</p></div>
						</div>
					</div>
				</section>

				<section class="booking-section" aria-labelledby="close-title">
					<div class="close">
						<div class="shell close-inner">
							<h2 id="close-title"><?php if ( $deadline ) : ?>Bookings close <?php self::deadline( $deadline ); ?><?php else : ?>Spend <?php echo esc_html( $occasion ); ?> in Amboseli<?php endif; ?></h2>
							<p>If you’re ready to spend <?php echo esc_html( $occasion ); ?> in Amboseli, start your booking below.</p>
						</div>
					</div>
					<div id="booking" class="booking-shell" tabindex="-1">
						<?php echo QuoteBlock::render( array( 'location' => 'booking' ) ); ?>
						<noscript><p>Enable JavaScript to review your booking request.</p></noscript>
					</div>
				</section>

				<section class="section faq" aria-labelledby="faq-title">
					<div class="shell editorial-grid">
						<h2 id="faq-title">Good to know</h2>
						<div class="faq-list">
							<details><summary>How does the joining safari work?</summary><p>You’ll travel with other guests in the Land Cruiser. The safari starts and ends in Nairobi.</p></details>
							<details><summary>How is my accommodation confirmed?</summary><p>Choose your preferred stay when you book. We’ll confirm the property, room type and total price with you before payment.</p></details>
							<details><summary>What if I’m travelling with children?</summary><p>Include their number and ages so we can confirm room arrangements and pricing for your party.</p></details>
							<?php if ( $other_departures ) : ?>
								<details>
									<summary><?php esc_html_e( 'Are there other Amboseli holiday options?', 'hks-wayfinder' ); ?></summary>
									<ul class="faq-departures">
										<?php foreach ( $other_departures as $departure_id => $departure ) : ?>
											<li><a href="<?php echo esc_url( get_permalink( $departure_id ) ); ?>"><?php echo esc_html( get_the_title( $departure_id ) ); ?></a> <span><?php echo esc_html( $departure['dates_label'] . ' · ' . $departure['days'] . ' days, ' . $departure['nights'] . ' nights' ); ?></span></li>
										<?php endforeach; ?>
									</ul>
								</details>
							<?php endif; ?>
						</div>
					</div>
				</section>
			</main>
			<footer class="site-footer">
				<div class="shell footer-inner">
					<p class="footer-brand">Holiday Kenya Safaris</p>
					<details class="photo-credit">
						<summary>Photography</summary>
						<p>Stays: <a href="https://madahotels.com/Kilima-safari-camp.html">Kilima Safari Camp / Mada Hotels</a>, <a href="https://www.sopalodges.com/downloads">Amboseli Sopa Lodge</a> and <a href="https://kibosafaricamp.com/photo-gallery/">Kibo Safari Camp</a>.</p>
						<p>Amboseli: <a href="https://commons.wikimedia.org/wiki/File:Amboseli_national_park_gate.jpg">Janak Bhatta</a> (<a href="https://creativecommons.org/licenses/by/4.0/">CC BY 4.0</a>), <a href="https://www.pexels.com/photo/elephant-family-on-savannah-26924191/">Kévin et Laurianne Langlais</a> and <a href="https://unsplash.com/photos/a-dirt-road-that-is-next-to-a-body-of-water-HA2ovbI2OqI">Sweder Breet</a>. Photos resized and cropped.</p>
						<p>Share photo: <a href="https://commons.wikimedia.org/wiki/File:Herd_of_brown_elephants_(32848309077).jpg">Kandukuru Nagarjun</a> (<a href="https://creativecommons.org/licenses/by/2.0/">CC BY 2.0</a>), cropped and resized.</p>
					</details>
				</div>
			</footer>
		</div>
		<?php
		return (string) ob_get_clean();
	}

	private static function media_url( string $file ): string {
		return get_theme_file_uri( 'assets/jamhuri-amboseli/' . $file . '.webp' );
	}

	private static function book_link( string $label, string $location, string $class = '' ): void {
		?>
		<a class="button <?php echo esc_attr( $class ); ?>" href="#booking" data-hks-amboseli-book="<?php echo esc_attr( $location ); ?>"><?php echo esc_html( $label ); ?><span class="arrow arrow-down" aria-hidden="true"></span></a>
		<?php
	}

	private static function starting_price( int $post_id ): int {
		$price = get_post_meta( $post_id, 'hks_campaign_from_price_ksh', true );
		return is_scalar( $price ) && preg_match( '/^[1-9][0-9]*$/D', (string) $price ) ? (int) $price : 0;
	}

	private static function price( int $price ): void {
		?>
		<p class="price"><span>From</span> <strong>KSh <?php echo esc_html( number_format_i18n( $price ) ); ?></strong> <span>per person</span></p>
		<?php
	}

	private static function deadline( \DateTimeImmutable $date ): void {
		?>
		<time datetime="<?php echo esc_attr( $date->format( 'Y-m-d' ) ); ?>"><?php echo esc_html( $date->format( 'j F' ) ); ?></time>
		<?php
	}
}
