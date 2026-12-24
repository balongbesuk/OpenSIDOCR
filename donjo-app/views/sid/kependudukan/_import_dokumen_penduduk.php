<div class="box box-default">
	<div class="box-header with-border">
		<h3 class="box-title">
			<i class="fa fa-folder-open"></i> Dokumen Kelengkapan Penduduk di DB
			<?php if (! empty($dokumen_penduduk)): ?>
				<span class="label label-success"><?= count($dokumen_penduduk) ?> Berkas</span>
			<?php else: ?>
				<span class="label label-default">Belum Ada</span>
			<?php endif; ?>
		</h3>
		<div class="box-tools pull-right">
			<button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
		</div>
	</div>
	<div class="box-body">
		<?php if (empty($dokumen_penduduk)): ?>
			<p class="text-muted" style="margin-bottom: 0;">Belum ada dokumen kelengkapan (seperti scan KK) yang tersimpan di database untuk anggota keluarga ini.</p>
		<?php else: ?>
			<div class="table-responsive">
				<table class="table table-bordered table-striped table-condensed text-sm" style="margin-bottom: 0;">
					<thead class="bg-gray disabled color-palette">
						<tr>
							<th class="text-center" width="4%">No</th>
							<th>Pemilik (NIK / Nama)</th>
							<th>Nama Dokumen</th>
							<th>Jenis Dokumen</th>
							<th>Tanggal Upload</th>
							<th class="text-center" width="10%">Aksi</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ($dokumen_penduduk as $i => $doc): ?>
							<tr>
								<td class="text-center"><?= $i + 1 ?></td>
								<td><?= html_escape($doc['nik']) ?> - <?= html_escape($doc['nama_penduduk']) ?></td>
								<td><?= html_escape($doc['nama']) ?></td>
								<td><?= html_escape($doc['jenis_dokumen'] ?: '-') ?></td>
								<td><?= ! empty($doc['tgl_upload']) ? tgl_indo2($doc['tgl_upload']) : '-' ?></td>
								<td class="text-center" nowrap>
									<a href="<?= site_url("penduduk/unduh_berkas/{$doc['id']}/1") ?>" target="_blank" class="btn bg-info btn-flat btn-xs" title="Lihat Dokumen"><i class="fa fa-eye"></i> Lihat</a>
									<a href="<?= site_url("penduduk/unduh_berkas/{$doc['id']}") ?>" class="btn bg-purple btn-flat btn-xs" title="Unduh Dokumen"><i class="fa fa-download"></i></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
</div>

<?php if (! empty($warning_kk_duplikat)): ?>
	<div class="modal fade" id="modal-konfirmasi-simpan-kk" tabindex="-1" role="dialog" aria-hidden="true">
		<div class="modal-dialog modal-sm">
			<div class="modal-content">
				<div class="modal-header bg-red">
					<button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
					<h4 class="modal-title"><i class="fa fa-warning"></i> Konfirmasi Simpan KK</h4>
				</div>
				<div class="modal-body">
					<p>File KK PDF ini identik dengan dokumen yang sudah ada di database. Tetap simpan data?</p>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-default btn-sm pull-left" data-dismiss="modal"><i class="fa fa-times"></i> Batal</button>
					<button type="button" class="btn btn-success btn-sm" onclick="document.getElementById('form_simpan_pdf').submit();"><i class="fa fa-save"></i> Tetap Simpan</button>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>
