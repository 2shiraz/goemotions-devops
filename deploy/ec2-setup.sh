#!/usr/bin/env bash
# One-time setup of an Ubuntu 24.04 EC2 instance for the GoEmotions stack.
# Paste into "User data" when launching the instance, or run it over SSH:
#   curl -fsSL https://raw.githubusercontent.com/2shiraz/goemotions-devops/develop/deploy/ec2-setup.sh | sudo bash
set -euo pipefail

REPO_URL="${REPO_URL:-https://github.com/2shiraz/goemotions-devops.git}"
BRANCH="${BRANCH:-develop}"
APP_USER="${APP_USER:-ubuntu}"
APP_DIR="/home/${APP_USER}/goemotions-devops"

export DEBIAN_FRONTEND=noninteractive

# 1. Docker Engine + Compose plugin from Docker's official apt repository
apt-get update -y
apt-get install -y ca-certificates curl git jq
install -m 0755 -d /etc/apt/keyrings
curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
chmod a+r /etc/apt/keyrings/docker.asc
. /etc/os-release
echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu ${VERSION_CODENAME} stable" \
  > /etc/apt/sources.list.d/docker.list
apt-get update -y
apt-get install -y docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
systemctl enable --now docker
usermod -aG docker "$APP_USER"

# 2. Ansible control node (for ansible/install_monitoring.yml)
apt-get install -y ansible
sudo -u "$APP_USER" ansible-galaxy collection install community.docker

# 3. 2 GB swap: the ML image build needs more memory than a small instance has
if ! swapon --show | grep -q /swapfile; then
  fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

# 4. Application
if [ ! -d "$APP_DIR/.git" ]; then
  sudo -u "$APP_USER" git clone --branch "$BRANCH" "$REPO_URL" "$APP_DIR"
fi
cd "$APP_DIR"
if [ ! -f .env ]; then
  sudo -u "$APP_USER" cp .env.example .env
  TOKEN="$(curl -fsS -X PUT http://169.254.169.254/latest/api/token -H 'X-aws-ec2-metadata-token-ttl-seconds: 60' || true)"
  PUBLIC_IP="$(curl -fsS -H "X-aws-ec2-metadata-token: $TOKEN" http://169.254.169.254/latest/meta-data/public-ipv4 || true)"
  PUBLIC_DNS="$(curl -fsS -H "X-aws-ec2-metadata-token: $TOKEN" http://169.254.169.254/latest/meta-data/public-hostname || true)"
  # Small instances (t3.micro, ~1 GB RAM): one gunicorn worker for the ML model.
  if [ "$(awk '/MemTotal/ {print int($2/1024)}' /proc/meminfo)" -lt 1500 ]; then
    sed -i 's/^ML_WORKERS=.*/ML_WORKERS=1/' .env
  fi
  if [ -n "$PUBLIC_IP" ]; then
    sed -i "s#^CORS_ALLOWED_ORIGINS=.*#CORS_ALLOWED_ORIGINS=http://localhost,http://${PUBLIC_IP}${PUBLIC_DNS:+,http://$PUBLIC_DNS}#" .env
  fi
fi
docker compose up -d --build --wait --wait-timeout 600
docker compose ps
echo "Done. Open http://${PUBLIC_IP:-<public-ip>}/"
