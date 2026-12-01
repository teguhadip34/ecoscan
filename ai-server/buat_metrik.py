import json
import shutil
from pathlib import Path
from ultralytics import YOLO

ROOT = Path(__file__).resolve().parent
LARAVEL = ROOT.parent

model = YOLO(str(ROOT / "models" / "best.pt"))
r = model.val(data=str(ROOT / "data.yaml"), plots=True)

# Confusion matrix: baris = prediksi, kolom = label asli, tiap kolom dijumlah jadi 1
cm = r.confusion_matrix.matrix
norm = cm / (cm.sum(0, keepdims=True) + 1e-9)

hasil = {
    "precision": round(float(r.box.mp), 2),
    "recall": round(float(r.box.mr), 2),
    "map50": round(float(r.box.map50), 2),
    "map50_95": round(float(r.box.map), 2),
    "kelas": [
        {
            "kelas": model.names[int(c)],
            "precision": round(float(r.box.p[i]), 2),
            "recall": round(float(r.box.r[i]), 2),
            "f1": round(float(r.box.f1[i]), 2),
            "map50": round(float(r.box.ap50[i]), 2),
        }
        for i, c in enumerate(r.box.ap_class_index)
    ],
    "label_matriks": [model.names[i] for i in range(len(model.names))] + ["background"],
    "matriks": [[round(float(v), 2) for v in baris] for baris in norm],
}

json_path = LARAVEL / "storage" / "app" / "metrik.json"
json_path.parent.mkdir(parents=True, exist_ok=True)
json_path.write_text(json.dumps(hasil, indent=2), encoding="utf-8")

# Cadangan gambar bawaan YOLO (dipakai kalau data matriks tidak ada)
png_src = Path(r.save_dir) / "confusion_matrix_normalized.png"
if png_src.exists():
    png_dst = LARAVEL / "public" / "img" / "confusion_matrix.png"
    png_dst.parent.mkdir(parents=True, exist_ok=True)
    shutil.copy(png_src, png_dst)

print("Selesai:", json_path)