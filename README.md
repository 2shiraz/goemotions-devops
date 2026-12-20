# GoEmotions Sentiment Platform: End-to-End DevOps & Reproducible Research

A leakage-safe sentiment classifier for the GoEmotions dataset, delivered as a three-tier,
containerised system: an **Angular** UI, a **PHP** REST API and a **Python** ML inference
microservice. The project has decoupled and combined CI/CD on GitHub Actions, runs live on
**AWS EC2**, configures its containers with **Ansible**, and comes with an Elsevier-format
**journal manuscript**.

| | |
|---|---|
| **Student** | Shiraz Ahmad Khan · 232056 · BSSE-7-B · Air University |
| **Course** | DevOps Lab, Semester VII · Capstone project |
| **Live application** | http://3.25.150.171/ (AWS EC2, ap-southeast-2) |
| **Branch with the final project** | [`develop`](https://github.com/2shiraz/goemotions-devops/tree/develop) |
| **Manuscript** | [paper/Journal_Manuscript.pdf](paper/Journal_Manuscript.pdf) |

> Research/teaching prototype. Predictions are not suitable for any decision about a person.

## Contents

1. [Research contribution and dataset](#1-research-contribution-and-dataset)
2. [Multi-technology architecture](#2-multi-technology-architecture)
3. [Local and Docker Compose guide](#3-local-and-docker-compose-guide)
4. [Decoupled and combined CI/CD](#4-decoupled-and-combined-cicd)
5. [AWS EC2 and Ansible proof of work](#5-aws-ec2-and-ansible-proof-of-work)
6. [Research manuscript and citation](#6-research-manuscript-and-citation)
7. [Repository layout and branching](#7-repository-layout-and-branching)

---

## 1. Research contribution and dataset

**Title:** *From Notebook to Cloud: A Leakage-Safe, Reproducible and Continuously Delivered
Sentiment Classifier for Fine-Grained Emotion Data*

**Problem.** Work on GoEmotions raises offline scores with ever larger models, but
(a) never deploys, tests or versions the model, (b) often splits by annotation row, although each
comment is rated 3–5 times, which leaks test comments into training, and (c) is hard to reproduce.

**Baseline papers**

- Demszky et al., *GoEmotions: A Dataset of Fine-Grained Emotions*, ACL 2020 (dataset and BERT baseline).
- Wang et al., *Large Language Models on Fine-grained Emotion Detection Dataset with Data Augmentation and Transfer Learning*, arXiv:2403.06108, 2024.
- Harutyunyan & Kumar, *Fine-Grained Emotion Detection on GoEmotions: Classical ML, BiLSTM and Transformer Models*, arXiv:2601.18162, 2026.
- Guntumadugu, *EmotiAug: Minority Emotion Classification Through Chain-of-Thought Data Augmentation*, NCI, 2025.

The full gap analysis is in [novelty.txt](novelty.txt).

**Approved novel contribution (implemented)**

| | Contribution | Where |
|---|---|---|
| N1 | Leakage-safe evaluation: 80/20 split **grouped by comment id** (overlap = 0), kept as an automated check | [notebook](notebooks/Devops_Lab1.ipynb), [preprocess.py](dataset/scripts/preprocess.py) |
| N2 | End-to-end MLOps delivery: PHP orchestration API, tested inference service, decoupled CI, E2E quality gate, EC2 deployment, Ansible | this repository |

Planned extensions N3–N6 (calibration, abstention on rater disagreement, minority augmentation,
per-prediction explanations) are listed in [novelty.txt](novelty.txt) and in the paper's future work.

**Dataset.** GoEmotions (Apache 2.0): 211,225 annotation rows × 37 columns, 58,011 Reddit comments.
The full raw CSV is committed in [dataset/raw/](dataset/raw/), with a [data dictionary](dataset/README.md)
and the [preprocessing script](dataset/scripts/preprocess.py). After cleaning, 195,928 rows remain
in 4 classes: Positive 37.2 %, Neutral 28.2 %, Negative 23.9 %, Ambiguous 10.7 %.

**Model.** TF-IDF (1–2-grams, 60,000 features) with a class-balanced `LinearSVC(C=0.1)`, trained in
[notebooks/Devops_Lab1.ipynb](notebooks/Devops_Lab1.ipynb), scikit-learn 1.6.1.

**Empirical results** on the grouped test set (39,062 annotations):

| Model | Accuracy | Macro F1 | Weighted F1 | Macro AUC (OvR) |
|---|---|---|---|---|
| Logistic Regression | 0.5644 | 0.5381 | 0.5718 | 0.7961 |
| **Linear SVM (deployed)** | **0.5723** | **0.5403** | **0.5753** | 0.7947 |

Per-class F1 of the deployed model: Positive 0.706 · Negative 0.570 · Neutral 0.471 · Ambiguous 0.415.

**Experimental study (four iterations).** [experiments/run_experiments.py](experiments/run_experiments.py)
retrains every model on the same grouped split and writes JSON to [experiments/results/](experiments/results/);
[make_tables.py](experiments/make_tables.py) turns that JSON into the paper's tables (`paper/generated/`), so
no number in the paper is typed by hand.

| Iteration | Question | Main result |
|---|---|---|
| 1. Model comparison | Which model family? | Majority 0.135 · NB 0.459 · LR 0.538 · SVM 0.540 macro F1. SVM − LR = +0.0019, 95 % CI [−0.0022, +0.0059] (grouped bootstrap): not significant |
| 2. Grouped 3-fold CV | Is C = 0.1 justified? | Best SVM C = 0.05 (0.5317) vs 0.1 (0.5298 ± 0.0038): within noise |
| 3. Ablations | Which choices matter? | No class weighting −0.0161 (Ambiguous F1 0.400 → 0.321); unigrams only −0.0149; the others are within noise |
| 4. Leakage | What does a row-level split do? | 95.7 % of test rows come from comments seen in training; SVM macro F1 inflated by +0.0319 |

A learning curve (5 % → 100 % of the training comments: 0.455 → 0.540 macro F1) justifies using the full dataset.
The retrained pipeline matches the deployed bundle to within 0.001.

```bash
python -m venv .venv && .venv/bin/pip install -r experiments/requirements.txt
python dataset/scripts/preprocess.py           # writes dataset/processed/goemotions_sentiment.csv
.venv/bin/python experiments/run_experiments.py   # about 4 minutes on a laptop CPU
.venv/bin/python experiments/evaluate_deployed.py
.venv/bin/python experiments/make_tables.py
```

---

## 2. Multi-technology architecture

```
                        AWS EC2 (Ubuntu 24.04, Docker Engine + Compose)
 ┌──────────┐   HTTP :80   ┌───────────────────────── goemotions-net (bridge) ─────────────────────────┐
 │ Browser  │ ───────────▶ │ frontend            backend-php                 ml-service                │
 └──────────┘              │ Angular 22 + Nginx  PHP 8.4 · Slim 4            Python 3.12 · Flask        │
                           │ serves the SPA  ──▶ PHP-FPM + Nginx :8080  ──▶  Gunicorn :5000 (internal)  │
                           │ proxies /api/*      users, sessions, records    TF-IDF + LinearSVC bundle  │
                           │                     SQLite volume, CORS         /health, /predict          │
                           └────────────────────────────────────────────────────────────────────────────┘
```

| Tier | Technology | Responsibility |
|---|---|---|
| [frontend/](frontend/) | Angular 22, Nginx | Login and registration, prediction form, history list and detail, class catalog. The API URL is read at start-up from `config.json`, which the container writes from `API_BASE_URL`. |
| [backend-php/](backend-php/) | PHP 8.4, Slim 4, Composer, SQLite (PDO) | REST API: register/login/logout with hashed bearer tokens, the sentiment-class catalog, prediction records (create, list, detail). Validates input, calls ml-service, stores results. CORS allow-list from `.env`. |
| [ml-service/](ml-service/) | Python 3.12, Flask, Gunicorn, scikit-learn | Loads the fitted model bundle once and serves `/health` and `/predict`. Not published to the host: only `backend-php` can reach it. |

**Communication**

1. The browser loads the Angular app from `frontend` (port 80).
2. The app calls `/api/...` on the same origin, and Nginx forwards it to `backend-php:8080` over the bridge network.
3. For `POST /api/predictions`, PHP validates the text, calls `http://ml-service:5000/predict`, stores the record in SQLite and returns it.
4. `backend-php` is also published on port 8080 for direct API access. There, CORS allows only the origins in `CORS_ALLOWED_ORIGINS`.

**REST API** (full table in [backend-php/README.md](backend-php/README.md))

| Method | Path | Auth | Purpose |
|---|---|---|---|
| GET | `/api/health` | – | Status of PHP, database and ML service |
| POST | `/api/auth/register`, `/api/auth/login` | – | Returns `{user, token}` |
| POST / GET | `/api/auth/logout`, `/api/auth/me` | Bearer | Revoke token / current user |
| GET | `/api/catalog/classes[/{name}]` | – | Catalog of the 4 sentiment classes |
| POST | `/api/predictions` | Bearer | `{text}` → inference + stored record |
| GET | `/api/predictions[/{id}]` | Bearer | The user's records |

---

## 3. Local and Docker Compose guide

### Prerequisites

Docker Desktop (or Docker Engine with the Compose plugin). For running the tiers without Docker,
you also need PHP 8.4 + Composer, Node.js 24 and Python 3.12.

### Run the whole platform with one command

```sh
git clone https://github.com/2shiraz/goemotions-devops.git
cd goemotions-devops
git checkout develop
cp .env.example .env              # adjust ports / origins if needed
docker compose up -d --build      # builds and starts all three services
docker compose ps                 # all three should be "healthy"
```

Open http://localhost/, create an account and submit a comment.
`docker compose down` stops the stack, and `docker compose down -v` also deletes the database volume.

```text
$ docker compose ps
SERVICE       IMAGE                           STATUS                    PORTS
backend-php   goemotions/backend-php:v1.0.0   Up 10 seconds (healthy)   0.0.0.0:8080->8080/tcp
frontend      goemotions/frontend:v1.0.0      Up 5 seconds (healthy)    0.0.0.0:80->80/tcp
ml-service    goemotions/ml-service:v1.0.0    Up 16 seconds (healthy)   5000/tcp
```

### Environment variables ([.env.example](.env.example))

| Variable | Default | Purpose |
|---|---|---|
| `APP_VERSION` | `v1.0.0` | Semantic image tag. Every image is also tagged `:latest`. |
| `IMAGE_NAMESPACE` | `goemotions` | Image name prefix |
| `FRONTEND_PORT` / `BACKEND_PORT` | `80` / `8080` | Published host ports |
| `API_BASE_URL` | `/api` | API URL used by the browser (same-origin proxy) |
| `CORS_ALLOWED_ORIGINS` | `http://localhost,http://localhost:4200` | Origins allowed to call the PHP API directly |
| `TOKEN_TTL_SECONDS` | `86400` | Session lifetime |
| `ML_WORKERS` | `2` | Gunicorn workers (each holds the model in memory) |

### Images

| Service | Dockerfile | Base | Tags |
|---|---|---|---|
| frontend | [frontend/Dockerfile](frontend/Dockerfile) | node:24 (build) → nginx:1.29-alpine | `goemotions/frontend:v1.0.0`, `:latest` |
| backend-php | [backend-php/Dockerfile](backend-php/Dockerfile) | composer:2 (build) → php:8.4-fpm-alpine + Nginx | `goemotions/backend-php:v1.0.0`, `:latest` |
| ml-service | [ml-service/Dockerfile](ml-service/Dockerfile) | python:3.12-slim, non-root user | `goemotions/ml-service:v1.0.0`, `:latest` |

Each service has its own `.dockerignore`, which excludes `vendor/`, `node_modules/`, caches, tests and `.env*`.

### Run each tier without Docker (development)

```sh
# 1. ML service (http://127.0.0.1:5000)
python3.12 -m venv .venv && source .venv/bin/activate
pip install -r ml-service/requirements.txt
python ml-service/app.py

# 2. PHP API (http://127.0.0.1:8080)
cd backend-php && composer install
ML_SERVICE_URL=http://127.0.0.1:5000 composer serve

# 3. Angular (http://localhost:4200; proxies /api to :8080)
cd frontend && npm ci
npx ng serve --proxy-config proxy.conf.json
```

### Tests

| Tier | Command | Count |
|---|---|---|
| backend-php | `composer lint && composer analyse && composer test` | php -l, PHPStan level 8, 36 PHPUnit tests |
| frontend | `npm run lint && npm test && npm run build` | ESLint, 19 Vitest tests |
| ml-service | `python -m pytest -q ml-service/tests && python ml-service/test_pipeline.py` | 8 tests + notebook parity |
| full stack | `tests/e2e/api_e2e.sh` (stack running) | 38 API assertions |
| full stack | `cd frontend && npx playwright test` (stack running) | 4 browser tests |

---

## 4. Decoupled and combined CI/CD

| Workflow | Runs when | What it does |
|---|---|---|
| [backend-ci.yml](.github/workflows/backend-ci.yml) | `backend-php/**` changes | PHP 8.4 → `composer validate` → `composer install` → `php -l` → PHPStan → PHPUnit (JUnit report) → production artifact → Docker build |
| [frontend-ci.yml](.github/workflows/frontend-ci.yml) | `frontend/**` changes | Node 24 → `npm ci` → ESLint → `tsc` → Vitest → production build artifact → Docker build |
| [ml-service-ci.yml](.github/workflows/ml-service-ci.yml) | `ml-service/**` changes | Python 3.12 → pytest → notebook parity check → Docker build |
| [integration-e2e.yml](.github/workflows/integration-e2e.yml) | any code change on `develop`/`main`, PRs | `docker compose up --build --wait` → 38 curl API assertions → 4 Playwright browser tests (screenshots uploaded) → **deploy job, which needs the E2E job to pass** |

- **Failure isolation:** the per-tier workflows are path-filtered. A broken PHP build only fails
  *Backend CI*, and the frontend workflow is neither triggered nor marked.
- **Quality gate:** `deploy` declares `needs: e2e`, so any failed E2E assertion blocks deployment.
  The deploy job SSHes to EC2 when the `EC2_HOST`, `EC2_USER` and `EC2_SSH_KEY` secrets are set,
  and skips cleanly otherwise.
- **What the E2E suite covers:** UI served, runtime config, health of all tiers, catalog list and detail,
  register (with duplicate and invalid cases), login (with wrong password), research inference
  matching the notebook (Positive/Negative), result storage, record list and detail, user isolation,
  CORS preflight and refusal of unknown origins, logout and token revocation.

**Evidence (green runs on `develop`)**

![GitHub Actions: Backend CI, Frontend CI, ML Service CI and Integration & E2E all green on develop](docs/screenshots/ci-all-green.png)

Live run history: [Actions on `develop`](https://github.com/2shiraz/goemotions-devops/actions?query=branch%3Adevelop)

---

## 5. AWS EC2 and Ansible proof of work

### EC2 instance

| Item | Value |
|---|---|
| Instance | `goemotions-prod` (`i-0b3dd91fdccf368ab`) |
| Region | ap-southeast-2 (Sydney) |
| Type | t3.micro (2 vCPU, 1 GiB RAM) + 2 GiB swap |
| AMI | Ubuntu Server 24.04 LTS (`ami-08db530dfbc390a60`) |
| Storage | 20 GiB gp3 |
| Public IPv4 / DNS | `3.25.150.171` / `ec2-3-25-150-171.ap-southeast-2.compute.amazonaws.com` |
| Set-up | [deploy/ec2-setup.sh](deploy/ec2-setup.sh): Docker Engine + Compose plugin, Ansible, swap, clone, `.env`, `docker compose up` |

### Security Group `goemotions-sg` (inbound, least privilege)

| Type | Port | Source | Why |
|---|---|---|---|
| SSH | 22 | maintainer's IP only (/32, hidden in the screenshot) | Administration |
| HTTP | 80 | 0.0.0.0/0 | Web UI, and the API via `/api` |
| HTTPS | 443 | 0.0.0.0/0 | Reserved for TLS |

Port 8080 (direct PHP API) and 5000 (ML service) are **not** open to the internet.
The browser reaches the API through the frontend proxy on port 80.

![EC2 launch summary](docs/screenshots/aws-launch-summary.png)
![EC2 instance details](docs/screenshots/aws-instance-details.png)
![Security group inbound rules](docs/screenshots/aws-security-group.png)

### Live deployment

Verified on 2026-12-20:

- `http://3.25.150.171/` serves the UI. `http://3.25.150.171/api/health` returns
  `{"status":"ok","service":"backend-php","version":"v1.0.0","database":"ok","ml_service":"ok"}`.
- The **38-assertion API E2E suite passes on the instance**, and the **4 Playwright tests pass against the public URL**
  (screenshots below come from that run).
- `docker compose ps`, image sizes, memory and network on EC2: [docs/ec2-docker-status.txt](docs/ec2-docker-status.txt)

| Measurement | Value |
|---|---|
| Images (v1.0.0) | frontend 93 MB · backend-php 136 MB · ml-service 584 MB |
| Memory in use | frontend 8 MiB · backend-php 24 MiB · ml-service 101 MiB (1 Gunicorn worker) |
| Prediction latency on the instance (100 requests) | median 17.6 ms · p95 21 ms |
| Prediction latency from Pakistan (100 requests) | median 403 ms · p95 408 ms (health check alone: 391 ms, so this is network round-trip to Sydney) |

![Live prediction on EC2](docs/screenshots/live-prediction.png)
![Live history on EC2](docs/screenshots/live-history.png)
![Live class catalog on EC2](docs/screenshots/live-catalog.png)

### Ansible

- Inventory: [ansible/inventory.ini](ansible/inventory.ini), the 3 containers through `community.docker.docker`
- Playbook: [ansible/install_monitoring.yml](ansible/install_monitoring.yml) installs and verifies `htop`, `curl` and `net-tools`
  in every container (apk on Alpine, apt on Debian, `raw` module because the Alpine images have no Python)
- Idempotent: the first run reports `changed=1` per container, the second `changed=0`
- Logs: [ansible/logs/ec2-run.log](ansible/logs/ec2-run.log) (on EC2) and [ansible/logs/local-run.log](ansible/logs/local-run.log)

```sh
ssh -i <key>.pem ubuntu@3.25.150.171
cd goemotions-devops/ansible
ansible-playbook install_monitoring.yml
```

```text
PLAY RECAP (run 1)
goemotions-backend-php-1   : ok=7    changed=1    unreachable=0    failed=0    skipped=2
goemotions-frontend-1      : ok=7    changed=1    unreachable=0    failed=0    skipped=2
goemotions-ml-service-1    : ok=7    changed=1    unreachable=0    failed=0    skipped=2
PLAY RECAP (run 2, idempotent)
goemotions-backend-php-1   : ok=6    changed=0    unreachable=0    failed=0    skipped=3
goemotions-frontend-1      : ok=6    changed=0    unreachable=0    failed=0    skipped=3
goemotions-ml-service-1    : ok=6    changed=0    unreachable=0    failed=0    skipped=3
```

---

## 6. Research manuscript and citation

- **Compiled PDF:** [paper/Journal_Manuscript.pdf](paper/Journal_Manuscript.pdf)
- **LaTeX source:** [paper/main.tex](paper/main.tex), [paper/references.bib](paper/references.bib), [paper/figures/](paper/figures/)
- **Template:** official Elsevier `elsarticle` class (preprint, numbered references)
- **Target journal:** *Machine Learning with Applications*, Elsevier, ISSN 2666-8270
- The manuscript includes the required section **"System Architecture, DevOps Pipeline and Reproducibility"**.

```bibtex
@article{khan2026goemotionsdevops,
  author  = {Khan, Shiraz Ahmad},
  title   = {From Notebook to Cloud: A Leakage-Safe, Reproducible and Continuously Delivered
             Sentiment Classifier for Fine-Grained Emotion Data},
  journal = {Machine Learning with Applications},
  note    = {Manuscript in preparation},
  year    = {2026}
}
```

---

## 7. Repository layout and branching

```
goemotions-devops/
├── backend-php/        PHP 8.4 API: Slim, Composer, PHPUnit, PHPStan, Dockerfile, .dockerignore
├── ml-service/         Python/Flask inference microservice + model bundle
├── frontend/           Angular 22 UI: unit tests, Playwright E2E, Dockerfile, .dockerignore
├── dataset/            raw GoEmotions CSV, data dictionary, preprocessing script, stats
├── experiments/        four-iteration study, deployed-model evaluation, table generator, JSON results
├── notebooks/          training notebook (Google Colab)
├── ansible/            inventory.ini, install_monitoring.yml, run logs
├── deploy/             EC2 set-up script
├── tests/e2e/          full-stack API E2E suite (curl)
├── .github/workflows/  backend-ci, frontend-ci, ml-service-ci, integration-e2e
├── paper/              LaTeX source (sections/, generated/) + Journal_Manuscript.pdf
├── docs/screenshots/   CI, AWS and live-application evidence
├── compose.yaml        three services on the goemotions-net bridge network
└── .env.example        documented configuration template
```

**Branches:** `main` keeps the Lab 13 state (tag `lab13-final`). `develop` is the integration branch
holding the final project. Each piece of work was done on a `feature/*` branch and merged into `develop`
with `--no-ff`: `feature/restructure`, `feature/php-backend`, `feature/frontend-php-integration`,
`feature/compose-ci-e2e`, `feature/ansible` and `feature/docs-paper`.
