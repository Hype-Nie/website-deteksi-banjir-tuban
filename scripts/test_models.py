import csv
import unittest
import numpy as np
from flood.constants import EXPORTED_REFERENCE, FEATURE_COLUMNS, LANDUSE, SOURCE_DATASET
from flood.inference import FloodModels, ROOT

try:
    import skfuzzy as fuzz
except ImportError:
    fuzz = None


class ModelParityTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.models = FloodModels()
        cls.rows = []
        with open(ROOT / SOURCE_DATASET, encoding='utf-8-sig', newline='') as stream:
            for row in csv.DictReader(stream):
                try:
                    remark = (row['REMARK'] or '').strip()
                    values = [float(row[k]) for k in FEATURE_COLUMNS] + [float(LANDUSE[remark])]
                    if np.isfinite(values).all():
                        cls.rows.append(values)
                except (ValueError, KeyError, TypeError):
                    pass

    def test_matches_saved_training_and_exported_csv(self):
        output, _, fcm_x, km_labels, fcm_labels, memberships = self.models.predict(self.rows)
        self.assertEqual(len(output), 7062)
        np.testing.assert_array_equal(km_labels, self.models.km['model'].labels_)
        np.testing.assert_allclose(memberships.sum(axis=1), 1.0, atol=1e-12)

        with open(ROOT / EXPORTED_REFERENCE, encoding='utf-8-sig', newline='') as stream:
            ref_rows = list(csv.DictReader(stream))
        self.assertEqual(len(ref_rows), 7062)
        np.testing.assert_array_equal(km_labels, [int(r['cluster_kmeans']) for r in ref_rows])
        np.testing.assert_array_equal(fcm_labels, [int(r['cluster_fcm']) for r in ref_rows])
        calc_cert = np.round(memberships.max(axis=1) * 100.0, 2)
        ref_cert = np.array([float(r['fcm_kepastian']) for r in ref_rows])
        np.testing.assert_allclose(calc_cert, ref_cert, atol=1e-9, rtol=0)

        if fuzz is not None:
            fcm = self.models.fcm
            ref_u, *_ = fuzz.cluster.cmeans_predict(
                fcm_x.T, fcm['centers'], m=fcm['fuzzifier_m'], error=1e-5, maxiter=150, seed=42
            )
            np.testing.assert_allclose(memberships, ref_u.T, atol=1e-10, rtol=0)

    def test_notebook_example_and_extreme_bounds(self):
        samples = [
            [2000.0, 12.0, 2.0, 50.0, 5.0],
            [0.0, -500.0, 0.0, 0.0, 1.0],
            [15000.0, 9000.0, 90.0, 1000000.0, 5.0],
        ]
        result, *_ = self.models.predict(samples, include_diagnostics=True)
        self.assertEqual(result[0]['kmeans'], 'Tinggi')
        self.assertEqual(result[0]['fcm'], 'Tinggi')
        for point in result:
            self.assertAlmostEqual(sum(point['membership'].values()), 100.0, places=3)
            self.assertTrue(0.0 <= point['certainty'] <= 100.0)
            self.assertIn('pca', point)
            self.assertIn('center_distances', point)

    def test_rejects_non_finite_and_wrong_shape(self):
        with self.assertRaises(ValueError):
            self.models.predict([[float('nan'), 10, 2, 50, 5]])
        with self.assertRaises(ValueError):
            self.models.predict([[2000, float('inf'), 2, 50, 5]])
        with self.assertRaises(ValueError):
            self.models.predict([[2000, 10, 2]])


if __name__ == '__main__':
    unittest.main()
