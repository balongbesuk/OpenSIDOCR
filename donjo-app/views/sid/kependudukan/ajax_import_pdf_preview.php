<div class="modal-body">
	<?php if (!empty($warning_kk_duplikat)): ?>
		<div class="alert alert-danger alert-dismissible">
			<button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
			<h4><i class="icon fa fa-ban"></i> File KK PDF Sudah Pernah Diunggah!</h4>
			<?= html_escape(strip_tags($warning_kk_duplikat)) ?>
		</div>
	<?php elseif (!empty($warning_kk_sama)): ?>
		<div class="alert alert-warning alert-dismissible">
			<button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
			<h4><i class="icon fa fa-warning"></i> Indikasi KK Sudah Ada di Database</h4>
			<?= html_escape(strip_tags($warning_kk_sama)) ?>
		</div>
	<?php endif; ?>

	<?php if (!empty($warning_kk_lama)): ?>
		<div class="alert alert-warning alert-dismissible">
			<button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
			<h4><i class="icon fa fa-warning"></i> Peringatan Tanggal Cetak KK PDF!</h4>
			<?= html_escape(strip_tags($warning_kk_lama)) ?>
		</div>
	<?php endif; ?>

	<form id="form_simpan_pdf" action="<?= site_url('keluarga/simpan_import_pdf') ?>" method="POST" class="form-horizontal">
		<?php if ($this->config->config['csrf_protection']): ?>
			<input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
		<?php endif; ?>
		<input type="hidden" name="impor_token" value="<?= html_escape($impor_token ?? '') ?>">


	<?php if (! empty($scan_meta)): ?>
		<div class="box box-solid box-info">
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
						<div style="position:relative;background:#222;">
							<img src="<?= site_url('keluarga/gambar_scan_kk?token=' . urlencode($scan_token) . '&jenis=asli') ?>" alt="Foto KK asli" style="display:block;width:100%;height:auto;">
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
						<img src="<?= site_url('keluarga/gambar_scan_kk?token=' . urlencode($scan_token) . '&jenis=lurus') ?>" alt="Hasil lurus foto KK"
							style="display:block;width:100%;height:auto;background:#222;"
							onerror="this.outerHTML='<p class=&quot;text-muted&quot; style=&quot;font-size:12px;&quot;>Tidak ada hasil lurus; foto asli yang dipakai.</p>'">
					</div>
				</div>
				<form action="<?= site_url('keluarga/atur_sudut_scan_kk') ?>" method="POST" style="margin:0;">
					<?php if ($this->config->config['csrf_protection']): ?>
						<input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
					<?php endif; ?>
					<input type="hidden" name="scan_token" value="<?= html_escape($scan_token) ?>">
					<button type="submit" class="btn btn-social btn-flat btn-warning btn-sm"><i class="fa fa-crop"></i> Sudut Meleset? Atur Sudut Manual</button>
				</form>
			</div>
		</div>
	<?php endif; ?>

		<div class="box box-solid box-info">
			<div class="box-header with-border">
				<h4 class="box-title"><strong>INFORMASI KARTU KELUARGA (HEADER)</strong></h4>
			</div>
			<div class="box-body">
				<table class="table table-bordered table-striped text-sm">
					<tr>
						<th width="20%">No. Kartu Keluarga</th>
						<td width="30%">
							<strong>
								<?php if (!empty($id_kk)): ?>
									<a href="<?= site_url("keluarga/kartu_keluarga/1/0/{$id_kk}") ?>" target="_blank" title="Buka Detail Kartu Keluarga di Tab Baru" style="color: #3c8dbc; text-decoration: underline;">
										<?= html_escape($parsed['header']['no_kk']) ?> <i class="fa fa-external-link text-xs"></i>
									</a>
								<?php else: ?>
									<?= html_escape($parsed['header']['no_kk']) ?>
								<?php endif; ?>
							</strong>
						</td>
						<th width="20%">Nama Kepala Keluarga</th>
						<td width="30%"><strong><?= html_escape($parsed['header']['kepala_keluarga']) ?></strong></td>
					</tr>
					<tr>
						<th>Alamat</th>
						<td><?= ! empty($parsed['header']['alamat']) ? html_escape($parsed['header']['alamat']) : '<span class="text-muted"><em>(Dikosongkan - mengikuti nama Dusun)</em></span>' ?></td>
						<th>RT / RW</th>
						<td>RT <?= html_escape($parsed['header']['rt']) ?> / RW <?= html_escape($parsed['header']['rw']) ?></td>
					</tr>
					<tr>
						<th>Desa / Kecamatan</th>
						<td><?= html_escape($parsed['header']['desa']) ?> / <?= html_escape($parsed['header']['kecamatan']) ?></td>
						<th>Kabupaten / Provinsi</th>
						<td><?= html_escape($parsed['header']['kabupaten']) ?> / <?= html_escape($parsed['header']['provinsi']) ?></td>
					</tr>
					<tr>
						<th>Tanggal Cetak KK</th>
						<td><?= $parsed['header']['tgl_cetak'] ? tgl_indo($parsed['header']['tgl_cetak']) : '-' ?></td>
						<th>Status KK di DB</th>
						<td>
							<?php if (!empty($is_nokk_sementara)): ?>
								<span class="label label-info" title="No. KK Sementara <?= html_escape($no_kk_lama) ?> akan diperbarui ke No. KK Resmi Dukcapil <?= html_escape($parsed['header']['no_kk']) ?>"><i class="fa fa-refresh"></i> Update No. KK Sementara</span>
							<?php elseif ($kk_exists): ?>
								<span class="label label-warning"><i class="fa fa-refresh"></i> Update Data KK</span>
							<?php else: ?>
								<span class="label label-success"><i class="fa fa-plus"></i> KK Baru</span>
							<?php endif; ?>
						</td>
					</tr>
				</table>
			</div>
		</div>

		<div class="box box-solid box-primary">
			<div class="box-header with-border">
				<h4 class="box-title"><strong>ANGGOTA KELUARGA (<?= count($parsed['members']) ?> Orang)</strong></h4>
			</div>
			<div class="box-body">
				<div class="table-responsive">
					<table class="table table-bordered table-striped table-hover text-sm">
						<thead class="bg-gray disabled color-palette">
							<tr>
								<th class="text-center">No</th>
								<th class="text-center">Status DB</th>
								<th>NIK</th>
								<th>Nama Lengkap</th>
								<th>Sex</th>
								<th>Tempat, Tgl Lahir</th>
								<th>Agama</th>
								<th>Status Perkawinan</th>
								<th>Gol. Darah</th>
								<th>Pendidikan</th>
								<th>Pekerjaan</th>
								<th>Hubungan</th>
								<th>Ayah / Ibu</th>
								<th>Alamat Asal (Penduduk Masuk)</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($parsed['members'] as $idx => $m): ?>
								<tr>
									<td class="text-center"><?= (int) $m['no'] ?></td>
									<td class="text-center">
										<?php if (!empty($m['is_nik_sementara_match'])): ?>
											<span class="label label-info" title="NIK Sementara <?= html_escape($m['nik_lama'] ?? '') ?> akan diperbarui ke NIK Resmi Dukcapil"><i class="fa fa-key"></i> Update NIK Sementara</span>
										<?php elseif (!empty($m['status_dasar']) && $m['status_dasar'] == 2): ?>
											<span class="label label-danger" title="Penduduk Tercatat Meninggal di DB"><i class="fa fa-times-circle"></i> Meninggal</span>
										<?php elseif (!empty($m['status_dasar']) && $m['status_dasar'] == 3): ?>
											<span class="label label-info" title="Penduduk Tercatat Pindah Keluar di DB"><i class="fa fa-arrow-right"></i> Pindah</span>
										<?php elseif (!empty($m['pindah_kk'])): ?>
											<span class="label label-warning" title="Pindah dari KK Lama No: <?= html_escape($m['no_kk_lama'] ?? '') ?> (Kepala: <?= html_escape($m['kepala_kk_lama'] ?? '') ?>)"><i class="fa fa-exchange"></i> Pindah KK</span>
										<?php elseif (!empty($m['is_bayi_lahir'])): ?>
											<span class="label label-primary" title="Bayi Baru Lahir (akan dicatat sebagai Kelahiran di Laporan Bulanan)"><i class="fa fa-child"></i> Bayi Lahir</span>
										<?php elseif (!empty($m['db_exists'])): ?>
											<span class="label label-warning" title="NIK Sudah ada, akan diperbarui">Update</span>
										<?php else: ?>
											<span class="label label-success" title="Penduduk Pendatang Baru">Pendatang</span>
										<?php endif; ?>
									</td>
									<td <?= isset($m['diff']['nik']) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<?php if (!empty($m['nik_invalid'])): ?>
											<div class="input-group input-group-sm has-error">
												<input type="text" name="edited_nik[<?= $idx ?>]" value="<?= html_escape($m['nik']) ?>" class="form-control input-sm text-bold" maxlength="16" style="border: 2px solid #dd4b39; background-color: #f2dede; min-width: 140px;" title="NIK tidak valid (harus 16 digit angka)">
											</div>
											<span class="text-danger" style="font-size: 11px;"><i class="fa fa-warning"></i> NIK tidak 16 digit</span>
										<?php else: ?>
											<strong><?= html_escape($m['nik']) ?></strong>
										<?php endif; ?>
										<?php if (!empty($m['is_nik_sementara_match'])): ?>
											<br><small class="text-muted"><i class="fa fa-info-circle"></i> NIK Lama: <?= html_escape($m['nik_lama'] ?? '') ?></small>
										<?php endif; ?>
									</td>
									<td <?= isset($m['diff']['nama']) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<?= html_escape($m['nama'] ?? '-') ?>
										<?php if (isset($m['diff']['nama'])): ?>
											<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['nama']) ?>)</i></small>
										<?php endif; ?>
									</td>
									<td <?= isset($m['diff']['sex']) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<?= html_escape($m['sex'] ?? '-') ?>
										<?php if (isset($m['diff']['sex'])): ?>
											<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['sex']) ?>)</i></small>
										<?php endif; ?>
									</td>
									<td <?= (isset($m['diff']['tempatlahir']) || isset($m['diff']['tanggallahir'])) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<?= html_escape($m['tempatlahir'] ?? '-') ?>, <?= !empty($m['tanggallahir']) ? tgl_indo($m['tanggallahir']) : '-' ?>
										<?php if (isset($m['diff']['tempatlahir']) || isset($m['diff']['tanggallahir'])): ?>
											<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['tempatlahir'] ?? '') ?>, <?= isset($m['diff']['tanggallahir']) ? tgl_indo($m['diff']['tanggallahir']) : '' ?>)</i></small>
										<?php endif; ?>
									</td>
									<td <?= isset($m['diff']['agama']) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<?= html_escape($m['agama'] ?? '-') ?>
										<?php if (isset($m['diff']['agama'])): ?>
											<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['agama']) ?>)</i></small>
										<?php endif; ?>
									</td>
									<td <?= (isset($m['diff']['status_kawin']) || isset($m['diff']['tanggalperkawinan'])) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<?= html_escape($m['status_kawin'] ?? '-') ?>
										<?php if (!empty($m['tanggalperkawinan'])): ?>
											<br><small class="text-muted"><i class="fa fa-calendar"></i> Tgl: <?= tgl_indo($m['tanggalperkawinan']) ?></small>
										<?php endif; ?>
										<?php if (isset($m['diff']['status_kawin']) || isset($m['diff']['tanggalperkawinan'])): ?>
											<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['status_kawin'] ?? '') ?><?= !empty($m['diff']['tanggalperkawinan']) ? ' - Tgl: ' . tgl_indo($m['diff']['tanggalperkawinan']) : '' ?>)</i></small>
										<?php endif; ?>
									</td>
									<td <?= isset($m['diff']['golongan_darah']) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<?= html_escape($m['golongan_darah'] ?? '-') ?>
										<?php if (isset($m['diff']['golongan_darah'])): ?>
											<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['golongan_darah']) ?>)</i></small>
										<?php endif; ?>
									</td>
									<td <?= isset($m['diff']['pendidikan']) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<?= html_escape($m['pendidikan'] ?? '-') ?>
										<?php if (isset($m['diff']['pendidikan'])): ?>
											<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['pendidikan']) ?>)</i></small>
										<?php endif; ?>
									</td>
									<td <?= isset($m['diff']['pekerjaan']) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<?= html_escape($m['pekerjaan'] ?? '-') ?>
										<?php if (isset($m['diff']['pekerjaan'])): ?>
											<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['pekerjaan']) ?>)</i></small>
										<?php endif; ?>
									</td>
									<td <?= isset($m['diff']['hubungan']) ? 'style="background-color: #fff3cd;"' : '' ?>>
										<span class="label label-info"><?= html_escape($m['hubungan'] ?? '-') ?></span>
										<?php if (isset($m['diff']['hubungan'])): ?>
											<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['hubungan']) ?>)</i></small>
										<?php endif; ?>
									</td>
									<td><?= html_escape($m['nama_ayah'] ?: '-') ?> / <?= html_escape($m['nama_ibu'] ?: '-') ?></td>
									<td>
										<?php if (empty($m['db_exists']) || (!empty($m['status_dasar']) && $m['status_dasar'] != 1)): ?>
											<input type="text" name="alamat_sebelumnya[<?= html_escape($m['nik']) ?>]" class="form-control input-sm" placeholder="Alamat asal sebelumnya..." value="<?= html_escape(!empty($m['alamat_sebelumnya']) ? $m['alamat_sebelumnya'] : $parsed['header']['alamat']) ?>" style="min-width: 150px;">
										<?php else: ?>
											<span class="text-muted"><i class="fa fa-check"></i> Data DB</span>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</div>
		</div>

		<?php $this->load->view('sid/kependudukan/_import_removed_members', ['removed_members' => $removed_members ?? []]); ?>
		<?php $this->load->view('sid/kependudukan/_import_dokumen_penduduk', ['dokumen_penduduk' => $dokumen_penduduk ?? [], 'warning_kk_duplikat' => $warning_kk_duplikat ?? '']); ?>

		<div class="modal-footer">
			<button type="button" class="btn btn-social btn-flat btn-danger btn-sm" onclick="fetch('<?= site_url('keluarga/batal_import_pdf') ?>',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'impor_token=<?= html_escape($impor_token ?? '') ?>&scan_token=<?= html_escape($scan_token ?? '') ?>&<?= $this->security->get_csrf_token_name() ?>=<?= $this->security->get_csrf_hash() ?>'}).finally(()=>location.href='<?= site_url('keluarga') ?>')"><i class="fa fa-times"></i> Batal</button>
			<button type="button" class="btn btn-social btn-flat btn-primary btn-sm" onclick="$('#modalBox .fetched-data').load('<?= site_url('keluarga/dialog_import_pdf') ?>');"><i class="fa fa-upload"></i> Unggah KK Lain</button>
			<?php if (! empty($warning_kk_duplikat)): ?>
				<button type="button" class="btn btn-social btn-flat btn-success btn-sm pull-right" id="ok" data-toggle="modal" data-target="#modal-konfirmasi-simpan-kk"><i class="fa fa-save"></i> Simpan ke Database</button>
			<?php else: ?>
				<button type="submit" class="btn btn-social btn-flat btn-success btn-sm pull-right" id="ok"><i class="fa fa-save"></i> Simpan ke Database</button>
			<?php endif; ?>
		</div>
	</form>
</div>
