<?php

namespace App\Services\Flood;

use App\Exceptions\PreparedDataUnavailable;
use Illuminate\Support\Facades\File;

class FloodRepository
{
    private ?array $data = null;

    public function data(): array
    {
        if ($this->data !== null) {
            return $this->data;
        }

        $path = config('flood.results');
        if (! is_file($path)) {
            throw new PreparedDataUnavailable(
                'Data analisis Tuban belum tersedia. Jalankan php artisan flood:prepare terlebih dahulu.'
            );
        }

        return $this->data = json_decode(File::get($path), true, 512, JSON_THROW_ON_ERROR);
    }

    public function points(array $filters): array
    {
        $method = $filters['method'] ?? 'kmeans';
        $risk = $filters['risk'] ?? '';
        $landuse = $filters['landuse'] ?? '';
        $transitionOnly = ! empty($filters['transition']);
        $disagreeOnly = ! empty($filters['disagree']);
        $query = trim((string) ($filters['q'] ?? ''));
        $needle = $query !== '' ? mb_strtolower($query) : '';

        return array_values(array_filter(
            $this->data()['points'],
            static function (array $point) use ($method, $risk, $landuse, $transitionOnly, $disagreeOnly, $needle): bool {
                if ($risk !== '' && $point[$method] !== $risk) {
                    return false;
                }
                if ($landuse !== '' && $point['landuse'] !== $landuse) {
                    return false;
                }
                if ($transitionOnly && ! $point['transition']) {
                    return false;
                }
                if ($disagreeOnly && ! $point['disagree']) {
                    return false;
                }
                if ($needle !== '' && ! str_contains(mb_strtolower($point['id'].' '.$point['landuse']), $needle)) {
                    return false;
                }

                return true;
            }
        ));
    }
}
