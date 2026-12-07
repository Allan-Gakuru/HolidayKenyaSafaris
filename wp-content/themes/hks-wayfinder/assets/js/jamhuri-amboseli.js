document.querySelectorAll('[data-hks-stay-carousel]').forEach((carousel) => {
	const track = carousel.querySelector('.stays');
	const controls = carousel.querySelector('.stay-controls');
	const previous = carousel.querySelector('[data-hks-stay-prev]');
	const next = carousel.querySelector('[data-hks-stay-next]');
	const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

	function update() {
		const end = track.scrollWidth - track.clientWidth;
		controls.hidden = end < 2;
		previous.disabled = track.scrollLeft < 2;
		next.disabled = end - track.scrollLeft < 2;
	}

	function move(direction) {
		const card = track.firstElementChild;
		const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
		track.scrollBy({ left: direction * (card.offsetWidth + gap), behavior: reduceMotion.matches ? 'instant' : 'smooth' });
	}

	previous.addEventListener('click', () => move(-1));
	next.addEventListener('click', () => move(1));
	track.addEventListener('scroll', update, { passive: true });
	new ResizeObserver(update).observe(track);
	update();
});
