<div class="content-wrapper">
	<section class="content-header">
		<h1>Pratinjau Impor Kartu Keluarga (PDF)</h1>
		<ol class="breadcrumb">
			<li><a href="<?= site_url('hom_sid') ?>"><i class="fa fa-home"></i> Home</a></li>
			<li><a href="<?= site_url('keluarga') ?>">Data Keluarga</a></li>
			<li class="active">Pratinjau Impor PDF</li>
		</ol>
	</section>
	<section class="content" id="maincontent">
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

			<div class="box box-info">
				<div class="box-header with-border">
					<h3 class="box-title"><i class="fa fa-id-card"></i> Informasi Kartu Keluarga (Header)</h3>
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
							<td width="30%"><input type="text" name="header[kepala_keluarga]" class="form-control input-sm" value="<?= html_escape($parsed['header']['kepala_keluarga']) ?>"></td>
						</tr>
						<tr>
							<th>Alamat</th>
							<td><?= ! empty($parsed['header']['alamat']) ? html_escape($parsed['header']['alamat']) : '<span class="text-muted"><em>(Dikosongkan - mengikuti nama Dusun)</em></span>' ?></td>
							<th>RT / RW</th>
							<td>RT <input type="text" name="header[rt]" class="form-control input-sm" style="width:60px;display:inline-block" value="<?= html_escape($parsed['header']['rt']) ?>"> / RW <input type="text" name="header[rw]" class="form-control input-sm" style="width:60px;display:inline-block" value="<?= html_escape($parsed['header']['rw']) ?>"></td>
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

			<?php $this->load->view('sid/kependudukan/_import_removed_members', ['removed_members' => $removed_members ?? []]); ?>
			<?php $this->load->view('sid/kependudukan/_import_dokumen_penduduk', ['dokumen_penduduk' => $dokumen_penduduk ?? [], 'warning_kk_duplikat' => $warning_kk_duplikat ?? '']); ?>

			<div class="box box-primary">
				<div class="box-header with-border">
					<h3 class="box-title"><i class="fa fa-users"></i> Anggota Keluarga (<?= count($parsed['members']) ?> Orang)</h3>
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
												<span class="label label-danger" title="Penduduk Tercatat Meninggal di DB (Status Tetap Dipertahankan)"><i class="fa fa-times-circle"></i> Meninggal</span>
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
												<input type="text" name="edited_nik[<?= $idx ?>]" value="<?= html_escape($m['nik']) ?>" class="form-control input-sm" maxlength="16">
												<input type="hidden" name="edited_nik[<?= $idx ?>]" value="<?= html_escape($m['nik']) ?>">
											<?php endif; ?>
											<?php if (!empty($m['is_nik_sementara_match'])): ?>
												<br><small class="text-muted"><i class="fa fa-info-circle"></i> NIK Lama: <?= html_escape($m['nik_lama'] ?? '') ?></small>
											<?php endif; ?>
										</td>
										<td <?= isset($m['diff']['nama']) ? 'style="background-color: #fff3cd;"' : '' ?>>
											<input type="text" name="anggota[<?= $idx ?>][nama]" class="form-control input-sm" value="<?= html_escape($m['nama'] ?? '') ?>" placeholder="belum terbaca">
											<?php if (isset($m['diff']['nama'])): ?>
												<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['nama']) ?>)</i></small>
											<?php endif; ?>
										</td>
										<td <?= isset($m['diff']['sex']) ? 'style="background-color: #fff3cd;"' : '' ?>>
											<input type="text" name="anggota[<?= $idx ?>][sex]" class="form-control input-sm" value="<?= html_escape($m['sex'] ?? '') ?>" placeholder="belum terbaca">
											<?php if (isset($m['diff']['sex'])): ?>
												<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['sex']) ?>)</i></small>
											<?php endif; ?>
										</td>
										<td <?= (isset($m['diff']['tempatlahir']) || isset($m['diff']['tanggallahir'])) ? 'style="background-color: #fff3cd;"' : '' ?>>
											<input type="text" name="anggota[<?= $idx ?>][tempatlahir]" class="form-control input-sm" value="<?= html_escape($m['tempatlahir'] ?? '') ?>" placeholder="tempat lahir"><input type="date" name="anggota[<?= $idx ?>][tanggallahir]" class="form-control input-sm" value="<?= html_escape($m['tanggallahir'] ?? '') ?>">
											<?php if (isset($m['diff']['tempatlahir']) || isset($m['diff']['tanggallahir'])): ?>
												<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['tempatlahir'] ?? '') ?>, <?= isset($m['diff']['tanggallahir']) ? tgl_indo($m['diff']['tanggallahir']) : '' ?>)</i></small>
											<?php endif; ?>
										</td>
										<td <?= isset($m['diff']['agama']) ? 'style="background-color: #fff3cd;"' : '' ?>>
											<input type="text" name="anggota[<?= $idx ?>][agama]" class="form-control input-sm" value="<?= html_escape($m['agama'] ?? '') ?>" placeholder="belum terbaca">
											<?php if (isset($m['diff']['agama'])): ?>
												<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['agama']) ?>)</i></small>
											<?php endif; ?>
										</td>
										<td <?= (isset($m['diff']['status_kawin']) || isset($m['diff']['tanggalperkawinan'])) ? 'style="background-color: #fff3cd;"' : '' ?>>
											<input type="text" name="anggota[<?= $idx ?>][status_kawin]" class="form-control input-sm" value="<?= html_escape($m['status_kawin'] ?? '') ?>" placeholder="belum terbaca">
											<?php if (!empty($m['tanggalperkawinan'])): ?>
												<br><small class="text-muted"><i class="fa fa-calendar"></i> Tgl: <?= tgl_indo($m['tanggalperkawinan']) ?></small>
											<?php endif; ?>
											<?php if (isset($m['diff']['status_kawin']) || isset($m['diff']['tanggalperkawinan'])): ?>
												<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['status_kawin'] ?? '') ?><?= !empty($m['diff']['tanggalperkawinan']) ? ' - Tgl: ' . tgl_indo($m['diff']['tanggalperkawinan']) : '' ?>)</i></small>
											<?php endif; ?>
										</td>
										<td <?= isset($m['diff']['golongan_darah']) ? 'style="background-color: #fff3cd;"' : '' ?>>
											<input type="text" name="anggota[<?= $idx ?>][golongan_darah]" class="form-control input-sm" value="<?= html_escape($m['golongan_darah'] ?? '') ?>" placeholder="belum terbaca">
											<?php if (isset($m['diff']['golongan_darah'])): ?>
												<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['golongan_darah']) ?>)</i></small>
											<?php endif; ?>
										</td>
										<td <?= isset($m['diff']['pendidikan']) ? 'style="background-color: #fff3cd;"' : '' ?>>
											<input type="text" name="anggota[<?= $idx ?>][pendidikan]" class="form-control input-sm" value="<?= html_escape($m['pendidikan'] ?? '') ?>" placeholder="belum terbaca">
											<?php if (isset($m['diff']['pendidikan'])): ?>
												<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['pendidikan']) ?>)</i></small>
											<?php endif; ?>
										</td>
										<td <?= isset($m['diff']['pekerjaan']) ? 'style="background-color: #fff3cd;"' : '' ?>>
											<input type="text" name="anggota[<?= $idx ?>][pekerjaan]" class="form-control input-sm" value="<?= html_escape($m['pekerjaan'] ?? '') ?>" placeholder="belum terbaca">
											<?php if (isset($m['diff']['pekerjaan'])): ?>
												<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['pekerjaan']) ?>)</i></small>
											<?php endif; ?>
										</td>
										<td <?= isset($m['diff']['hubungan']) ? 'style="background-color: #fff3cd;"' : '' ?>>
											<input type="text" name="anggota[<?= $idx ?>][hubungan]" class="form-control input-sm" value="<?= html_escape($m['hubungan'] ?? '') ?>" placeholder="belum terbaca">
											<?php if (isset($m['diff']['hubungan'])): ?>
												<br><small class="text-danger"><i>(Lama: <?= html_escape($m['diff']['hubungan']) ?>)</i></small>
											<?php endif; ?>
										</td>
										<td><input type="text" name="anggota[<?= $idx ?>][nama_ayah]" class="form-control input-sm" value="<?= html_escape($m['nama_ayah'] ?? '') ?>" placeholder="nama ayah"><input type="text" name="anggota[<?= $idx ?>][nama_ibu]" class="form-control input-sm" value="<?= html_escape($m['nama_ibu'] ?? '') ?>" placeholder="nama ibu"></td>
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
				<div class="box-footer">
					<a href="<?= site_url('keluarga') ?>" class="btn btn-default btn-sm"><i class="fa fa-times"></i> Batal</a>
					<a href="<?= site_url('keluarga/dialog_import_pdf') ?>" data-remote="false" data-toggle="modal" data-target="#modalBox" data-title="Impor Kartu Keluarga (PDF)" class="btn btn-primary btn-sm"><i class="fa fa-upload"></i> Unggah KK Lain</a>
					<?php if (! empty($warning_kk_duplikat)): ?>
						<button type="button" class="btn btn-success btn-sm pull-right" data-toggle="modal" data-target="#modal-konfirmasi-simpan-kk"><i class="fa fa-save"></i> Simpan ke Database</button>
					<?php else: ?>
						<button type="submit" class="btn btn-success btn-sm pull-right"><i class="fa fa-save"></i> Simpan ke Database</button>
					<?php endif; ?>
				</div>
			</div>
		</form>
	</section>
</div>
