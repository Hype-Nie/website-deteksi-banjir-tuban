from pathlib import Path
import warnings
import joblib
import numpy as np
from sklearn.exceptions import InconsistentVersionWarning
from .constants import FCM_BUNDLE, KMEANS_BUNDLE, TRANSITION_THRESHOLD

ROOT = Path(__file__).resolve().parents[2]
REQUIRED_COMMON = ('quantile_transformer', 'minmax_scaler', 'pca_model', 'tier_map')


class FloodModels:
    def __init__(self):
        # Bundles record sklearn 1.9.1; only fitted transformers, PCA projections,
        # and cluster centers are executed. Exact label parity is verified in prepare.
        with warnings.catch_warnings():
            warnings.simplefilter('ignore', InconsistentVersionWarning)
            self.km = joblib.load(ROOT / KMEANS_BUNDLE)
            self.fcm = joblib.load(ROOT / FCM_BUNDLE)
        self._validate_bundle(self.km, (*REQUIRED_COMMON, 'model'), 'K-Means')
        self._validate_bundle(self.fcm, (*REQUIRED_COMMON, 'centers', 'fuzzifier_m'), 'FCM')

    @staticmethod
    def _validate_bundle(bundle, keys, label):
        if not isinstance(bundle, dict):
            raise ValueError(f'Bundle {label} tidak berbentuk dictionary.')
        missing = [k for k in keys if k not in bundle]
        if missing:
            raise ValueError(f'Bundle {label} kehilangan kunci wajib: {missing}')

    @staticmethod
    def transform(bundle, rows):
        gaussian = bundle['quantile_transformer'].transform(rows)
        normalized = bundle['minmax_scaler'].transform(gaussian)
        return bundle['pca_model'].transform(normalized)

    def predict(self, rows, include_diagnostics=False):
        x = np.asarray(rows, dtype=float)
        if x.ndim != 2 or x.shape[1] != 5:
            raise ValueError('Input fitur harus berbentuk matriks (N, 5).')
        if not np.isfinite(x).all():
            raise ValueError('Input fitur mengandung nilai non-finite (NaN/Infinity).')

        km_x = self.transform(self.km, x)
        km_dists = np.linalg.norm(km_x[:, None] - self.km['model'].cluster_centers_, axis=2)
        km_labels = np.argmin(km_dists, axis=1)

        fcm_x = self.transform(self.fcm, x)
        fcm_dists = np.linalg.norm(fcm_x[:, None] - self.fcm['centers'], axis=2)

        # Closed-form FCM membership matching skfuzzy.cmeans_predict for fixed centers.
        eps = np.finfo(float).eps
        exponent = -2.0 / (float(self.fcm['fuzzifier_m']) - 1.0)
        zero_mask = fcm_dists <= eps
        inverse = np.maximum(fcm_dists, eps) ** exponent
        memberships = inverse / inverse.sum(axis=1, keepdims=True)
        for idx in np.where(zero_mask.any(axis=1))[0]:
            memberships[idx] = zero_mask[idx] / zero_mask[idx].sum()
        fcm_labels = memberships.argmax(axis=1)

        km_map = self.km['tier_map']
        fcm_map = self.fcm['tier_map']
        output = []
        for i in range(len(x)):
            km_tier = km_map[int(km_labels[i])]
            fcm_tier = fcm_map[int(fcm_labels[i])]
            membership = {fcm_map[j]: round(float(v) * 100.0, 4) for j, v in enumerate(memberships[i])}
            certainty = float(memberships[i].max() * 100.0)
            entry = {
                'kmeans': km_tier,
                'fcm': fcm_tier,
                'membership': membership,
                'certainty': round(certainty, 4),
                'transition': certainty < TRANSITION_THRESHOLD,
                'disagree': km_tier != fcm_tier,
            }
            if include_diagnostics:
                entry['pca'] = {'pc1': round(float(fcm_x[i, 0]), 5), 'pc2': round(float(fcm_x[i, 1]), 5)}
                entry['center_distances'] = {
                    fcm_map[j]: round(float(fcm_dists[i, j]), 5) for j in range(len(fcm_map))
                }
            output.append(entry)

        return output, km_x, fcm_x, km_labels, fcm_labels, memberships
