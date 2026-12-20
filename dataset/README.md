# Dataset: GoEmotions (4-class sentiment)

| Item | Value |
|---|---|
| Source | GoEmotions (Demszky et al., ACL 2020), CSV mirror `mrm8488/goemotions` on Hugging Face |
| Licence | Apache 2.0 (Google Research) |
| Raw file | `raw/goemotions.csv`: 211,225 annotation rows × 37 columns (42.7 MB, committed) |
| Processed file | `processed/goemotions_sentiment.csv`: 195,928 rows (generated, not committed) |
| Committed sample | `processed/sample_500.csv`: 500 random processed rows (seed 42) |
| Summary | `processed/stats.json` |
| Sample for API tests | `sample_inputs.csv`: 2 examples with notebook predictions |

Regenerate the processed files from the repository root:

```sh
python dataset/scripts/preprocess.py
```

## Preprocessing steps (`scripts/preprocess.py`, cleaning version `light_v1`)

1. Drop rows flagged `example_very_unclear`.
2. Drop rows with no emotion label.
3. Clean text: HTML unescape, URLs → `URL`, `@user`/`u/user` → `USER`, collapse whitespace.
4. Sum the 28 emotions into 4 sentiment groups and keep the group with the highest count. Drop rows where two groups tie (11,886 rows).
5. Split 80/20 **by comment `id`** so that no comment appears in both train and test (overlap = 0).
6. Drop the `author` column from the processed output.

## Class distribution (processed)

| Class | Rows | Share |
|---|---:|---:|
| Positive | 72,796 | 37.2% |
| Neutral | 55,298 | 28.2% |
| Negative | 46,877 | 23.9% |
| Ambiguous | 20,957 | 10.7% |

## Data dictionary

### Raw columns (`raw/goemotions.csv`)

| Column | Type | Description |
|---|---|---|
| `text` | string | Reddit comment text |
| `id` | string | Comment ID. One comment has 3–5 rows, one per rater |
| `author` | string | Reddit username of the comment author (dropped during processing) |
| `subreddit` | string | Subreddit the comment came from |
| `link_id` | string | ID of the parent post |
| `parent_id` | string | ID of the parent comment or post |
| `created_utc` | float | Comment timestamp (Unix seconds) |
| `rater_id` | int | Anonymous annotator ID |
| `example_very_unclear` | bool | Rater marked the comment as too unclear to label |
| `admiration` … `neutral` | int (0/1) | 28 columns: 1 if the rater chose that emotion |

### Added columns (`processed/*.csv`)

| Column | Type | Description |
|---|---|---|
| `clean_text` | string | Text after `light_v1` cleaning (the model input) |
| `sentiment_category` | string | Target: `Positive`, `Negative`, `Neutral` or `Ambiguous` |
| `split` | string | `train` or `test` (grouped by `id`, seed 42) |

### Emotion → sentiment mapping

- **Positive:** admiration, amusement, approval, caring, desire, excitement, gratitude, joy, love, optimism, pride, relief
- **Negative:** anger, annoyance, disappointment, disapproval, disgust, embarrassment, fear, grief, nervousness, remorse, sadness
- **Ambiguous:** confusion, curiosity, realization, surprise
- **Neutral:** neutral
