"""Preprocess the raw GoEmotions CSV into the 4-class sentiment dataset.

Reproduces the exact steps of notebooks/Devops_Lab1.ipynb (cleaning "light_v1"):
  1. drop rows flagged example_very_unclear
  2. drop rows with no emotion label
  3. clean text (HTML unescape, URL -> URL, @user / u/user -> USER, whitespace)
  4. map the 28 emotions to 4 sentiment groups; drop rows whose top group is tied
  5. assign a leakage-safe 80/20 split grouped by comment id

Usage (from the repository root):
    python dataset/scripts/preprocess.py
Outputs:
    dataset/processed/goemotions_sentiment.csv   (generated, git-ignored)
    dataset/processed/sample_500.csv             (committed sample)
    dataset/processed/stats.json                 (committed summary)
"""
from pathlib import Path
import html
import json
import re

import numpy as np
import pandas as pd

ROOT = Path(__file__).resolve().parents[2]
RAW = ROOT / "dataset" / "raw" / "goemotions.csv"
OUT = ROOT / "dataset" / "processed"
RANDOM_STATE = 42

EMOTIONS = [
    "admiration", "amusement", "anger", "annoyance", "approval", "caring",
    "confusion", "curiosity", "desire", "disappointment", "disapproval",
    "disgust", "embarrassment", "excitement", "fear", "gratitude", "grief",
    "joy", "love", "nervousness", "optimism", "pride", "realization",
    "relief", "remorse", "sadness", "surprise", "neutral",
]
GROUPS = {
    "Positive": ["admiration", "amusement", "approval", "caring", "desire",
                 "excitement", "gratitude", "joy", "love", "optimism",
                 "pride", "relief"],
    "Negative": ["anger", "annoyance", "disappointment", "disapproval",
                 "disgust", "embarrassment", "fear", "grief", "nervousness",
                 "remorse", "sadness"],
    "Ambiguous": ["confusion", "curiosity", "realization", "surprise"],
    "Neutral": ["neutral"],
}


def clean_text(text):
    """Identical to clean_text() in the notebook and ml-service/inference.py."""
    text = html.unescape(str(text))
    text = re.sub(r"https?://\S+|www\.\S+", " URL ", text)
    text = re.sub(r"(?:u/|@)\w+", " USER ", text)
    return re.sub(r"\s+", " ", text).strip()


def add_sentiment(df):
    names = np.array(list(GROUPS))
    scores = np.column_stack([df[cols].sum(axis=1).to_numpy() for cols in GROUPS.values()])
    top = scores.max(axis=1)
    valid = ((scores == top[:, None]).sum(axis=1) == 1) & (top > 0)
    out = df.loc[valid].copy()
    out["sentiment_category"] = names[scores[valid].argmax(axis=1)]
    return out, int((~valid).sum())


def grouped_split(ids, test_size=0.2, seed=RANDOM_STATE):
    """80/20 split by comment id, so no comment appears in both sets."""
    unique = np.array(sorted(ids.unique()))
    rng = np.random.default_rng(seed)
    test_ids = set(rng.choice(unique, size=int(round(len(unique) * test_size)), replace=False))
    return np.where(ids.isin(test_ids), "test", "train")


def main():
    df = pd.read_csv(RAW)
    raw_rows, raw_cols = df.shape
    df = df.loc[~df["example_very_unclear"].fillna(True).astype(bool)].copy()
    df = df.loc[df[EMOTIONS].sum(axis=1) > 0].copy()
    df["clean_text"] = df["text"].map(clean_text)
    df = df.loc[df["clean_text"].str.len() > 0].reset_index(drop=True)
    df, tied = add_sentiment(df)
    df["split"] = grouped_split(df["id"])

    # Personal identifiers (author) are dropped from the processed file.
    keep = ["id", "rater_id", "subreddit", "text", "clean_text"] + EMOTIONS + ["sentiment_category", "split"]
    df = df[keep]

    OUT.mkdir(parents=True, exist_ok=True)
    df.to_csv(OUT / "goemotions_sentiment.csv", index=False)
    df.sample(n=500, random_state=RANDOM_STATE).to_csv(OUT / "sample_500.csv", index=False)

    train, test = df[df["split"] == "train"], df[df["split"] == "test"]
    stats = {
        "raw_rows": raw_rows,
        "raw_columns": raw_cols,
        "usable_rows": len(df),
        "tied_rows_removed": tied,
        "unique_comments": int(df["id"].nunique()),
        "class_counts": df["sentiment_category"].value_counts().to_dict(),
        "train_rows": len(train),
        "test_rows": len(test),
        "id_overlap_train_test": len(set(train["id"]) & set(test["id"])),
    }
    (OUT / "stats.json").write_text(json.dumps(stats, indent=2) + "\n", encoding="utf-8")
    print(json.dumps(stats, indent=2))


if __name__ == "__main__":
    main()
