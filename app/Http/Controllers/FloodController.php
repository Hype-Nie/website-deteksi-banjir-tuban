<?php

namespace App\Http\Controllers;

use App\Http\Requests\FloodFilterRequest;
use App\Http\Requests\PredictFloodRequest;
use App\Services\Flood\FloodRepository;
use App\Services\Flood\ModelRunner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FloodController extends Controller
{
    private const PER_PAGE = 25;

    public function page(Request $request, FloodRepository $repository): View|Response
    {
        $data = $repository->data();
        $page = (string) ($request->route()?->defaults['page'] ?? 'map');

        return view('flood.'.$page, [
            'data' => $data,
            'page' => $page,
        ]);
    }

    public function points(FloodFilterRequest $request, FloodRepository $repository): JsonResponse
    {
        return response()->json([
            'data' => $repository->points($request->validated()),
        ]);
    }

    public function dataset(FloodFilterRequest $request, FloodRepository $repository): View
    {
        $filters = $request->validated();
        $all = $repository->points($filters);
        $total = count($all);
        $lastPage = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min((int) ($filters['page'] ?? 1), $lastPage);

        $points = new LengthAwarePaginator(
            array_slice($all, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            $total,
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('flood.dataset', [
            'data' => $repository->data(),
            'page' => 'dataset',
            'points' => $points,
            'filters' => $filters,
        ]);
    }

    public function export(FloodFilterRequest $request, FloodRepository $repository): StreamedResponse
    {
        $points = $repository->points($request->validated());

        return response()->streamDownload(static function () use ($points): void {
            $stream = fopen('php://output', 'w');
            fwrite($stream, "\xEF\xBB\xBF");
            fputcsv($stream, [
                'id', 'penggunaan_lahan', 'skor_lahan', 'curah_hujan', 'elevasi',
                'lereng', 'jarak_sungai', 'X', 'Y', 'latitude', 'longitude',
                'kmeans', 'fcm', 'sepakat_model', 'keanggotaan_tinggi',
                'keanggotaan_sedang', 'keanggotaan_rendah', 'kepastian_fcm', 'zona_transisi',
            ]);
            foreach ($points as $p) {
                $safeLanduse = preg_match('/^[=+\-@\t\r]/', $p['landuse']) === 1
                    ? "'".$p['landuse']
                    : $p['landuse'];
                fputcsv($stream, [
                    $p['id'], $safeLanduse, $p['landuse_score'], $p['rainfall'], $p['elevation'],
                    $p['slope'], $p['distance'], $p['x'], $p['y'], $p['lat'], $p['lng'],
                    $p['kmeans'], $p['fcm'], $p['disagree'] ? 'Tidak' : 'Ya',
                    $p['membership']['Tinggi'], $p['membership']['Sedang'], $p['membership']['Rendah'],
                    $p['certainty'], $p['transition'] ? 'Ya' : 'Tidak',
                ]);
            }
            fclose($stream);
        }, 'kerawanan-banjir-tuban.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function predict(PredictFloodRequest $request, ModelRunner $runner): JsonResponse
    {
        try {
            $result = $runner->run('predict', $request->validated());

            return response()->json(['data' => $result]);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }
    }
}
