<div class="box box-info">
	<div class="box-header with-border">
		<h3 class="box-title">Buku Administrasi Umum</h3>
		<div class="box-tools">
			<button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i></button>
		</div>
	</div>
	<div class="box-body no-padding">
		<ul class="nav nav-pills nav-stacked">
			<?php if (can('b', 'dokumen_sekretariat')): ?>
			<li class="<?php compared_return($selected_nav, 'peraturan', 'active'); ?>"><a href="<?= site_url('dokumen_sekretariat/clear/3') ?>">Buku Peraturan Di <?= ucwords($this->setting->sebutan_desa); ?></a></li>
			<li class="<?php compared_return($selected_nav, 'keputusan', 'active'); ?>"><a href="<?= site_url('dokumen_sekretariat/clear/2') ?>">Buku Keputusan <?= ucwords($this->setting->sebutan_kepala_desa); ?></a></li>
			<?php endif; ?>
			<?php if (can('b', 'bumindes_inventaris_kekayaan')): ?>
			<li class="<?php compared_return($selected_nav, 'inventaris', 'active'); ?>"><a href="<?= site_url('bumindes_inventaris_kekayaan') ?>">Buku Inventaris dan Kekayaan <?= ucwords($this->setting->sebutan_desa); ?></a></li>
			<?php endif; ?>
			<?php if (can('b', 'pengurus')): ?>
			<li class="<?php compared_return($selected_nav, 'aparat', 'active'); ?>"><a href="<?= site_url('pengurus') ?>">Buku <?= ucwords(setting('sebutan_pemerintah_desa')) ?></a></li>
			<?php endif; ?>
			<?php if (can('b', 'bumindes_tanah_kas_desa')): ?>
			<li class="<?php compared_return($selected_nav, 'tanah_kas', 'active'); ?>"><a href="<?= site_url('bumindes_tanah_kas_desa/clear') ?>">Buku Tanah Kas <?= ucwords($this->setting->sebutan_desa); ?></a></li>
			<?php endif; ?>
			<?php if (can('b', 'bumindes_tanah_desa')): ?>
			<li class="<?php compared_return($selected_nav, 'tanah', 'active'); ?>"><a href="<?= site_url('bumindes_tanah_desa/clear') ?>">Buku Tanah di <?= ucwords($this->setting->sebutan_desa); ?></a></li>
			<?php endif; ?>
			<?php if (can('b', 'surat_keluar')): ?>
			<li class="<?php compared_return($selected_nav, 'agenda_keluar', 'active'); ?>"><a href="<?= site_url('surat_keluar') ?>">Buku Agenda - Surat Keluar</a></li>
			<?php endif; ?>
			<?php if (can('b', 'surat_masuk')): ?>
			<li class="<?php compared_return($selected_nav, 'agenda_masuk', 'active'); ?>"><a href="<?= site_url('surat_masuk') ?>">Buku Agenda - Surat Masuk</a></li>
			<?php endif; ?>
			<?php if (can('b', 'ekspedisi')): ?>
			<li class="<?php compared_return($selected_nav, 'ekspedisi', 'active'); ?>"><a href="<?= site_url('ekspedisi/clear') ?>">Buku Ekspedisi</a></li>
			<?php endif; ?>
			<?php if (can('b', 'lembaran_desa')): ?>
			<li class="<?php compared_return($selected_nav, 'lembaran', 'active'); ?>"><a href="<?= site_url('buku_umum/lembaran_desa/clear') ?>">Buku Lembaran <?= ucwords($this->setting->sebutan_desa); ?> dan Berita <?= ucwords($this->setting->sebutan_desa); ?></a></li>
			<?php endif; ?>
		</ul>
	</div>
</div>
