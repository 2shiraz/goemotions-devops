"""Turn experiments/results/*.json into LaTeX tables and macros in paper/generated/.

    python experiments/make_tables.py
"""
from pathlib import Path
import json

ROOT = Path(__file__).resolve().parents[1]
R = ROOT / "experiments" / "results"
G = ROOT / "paper" / "generated"
G.mkdir(parents=True, exist_ok=True)
load = lambda n: json.loads((R / f"{n}.json").read_text())
f4 = lambda x: f"{x:.4f}"
num = lambda n: f"{n:,}".replace(",", "{,}")
tex = lambda t: t.replace("_", "\\_").replace("%", "\\%")
secs = lambda s: "$<$0.1" if s < 0.05 else f"{s:.1f}"
pct = lambda x: f"{100 * x:.1f}\\,\\%"


def sgn(x):
    """Signed number with a typographic minus or plus for LaTeX text."""
    return ("$-$" if x < 0 else "$+$") + f"{abs(x):.4f}"


def bold_max(values):
    best = max(values)
    return [f"\\textbf{{{f4(v)}}}" if abs(v - best) < 1e-12 else f4(v) for v in values]


it1, it2, it3, it4 = (load(n) for n in ["iteration1_baselines", "iteration2_grouped_cv",
                                         "iteration3_ablations", "iteration4_leakage"])
dep, curve, top = load("deployed_model"), load("learning_curve"), load("top_features")
classes = it1["classes"]
names = list(it1["models"])
m = it1["models"]

# Table: iteration 1 overall
cols = ["accuracy", "macro_precision", "macro_recall", "macro_f1", "weighted_f1", "macro_auc_ovr"]
colvals = {c: bold_max([m[n][c] for n in names]) for c in cols}
rows = []
for i, n in enumerate(names):
    cells = [colvals[c][i] for c in cols]
    rows.append(f"{n} & " + " & ".join(cells) + f" & {f4(m[n]['train_macro_f1'])} & {secs(m[n]['fit_seconds'])} \\\\")
(G / "table_iteration1.tex").write_text("\n".join(rows) + "\n")

# Table: per-class F1 for all models (iteration 1)
rows = []
for i, c in enumerate(classes):
    vals = bold_max([m[n]["per_class_f1"][i] for n in names])
    rows.append(f"{c} & " + " & ".join(vals) + " \\\\")
(G / "table_perclass_models.tex").write_text("\n".join(rows) + "\n")

# Table: deployed model per class
rows = []
for c in ["Positive", "Negative", "Neutral", "Ambiguous"]:
    p = dep["per_class"][c]
    rows.append(f"{c} & {f4(p['precision'])} & {f4(p['recall'])} & {f4(p['f1-score'])} & {int(p['support']):,} \\\\".replace(",", "{,}"))
(G / "table_deployed_perclass.tex").write_text("\n".join(rows) + "\n")

# Table: iteration 2 grouped CV
rows = []
for model, grid in it2["results"].items():
    best = max(v["mean"] for v in grid.values())
    for c, v in grid.items():
        mean = f"\\textbf{{{f4(v['mean'])}}}" if v["mean"] == best else f4(v["mean"])
        deployed = " (deployed)" if (model == "Linear SVM" and c == "0.1") or (model == "Logistic Regression" and c == "0.25") else ""
        rows.append(f"{model} & {c}{deployed} & {mean} & {v['std']:.4f} \\\\")
    rows.append("\\midrule")
(G / "table_iteration2.tex").write_text("\n".join(rows[:-1]) + "\n")

# Table: iteration 3 ablations
base = it3["results"][0]["macro_f1"]
rows = []
for r in it3["results"]:
    delta = r["macro_f1"] - base
    d = "--" if r is it3["results"][0] else sgn(delta)
    rows.append(f"{tex(r['setting'])} & {num(r['n_features'])} & {f4(r['macro_f1'])} & {d} & {f4(r['ambiguous_f1'])} \\\\")
(G / "table_iteration3.tex").write_text("\n".join(rows) + "\n")

# Table: iteration 4 leakage
rows = []
for n, v in it4["models"].items():
    g, r = v["grouped_split"], v["row_split"]
    rows.append(f"{n} & {f4(g['accuracy'])} & {f4(r['accuracy'])} & {f4(g['macro_f1'])} & {f4(r['macro_f1'])} & {sgn(r['macro_f1'] - g['macro_f1'])} \\\\")
(G / "table_iteration4.tex").write_text("\n".join(rows) + "\n")

# Table: learning curve
rows = [f"{pct(c['fraction'])} & {num(c['train_comments'])} & {num(c['train_rows'])} & {f4(c['test_macro_f1'])} & {f4(c['test_accuracy'])} \\\\"
        for c in curve]
(G / "table_learning_curve.tex").write_text("\n".join(rows) + "\n")

