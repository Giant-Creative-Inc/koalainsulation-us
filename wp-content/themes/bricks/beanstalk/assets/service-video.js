(() => {
	const consent = window.koalaConsent;
	const videoUrl = url => consent ? consent.videoUrl(url) : url;
	const gate = (activate, deactivate) => consent ? consent.gate('functional', activate, deactivate) : activate();
	const frames = document.querySelectorAll('iframe[data-service-autoplay]');
	if (frames.length) {
		// WP Rocket captures the initial event while it loads delayed scripts.
		const events = ['pointerdown', 'touchstart', 'keydown', 'wheel', 'rocket-allScriptsLoaded'];
		const activate = event => {
			if (!event.isTrusted && event.type !== 'rocket-allScriptsLoaded') return;
			events.forEach(type => window.removeEventListener(type, activate, true));
			frames.forEach(frame => {
				const poster = frame.parentElement.querySelector('[data-service-video-poster]');
				const url = frame.dataset.serviceAutoplay;
				frame.addEventListener('load', () => {
					if (consent && !consent.allows('functional')) return;
					if (poster) poster.hidden = true;
					frame.removeAttribute('tabindex');
				});
				gate(() => {
					consent?.hideVideoNotice(frame.parentElement);
					frame.src = videoUrl(url);
				}, () => {
					frame.removeAttribute('src');
					frame.setAttribute('tabindex', '-1');
					if (poster) poster.hidden = false;
					consent?.showVideoNotice(frame.parentElement);
				});
			});
		};
		events.forEach(type => window.addEventListener(type, activate, { capture: true, passive: true }));
	}

	const pending = new WeakMap();
	document.addEventListener('click', event => {
		const button = event.target.closest('button[data-service-video-play]');
		if (!button) return;
		if (pending.has(button)) {
			if (consent && !consent.allows('functional')) consent.openPreferences();
			return;
		}

		const frame = document.createElement('iframe');
		frame.className = 'koala-service-process__video';
		frame.title = button.getAttribute('aria-label').replace(/^Play /, '');
		frame.allow = 'autoplay; fullscreen; picture-in-picture';
		frame.allowFullscreen = true;
		pending.set(button, true);
		gate(() => {
			frame.src = videoUrl(button.dataset.serviceVideoPlay);
			if (button.isConnected) button.replaceWith(frame);
			frame.focus({ preventScroll: true });
		}, () => {
			frame.removeAttribute('src');
			if (frame.isConnected) frame.replaceWith(button);
		});
		if (consent && !consent.allows('functional')) consent.openPreferences();
	});
})();
