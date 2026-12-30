var resultContainer = document.getElementById('qr-reader-results');
var lastResult, countResults = 0;

function docReady(fn) {
	// see if DOM is already available
	if (document.readyState === "complete"
	|| document.readyState === "interactive") {
		// call on next available tick
		setTimeout(fn, 1);
	} else {
		document.addEventListener("DOMContentLoaded", fn);
	}
}

docReady(function () {
	var resultContainer = document.getElementById('qr-reader-results');
	var lastResult, countResults = 0;

	function onScanSuccess(qrCodeMessage) {
		if (qrCodeMessage !== lastResult) {
			++countResults;
			lastResult = qrCodeMessage;
			// Hasil scan adalah data tak tepercaya: tampilkan sebagai teks,
			// jangan pernah lewat innerHTML (QR jahat bisa menyisipkan HTML/script).
			var resultDiv = document.createElement('div');
			var resultStrong = document.createElement('strong');
			resultStrong.textContent = qrCodeMessage;
			resultDiv.appendChild(resultStrong);
			resultContainer.appendChild(resultDiv);
			var url_exp = /https?:\/\/(www\.)?[-a-zA-Z0-9@:%._\+~#=]{1,256}\.[a-zA-Z0-9()]{1,6}\b([-a-zA-Z0-9()@:%_\+.~#?&//=]*)?/gi;
			var regex_url = new RegExp(url_exp);
			var url_matches = qrCodeMessage.match(regex_url);
			if (url_matches) {
				var linkP = document.createElement('p');
				var link = document.createElement('a');
				link.href = url_matches[0];
				link.className = 'btn btn-social btn-flat btn-info btn-sm';
				link.target = '_blank';
				link.rel = 'noopener noreferrer';
				var icon = document.createElement('i');
				icon.className = 'fa fa-globe';
				link.appendChild(icon);
				link.appendChild(document.createTextNode(' Kunjungi Website'));
				linkP.appendChild(link);
				resultContainer.appendChild(linkP);
			}
		}

		html5QrcodeScanner.clear();
	}

	var html5QrcodeScanner = new Html5QrcodeScanner("qr-reader", { fps: 10, qrbox: 250 });
	html5QrcodeScanner.render(onScanSuccess);
});