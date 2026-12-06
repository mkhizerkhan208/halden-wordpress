// Snapshot of the menu (served by the Worker at /wp-json/halden/v1/menu).
export default async function (base, getJSON) {
	return { menu: await getJSON('/wp-json/halden/v1/menu') };
}
