import csv
import hashlib
from datetime import datetime, timezone
import numpy as np
from pyproj import Transformer
from sklearn.metrics import davies_bouldin_score, silhouette_score
from .constants import (
    EXPERIMENT_STAGES,
    FCM_BEST_SEED,
    FEATURE_COLUMNS,
    FEATURE_META,
    K_BENCHMARK,
    LANDUSE,
    N_INIT,
    NOTEBOOK_EXAMPLE,
    SOURCE_CRS,
    SOURCE_DATASET,
    TARGET_CRS,
    TIERS,
    TRANSITION_THRESHOLD,
)
from .inference import FloodModels, ROOT


def _compute_profiles(points, method_key):
    profiles = {}
    for tier in TIERS:
        subset = [p for p in points if p[method_key] == tier]
        if not subset:
            raise ValueError(f'Klaster {tier} pada metode {method_key} kosong.')
        n = len(subset)
        profiles[tier] = {
            'count': n,
            'rainfall': round(sum(p['rainfall'] for p in subset) / n, 2),
            'elevation': round(sum(p['elevation'] for p in subset) / n, 2),
            'slope': round(sum(p['slope'] for p in subset) / n, 2),
            'distance': round(sum(p['distance'] for p in subset) / n, 2),
            'landuse_score': round(sum(p['landuse_score'] for p in subset) / n, 2),
        }
    return profiles


def _compute_pca_summary(models):
    pca = models.km['pca_model']
    evr = pca.explained_variance_ratio_
    components = pca.components_
    loadings = [
        {
            'label': meta['label'],
            'column': meta['column'],
            'pc1': round(float(components[0, idx]), 4),
            'pc2': round(float(components[1, idx]), 4),
        }
        for idx, meta in enumerate(FEATURE_META)
    ]
    return {
        'pc1_pct': round(float(evr[0]) * 100.0, 2),
        'pc2_pct': round(float(evr[1]) * 100.0, 2),
        'total_pct': round(float(evr.sum()) * 100.0, 2),
        'loadings': loadings,
    }


def prepare():
    models = FloodModels()
    dataset_path = ROOT / SOURCE_DATASET
    valid, features, excluded = [], [], 0

    with open(dataset_path, encoding='utf-8-sig', newline='') as source:
        for row in csv.DictReader(source):
            try:
                remark = (row['REMARK'] or '').strip()
                values = [float(row[k]) for k in FEATURE_COLUMNS]
                coords = [float(row[k]) for k in ('X', 'Y')]
                score = LANDUSE[remark]
                if not all(np.isfinite(values + coords)):
                    raise ValueError('Nilai non-finite')
            except (ValueError, KeyError, TypeError):
                excluded += 1
                continue
            valid.append((int(row['id']), remark, float(score), values, coords))
            features.append(values + [float(score)])

    predictions, km_x, fcm_x, km_labels, fcm_labels, memberships = models.predict(features)
    saved = models.km['model'].labels_
    if len(saved) != len(km_labels) or not np.array_equal(saved, km_labels):
        raise ValueError('Inferensi K-Means berbeda dari label pelatihan tersimpan.')

    project = Transformer.from_crs(SOURCE_CRS, TARGET_CRS, always_xy=True)
    points = []
    for (point_id, remark, score, values, coords), prediction in zip(valid, predictions):
        lon, lat = project.transform(coords[0], coords[1])
        points.append({
            'id': point_id,
            'landuse': remark,
            'landuse_score': int(score),
            'rainfall': round(values[0], 4),
            'elevation': round(values[1], 4),
            'slope': round(values[2], 4),
            'distance': round(values[3], 4),
            'x': round(coords[0], 4),
            'y': round(coords[1], 4),
            'lat': round(float(lat), 7),
            'lng': round(float(lon), 7),
            **prediction,
        })

    arr = np.asarray(features, dtype=float)
    ranges = {
        meta['key']: {
            'min': round(float(arr[:, i].min()), 2),
            'median': round(float(np.median(arr[:, i])), 2),
            'max': round(float(arr[:, i].max()), 2),
            'unit': meta['unit'],
        }
        for i, meta in enumerate(FEATURE_META[:4])
    }

    total = len(points)
    agree_count = sum(1 for p in points if not p['disagree'])
    disagree_count = total - agree_count
    transition_count = sum(1 for p in points if p['transition'])

    metrics = {
        'kmeans': {
            'dbi': round(float(davies_bouldin_score(km_x, km_labels)), 6),
            'silhouette': round(float(silhouette_score(km_x, km_labels)), 6),
            'counts': {t: sum(1 for p in points if p['kmeans'] == t) for t in TIERS},
        },
        'fcm': {
            'dbi': round(float(davies_bouldin_score(fcm_x, fcm_labels)), 6),
            'silhouette': round(float(silhouette_score(fcm_x, fcm_labels)), 6),
            'counts': {t: sum(1 for p in points if p['fcm'] == t) for t in TIERS},
        },
        'fpc': round(float(np.mean(np.sum(memberships ** 2, axis=1))), 6),
        'agreement': round((agree_count / total) * 100.0, 4),
        'agreement_count': agree_count,
        'disagreement_count': disagree_count,
        'transitions': transition_count,
        'transition_pct': round((transition_count / total) * 100.0, 2),
        'profiles': {
            'kmeans': _compute_profiles(points, 'kmeans'),
            'fcm': _compute_profiles(points, 'fcm'),
        },
        'pca': _compute_pca_summary(models),
        'k_benchmark': K_BENCHMARK,
        'stages': EXPERIMENT_STAGES,
    }

    landuse_summary = [
        {
            'name': name,
            'score': score,
            'count': sum(1 for p in points if p['landuse'] == name),
        }
        for name, score in sorted(LANDUSE.items(), key=lambda item: (item[1], item[0]))
    ]

    lats = [p['lat'] for p in points]
    lngs = [p['lng'] for p in points]

    return {
        'points': points,
        'metrics': metrics,
        'meta': {
            'region': 'Kabupaten Tuban',
            'province': 'Jawa Timur',
            'model_id': 'fcm_ninit20',
            'n_init': N_INIT,
            'fuzzifier_m': float(models.fcm['fuzzifier_m']),
            'fcm_best_seed': FCM_BEST_SEED,
            'transition_threshold': TRANSITION_THRESHOLD,
            'total': total,
            'excluded': excluded,
            'raw_total': total + excluded,
            'prepared_at': datetime.now(timezone.utc).isoformat(),
            'crs': SOURCE_CRS,
            'target_crs': TARGET_CRS,
            'parity': 'Seluruh 7.062 prediksi K-Means cocok persis dengan label pelatihan tersimpan.',
            'landuses': sorted(LANDUSE.keys()),
            'landuse_summary': landuse_summary,
            'ranges': ranges,
            'example': NOTEBOOK_EXAMPLE,
            'bounds': [[min(lats), min(lngs)], [max(lats), max(lngs)]],
            'source_hash': hashlib.sha256(dataset_path.read_bytes()).hexdigest(),
        },
    }
