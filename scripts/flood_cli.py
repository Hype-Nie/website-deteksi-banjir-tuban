import json
import sys
from flood.constants import LANDUSE
from flood.inference import FloodModels


def main():
    if len(sys.argv) < 2:
        raise ValueError('Aksi wajib disertakan: prepare atau predict.')
    action = sys.argv[1]
    if action == 'prepare':
        from flood.prepare import prepare
        result = prepare()
    elif action == 'predict':
        data = json.load(sys.stdin)
        if not isinstance(data, dict):
            raise ValueError('Payload JSON harus berupa objek.')
        remark = str(data['landuse']).strip()
        if remark not in LANDUSE:
            raise ValueError(f'Penggunaan lahan tidak valid: {remark}')
        features = [[
            float(data['rainfall']),
            float(data['elevation']),
            float(data['slope']),
            float(data['distance']),
            float(LANDUSE[remark]),
        ]]
        result = FloodModels().predict(features, include_diagnostics=True)[0][0]
    else:
        raise ValueError(f'Aksi tidak didukung: {action}')
    print(json.dumps(result, allow_nan=False))


if __name__ == '__main__':
    try:
        main()
    except Exception as exc:
        print(str(exc), file=sys.stderr)
        sys.exit(1)
