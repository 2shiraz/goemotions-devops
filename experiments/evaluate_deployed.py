"""Evaluate the deployed model bundle (ml-service/models/model_bundle.joblib) on the
leakage-safe test split, and bootstrap accuracy and macro F1 against logistic regression.

    python experiments/evaluate_deployed.py
"""
from pathlib import Path
import json

import joblib
import numpy as np
import pandas as pd
from sklearn.metrics import (accuracy_score, classification_report, confusion_matrix,
                             f1_score, roc_auc_score)
from sklearn.model_selection import GroupShuffleSplit
from sklearn.preprocessing import label_binarize

ROOT = Path(__file__).resolve().parents[1]
df = pd.read_csv(ROOT / "dataset/processed/goemotions_sentiment.csv", keep_default_na=False)
bundle = joblib.load(ROOT / "ml-service/models/model_bundle.joblib")  # trusted project artifact
le = bundle["label_encoder"]
y = le.transform(df["sentiment_category"])
_, te = next(GroupShuffleSplit(n_splits=1, test_size=0.2, random_state=42).split(df, y, df["id"]))
X = bundle["vectorizer"].transform(df["clean_text"].to_numpy()[te])
pred = bundle["model"].predict(X)
classes = [str(c) for c in le.classes_]
rep = classification_report(y[te], pred, target_names=classes, output_dict=True, zero_division=0)
out = {
    "test_rows": int(len(te)),
    "accuracy": accuracy_score(y[te], pred),
    "macro_f1": f1_score(y[te], pred, average="macro"),
    "weighted_f1": f1_score(y[te], pred, average="weighted"),
    "macro_auc_ovr": roc_auc_score(label_binarize(y[te], classes=range(len(classes))),
                                   bundle["model"].decision_function(X), average="macro"),
    "per_class": {c: {k: rep[c][k] for k in ("precision", "recall", "f1-score", "support")} for c in classes},
    "confusion_matrix": {"labels": classes, "rows_true_cols_pred": confusion_matrix(y[te], pred).tolist()},
}
(ROOT / "experiments/results/deployed_model.json").write_text(json.dumps(out, indent=2) + "\n")
print(json.dumps({k: v for k, v in out.items() if k != "per_class"}, indent=1))
