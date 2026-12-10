LANDUSE = {
    'Vegetasi Non Budidaya Lainnya': 1,
    'Semak Belukar': 2,
    'Perkebunan/Kebun': 2,
    'Padang Rumput': 3,
    'Tegalan/Ladang': 3,
    'Sawah Tadah Hujan': 4,
    'Sawah': 5,
}

TIERS = ['Tinggi', 'Sedang', 'Rendah']

FEATURE_COLUMNS = ['hujan_baru_1', 'elev_fix_1', 'slope_fix_1', 'distance']

FEATURE_META = [
    {'key': 'rainfall', 'column': 'hujan_baru_1', 'label': 'Curah hujan', 'unit': 'mm'},
    {'key': 'elevation', 'column': 'elev_fix_1', 'label': 'Elevasi', 'unit': 'm'},
    {'key': 'slope', 'column': 'slope_fix_1', 'label': 'Kemiringan lereng', 'unit': 'deg'},
    {'key': 'distance', 'column': 'distance', 'label': 'Jarak sungai', 'unit': 'm'},
    {'key': 'landuse_score', 'column': 'REMARK', 'label': 'Tutupan lahan', 'unit': 'skor'},
]

SOURCE_DATASET = 'model/dataset_banjir_tuban_final.csv'
EXPORTED_REFERENCE = 'model/dataset_banjir_tuban_4_fcm_ninit20.csv'
KMEANS_BUNDLE = 'model/model_kmeans_tuban_4_fcm_ninit20.pkl'
FCM_BUNDLE = 'model/model_fcm_tuban_4_fcm_ninit20.pkl'

SOURCE_CRS = 'EPSG:32750'
TARGET_CRS = 'EPSG:4326'
TRANSITION_THRESHOLD = 85.0
FCM_BEST_SEED = 50
N_INIT = 20

NOTEBOOK_EXAMPLE = {
    'rainfall': 2000.0,
    'elevation': 12.0,
    'slope': 2.0,
    'distance': 50.0,
    'landuse': 'Sawah',
}

# Verified outputs from cell 18 of analisis_kerawanan_banjir_tuban_4_fcm_ninit20.ipynb
K_BENCHMARK = [
    {'k': 2, 'km_dbi': 0.3713, 'fcm_dbi': 0.3713, 'km_sil': 0.7461, 'fcm_sil': 0.7461},
    {'k': 3, 'km_dbi': 0.5965, 'fcm_dbi': 0.5973, 'km_sil': 0.5868, 'fcm_sil': 0.5866},
    {'k': 4, 'km_dbi': 0.6677, 'fcm_dbi': 0.6686, 'km_sil': 0.5194, 'fcm_sil': 0.5189},
    {'k': 5, 'km_dbi': 0.7600, 'fcm_dbi': 0.7667, 'km_sil': 0.4488, 'fcm_sil': 0.4465},
    {'k': 6, 'km_dbi': 0.8105, 'fcm_dbi': 0.8158, 'km_sil': 0.4373, 'fcm_sil': 0.4360},
]

# Verified outputs across notebooks 1-4 in projects/
EXPERIMENT_STAGES = [
    {
        'id': '1_baseline',
        'name': 'Baseline Min-Max',
        'config': 'Min-Max [0, 1], m = 2,0, tanpa PCA',
        'km_dbi': 1.1607,
        'km_sil': 0.3289,
        'fcm_dbi': 1.1666,
        'fcm_sil': 0.3271,
        'fpc': 0.5516,
        'agreement': 98.07,
        'transitions': 6113,
        'active': False,
    },
    {
        'id': '2_optimize',
        'name': 'Optimasi Distribusi',
        'config': 'Quantile Gaussian + Min-Max, m = 1,5',
        'km_dbi': 1.2490,
        'km_sil': 0.3543,
        'fcm_dbi': 1.1873,
        'fcm_sil': 0.4607,
        'fpc': 0.8762,
        'agreement': 59.08,
        'transitions': 1206,
        'active': False,
    },
    {
        'id': '3_pca2',
        'name': 'PCA(2) Inisialisasi Tunggal',
        'config': 'Quantile + Min-Max + PCA(2), m = 1,5, n_init = 1',
        'km_dbi': 0.5965,
        'km_sil': 0.5868,
        'fcm_dbi': 0.4995,
        'fcm_sil': 0.6693,
        'fpc': 0.9604,
        'agreement': 59.94,
        'transitions': 367,
        'active': False,
    },
    {
        'id': '4_fcm_ninit20',
        'name': 'PCA(2) + FCM Multi-Start',
        'config': 'Quantile + Min-Max + PCA(2), m = 1,5, n_init = 20 (seed 50)',
        'km_dbi': 0.5965,
        'km_sil': 0.5868,
        'fcm_dbi': 0.5973,
        'fcm_sil': 0.5866,
        'fpc': 0.9342,
        'agreement': 99.75,
        'transitions': 678,
        'active': True,
    },
]
