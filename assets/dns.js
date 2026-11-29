(function (T) {
	'use strict';
	var esc = T.esc;

	function records(rows) {
		if (!rows.length) return '<em>' + esc(T.i18n.none) + '</em>';
		return rows.map(function (r) {
			return '<code>' + esc(r.data) + '</code> <small>TTL ' + esc(r.ttl) + '</small>';
		}).join('<br>');
	}

	function rcode(a) {
		if (!a.ok) return T.badge(a.error || 'Error', 'bad');
		return a.rcode === 'NOERROR' ? '' : T.badge(a.rcode, a.rcode === 'NXDOMAIN' ? 'warn' : 'bad');
	}

	T.initAll('.tlders-dns-lookup', 'dns', function (d) {
		var html = '<p class="tlders-summary">' + esc(d.domain) + ' <small>via ' + esc(d.resolver) + '</small></p>';
		html += '<table class="tlders-table"><thead><tr><th>Type</th><th>Records</th></tr></thead><tbody>';
		Object.keys(d.results).forEach(function (type) {
			var a = d.results[type];
			html += '<tr><th scope="row">' + esc(type) + '</th><td>' + rcode(a) + ' ' + (a.ok ? records(a.records) : '') + '</td></tr>';
		});
		return html + '</tbody></table>';
	});

	T.initAll('.tlders-dns-propagation', 'dns/propagation', function (d) {
		var summary;
		if (!d.answered) summary = T.badge('No resolver answered', 'bad');
		else if (d.all_match === true) summary = T.badge('All resolvers return the expected value', 'ok');
		else if (d.all_match === false) summary = T.badge('Not fully propagated yet', 'warn');
		else summary = d.consistent ? T.badge('All resolvers agree', 'ok') : T.badge('Resolvers disagree', 'warn');

		var html = '<p class="tlders-summary">' + esc(d.type) + ' ' + esc(d.domain) + ' ' + summary + '</p>';
		html += '<table class="tlders-table"><thead><tr><th>Resolver</th><th>Answer</th>' + (d.expected ? '<th>Match</th>' : '') + '</tr></thead><tbody>';
		d.resolvers.forEach(function (r) {
			html += '<tr><th scope="row">' + esc(r.resolver) + '</th><td>' + rcode(r) + ' ' + (r.ok ? records(r.records) : '') + '</td>';
			if (d.expected) html += '<td>' + (r.match ? T.badge('Yes', 'ok') : T.badge('No', 'bad')) + '</td>';
			html += '</tr>';
		});
		return html + '</tbody></table>';
	});
})(window.TLDers);
