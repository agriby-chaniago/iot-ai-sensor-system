#!/usr/bin/env python3
"""Train Random Forest classifier untuk kondisi kandang murai."""
import os
import json
import numpy as np
from sklearn.ensemble import RandomForestClassifier
from sklearn.preprocessing import StandardScaler, LabelEncoder
from sklearn.model_selection import train_test_split
import joblib

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))
SEED = 42
np.random.seed(SEED)


def classify_rule(suhu: float, hum: float) -> str:
    if suhu > 35 or suhu < 15 or hum > 80 or hum < 40:
        return 'Bahaya'
    if suhu >= 30 or hum >= 70 or suhu <= 20:
        return 'Waspada'
    return 'Aman'


# --- Zone 1: Aman core (500 samples) ---
suhu_aman = np.random.uniform(21, 29, 500)
hum_aman  = np.random.uniform(51, 69, 500)

# --- Zone 2: Waspada/border (600 samples, labeled by rule) ---
suhu_wasp = np.random.uniform(15, 35, 600)
hum_wasp  = np.random.uniform(40, 80, 600)

# --- Zone 3: Bahaya extremes (400 samples) ---
suhu_bah1 = np.random.uniform(35.1, 50,  200)  # suhu terlalu tinggi
hum_bah1  = np.random.uniform(0,   100,  200)
suhu_bah2 = np.random.uniform(0,   14.9, 100)  # suhu terlalu rendah
hum_bah2  = np.random.uniform(0,   100,  100)
suhu_bah3 = np.random.uniform(15,  35,   100)  # hum ekstrem
hum_bah3  = np.concatenate([
    np.random.uniform(80.1, 100, 50),
    np.random.uniform(0,   39.9, 50),
])

all_suhu = np.concatenate([suhu_aman, suhu_wasp, suhu_bah1, suhu_bah2, suhu_bah3])
all_hum  = np.concatenate([hum_aman,  hum_wasp,  hum_bah1,  hum_bah2,  hum_bah3])

labels = [classify_rule(s, h) for s, h in zip(all_suhu, all_hum)]

X = np.column_stack([all_suhu, all_hum])
y = np.array(labels)

le = LabelEncoder()
y_enc = le.fit_transform(y)

scaler = StandardScaler()
X_scaled = scaler.fit_transform(X)

X_train, X_test, y_train, y_test = train_test_split(
    X_scaled, y_enc, test_size=0.2, random_state=SEED, stratify=y_enc
)

rf = RandomForestClassifier(n_estimators=100, random_state=SEED, n_jobs=-1)
rf.fit(X_train, y_train)

accuracy = rf.score(X_test, y_test)

model_path  = os.path.join(SCRIPT_DIR, 'model.pkl')
scaler_path = os.path.join(SCRIPT_DIR, 'scaler.pkl')
le_path     = os.path.join(SCRIPT_DIR, 'label_encoder.pkl')

joblib.dump(rf,     model_path)
joblib.dump(scaler, scaler_path)
joblib.dump(le,     le_path)

# Auto-set permissions agar PHP-FPM (user http) bisa baca
for path in [model_path, scaler_path, le_path]:
    os.chmod(path, 0o644)

print(json.dumps({
    'accuracy':  round(accuracy, 4),
    'classes':   list(le.classes_),
    'n_samples': len(X),
    'n_train':   len(X_train),
    'n_test':    len(X_test),
}))