# Table: top-10 features per class
order = ["Positive", "Negative", "Neutral", "Ambiguous"]
rows = []
for i in range(10):
    cells = []
    for c in order:
        f = top[c][i]
        gram = {"fuck": "f**k"}.get(f["ngram"], f["ngram"])  # masked in print
        cells.append(f"{tex(gram)} ({f['weight']:.2f})")
    rows.append(f"{i + 1} & " + " & ".join(cells) + " \\\\")
(G / "table_top_features.tex").write_text("\n".join(rows) + "\n")

# Confusion matrix of the deployed model
cm = dep["confusion_matrix"]
rows = [f"{lab} & " + " & ".join(f"{v:,}".replace(",", "{,}") for v in row) + " \\\\"
        for lab, row in zip(cm["labels"], cm["rows_true_cols_pred"])]
(G / "table_confusion.tex").write_text("\n".join(rows) + "\n")

# In-text macros
b = it1["bootstrap_svm_minus_lr"]
svm, lr = m["Linear SVM"], m["Logistic Regression"]
leak_svm = it4["models"]["Linear SVM"]
leak_lr = it4["models"]["Logistic Regression"]
cv_svm = it2["results"]["Linear SVM"]; cv_lr = it2["results"]["Logistic Regression"]
best_svm_c = max(cv_svm, key=lambda c: cv_svm[c]["mean"]); best_lr_c = max(cv_lr, key=lambda c: cv_lr[c]["mean"])
abl = {r["setting"]: r for r in it3["results"]}
macros = {
    "rDepAcc": f4(dep["accuracy"]), "rDepMacroFone": f4(dep["macro_f1"]), "rDepWF": f4(dep["weighted_f1"]),
    "rDepAuc": f4(dep["macro_auc_ovr"]),
    "rSvmMacro": f4(svm["macro_f1"]), "rLrMacro": f4(lr["macro_f1"]),
    "rSvmAcc": f4(svm["accuracy"]), "rLrAcc": f4(lr["accuracy"]),
    "rNbMacro": f4(m["Multinomial NB"]["macro_f1"]), "rMajMacro": f4(m["Majority class"]["macro_f1"]),
    "rMajAcc": f4(m["Majority class"]["accuracy"]),
    "rBootDiff": sgn(b['mean_diff']), "rBootLow": sgn(b['ci95_low']), "rBootHigh": sgn(b['ci95_high']),
    "rBootShare": pct(b["share_diff_gt_0"]),
    "rCvBestSvmC": best_svm_c, "rCvBestSvm": f4(cv_svm[best_svm_c]["mean"]), "rCvSvmDeployed": f4(cv_svm["0.1"]["mean"]),
    "rCvSvmStd": f"{cv_svm['0.1']['std']:.4f}",
    "rCvBestLrC": best_lr_c, "rCvBestLr": f4(cv_lr[best_lr_c]["mean"]), "rCvLrDeployed": f4(cv_lr["0.25"]["mean"]),
    "rAblBase": f4(base),
    "rAblNoWeight": f4(abl["No class weighting"]["macro_f1"]),
    "rAblNoWeightAmb": f4(abl["No class weighting"]["ambiguous_f1"]),
    "rAblBaseAmb": f4(it3["results"][0]["ambiguous_f1"]),
    "rAblUni": f4(abl["Unigrams only"]["macro_f1"]),
    "rLeakSeen": pct(it4["test_rows_whose_comment_is_in_training"]),
    "rLeakSameText": pct(it4["test_rows_with_identical_text_in_training"]),
    "rLeakSvmRow": f4(leak_svm["row_split"]["macro_f1"]), "rLeakSvmGrp": f4(leak_svm["grouped_split"]["macro_f1"]),
    "rLeakSvmDelta": sgn(leak_svm['row_split']['macro_f1'] - leak_svm['grouped_split']['macro_f1']),
    "rLeakLrRow": f4(leak_lr["row_split"]["macro_f1"]), "rLeakLrGrp": f4(leak_lr["grouped_split"]["macro_f1"]),
    "rLeakLrDelta": sgn(leak_lr['row_split']['macro_f1'] - leak_lr['grouped_split']['macro_f1']),
    "rCurveFirst": f4(curve[0]["test_macro_f1"]), "rCurveHalf": f4(curve[3]["test_macro_f1"]),
    "rCurveFull": f4(curve[-1]["test_macro_f1"]),
    "rCurveLastGain": sgn(curve[-1]['test_macro_f1'] - curve[-2]['test_macro_f1']),
    "rBestSummary": f"Macro F1 {dep['macro_f1']:.3f}, acc. {dep['accuracy']:.3f}",
}
(G / "results_macros.tex").write_text(
    "%% Generated by experiments/make_tables.py from experiments/results/*.json\n" +
    "".join(f"\\newcommand{{\\{k}}}{{{v}}}\n" for k, v in macros.items()))
print("wrote", sorted(p.name for p in G.iterdir()))
