/* Halden Core — wp-admin interactions (schedule status changes, phone bookings, enquiry status). */
(() => {
	'use strict';
	const cfg = window.HaldenAdmin;
	if (!cfg) return;
	const api = (path, opts = {}) => fetch(cfg.api + path, {
		credentials: 'same-origin',
		...opts,
		headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': cfg.nonce, ...(opts.headers || {}) },
	}).then(async (r) => {
		const data = await r.json().catch(() => ({}));
		if (!r.ok) throw Object.assign(new Error(data.message || 'Request failed'), { data });
		return data;
	});

	// Live status change on the schedule.
	document.addEventListener('change', (e) => {
		const sel = e.target.closest('[data-h-status]');
		if (sel) {
			const card = sel.closest('.h-res');
			card.classList.add('is-saving');
			api('admin/bookings/' + card.dataset.id, { method: 'POST', body: JSON.stringify({ status: sel.value }) })
				.then((b) => {
					card.className = 'h-res h-res--' + b.status;
					const n = card.querySelector('.h-new');
					if (n) n.remove();
				})
				.catch((err) => { alert(err.message); card.classList.remove('is-saving'); });
			return;
		}
		const enq = e.target.closest('.h-enq-status');
		if (enq) {
			api('admin/enquiries/' + enq.dataset.id, { method: 'POST', body: JSON.stringify({ status: enq.value }) })
				.then(() => {
					const s = enq.parentElement.parentElement.querySelector('.h-saved');
					if (s) { s.hidden = false; setTimeout(() => (s.hidden = true), 1600); }
				})
				.catch((err) => alert(err.message));
		}
	});

	// Phone / walk-in booking dialog.
	const dlg = document.querySelector('[data-h-dialog]');
	const openBtn = document.querySelector('[data-h-add]');
	if (dlg && openBtn) {
		const form = dlg.querySelector('[data-h-add-form]');
		const err = dlg.querySelector('.h-dialog__err');
		openBtn.addEventListener('click', () => { err.hidden = true; dlg.showModal(); form.querySelector('[name=name]').focus(); });
		dlg.querySelector('[data-h-close]').addEventListener('click', () => dlg.close());
		form.addEventListener('submit', (e) => {
			e.preventDefault();
			const body = Object.fromEntries(new FormData(form).entries());
			body.party = parseInt(body.party, 10);
			const btn = form.querySelector('[type=submit]');
			btn.disabled = true;
			api('admin/bookings', { method: 'POST', body: JSON.stringify(body) })
				.then((b) => {
					const url = new URL(location.href);
					url.searchParams.set('date', b.date);
					location.href = url.toString();
				})
				.catch((x) => { err.textContent = x.message; err.hidden = false; btn.disabled = false; });
		});
	}
})();
