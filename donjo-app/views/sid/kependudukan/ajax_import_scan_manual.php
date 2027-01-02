<?php
$sudut_awal = $sudut_awal ?? [[0.06, 0.08], [0.94, 0.08], [0.94, 0.92], [0.06, 0.92]];
$label_sudut = ['Kiri Atas', 'Kanan Atas', 'Kanan Bawah', 'Kiri Bawah'];
$halaman_penuh = ! empty($halaman_penuh);
?>
<?php if ($halaman_penuh): ?>
<div class="content-wrapper">
	<section class="content-header">
		<h1>Atur Sudut Foto KK</h1>
		<ol class="breadcrumb">
			<li><a href="<?= site_url('hom_sid') ?>"><i class="fa fa-home"></i> Home</a></li>
			<li><a href="<?= site_url('keluarga') ?>">Data Keluarga</a></li>
			<li class="active">Atur Sudut Manual</li>
		</ol>
	</section>
	<section class="content" id="maincontent">
		<div class="box box-info">
			<div class="box-body">
<?php endif; ?>
<div class="modal-body" style="max-width:100%;overflow-x:hidden;box-sizing:border-box;">
	<?php if (! empty($pesan)): ?>
		<div class="alert alert-warning" style="font-size:13px;">
			<i class="fa fa-exclamation-triangle"></i> <?= html_escape($pesan) ?>
		</div>
	<?php endif; ?>
	<?php foreach ((array) ($peringatan ?? []) as $p): ?>
		<div class="alert alert-warning" style="font-size:13px;padding:8px 12px;">
			<i class="fa fa-camera"></i> <?= html_escape($p['pesan'] ?? '') ?>
		</div>
	<?php endforeach; ?>

	<p style="font-size:13px;">
		Geser <strong>empat titik</strong> ke sudut Kartu Keluarga pada foto.
		Sisa scan ulang manual: <strong><?= (int) ($sisa_coba ?? 0) ?> kali</strong>.
	</p>

	<div id="scan-manual-wrap" style="position:relative;width:100%;max-width:100%;margin:0 auto;overflow:hidden;touch-action:none;user-select:none;-webkit-user-select:none;background:#222;box-sizing:border-box;">
		<img id="scan-manual-img" src="<?= site_url('keluarga/gambar_scan_kk?token=' . urlencode($scan_token) . '&jenis=asli') ?>"
			alt="Foto KK yang diunggah" style="display:block;width:100%;max-width:100%;height:auto;" draggable="false">
		<svg id="scan-manual-svg" style="position:absolute;inset:0;width:100%;height:100%;" viewBox="0 0 100 100" preserveAspectRatio="none">
			<polygon id="scan-manual-poly" points="" fill="rgba(60,141,188,0.18)" stroke="#3c8dbc" stroke-width="0.7" vector-effect="non-scaling-stroke"></polygon>
		</svg>
		<?php foreach ($label_sudut as $i => $label): ?>
			<button type="button" class="scan-manual-titik" data-idx="<?= $i ?>" aria-label="Titik sudut <?= html_escape($label) ?>"
				style="position:absolute;width:44px;height:44px;margin:-22px 0 0 -22px;border-radius:50%;border:3px solid #fff;background:rgba(60,141,188,0.85);color:#fff;font-size:11px;font-weight:bold;cursor:grab;touch-action:none;padding:0;z-index:2;">
				<?= $i + 1 ?>
			</button>
		<?php endforeach; ?>
	</div>
	<p class="text-muted" style="font-size:12px;margin-top:6px;">
		1 = Kiri Atas &middot; 2 = Kanan Atas &middot; 3 = Kanan Bawah &middot; 4 = Kiri Bawah.
		Pastikan garis biru mengikuti tepi KK dan tidak ada tulisan yang terpotong.
	</p>

	<form id="form_sudut_manual" action="<?= site_url('keluarga/proses_sudut_manual_scan_kk') ?>" method="POST">
		<?php if ($this->config->config['csrf_protection']): ?>
			<input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
		<?php endif; ?>
		<input type="hidden" name="scan_token" value="<?= html_escape($scan_token) ?>">
		<input type="hidden" name="titik" id="scan-manual-titik" value="">
		<input type="hidden" name="mode" id="scan-manual-mode" value="manual">
		<div class="modal-footer" style="padding-left:0;padding-right:0;display:flex;flex-wrap:wrap;gap:6px;justify-content:flex-start;">
			<button type="button" class="btn btn-social btn-flat btn-danger btn-sm" id="scan-manual-batal"><i class="fa fa-times"></i> Batal</button>
			<button type="button" class="btn btn-social btn-flat btn-default btn-sm" id="scan-manual-reset"><i class="fa fa-undo"></i> Reset Titik</button>
			<button type="submit" class="btn btn-social btn-flat btn-default btn-sm" id="scan-manual-asli"><i class="fa fa-image"></i> Pakai Foto Asli</button>
			<button type="submit" class="btn btn-social btn-flat btn-success btn-sm pull-right" id="scan-manual-ok"><i class="fa fa-magic"></i> Luruskan &amp; Scan Ulang</button>
		</div>
	</form>
