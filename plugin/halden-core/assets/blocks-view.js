/* Halden Core — front-end behaviour for the dynamic blocks. No dependencies (Leaflet only for the map). */
(() => {
	'use strict';
	const D = window.HaldenData || {};
	const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
	const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;
	const $ = (s, r = document) => r.querySelector(s);
	const $$ = (s, r = document) => [...r.querySelectorAll(s)];
	const api = (path, opts = {}) => fetch(D.api + path, { headers: { 'Content-Type': 'application/json' }, ...opts })
		.then(async (r) => {
			const data = await r.json().catch(() => ({}));
			if (!r.ok) throw Object.assign(new Error(data.message || 'Something went wrong. Please try again.'), { data, status: r.status });
			return data;
		});
	const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
	const onScroll = (fn) => {
		let ticking = false;
		const run = () => { ticking = false; fn(); };
		addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(run); } }, { passive: true });
		addEventListener('resize', () => requestAnimationFrame(run));
		fn();
	};
	const clamp = (v, a, b) => Math.min(b, Math.max(a, v));

	/* ---------------------------------------------------------------- reveals */
	const io = 'IntersectionObserver' in window ? new IntersectionObserver((es) => es.forEach((e) => {
		if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
	}), { rootMargin: '0px 0px -10% 0px' }) : null;
	const watch = (el) => (io && !reduced ? io.observe(el) : el.classList.add('is-in'));
	$$('[data-h-reveal]').forEach((el) => {
		const sibs = [...el.parentElement.children].filter((c) => c.hasAttribute('data-h-reveal'));
		el.style.setProperty('--d', (sibs.indexOf(el) % 5) * 0.09 + 's');
		watch(el);
	});
	$$('[data-h-wipe], .h-chef__sig').forEach(watch);

	// Inner-image parallax.
	const par = $$('[data-h-parallax]');
	if (par.length && !reduced) {
		onScroll(() => par.forEach((img) => {
			const r = img.parentElement.getBoundingClientRect();
			if (r.bottom < 0 || r.top > innerHeight) return;
			const p = (r.top + r.height / 2 - innerHeight / 2) / innerHeight;
			img.style.transform = `translate3d(0, ${(-8 + p * -10).toFixed(2)}%, 0)`;
		}));
	}

	/* ---------------------------------------------------------------- hero */
	$$('[data-h-hero]').forEach((hero) => {
		const imgs = $$('.h-hero__media img', hero);
		if (imgs.length > 1 && !reduced) {
			let i = 0;
			setInterval(() => {
				if (document.hidden) return;
				imgs[i].classList.remove('is-active');
				i = (i + 1) % imgs.length;
				imgs[i].classList.add('is-active');
			}, 6500);
		}
		// Live availability pill.
		const live = $('[data-h-live]', hero);
		if (live && D.api) {
			api('status').then((s) => {
				live.querySelector('span').textContent = s.label;
				live.classList.add(s.today ? 'is-open' : 'is-later');
			}).catch(() => { live.querySelector('span').textContent = 'Reserve a table'; });
		}
		// Embers: a few dozen glowing sparks drifting up from the bottom of the frame.
		const cv = $('.h-hero__embers', hero);
		if (!cv || reduced) return;
		const ctx = cv.getContext('2d');
		let w = 0, h = 0, dpr = Math.min(2, devicePixelRatio || 1), visible = true;
		const N = innerWidth < 760 ? 26 : 60;
		const sparks = [];
		const size = () => { w = cv.clientWidth; h = cv.clientHeight; cv.width = w * dpr; cv.height = h * dpr; ctx.setTransform(dpr, 0, 0, dpr, 0, 0); };
		const spawn = (s, init) => {
			s.x = Math.random() * w;
			s.y = init ? Math.random() * h : h + 10;
			s.r = 0.6 + Math.random() * 1.8;
			s.vy = 0.25 + Math.random() * 0.9;
			s.vx = (Math.random() - 0.5) * 0.3;
			s.life = 0;
			s.max = 300 + Math.random() * 500;
			s.ph = Math.random() * 6.28;
		};
		size();
		for (let i = 0; i < N; i++) { const s = {}; spawn(s, true); sparks.push(s); }
		addEventListener('resize', size);
		new IntersectionObserver(([e]) => { visible = e.isIntersecting; }).observe(hero);
		const frame = (t) => {
			requestAnimationFrame(frame);
			if (!visible || document.hidden) return;
			ctx.clearRect(0, 0, w, h);
			for (const s of sparks) {
				s.life++;
				s.y -= s.vy;
				s.x += s.vx + Math.sin(t * 0.001 + s.ph) * 0.35;
				const a = Math.sin(Math.min(1, s.life / s.max) * Math.PI) * (0.55 + 0.45 * Math.sin(t * 0.008 + s.ph));
				if (s.life > s.max || s.y < -10) spawn(s, false);
				const g = ctx.createRadialGradient(s.x, s.y, 0, s.x, s.y, s.r * 5);
				g.addColorStop(0, `rgba(255,190,120,${a})`);
				g.addColorStop(0.35, `rgba(240,120,50,${a * 0.5})`);
				g.addColorStop(1, 'rgba(240,120,50,0)');
				ctx.fillStyle = g;
				ctx.beginPath();
				ctx.arc(s.x, s.y, s.r * 5, 0, 6.283);
				ctx.fill();
			}
		};
		requestAnimationFrame(frame);
	});

	/* ---------------------------------------------------------------- signatures reel */
	$$('[data-h-reel]').forEach((sec) => {
		const track = $('[data-h-reel-track]', sec);
		const bar = $('[data-h-reel-bar]', sec);
		const sticky = $('.h-sig__sticky', sec);
		const canPin = () => !reduced && innerWidth > 1100;
		let dist = 0;
		const layout = () => {
			if (!canPin()) { sec.classList.remove('is-pinned'); track.style.transform = ''; return; }
			sec.classList.add('is-pinned');
			dist = Math.max(0, track.scrollWidth - innerWidth);
			sec.style.setProperty('--h-reel-h', (sticky.offsetHeight + dist) + 'px');
		};
		layout();
		addEventListener('load', layout);
		addEventListener('resize', layout);
		onScroll(() => {
			if (!sec.classList.contains('is-pinned')) {
				if (bar) bar.style.width = (track.scrollLeft / Math.max(1, track.scrollWidth - track.clientWidth) * 100) + '%';
				return;
			}
			const r = sec.getBoundingClientRect();
			const p = clamp(-r.top / Math.max(1, sec.offsetHeight - innerHeight), 0, 1);
			track.style.transform = `translate3d(${-p * dist}px,0,0)`;
			if (bar) bar.style.width = (p * 100) + '%';
		});
		track.addEventListener('scroll', () => { if (!sec.classList.contains('is-pinned') && bar) bar.style.width = (track.scrollLeft / Math.max(1, track.scrollWidth - track.clientWidth) * 100) + '%'; }, { passive: true });
	});

	/* ---------------------------------------------------------------- menu */
	$$('[data-h-menu]').forEach((menu) => {
		// Active course in the index.
		const links = $$('[data-h-course]', menu);
		const secs = $$('[data-h-course-section]', menu);
		if (io) {
			const cio = new IntersectionObserver((es) => es.forEach((e) => {
				if (!e.isIntersecting) return;
				links.forEach((l) => l.classList.toggle('is-active', l.dataset.hCourse === e.target.dataset.hCourseSection));
			}), { rootMargin: '-35% 0px -55% 0px' });
			secs.forEach((s) => cio.observe(s));
		}
		links.forEach((a) => a.addEventListener('click', (e) => {
			const t = document.getElementById('course-' + a.dataset.hCourse);
			if (!t) return;
			e.preventDefault();
			if (window.haldenLenis) window.haldenLenis.scrollTo(t, { offset: -110, duration: 1.2 });
			else t.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth' });
			history.replaceState(null, '', '#course-' + a.dataset.hCourse);
		}));

		// Dietary filters (AND).
		const chips = $$('[data-h-diet]', menu);
		const dishes = $$('.h-dish', menu);
		const count = $('[data-h-count]', menu);
		const empty = $('[data-h-empty]', menu);
		const apply = () => {
			const on = chips.filter((c) => c.getAttribute('aria-pressed') === 'true').map((c) => c.dataset.hDiet);
			let n = 0;
			dishes.forEach((d) => {
				const tags = (d.dataset.diet || '').split(' ');
				const ok = on.every((t) => tags.includes(t));
				d.classList.toggle('is-hidden', !ok);
				if (ok) n++;
			});
			secs.forEach((s) => { s.hidden = !$$('.h-dish:not(.is-hidden)', s).length; });
			if (count) count.textContent = on.length ? `${n} dish${n === 1 ? '' : 'es'}` : '';
			if (empty) empty.hidden = n > 0;
			if (window.ScrollTrigger) window.ScrollTrigger.refresh();
		};
		chips.forEach((c) => c.addEventListener('click', () => { c.setAttribute('aria-pressed', c.getAttribute('aria-pressed') === 'true' ? 'false' : 'true'); apply(); }));

		// Floating preview that follows the cursor, tilting with its velocity.
		const prev = $('.h-preview', menu);
		if (!prev || !fine) return;
		const img = $('img', prev);
		document.body.appendChild(prev); // escape transformed ancestors
		let x = innerWidth / 2, y = innerHeight / 2, cx = x, cy = y, vx = 0, active = null, raf = 0;
		const loop = () => {
			raf = requestAnimationFrame(loop);
			const nx = cx + (x - cx) * (reduced ? 1 : 0.14);
			vx = nx - cx;
			cx = nx;
			cy += (y - cy) * (reduced ? 1 : 0.14);
			prev.style.transform = `translate3d(${cx + 40}px, ${cy - 160}px, 0) rotate(${clamp(vx * 0.6, -12, 12)}deg)`;
		};
		const show = (d) => {
			if (!d.dataset.img) return;
			if (active !== d) {
				active = d;
				const src = d.dataset.img;
				if (img.getAttribute('src') !== src) {
					prev.classList.remove('is-on');
					const pre = new Image();
					pre.onload = () => { if (active === d) { img.src = src; prev.classList.add('is-on'); } };
					pre.src = src;
					return;
				}
			}
			prev.classList.add('is-on');
			if (!raf) loop();
		};
		menu.addEventListener('mousemove', (e) => { x = e.clientX; y = e.clientY; }, { passive: true });
		dishes.forEach((d) => {
			d.addEventListener('mouseenter', (e) => { x = e.clientX; y = e.clientY; if (!raf) { cx = x; cy = y; loop(); } show(d); });
			d.addEventListener('mouseleave', () => { active = null; prev.classList.remove('is-on'); });
		});
		addEventListener('scroll', () => { if (active) { active = null; prev.classList.remove('is-on'); } }, { passive: true });
	});

	/* ---------------------------------------------------------------- tasting */
	$$('[data-h-tasting]').forEach((sec) => {
		const items = $$('.h-tasting__course', sec);
		const imgs = $$('.h-tasting__frame img', sec);
		const num = $('[data-h-tasting-num]', sec);
		const set = (i) => {
			items.forEach((c, k) => c.classList.toggle('is-on', k === i));
			imgs.forEach((im) => im.classList.toggle('is-on', +im.dataset.i === i));
			if (num) num.textContent = items[i].querySelector('.h-tasting__n').textContent;
		};
		if (io) {
			const tio = new IntersectionObserver((es) => es.forEach((e) => { if (e.isIntersecting) set(+e.target.dataset.i); }), { rootMargin: '-45% 0px -45% 0px' });
			items.forEach((c) => tio.observe(c));
		}
		const t = $('[data-h-pairing]', sec);
		if (t) t.addEventListener('click', () => {
			const on = t.getAttribute('aria-pressed') !== 'true';
			t.setAttribute('aria-pressed', on);
			sec.classList.toggle('is-pairing', on);
		});
	});

	/* ---------------------------------------------------------------- reservation */
	$$('[data-h-book]').forEach((root) => {
		const panel = $('.h-book__panel', root);
		const st = { party: 2, date: '', time: '', label: '', month: '', days: {} };
		const today = new Date((D.today || new Date().toISOString().slice(0, 10)) + 'T12:00:00');
		const lastDay = new Date(today); lastDay.setDate(lastDay.getDate() + (D.window || 60));
		let view = new Date(today.getFullYear(), today.getMonth(), 1);
		const grid = $('.h-cal__grid', root);
		const monthEl = $('.h-cal__month', root);
		const timesWrap = $('[data-h-times]', root);
		const timesGrid = $('.h-times__grid', root);
		const timesNote = $('.h-times__note', root);
		const details = $('[data-h-details]', root);
		const done = $('[data-h-done]', root);
		const err = $('.h-book__err', details);
		const ymd = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
		const pretty = (s) => new Date(s + 'T12:00:00').toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric' });

		const step = (n) => {
			panel.dataset.step = n;
			$$('.h-book__steps li', root).forEach((li) => {
				const s = +li.dataset.s;
				li.classList.toggle('is-on', s === n);
				li.classList.toggle('is-done', s < n);
			});
		};

		const loadMonth = () => {
			const key = `${view.getFullYear()}-${String(view.getMonth() + 1).padStart(2, '0')}`;
			monthEl.textContent = view.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
			$('[data-cal="-1"]', root).disabled = view <= new Date(today.getFullYear(), today.getMonth(), 1);
			$('[data-cal="1"]', root).disabled = new Date(view.getFullYear(), view.getMonth() + 1, 1) > lastDay;
			grid.classList.add('is-loading');
			return api(`calendar?month=${key}&party=${st.party}`).then((r) => {
				st.days = r.days || {};
				drawMonth();
			}).catch(() => { grid.innerHTML = '<p class="h-times__note">Could not load availability. Please call us.</p>'; })
				.finally(() => grid.classList.remove('is-loading'));
		};

		const labels = { open: 'available', limited: 'few tables left', full: 'fully booked', closed: 'closed', past: 'past', out: 'not yet open for booking' };
		const drawMonth = () => {
			const first = new Date(view.getFullYear(), view.getMonth(), 1);
			const pad = (first.getDay() + 6) % 7; // Monday first
			const days = new Date(view.getFullYear(), view.getMonth() + 1, 0).getDate();
			let html = '';
			for (let i = 0; i < pad; i++) html += '<span class="h-cal__blank" aria-hidden="true"></span>';
			for (let d = 1; d <= days; d++) {
				const date = ymd(new Date(view.getFullYear(), view.getMonth(), d));
				const s = st.days[date] || 'closed';
				const ok = s === 'open' || s === 'limited';
				html += `<button type="button" role="gridcell" class="h-cal__day is-${s}${date === D.today ? ' is-today' : ''}" data-date="${date}" aria-selected="${date === st.date}" ${ok ? '' : 'disabled'} aria-label="${esc(pretty(date))}, ${labels[s] || s}">${d}</button>`;
			}
			grid.innerHTML = html;
		};

		const loadTimes = () => {
			timesWrap.hidden = false;
			$('[data-h-times-title]', root).textContent = `Times for ${st.party} on ${pretty(st.date)}`;
			timesGrid.innerHTML = '<p class="h-times__note">Checking tables…</p>';
			return api(`availability?date=${st.date}&party=${st.party}`).then((r) => {
				if (!r.slots || !r.slots.length) { timesGrid.innerHTML = '<p class="h-times__note">No service on this date.</p>'; return; }
				timesGrid.innerHTML = r.slots.map((s) => {
					const last = s.available && s.remaining < st.party + 4;
					const sub = s.available ? (last ? 'Last tables' : 'Available') : 'Full';
					return `<button type="button" role="radio" class="h-slot${last ? ' is-last' : ''}" data-time="${s.time}" data-label="${esc(s.label)}" aria-checked="${s.time === st.time}" ${s.available ? '' : 'disabled'}>${esc(s.label)}<small>${sub}</small></button>`;
				}).join('');
				const free = r.slots.filter((s) => s.available).length;
				timesNote.textContent = free ? '' : 'Fully booked for this party size. Try another date, a smaller party, or call us for the waitlist.';
				if (!reduced) timesWrap.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
			}).catch((e) => { timesGrid.innerHTML = `<p class="h-times__note">${esc(e.message)}</p>`; });
		};

		const summary = () => {
			$('[data-h-summary]', root).innerHTML = `<div><span>Guests</span><b>${st.party}</b></div><div><span>Date</span><b>${esc(pretty(st.date))}</b></div><div><span>Time</span><b>${esc(st.label)}</b></div>`;
		};

		// Party.
		$$('[data-party]', root).forEach((b) => b.addEventListener('click', () => {
			st.party = +b.dataset.party;
			$$('[data-party]', root).forEach((x) => x.setAttribute('aria-checked', x === b));
			st.time = '';
			step(st.date ? 3 : 2);
			loadMonth().then(() => {
				if (st.date && !['open', 'limited'].includes(st.days[st.date])) { st.date = ''; timesWrap.hidden = true; step(2); } else if (st.date) loadTimes();
			});
			details.hidden = true;
		}));
		// Keyboard for the party radiogroup.
		$('.h-party', root).addEventListener('keydown', (e) => {
			if (!['ArrowRight', 'ArrowLeft'].includes(e.key)) return;
			const bs = $$('[data-party]', root);
			const i = bs.findIndex((b) => b.getAttribute('aria-checked') === 'true');
			const n = bs[clamp(i + (e.key === 'ArrowRight' ? 1 : -1), 0, bs.length - 1)];
			n.focus(); n.click(); e.preventDefault();
		});
		// Month nav.
		$$('[data-cal]', root).forEach((b) => b.addEventListener('click', () => { view = new Date(view.getFullYear(), view.getMonth() + +b.dataset.cal, 1); loadMonth(); }));
		// Date.
		grid.addEventListener('click', (e) => {
			const b = e.target.closest('.h-cal__day');
			if (!b || b.disabled) return;
			st.date = b.dataset.date;
			st.time = '';
			$$('.h-cal__day', grid).forEach((x) => x.setAttribute('aria-selected', x === b));
			details.hidden = true;
			step(3);
			loadTimes();
		});
		// Time.
		timesGrid.addEventListener('click', (e) => {
			const b = e.target.closest('.h-slot');
			if (!b || b.disabled) return;
			st.time = b.dataset.time;
			st.label = b.dataset.label;
			$$('.h-slot', timesGrid).forEach((x) => x.setAttribute('aria-checked', x === b));
			summary();
			details.hidden = false;
			err.hidden = true;
			step(4);
			if (!reduced) details.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
			setTimeout(() => details.querySelector('[name=name]').focus({ preventScroll: true }), 350);
		});
		$('[data-h-back]', root).addEventListener('click', () => { details.hidden = true; step(3); timesGrid.querySelector('[aria-checked="true"]')?.focus(); });

		// Submit.
		details.addEventListener('submit', (e) => {
			e.preventDefault();
			const f = new FormData(details);
			const body = Object.fromEntries(f.entries());
			let bad = null;
			['name', 'email'].forEach((k) => {
				const el = details.elements[k];
				const invalid = !el.value.trim() || (k === 'email' && !/^\S+@\S+\.\S+$/.test(el.value));
				el.setAttribute('aria-invalid', invalid);
				if (invalid && !bad) bad = el;
			});
			if (bad) { err.textContent = 'Please add your name and a valid email address.'; err.hidden = false; bad.focus(); return; }
			const btn = details.querySelector('[type=submit]');
			btn.disabled = true;
			btn.querySelector('span').textContent = 'Confirming…';
			api('reservations', { method: 'POST', body: JSON.stringify({ ...body, date: st.date, time: st.time, party: st.party }) })
				.then((b) => {
					details.hidden = true;
					timesWrap.hidden = true;
					$('.h-book__party', root).hidden = true;
					$('[data-h-cal]', root).hidden = true;
					$('.h-book__steps', root).hidden = true;
					done.hidden = false;
					$('[data-h-done-title]', root).textContent = `${b.name.split(' ')[0]}, we will see you ${b.when}.`;
					$('[data-h-done-code]', root).textContent = b.code;
					const stamp = (iso) => new Date(iso).toISOString().replace(/[-:]/g, '').replace(/\.\d{3}/, '');
					const title = `Dinner at ${D.site || 'Halden'} (${b.party})`;
					const desc = `Confirmation ${b.code}. Table for ${b.party}.`;
					const ics = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Halden//Reservations//EN', 'BEGIN:VEVENT', `UID:${b.code}@halden`, `DTSTAMP:${stamp(new Date().toISOString())}`, `DTSTART:${stamp(b.startIso)}`, `DTEND:${stamp(b.endIso)}`, `SUMMARY:${title}`, `DESCRIPTION:${desc}`, `LOCATION:${(D.address || '').replace(/,/g, '\\,')}`, 'END:VEVENT', 'END:VCALENDAR'].join('\r\n');
					$('[data-h-ics]', root).href = URL.createObjectURL(new Blob([ics], { type: 'text/calendar' }));
					$('[data-h-gcal]', root).href = `https://calendar.google.com/calendar/render?action=TEMPLATE&text=${encodeURIComponent(title)}&dates=${stamp(b.startIso)}/${stamp(b.endIso)}&details=${encodeURIComponent(desc)}&location=${encodeURIComponent(D.address || '')}`;
					done.focus();
					if (!reduced) done.scrollIntoView({ block: 'center', behavior: 'smooth' });
				})
				.catch((x) => {
					err.textContent = x.message;
					err.hidden = false;
					if (x.status === 409) { details.hidden = true; step(3); loadTimes(); loadMonth(); timesNote.textContent = x.message; }
				})
				.finally(() => { btn.disabled = false; btn.querySelector('span').textContent = 'Confirm reservation'; });
		});
		$('[data-h-again]', root).addEventListener('click', () => {
			done.hidden = true;
			['.h-book__party', '[data-h-cal]', '.h-book__steps'].forEach((s) => { $(s, root).hidden = false; });
			details.reset();
			st.date = ''; st.time = '';
			step(1);
			loadMonth();
		});

		// Manage / cancel.
		const tgl = $('.h-book__manage-toggle', root);
		const mf = $('[data-h-manage]', root);
		tgl.addEventListener('click', () => { const open = mf.hidden; mf.hidden = !open; tgl.setAttribute('aria-expanded', open); if (open) mf.elements.code.focus(); });
		mf.addEventListener('submit', (e) => {
			e.preventDefault();
			const msg = $('.h-book__msg', mf);
			msg.textContent = 'Cancelling…';
			api('reservations/cancel', { method: 'POST', body: JSON.stringify({ code: mf.elements.code.value, email: mf.elements.email.value }) })
				.then((r) => { msg.textContent = `Cancelled: ${r.code} (${r.when}). We hope to see you another time.`; mf.reset(); loadMonth(); })
				.catch((x) => { msg.textContent = x.message; });
		});

		// Deep link: /reserve/?party=4&date=2026-12-12
		const q = new URLSearchParams(location.search);
		if (q.get('party')) $(`[data-party="${+q.get('party')}"]`, root)?.click();
		if (/^\d{4}-\d{2}-\d{2}$/.test(q.get('date') || '')) {
			const d = new Date(q.get('date') + 'T12:00:00');
			view = new Date(d.getFullYear(), d.getMonth(), 1);
			loadMonth().then(() => grid.querySelector(`[data-date="${q.get('date')}"]:not([disabled])`)?.click());
		} else {
			loadMonth();
		}
	});

	/* ---------------------------------------------------------------- gallery lightbox */
	$$('[data-h-gallery]').forEach((g) => {
		const btns = $$('.h-gallery__btn', g);
		const lb = $('.h-lightbox', g);
		if (!lb) return;
		document.body.appendChild(lb);
		const im = $('img', lb);
		const cap = $('figcaption', lb);
		const cnt = $('.h-lightbox__count', lb);
		let i = 0, last = null, sx = 0;
		const show = (n) => {
			i = (n + btns.length) % btns.length;
			im.src = btns[i].dataset.full;
			im.alt = btns[i].dataset.alt || '';
			cap.textContent = btns[i].dataset.alt || '';
			cnt.textContent = `${i + 1} / ${btns.length}`;
			im.style.animation = 'none'; void im.offsetWidth; im.style.animation = '';
		};
		const open = (n) => { last = document.activeElement; lb.hidden = false; show(n); document.documentElement.style.overflow = 'hidden'; window.haldenLenis?.stop(); $('.h-lightbox__close', lb).focus(); };
		const close = () => { lb.hidden = true; document.documentElement.style.overflow = ''; window.haldenLenis?.start(); last?.focus(); };
		btns.forEach((b, n) => b.addEventListener('click', () => open(n)));
		$('.h-lightbox__close', lb).addEventListener('click', close);
		$('.h-lightbox__prev', lb).addEventListener('click', () => show(i - 1));
		$('.h-lightbox__next', lb).addEventListener('click', () => show(i + 1));
		lb.addEventListener('click', (e) => { if (e.target === lb) close(); });
		document.addEventListener('keydown', (e) => {
			if (lb.hidden) return;
			if (e.key === 'Escape') close();
			if (e.key === 'ArrowRight') show(i + 1);
			if (e.key === 'ArrowLeft') show(i - 1);
			if (e.key === 'Tab') { // trap focus
				const f = $$('button', lb);
				if (e.shiftKey && document.activeElement === f[0]) { f[f.length - 1].focus(); e.preventDefault(); } else if (!e.shiftKey && document.activeElement === f[f.length - 1]) { f[0].focus(); e.preventDefault(); }
			}
		});
		lb.addEventListener('touchstart', (e) => { sx = e.touches[0].clientX; }, { passive: true });
		lb.addEventListener('touchend', (e) => { const dx = e.changedTouches[0].clientX - sx; if (Math.abs(dx) > 50) show(i + (dx < 0 ? 1 : -1)); });
	});

	/* ---------------------------------------------------------------- private dining */
	$$('[data-h-events]').forEach((sec) => {
		const form = $('[data-h-enquiry]', sec);
		const sel = form.elements.space;
		$$('.h-space', sec).forEach((b) => b.addEventListener('click', () => {
			$$('.h-space', sec).forEach((x) => x.setAttribute('aria-checked', x === b));
			sel.value = b.dataset.space;
			const min = { 'The Chef’s Counter': 8, 'The Cellar Room': 14, 'The Whole Loft': 40 }[b.dataset.space];
			if (min) form.elements.guests.value = min;
			if (window.haldenLenis) window.haldenLenis.scrollTo(form, { offset: -100, duration: 1.2 }); else form.scrollIntoView({ behavior: reduced ? 'auto' : 'smooth' });
		}));
		const err = $('.h-book__err', form);
		const ok = $('.h-enquiry__ok', form);
		form.addEventListener('submit', (e) => {
			e.preventDefault();
			let bad = null;
			['name', 'email', 'guests'].forEach((k) => {
				const el = form.elements[k];
				const invalid = !el.value.trim() || (k === 'email' && !/^\S+@\S+\.\S+$/.test(el.value)) || (k === 'guests' && (+el.value < 2 || +el.value > 200));
				el.setAttribute('aria-invalid', invalid);
				if (invalid && !bad) bad = el;
			});
			if (bad) { err.textContent = 'Please complete the highlighted fields.'; err.hidden = false; bad.focus(); return; }
			err.hidden = true;
			const btn = form.querySelector('[type=submit]');
			btn.disabled = true;
			api('enquiries', { method: 'POST', body: JSON.stringify(Object.fromEntries(new FormData(form).entries())) })
				.then((r) => { ok.textContent = r.message; ok.hidden = false; form.reset(); $$('.h-space', sec).forEach((x) => x.setAttribute('aria-checked', 'false')); ok.focus?.(); })
				.catch((x) => { err.textContent = x.message; err.hidden = false; })
				.finally(() => { btn.disabled = false; });
		});
	});

	/* ---------------------------------------------------------------- map */
	const initMaps = () => $$('[data-h-map]').forEach((el) => {
		if (!window.L || el._map) return;
		const lat = +el.dataset.lat, lng = +el.dataset.lng;
		const map = L.map(el, { scrollWheelZoom: false, zoomControl: true, attributionControl: true }).setView([lat, lng], +el.dataset.zoom || 15);
		el._map = map;
		L.tileLayer(D.tiles, { attribution: D.attrib, maxZoom: 19 }).addTo(map);
		const icon = L.divIcon({ className: '', html: '<div class="h-pin"><i></i></div>', iconSize: [22, 22], iconAnchor: [11, 11] });
		L.marker([lat, lng], { icon, keyboard: true, title: el.dataset.label }).addTo(map).bindPopup(esc(el.dataset.label));
		map.on('focus', () => map.scrollWheelZoom.enable());
		map.on('blur', () => map.scrollWheelZoom.disable());
	});
	if (document.readyState === 'complete') initMaps(); else addEventListener('load', initMaps);

	/* ---------------------------------------------------------------- press rotator */
	$$('[data-h-press]').forEach((sec) => {
		const items = $$('.h-press__item', sec);
		const dots = $$('.h-press__dots button', sec);
		let i = 0, timer = 0;
		const set = (n) => {
			i = (n + items.length) % items.length;
			items.forEach((it, k) => { it.classList.toggle('is-on', k === i); it.setAttribute('aria-hidden', k !== i); });
			dots.forEach((d, k) => d.setAttribute('aria-selected', k === i));
			clearTimeout(timer);
			if (!reduced) timer = setTimeout(() => set(i + 1), 6000);
		};
		dots.forEach((d, k) => d.addEventListener('click', () => set(k)));
		set(0);
	});

	/* ---------------------------------------------------------------- count up */
	const counters = $$('[data-h-count-to]');
	if (counters.length && io && !reduced) {
		const cio = new IntersectionObserver((es) => es.forEach((e) => {
			if (!e.isIntersecting) return;
			cio.unobserve(e.target);
			const to = parseFloat(e.target.dataset.hCountTo);
			const t0 = performance.now();
			const tick = (t) => {
				const p = Math.min(1, (t - t0) / 1800);
				const v = to * (1 - Math.pow(1 - p, 4));
				e.target.textContent = Number.isInteger(to) ? Math.round(v) : v.toFixed(1);
				if (p < 1) requestAnimationFrame(tick);
			};
			requestAnimationFrame(tick);
		}), { threshold: 0.6 });
		counters.forEach((c) => { c.textContent = '0'; cio.observe(c); });
	}

	/* ---------------------------------------------------------------- hearth: steps + progress when the WebGL scene is not running */
	$$('[data-h-hearth]').forEach((sec) => {
		const steps = $$('.h-hearth__step', sec);
		const bar = $('.h-hearth__progress i', sec);
		onScroll(() => {
			if (sec.classList.contains('is-live')) return; // hearth.js drives it
			const r = sec.getBoundingClientRect();
			const p = clamp(-r.top / Math.max(1, r.height - innerHeight), 0, 1);
			if (bar) bar.style.height = (p * 100).toFixed(1) + '%';
			const s = Math.min(steps.length - 1, Math.floor(p * steps.length));
			steps.forEach((el, i) => el.classList.toggle('is-on', i === s));
		});
	});
})();
