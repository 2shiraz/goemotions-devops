"""Four-iteration experimental study for the GoEmotions 4-class sentiment model.

Run from the repository root after `python dataset/scripts/preprocess.py`:
    python experiments/run_experiments.py

Iteration 1  Baselines on the leakage-safe (comment-grouped) split: majority class,
             multinomial naive Bayes, logistic regression, linear SVM; paired bootstrap
             test of the SVM-LR difference.
Iteration 2  Hyperparameter selection (C) with grouped 3-fold cross-validation on the
             training data only.
Iteration 3  Ablations of the SVM pipeline on a grouped validation split carved from
             the training data (the test set is not used).
Iteration 4  Leakage study: the same models with a row-level random split.
Extra        Learning curve over the number of training comments, and the top
             n-grams per class of the deployed model bundle.

All results are written to experiments/results/.
"""
from pathlib import Path
import html
import json
import re
import time

import joblib
import numpy as np
import pandas as pd
from sklearn.dummy import DummyClassifier
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.linear_model import LogisticRegression
from sklearn.metrics import (accuracy_score, f1_score, precision_score,
                             recall_score, roc_auc_score)
from sklearn.model_selection import GroupKFold, GroupShuffleSplit, train_test_split
from sklearn.multiclass import OneVsRestClassifier
from sklearn.naive_bayes import MultinomialNB
from sklearn.preprocessing import LabelEncoder, label_binarize
from sklearn.svm import LinearSVC

ROOT = Path(__file__).resolve().parents[1]
DATA = ROOT / "dataset" / "processed" / "goemotions_sentiment.csv"
BUNDLE = ROOT / "ml-service" / "models" / "model_bundle.joblib"
OUT = ROOT / "experiments" / "results"
SEED = 42

BASE_TFIDF = dict(lowercase=True, ngram_range=(1, 2), min_df=3, max_df=0.98,
                  max_features=60_000, sublinear_tf=True, strip_accents="unicode",
                  dtype=np.float32)


def log(msg):
    print(f"[{time.strftime('%H:%M:%S')}] {msg}", flush=True)


def make_svm(C=0.1, class_weight="balanced"):
    return LinearSVC(C=C, class_weight=class_weight, random_state=SEED)


def make_lr(C=0.25, class_weight="balanced"):
    return OneVsRestClassifier(LogisticRegression(C=C, max_iter=1000, class_weight=class_weight,
                                                  solver="liblinear", random_state=SEED), n_jobs=1)


def scores_of(model, X):
    if hasattr(model, "predict_proba"):
        return model.predict_proba(X)
    return model.decision_function(X)


def evaluate(model, X_tr, y_tr, X_te, y_te, n_classes):
    pred = model.predict(X_te)
    out = {
        "accuracy": accuracy_score(y_te, pred),
        "macro_precision": precision_score(y_te, pred, average="macro", zero_division=0),
        "macro_recall": recall_score(y_te, pred, average="macro", zero_division=0),
        "macro_f1": f1_score(y_te, pred, average="macro", zero_division=0),
        "weighted_f1": f1_score(y_te, pred, average="weighted", zero_division=0),
        "per_class_f1": f1_score(y_te, pred, average=None, zero_division=0).tolist(),
        "train_macro_f1": f1_score(y_tr, model.predict(X_tr), average="macro", zero_division=0),
    }
    try:
        y_bin = label_binarize(y_te, classes=np.arange(n_classes))
        out["macro_auc_ovr"] = roc_auc_score(y_bin, scores_of(model, X_te), average="macro")
    except ValueError:
        out["macro_auc_ovr"] = float("nan")
    return out, pred


def macro_f1_fast(y, p, k):
    cm = np.bincount(y * k + p, minlength=k * k).reshape(k, k)
    tp = np.diag(cm).astype(float)
    prec = np.divide(tp, cm.sum(0), out=np.zeros(k), where=cm.sum(0) > 0)
    rec = np.divide(tp, cm.sum(1), out=np.zeros(k), where=cm.sum(1) > 0)
    f1 = np.divide(2 * prec * rec, prec + rec, out=np.zeros(k), where=(prec + rec) > 0)
    return f1.mean()


def grouped_bootstrap(y, p_a, p_b, groups, k, n_boot=1000):
    """Paired bootstrap over comments (clusters) of macro-F1(a) - macro-F1(b)."""
    rng = np.random.default_rng(SEED)
    uniq, inv = np.unique(groups, return_inverse=True)
    members = [np.flatnonzero(inv == g) for g in range(len(uniq))]
    diffs = []
    for _ in range(n_boot):
        pick = rng.integers(0, len(uniq), len(uniq))
        idx = np.concatenate([members[g] for g in pick])
        diffs.append(macro_f1_fast(y[idx], p_a[idx], k) - macro_f1_fast(y[idx], p_b[idx], k))
    diffs = np.array(diffs)
    return {"mean_diff": float(diffs.mean()), "ci95_low": float(np.percentile(diffs, 2.5)),
            "ci95_high": float(np.percentile(diffs, 97.5)),
            "share_diff_gt_0": float((diffs > 0).mean()), "n_boot": n_boot}


