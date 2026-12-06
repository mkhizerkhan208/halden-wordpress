// Halden fast preview: serves the static snapshot and answers the reservation API
// (/wp-json/halden/v1/status, calendar, availability, reservations, reservations/cancel, enquiries)
// with the same capacity rules as the plugin. Nothing is stored and no email is sent: it is a demo.
// The full WordPress build, wp-admin included, runs in WordPress Playground.
import data from './data.json';

const S = {
	capacity: 36, pacing: 14, seat: 120, step: 30, first: '17:30', last: '21:30',
	openDays: [0, 3, 4, 5, 6], maxParty: 8, windowDays: 60, leadMinutes: 120, tz: 'America/New_York',
};
const json = (body, status = 200) => new Response(JSON.stringify(body), { status, headers: { 'content-type': 'application/json; charset=utf-8', 'cache-control': 'no-store' } });
const err = (code, message, status, extra = {}) => json({ code, message, data: { status, ...extra } }, status);

const min = (hm) => { const [h, m] = hm.split(':').map(Number); return h * 60 + (m || 0); };
const hm = (m) => `${String(Math.floor(m / 60)).padStart(2, '0')}:${String(m % 60).padStart(2, '0')}`;
const label = (t) => { let [h, m] = t.split(':').map(Number); const ap = h >= 12 ? 'pm' : 'am'; h = h % 12 || 12; return `${h}:${String(m).padStart(2, '0')} ${ap}`; };
const TIMES = []; for (let m = min(S.first); m <= min(S.last); m += S.step) TIMES.push(hm(m));

