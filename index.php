<?php
require_once __DIR__ . '/fungsi.php';

$u = user();
if (!$u) redirect('login.php');
redirect($u['peran'] === PERAN_WALI ? 'wali_dasbor.php' : 'guru_dasbor.php');