</div>
<?php if ($halaman_penuh): ?>
			</div>
		</div>
	</section>
</div>
<?php endif; ?>
<script type="text/javascript">
(function() {
	var titik = <?= json_encode(array_values($sudut_awal)) ?>;
	var awal = JSON.parse(JSON.stringify(titik));
	var wrap = document.getElementById('scan-manual-wrap');
	var poly = document.getElementById('scan-manual-poly');
	var handles = wrap.querySelectorAll('.scan-manual-titik');
	var aktif = null;

	function gambar() {
		poly.setAttribute('points', titik.map(function(t) {
			return (t[0] * 100) + ',' + (t[1] * 100);
		}).join(' '));
		handles.forEach(function(h, i) {
			h.style.left = (titik[i][0] * 100) + '%';
			h.style.top = (titik[i][1] * 100) + '%';
		});
		document.getElementById('scan-manual-titik').value = JSON.stringify(titik);
	}

	function posisi(e) {
		var r = wrap.getBoundingClientRect();
		var x = (e.clientX - r.left) / r.width;
		var y = (e.clientY - r.top) / r.height;
		return [Math.min(1, Math.max(0, x)), Math.min(1, Math.max(0, y))];
	}

	handles.forEach(function(h) {
		h.addEventListener('pointerdown', function(e) {
			aktif = parseInt(h.getAttribute('data-idx'), 10);
			h.setPointerCapture(e.pointerId);
			e.preventDefault();
		});
		h.addEventListener('pointermove', function(e) {
			if (aktif === null) return;
			titik[aktif] = posisi(e);
			gambar();
			e.preventDefault();
		});
		['pointerup', 'pointercancel'].forEach(function(ev) {
			h.addEventListener(ev, function() { aktif = null; });
		});
	});

	document.getElementById('scan-manual-reset').addEventListener('click', function() {
		titik = JSON.parse(JSON.stringify(awal));
		gambar();
	});
	document.getElementById('scan-manual-asli').addEventListener('click', function() {
		document.getElementById('scan-manual-mode').value = 'asli';
	});
	document.getElementById('scan-manual-ok').addEventListener('click', function() {
		document.getElementById('scan-manual-mode').value = 'manual';
		gambar();
	});
	document.getElementById('scan-manual-batal').addEventListener('click', function() {
		var form = document.getElementById('form_sudut_manual');
		var csrfName = '<?= $this->security->get_csrf_token_name(); ?>';
		var csrf = form.querySelector('input[name="' + csrfName + '"]');
		var body = 'scan_token=<?= urlencode($scan_token) ?>';
		if (csrf) body += '&' + encodeURIComponent(csrfName) + '=' + encodeURIComponent(csrf.value);
		fetch('<?= site_url('keluarga/batal_import_pdf') ?>', {
			method: 'POST',
			credentials: 'same-origin',
			headers: {'Content-Type': 'application/x-www-form-urlencoded'},
			body: body
		}).finally(function() {
			// Di modal cukup tutup modal; di halaman penuh kembali ke
			// Data Keluarga (sebelumnya Batal tidak bereaksi di sana).
			var modal = document.getElementById('modalBox');
			if (modal && modal.classList.contains('in') && window.jQuery) {
				$('#modalBox').modal('hide');
			} else {
				window.location.href = '<?= site_url('keluarga') ?>';
			}
		});
	});

	gambar();
})();
</script>