// Restaurant-local now as "YYYY-MM-DD" and "YYYY-MM-DD HH:MM".
function nowLocal() {
	const p = Object.fromEntries(new Intl.DateTimeFormat('en-CA', { timeZone: S.tz, year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date()).map((x) => [x.type, x.value]));
	return { date: `${p.year}-${p.month}-${p.day}`, stamp: `${p.year}-${p.month}-${p.day} ${p.hour}:${p.minute}` };
}
const D = (s) => new Date(s + 'T00:00:00Z');
const ymd = (d) => d.toISOString().slice(0, 10);
const addDays = (s, n) => { const d = D(s); d.setUTCDate(d.getUTCDate() + n); return ymd(d); };
const okDate = (s) => /^\d{4}-\d{2}-\d{2}$/.test(s || '') && !isNaN(D(s)) && ymd(D(s)) === s;
const addMinutes = (stamp, n) => { const d = new Date(stamp.replace(' ', 'T') + ':00Z'); d.setUTCMinutes(d.getUTCMinutes() + n); return d.toISOString().slice(0, 16).replace('T', ' '); };

function blockReason(date) {
	if (!okDate(date)) return 'invalid';
	const today = nowLocal().date;
	if (date < today) return 'past';
	if (date > addDays(today, S.windowDays)) return 'out';
	if (!S.openDays.includes(D(date).getUTCDay())) return 'closed';
	return '';
}

// A believable, stable book of reservations per date (the plugin reads stored bookings).
function bookings(date) {
	let h = 2166136261;
	const rnd = () => { for (const c of date) { h ^= c.charCodeAt(0); h = Math.imul(h, 16777619); } h ^= h >>> 13; return ((h >>> 0) % 10000) / 10000; };
	const dow = D(date).getUTCDay();
	const days = (D(date) - D(nowLocal().date)) / 864e5;
	// Weekends and the next fortnight fill first; 7–8 pm is the rush.
	const busy = (dow === 5 || dow === 6 ? 1.25 : dow === 0 ? 0.9 : 0.6) * Math.max(0.3, 1 - days / 40);
	const out = [];
	for (const t of TIMES) {
		let covers = 0;
		const peak = t >= '19:00' && t <= '20:00' ? 1.35 : 1;
		const target = Math.floor((0.35 + rnd() * 0.9) * S.pacing * busy * peak);
		while (covers < target) { const p = 2 + Math.floor(rnd() * 4); if (covers + p > S.pacing) break; out.push([t, p]); covers += p; }
	}
	// Keep the room under capacity the way real bookings would be.
	const room = {}; const kept = [];
	for (const [t, p] of out) {
		const s = min(t); let ok = true;
		for (let m = s; m < s + S.seat; m += S.step) if ((room[m] || 0) + p > S.capacity) ok = false;
		if (!ok) continue;
		for (let m = s; m < s + S.seat; m += S.step) room[m] = (room[m] || 0) + p;
		kept.push([t, p]);
	}
	return kept;
}

function daySlots(date, party) {
	const room = {}, arrive = {};
	for (const [t, p] of bookings(date)) {
		const s = min(t);
		arrive[s] = (arrive[s] || 0) + p;
		for (let m = s; m < s + S.seat; m += S.step) room[m] = (room[m] || 0) + p;
	}
	const lead = addMinutes(nowLocal().stamp, S.leadMinutes);
	return TIMES.map((t) => {
		const s = min(t);
		let peak = 0;
		for (let m = s; m < s + S.seat; m += S.step) peak = Math.max(peak, room[m] || 0);
		const remaining = Math.max(0, Math.min(S.capacity - peak, S.pacing - (arrive[s] || 0)));
		const available = remaining >= party && `${date} ${t}` > lead;
		return { time: t, label: label(t), available, remaining, inRoom: room[s] || 0, arriving: arrive[s] || 0 };
	});
}

function availability(date, party) {
	const reason = blockReason(date);
	if (reason) return { date, open: false, reason, slots: [] };
	const slots = daySlots(date, party);
	const open = slots.some((s) => s.available);
	return { date, open, reason: open ? '' : 'full', slots };
}

function month(ym, party) {
	const out = {};
	if (!/^\d{4}-\d{2}$/.test(ym)) return out;
	const first = D(ym + '-01');
	for (let d = new Date(first); d.getUTCMonth() === first.getUTCMonth(); d.setUTCDate(d.getUTCDate() + 1)) {
		const date = ymd(d);
		const reason = blockReason(date);
		if (reason) { out[date] = reason; continue; }
		const free = daySlots(date, party).filter((s) => s.available).length;
		out[date] = free === 0 ? 'full' : free <= 3 ? 'limited' : 'open';
	}
	return out;
}

const longDate = (date) => new Intl.DateTimeFormat('en-US', { weekday: 'long', month: 'long', day: 'numeric', timeZone: 'UTC' }).format(D(date));
const offset = (date) => { // America/New_York UTC offset for that date, e.g. -05:00
	const f = new Intl.DateTimeFormat('en-US', { timeZone: S.tz, timeZoneName: 'longOffset' }).formatToParts(new Date(date + 'T17:00:00Z')).find((x) => x.type === 'timeZoneName').value;
	return f.replace('GMT', '') || '+00:00';
};

function reserve(b) {
	if (b.website) return err('halden_spam', 'Something went wrong.', 400);
	const party = parseInt(b.party, 10) || 0;
	if (party < 1 || party > S.maxParty) return err('halden_party', `Online bookings are for 1–${S.maxParty} guests. For larger groups, send a private dining enquiry.`, 400);
	const name = String(b.name || '').trim();
	const email = String(b.email || '').trim();
	if (!name || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) return err('halden_contact', 'Please add your name and a valid email address.', 400);
	if (!TIMES.includes(b.time)) return err('halden_time', 'Please choose one of the listed times.', 400);
	if (blockReason(b.date)) return err('halden_date', 'That date is not available for booking.', 400);
	const slots = daySlots(b.date, party);
	const slot = slots.find((x) => x.time === b.time);
	if (!slot || !slot.available) return err('halden_full', 'Sorry — that time was just taken. Please choose another.', 409, { slots });
	const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
	const code = 'HLD-' + [...crypto.getRandomValues(new Uint8Array(4))].map((n) => chars[n % chars.length]).join('');
	const off = offset(b.date);
	const end = addMinutes(`${b.date} ${b.time}`, S.seat);
	return json({
		demo: true, code, date: b.date, time: b.time, party, name, email,
		phone: String(b.phone || ''), notes: String(b.notes || ''), occasion: String(b.occasion || ''), status: 'confirmed',
		when: `${longDate(b.date)} at ${label(b.time)}`,
		startIso: `${b.date}T${b.time}:00${off}`, endIso: `${end.replace(' ', 'T')}:00${off}`,
	});
}

function status() {
	const today = nowLocal().date;
	for (let i = 0; i < 14; i++) {
		const d = addDays(today, i);
		const free = availability(d, 2).slots.filter((s) => s.available);
		if (free.length) return { date: d, today: i === 0, times: free.slice(0, 3).map((s) => s.label), label: (i === 0 ? 'Tables tonight' : new Intl.DateTimeFormat('en-US', { weekday: 'long', timeZone: 'UTC' }).format(D(d))) + ' · ' + free[0].label };
	}
	return { date: '', label: 'Join the waitlist' };
}

function enquiry(b) {
	if (b.website) return err('halden_spam', 'Something went wrong.', 400);
	const guests = parseInt(b.guests, 10) || 0;
	if (!String(b.name || '').trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(b.email || ''))) return err('halden_contact', 'Please add your name and a valid email address.', 400);
	if (guests < 2 || guests > 200) return err('halden_guests', 'Please tell us roughly how many guests (2–200).', 400);
	return json({ ok: true, demo: true, message: 'Thank you. Our events team will reply within one business day.' });
}

export default {
	async fetch(req, env) {
		const url = new URL(req.url);
		const p = url.pathname.replace(/^\/wp-json\/halden\/v1\//, '').replace(/\/$/, '');
		if (p === url.pathname.replace(/\/$/, '')) return env.ASSETS.fetch(req);
		const q = url.searchParams;
		const party = Math.max(1, Math.min(40, parseInt(q.get('party') || '2', 10) || 2));
		let b = {};
		if (req.method === 'POST') { try { b = await req.json(); } catch (e) { /* empty body */ } }
		if (req.method === 'GET' && p === 'status') return json(status());
		if (req.method === 'GET' && p === 'calendar') return json({ month: q.get('month'), days: month(q.get('month') || '', party) });
		if (req.method === 'GET' && p === 'availability') {
			if (!okDate(q.get('date'))) return err('rest_invalid_param', 'Invalid parameter(s): date', 400);
			return json(availability(q.get('date'), party));
		}
		if (req.method === 'GET' && p === 'menu') return json(data.menu);
		if (req.method === 'POST' && p === 'reservations') return reserve(b);
		if (req.method === 'POST' && p === 'reservations/cancel') return err('halden_nf', 'This fast preview does not keep bookings. Cancelling works in the full WordPress demo (Try wp-admin).', 404);
		if (req.method === 'POST' && p === 'enquiries') return enquiry(b);
		return err('rest_no_route', 'No route was found matching the URL and request method.', 404);
	},
};
