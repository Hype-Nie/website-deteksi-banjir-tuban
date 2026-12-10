<?php

use App\Services\Flood\ModelRunner;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

Artisan::command('flood:prepare', function (ModelRunner $runner): void {
    $this->info('Memuat bundle model fcm_ninit20 dan menyiapkan data spasial Kabupaten Tuban...');
    $data = $runner->run('prepare');
    $path = config('flood.results');
    File::ensureDirectoryExists(dirname($path));
    File::put($path.'.tmp', json_encode($data, JSON_THROW_ON_ERROR));
    File::move($path.'.tmp', $path);
    $this->info(
        number_format($data['meta']['total'], 0, ',', '.').' titik valid siap. '
        .number_format($data['meta']['excluded'], 0, ',', '.').' baris tidak lengkap dikecualikan.'
    );
})->purpose('Menyiapkan hasil inferensi K-Means dan FCM (n_init=20) Kabupaten Tuban');
