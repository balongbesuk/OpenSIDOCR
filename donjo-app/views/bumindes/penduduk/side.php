<div class="box box-widget">

  <div class="box-footer no-padding">

    <ul class="nav nav-stacked">

      <?php if (can('b', 'bumindes_penduduk_induk')): ?>
      <li <?= jecho($selected_nav, 'induk', 'class="active"'); ?>><a href="<?= site_url('bumindes_penduduk_induk/clear') ?>">Buku Induk Penduduk</a></li>
      <?php endif; ?>

      <?php if (can('b', 'bumindes_penduduk_mutasi')): ?>
      <li <?= jecho($selected_nav, 'mutasi', 'class="active"'); ?>><a href="<?= site_url('bumindes_penduduk_mutasi/clear') ?>">Buku Mutasi Penduduk <?= ucwords(setting('sebutan_desa')) ?></a></li>
      <?php endif; ?>

      <?php if (can('b', 'bumindes_penduduk_rekapitulasi')): ?>
      <li <?= jecho($selected_nav, 'rekapitulasi', 'class="active"'); ?>><a href="<?= site_url('bumindes_penduduk_rekapitulasi/clear') ?>">Buku Rekapitulasi Jumlah Penduduk</a></li>
      <?php endif; ?>

      <?php if (can('b', 'bumindes_penduduk_sementara')): ?>
      <li <?= jecho($selected_nav, 'sementara', 'class="active"'); ?>><a href="<?= site_url('bumindes_penduduk_sementara/clear') ?>">Buku Penduduk Sementara</a></li>
      <?php endif; ?>

      <?php if (can('b', 'bumindes_penduduk_ktpkk')): ?>
      <li <?= jecho($selected_nav, 'ktpkk', 'class="active"'); ?>"><a href="<?= site_url('bumindes_penduduk_ktpkk/clear') ?>">Buku KTP dan KK</a></li>
      <?php endif; ?>

    </ul>

  </div>

</div>



<div class="box box-widget">

  <div class="box-footer no-padding">

    <ul class="nav nav-stacked">

      <?php if (can('b', 'laporan_penduduk')): ?>
      <li <?= jecho($selected_nav, 'sinkronasi', 'class="active"'); ?>><a href="<?= site_url('laporan_penduduk') ?>">Sinkronasi Laporan Penduduk</a></li>
      <?php endif; ?>

    </ul>

  </div>

</div>