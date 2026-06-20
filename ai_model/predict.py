#!/usr/bin/env python3
"""Inference script: python3 predict.py <suhu> <kelembapan>
Semua output ke stdout sebagai JSON — PHP shell_exec() tidak capture stderr."""
import sys
import os
import json

SCRIPT_DIR = os.path.dirname(os.path.abspath(__file__))


def main() -> None:
    if len(sys.argv) != 3:
        print(json.dumps({'error': 'Usage: predict.py <suhu> <kelembapan>'}))
        sys.exit(1)

    try:
        suhu       = float(sys.argv[1])
        kelembapan = float(sys.argv[2])
    except ValueError:
        print(json.dumps({'error': 'suhu dan kelembapan harus berupa angka'}))
        sys.exit(1)

    if not (0 <= suhu <= 50):
        print(json.dumps({'error': f'suhu {suhu} di luar rentang sensor (0–50°C)'}))
        sys.exit(1)
    if not (0 <= kelembapan <= 100):
        print(json.dumps({'error': f'kelembapan {kelembapan} di luar rentang sensor (0–100%)'}))
        sys.exit(1)

    try:
        import joblib
        import numpy as np
        model  = joblib.load(os.path.join(SCRIPT_DIR, 'model.pkl'))
        scaler = joblib.load(os.path.join(SCRIPT_DIR, 'scaler.pkl'))
        le     = joblib.load(os.path.join(SCRIPT_DIR, 'label_encoder.pkl'))
    except FileNotFoundError as exc:
        print(json.dumps({
            'error': f'Model belum ditraining. Jalankan train_model.py terlebih dahulu. ({exc})'
        }))
        sys.exit(1)

    X      = np.array([[suhu, kelembapan]])
    X_sc   = scaler.transform(X)
    pred   = model.predict(X_sc)[0]
    proba  = model.predict_proba(X_sc)[0]
    label  = le.inverse_transform([pred])[0]
    conf   = round(float(max(proba)) * 100, 1)

    print(json.dumps({
        'suhu':          suhu,
        'kelembapan':    kelembapan,
        'kondisi':       label,
        'confidence':    conf,
        'probabilities': {
            cls: round(float(p) * 100, 1)
            for cls, p in zip(le.classes_, proba)
        },
    }))


if __name__ == '__main__':
    main()
