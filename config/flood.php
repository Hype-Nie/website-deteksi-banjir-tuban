<?php

return [
    'python' => env('FLOOD_PYTHON', base_path(PHP_OS_FAMILY === 'Windows' ? '.venv/Scripts/python.exe' : '.venv/bin/python')),
    'dataset' => base_path('model/dataset_banjir_tuban_final.csv'),
    'results' => storage_path('app/flood/results.json'),
];
