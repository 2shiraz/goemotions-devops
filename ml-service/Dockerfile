FROM python:3.12-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    GUNICORN_WORKERS=2

WORKDIR /app
COPY requirements.txt ./
RUN python -m pip install --no-cache-dir -r requirements.txt \
    && useradd --system --no-create-home --uid 10001 mlservice

COPY app.py inference.py ./
COPY models/model_bundle.joblib ./models/model_bundle.joblib

USER mlservice
EXPOSE 5000
# Production WSGI server; the model is loaded once per worker at import time.
CMD ["sh", "-c", "exec gunicorn --bind 0.0.0.0:5000 --workers ${GUNICORN_WORKERS} --timeout 30 --access-logfile - app:app"]
