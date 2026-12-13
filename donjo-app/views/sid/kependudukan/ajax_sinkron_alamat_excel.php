<form id="form_sinkron_alamat_excel" action="<?= site_url('penduduk/proses_sinkron_alamat_excel') ?>" method="POST" enctype="multipart/form-data" class="form-horizontal">
	<?php if ($this->config->config['csrf_protection']): ?>
		<input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>" />
	<?php endif; ?>
	<div class="modal-body">
		<div class="alert alert-info" style="margin-bottom: 14px;">
			<i class="fa fa-info-circle"></i>
			<strong>Mode Sementara (Read-Only):</strong>
			Fitur ini hanya mencocokkan data Excel Anda dengan database OpenSID untuk melengkapi kolom <strong>Dusun, RW, RT, dan Keterangan</strong> (Meninggal, Pindah, No. KK Sementara/Berbeda, atau Tidak Ditemukan). Berkas unggahan langsung dihapus dan <strong>tidak mengubah database OpenSID</strong>.
		</div>

		<div class="form-group">
			<label for="berkas_excel_dinas" class="col-sm-3 control-label">File Excel (.xlsx)</label>
			<div class="col-sm-9">
				<input type="file" name="berkas_excel" id="berkas_excel_dinas" class="form-control input-sm" accept=".xlsx" required>
				<p class="help-block text-muted" style="margin-top: 6px;">
					Wajib memiliki kolom header <code>NIK</code> atau <code>NAMA</code> (kolom <code>NO.KK</code> / <code>NKK</code> / <code>KK</code> dan <code>ALAMAT</code> bersifat opsional — <code>ALAMAT</code> dipakai menyaring jika terdapat nama kembar).
				</p>
			</div>
		</div>

		<div class="box box-default" style="margin-top: 12px; margin-bottom: 0;">
			<div class="box-header with-border" style="padding: 8px 12px;">
				<h3 class="box-title" style="font-size: 13px; font-weight: 600;">Contoh Format Excel yang Didukung</h3>
				<div class="box-tools pull-right">
					<a href="<?= site_url('penduduk/contoh_sinkron_alamat_excel') ?>" class="btn btn-xs btn-success">
						<i class="fa fa-download"></i> Unduh Contoh (.xlsx)
					</a>
				</div>
			</div>
			<div class="box-body" style="padding: 8px 12px;">
				<div class="table-responsive" style="margin-bottom: 0;">
					<table class="table table-bordered table-condensed" style="margin-bottom: 4px; font-size: 12px;">
						<thead class="bg-gray">
							<tr>
								<th>NO. URUT</th>
								<th>NAMA</th>
								<th>NIK</th>
								<th>NO.KK</th>
								<th>ALAMAT</th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td>1</td>
								<td>CONTOH WARGA A</td>
								<td>3517081305460001</td>
								<td>3517081201065093</td>
								<td>DUSUN BALONGBESUK RT 01 RW 02</td>
							</tr>
							<tr>
								<td>2</td>
								<td>CONTOH WARGA B</td>
								<td></td>
								<td></td>
								<td>DSN MOJOSONGO RT 03/01</td>
							</tr>
						</tbody>
					</table>
				</div>
				<small class="text-muted">Kolom tambahan lain dari file dinas akan tetap dipertahankan di file hasil unduhan.</small>
			</div>
		</div>
	</div>
	<div class="modal-footer">
		<button type="button" class="btn btn-social btn-flat btn-danger btn-sm pull-left" data-dismiss="modal"><i class="fa fa-times"></i> Tutup</button>
		<button type="submit" class="btn btn-social btn-flat btn-info btn-sm"><i class="fa fa-refresh"></i> Proses &amp; Unduh Hasil (.xlsx)</button>
	</div>
</form>
