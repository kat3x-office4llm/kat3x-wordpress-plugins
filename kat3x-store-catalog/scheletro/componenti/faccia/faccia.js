/* Kat3x browser face (fabbrica.json 0.4, addition 3). No visible text lives here: the PHP writes every
 * label and state, already translated, into the panel and its data-kat3x-faccia attribute. One network
 * call, to the address read from that attribute. Page tools only where document.modelContext exists. */
(function () {
	'use strict';
	var ATTRIBUTO = 'data-kat3x-faccia';
	var CONTATORE = 'data-kat3x-faccia-strumenti';
	var MONTATA = 'data-kat3x-faccia-montata';

	function configurazione(box) {
		try {
			var conf = JSON.parse(box.getAttribute(ATTRIBUTO) || '');
			return conf && typeof conf === 'object' ? conf : null;
		} catch (e) {
			return null;
		}
	}

	function segna(box, conf, stato) {
		box.setAttribute('data-stato', stato);
		var riga = box.querySelector('[data-ruolo="stato"]');
		if (riga && conf.stati && typeof conf.stati[stato] === 'string') {
			riga.textContent = conf.stati[stato];
		}
	}

	function chiedi(conf, alias, input) {
		var indirizzo = conf.rotta;
		var corpo = JSON.stringify({ tool: alias, input: input });
		return fetch(indirizzo, {
			method: 'POST',
			credentials: 'omit',
			headers: { 'Content-Type': 'application/json' },
			body: corpo
		}).then(function (risposta) {
			return risposta.json();
		});
	}

	function campi(modulo, schema) {
		var input = {};
		var props = schema && schema.properties ? schema.properties : {};
		var elementi = modulo.querySelectorAll('[data-campo]');
		for (var i = 0; i < elementi.length; i++) {
			var chiave = elementi[i].getAttribute('data-campo');
			var valore = String(elementi[i].value || '').trim();
			if (!chiave || valore === '' || !Object.prototype.hasOwnProperty.call(props, chiave)) {
				continue;
			}
			var regola = props[chiave] || {};
			if (regola.type === 'integer') {
				var numero = parseInt(valore, 10);
				input[chiave] = String(numero) === valore ? numero : valore;
			} else if (regola.type === 'array') {
				input[chiave] = valore.split(',').map(function (x) { return x.trim(); }).filter(function (x) { return x !== ''; });
			} else {
				input[chiave] = valore;
			}
		}
		return input;
	}

	function pannello(box, conf) {
		var strumenti = Array.isArray(conf.strumenti) ? conf.strumenti : [];
		var moduli = box.querySelectorAll('form[data-tool]');
		for (var i = 0; i < moduli.length; i++) {
			(function (modulo) {
				var alias = modulo.getAttribute('data-tool');
				var schema = null;
				for (var j = 0; j < strumenti.length; j++) {
					if (strumenti[j].alias === alias) { schema = strumenti[j].schema; }
				}
				if (schema === null) { return; }
				modulo.addEventListener('submit', function (evento) {
					evento.preventDefault();
					var uscita = modulo.querySelector('[data-ruolo="risposta"]');
					segna(box, conf, 'attesa');
					chiedi(conf, alias, campi(modulo, schema)).then(function (dati) {
						if (uscita) { uscita.textContent = JSON.stringify(dati, null, 2); }
						segna(box, conf, box.getAttribute('data-kat3x-faccia-modo') || 'pannello');
					}, function () {
						segna(box, conf, 'errore');
					});
				});
			})(moduli[i]);
		}
	}

	function strumentiPagina(box, conf) {
		var contesto = document.modelContext;
		if (conf.webmcp !== 'progressive' || !contesto || typeof contesto.registerTool !== 'function') {
			return 'pannello';
		}
		var radice = document.documentElement;
		var gia = parseInt(radice.getAttribute(CONTATORE) || '0', 10);
		gia = isNaN(gia) ? 0 : gia;
		var strumenti = Array.isArray(conf.strumenti) ? conf.strumenti : [];
		var tetto = typeof conf.tetto === 'number' ? conf.tetto : 16;
		// Past the page cap nothing is registered: no silent selection.
		if (gia + strumenti.length > tetto) {
			return 'limite';
		}
		var esito = 'strumenti';
		var registrati = 0;
		strumenti.forEach(function (t) {
			try {
				var r = contesto.registerTool({
					name: t.alias,
					description: t.descrizione,
					inputSchema: t.schema,
					annotations: { readOnlyHint: true },
					execute: function (input) {
						return chiedi(conf, t.alias, input || {}).then(function (dati) {
							return { content: [{ type: 'text', text: JSON.stringify(dati) }] };
						});
					}
				});
				registrati++;
				if (r && typeof r.then === 'function') {
					r.then(null, function () { segna(box, conf, 'collisione'); });
				}
			} catch (e) {
				esito = 'collisione';
			}
		});
		radice.setAttribute(CONTATORE, String(gia + registrati));
		return esito;
	}

	function monta(box) {
		if (box.getAttribute(MONTATA) === '1') { return; }
		box.setAttribute(MONTATA, '1');
		var conf = configurazione(box);
		if (!conf || box.getAttribute('data-stato') !== 'pronta' || typeof conf.rotta !== 'string') { return; }
		pannello(box, conf);
		var modo = strumentiPagina(box, conf);
		box.setAttribute('data-kat3x-faccia-modo', modo);
		segna(box, conf, modo);
	}

	function avvia() {
		var scatole = document.querySelectorAll('[' + ATTRIBUTO + ']');
		for (var i = 0; i < scatole.length; i++) { monta(scatole[i]); }
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', avvia);
	} else {
		avvia();
	}
})();
