<?php
// Panel hasil pelurusan foto KK: dipakai pratinjau modal (ajax) dan
// halaman penuh. Hanya tampil untuk hasil scan (scan_meta terisi);
// impor PDF murni tidak menampilkan blok ini.
if (! empty($scan_meta)):
?>
<div class="box box-solid box-info" style="max-width:100%;overflow:hidden;">
	<div class="box-header with-border">
		<h4 class="box-title"><strong>HASIL PELURUSAN FOTO KK</strong></h4>
	</div>
	<div class="box-body">
		<?php foreach ((array) ($scan_meta['peringatan'] ?? []) as $p): ?>
			<div class="alert alert-warning" style="font-size:13px;padding:8px 12px;">
				<i class="fa fa-camera"></i> <?= html_escape($p['pesan'] ?? '') ?>
			</div>
		<?php endforeach; ?>
		<p style="font-size:13px;">
			<?php if (! empty($scan_meta['sudut'])): ?>
				Sudut KK <?= ($scan_meta['sumber'] ?? '') === 'manual' ? 'diatur manual oleh operator' : 'terdeteksi otomatis' ?>
				(skor <?= html_escape(number_format((float) ($scan_meta['skor'] ?? 0), 2)) ?>).
			<?php else: ?>
				Sudut KK tidak terdeteksi; foto asli yang dibaca.
			<?php endif; ?>
			Hasil OCR terpilih: <strong><?= html_escape($scan_meta['kandidat_terpilih'] ?? '-') ?></strong>.
			Periksa gambar hasil lurus di bawah: pastikan tidak ada tulisan terpotong.
		</p>
		<div class="row">
			<div class="col-sm-6" style="margin-bottom:10px;">
				<p class="text-muted" style="font-size:12px;margin-bottom:4px;">Foto asli + garis sudut</p>
				<div style="position:relative;background:#222;max-width:100%;">
					<img src="<?= site_url('keluarga/gambar_scan_kk?token=' . urlencode($scan_token ?? '') . '&jenis=asli') ?>" alt="Foto KK asli" style="display:block;width:100%;max-width:100%;height:auto;">
					<?php if (! empty($scan_meta['sudut'])): ?>
						<svg style="position:absolute;inset:0;width:100%;height:100%;" viewBox="0 0 100 100" preserveAspectRatio="none">
							<polygon points="<?= html_escape(implode(' ', array_map(static fn ($t) => ($t[0] * 100) . ',' . ($t[1] * 100), $scan_meta['sudut']))) ?>"
								fill="rgba(60,141,188,0.15)" stroke="#3c8dbc" stroke-width="0.7" vector-effect="non-scaling-stroke"></polygon>
						</svg>
					<?php endif; ?>
				</div>
			</div>
			<div class="col-sm-6" style="margin-bottom:10px;">
				<p class="text-muted" style="font-size:12px;margin-bottom:4px;">Hasil lurus yang dibaca OCR</p>
				<img src="<?= site_url('keluarga/gambar_scan_kk?token=' . urlencode($scan_token ?? '') . '&jenis=lurus') ?>" alt="Hasil lurus foto KK"
					style="display:block;width:100%;max-width:100%;height:auto;background:#222;"
					onerror="this.outerHTML='<p class=&quot;text-muted&quot; style=&quot;font-size:12px;&quot;>Tidak ada hasil lurus; foto asli yang dipakai.</p>'">
			</div>
		</div>
		<?php if (! empty($scan_token)): ?>
			<form action="<?= site_url('keluarga/atur_sudut_scan_kk') ?>" method="POST" style="margin:0;">
				<?php if ($this->config->config['csrf_protection']): ?>
					<input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
				<?php endif; ?>
				<input type="hidden" name="scan_token" value="<?= html_escape($scan_token) ?>">
				<button type="submit" class="btn btn-social btn-flat btn-warning btn-sm"><i class="fa fa-crop"></i> Sudut Meleset? Atur Sudut Manual</button>
			</form>
		<?php endif; ?>
	</div>
</div>
<?php endif; ?>