def light_clean(text):  # identical to ml-service/inference.py
    text = html.unescape(str(text))
    text = re.sub(r"https?://\S+|www\.\S+", " URL ", text)
    text = re.sub(r"(?:u/|@)\w+", " USER ", text)
    return re.sub(r"\s+", " ", text).strip()


def save(name, obj):
    (OUT / f"{name}.json").write_text(json.dumps(obj, indent=2, default=float) + "\n", encoding="utf-8")


def main():
    OUT.mkdir(parents=True, exist_ok=True)
    df = pd.read_csv(DATA, keep_default_na=False)
    le = LabelEncoder()
    y = le.fit_transform(df["sentiment_category"])
    classes = [str(c) for c in le.classes_]
    k = len(classes)
    groups = df["id"].to_numpy()
    texts = df["clean_text"].to_numpy()
    log(f"{len(df)} rows, {df['id'].nunique()} comments, classes {classes}")

    # Same split as the training notebook.
    tr_idx, te_idx = next(GroupShuffleSplit(n_splits=1, test_size=0.2, random_state=SEED)
                          .split(df, y, groups))
    split_info = {"train_rows": len(tr_idx), "test_rows": len(te_idx),
                  "train_comments": int(len(set(groups[tr_idx]))),
                  "test_comments": int(len(set(groups[te_idx]))),
                  "comment_overlap": len(set(groups[tr_idx]) & set(groups[te_idx]))}
    log(f"grouped split {split_info}")

    # ---------------- Iteration 1: baselines ----------------
    vec = TfidfVectorizer(**BASE_TFIDF)
    t = time.time()
    X_tr = vec.fit_transform(texts[tr_idx])
    X_te = vec.transform(texts[te_idx])
    vec_time = time.time() - t
    y_tr, y_te = y[tr_idx], y[te_idx]
    models = {
        "Majority class": DummyClassifier(strategy="most_frequent"),
        "Multinomial NB": MultinomialNB(alpha=0.1),
        "Logistic Regression": make_lr(),
        "Linear SVM": make_svm(),
    }
    it1, preds = {}, {}
    for name, model in models.items():
        t = time.time()
        model.fit(X_tr, y_tr)
        fit_s = time.time() - t
        res, preds[name] = evaluate(model, X_tr, y_tr, X_te, y_te, k)
        res["fit_seconds"] = fit_s
        it1[name] = res
        log(f"iter1 {name}: macroF1={res['macro_f1']:.4f} acc={res['accuracy']:.4f} ({fit_s:.1f}s)")
    boot = grouped_bootstrap(y_te, preds["Linear SVM"], preds["Logistic Regression"], groups[te_idx], k)
    log(f"iter1 bootstrap SVM-LR {boot}")
    save("iteration1_baselines", {"classes": classes, "split": split_info, "vectorize_seconds": vec_time,
                                  "n_features": X_tr.shape[1], "models": it1,
                                  "bootstrap_svm_minus_lr": boot})

    # ---------------- Iteration 2: grouped CV for C ----------------
    gkf = GroupKFold(n_splits=3)
    grid = {"Linear SVM": [0.01, 0.05, 0.1, 0.5, 1.0], "Logistic Regression": [0.05, 0.1, 0.25, 0.5, 1.0]}
    cv = {m: {str(c): [] for c in cs} for m, cs in grid.items()}
    for fold, (a, b) in enumerate(gkf.split(tr_idx, y_tr, groups[tr_idx])):
        v = TfidfVectorizer(**BASE_TFIDF)
        Xa = v.fit_transform(texts[tr_idx][a])
        Xb = v.transform(texts[tr_idx][b])
        for name, cs in grid.items():
            for c in cs:
                m = make_svm(C=c) if name == "Linear SVM" else make_lr(C=c)
                m.fit(Xa, y_tr[a])
                cv[name][str(c)].append(f1_score(y_tr[b], m.predict(Xb), average="macro"))
        log(f"iter2 fold {fold + 1}/3 done")
    cv_summary = {m: {c: {"mean": float(np.mean(v)), "std": float(np.std(v))} for c, v in d.items()}
                  for m, d in cv.items()}
    save("iteration2_grouped_cv", {"folds": 3, "metric": "macro_f1", "results": cv_summary})
    log(f"iter2 {json.dumps(cv_summary)}")

    # ---------------- Iteration 3: ablations on a grouped validation split ----------------
    sub_tr, sub_va = next(GroupShuffleSplit(n_splits=1, test_size=0.2, random_state=SEED)
                          .split(tr_idx, y_tr, groups[tr_idx]))
    raw_texts = df["text"].astype(str).to_numpy()[tr_idx]
    clean_texts = texts[tr_idx]
    ablations = [
        ("Full model (1-2 grams, 60k, sublinear, balanced, light_v1)", {}, {}, "clean"),
        ("Unigrams only", {"ngram_range": (1, 1)}, {}, "clean"),
        ("Uni- to trigrams", {"ngram_range": (1, 3)}, {}, "clean"),
        ("20k features", {"max_features": 20_000}, {}, "clean"),
        ("120k features", {"max_features": 120_000}, {}, "clean"),
        ("Raw term frequency (no sublinear tf)", {"sublinear_tf": False}, {}, "clean"),
        ("No class weighting", {}, {"class_weight": None}, "clean"),
        ("No text cleaning (raw text)", {}, {}, "raw"),
    ]
    it3 = []
    for label, vec_over, svm_over, src in ablations:
        source = clean_texts if src == "clean" else raw_texts
        v = TfidfVectorizer(**{**BASE_TFIDF, **vec_over})
        Xa = v.fit_transform(source[sub_tr])
        Xb = v.transform(source[sub_va])
        m = make_svm(**svm_over)
        m.fit(Xa, y_tr[sub_tr])
        p = m.predict(Xb)
        per = f1_score(y_tr[sub_va], p, average=None)
        it3.append({"setting": label, "macro_f1": f1_score(y_tr[sub_va], p, average="macro"),
                    "accuracy": accuracy_score(y_tr[sub_va], p),
                    "ambiguous_f1": float(per[classes.index("Ambiguous")]),
                    "n_features": Xa.shape[1]})
        log(f"iter3 {label}: {it3[-1]['macro_f1']:.4f}")
    save("iteration3_ablations", {"validation_rows": len(sub_va), "train_rows": len(sub_tr), "results": it3})

    # ---------------- Iteration 4: leakage study (row-level split) ----------------
    r_tr, r_te = train_test_split(np.arange(len(df)), test_size=0.2, random_state=SEED, stratify=y)
    seen = np.isin(groups[r_te], np.unique(groups[r_tr]))
    exact_text_seen = np.isin(texts[r_te], np.unique(texts[r_tr]))
    v = TfidfVectorizer(**BASE_TFIDF)
    Xr_tr = v.fit_transform(texts[r_tr])
    Xr_te = v.transform(texts[r_te])
    it4 = {"test_rows": len(r_te),
           "test_rows_whose_comment_is_in_training": float(seen.mean()),
           "test_rows_with_identical_text_in_training": float(exact_text_seen.mean()),
           "models": {}}
    for name, model in [("Logistic Regression", make_lr()), ("Linear SVM", make_svm())]:
        model.fit(Xr_tr, y[r_tr])
        res, _ = evaluate(model, Xr_tr, y[r_tr], Xr_te, y[r_te], k)
        it4["models"][name] = {"row_split": res, "grouped_split": it1[name]}
        log(f"iter4 {name}: row-split macroF1={res['macro_f1']:.4f} vs grouped {it1[name]['macro_f1']:.4f}")
    save("iteration4_leakage", it4)

    # ---------------- Learning curve (sample size) ----------------
    tr_comments = np.unique(groups[tr_idx])
    rng = np.random.default_rng(SEED)
    order = rng.permutation(tr_comments)
    curve = []
    for frac in [0.05, 0.10, 0.25, 0.50, 0.75, 1.00]:
        keep = set(order[: max(1, int(round(frac * len(order))))])
        sel = tr_idx[np.isin(groups[tr_idx], list(keep))]
        v = TfidfVectorizer(**BASE_TFIDF)
        Xa = v.fit_transform(texts[sel])
        Xb = v.transform(texts[te_idx])
        m = make_svm()
        m.fit(Xa, y[sel])
        p = m.predict(Xb)
        curve.append({"fraction": frac, "train_comments": len(keep), "train_rows": int(len(sel)),
                      "test_macro_f1": f1_score(y_te, p, average="macro"),
                      "test_accuracy": accuracy_score(y_te, p)})
        log(f"curve {frac:.2f}: rows={len(sel)} macroF1={curve[-1]['test_macro_f1']:.4f}")
    save("learning_curve", curve)

    import matplotlib
    matplotlib.use("Agg")
    import matplotlib.pyplot as plt
    fig, ax = plt.subplots(figsize=(6.4, 3.4))
    ax.plot([c["train_rows"] / 1000 for c in curve], [c["test_macro_f1"] for c in curve], "o-",
            color="#17659a", label="Macro F1")
    ax.plot([c["train_rows"] / 1000 for c in curve], [c["test_accuracy"] for c in curve], "s--",
            color="#2e9a5c", label="Accuracy")
    ax.set_xlabel("Training annotations (thousands)")
    ax.set_ylabel("Score on grouped test set")
    ax.grid(alpha=0.3)
    ax.legend()
    fig.tight_layout()
    fig.savefig(ROOT / "paper" / "figures" / "learning_curve.png", dpi=200)

    # ---------------- Top features of the deployed bundle ----------------
    bundle = joblib.load(BUNDLE)  # trusted artifact created by the project owner
    names = np.array(bundle["vectorizer"].get_feature_names_out())
    coef = bundle["model"].coef_
    top = {}
    for i, cls in enumerate(bundle["label_encoder"].classes_):
        best = np.argsort(coef[i])[::-1][:10]
        top[str(cls)] = [{"ngram": str(names[j]), "weight": float(coef[i][j])} for j in best]
    save("top_features", top)
    log("done")


if __name__ == "__main__":
    main()
