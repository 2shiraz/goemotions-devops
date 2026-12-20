# Ansible: monitoring tools in every container

`install_monitoring.yml` installs and verifies **htop**, **curl** and **net-tools** in all
three running containers (`frontend`, `backend-php`, `ml-service`) in one run.

- **Inventory:** [`inventory.ini`](inventory.ini) lists the containers by name and uses the
  `community.docker.docker` connection plugin (`docker exec`), running as root in each container.
- **Mixed base images:** the frontend and backend images are Alpine (apk, no Python) and
  ml-service is Debian (apt). Every task therefore uses the `raw` module and picks the
  package manager it detects.
- **Idempotent:** each package is checked first (`apk info -e` / `dpkg-query`) and only the
  missing ones are installed. A second run reports `changed=0`.

## Run

On the machine whose Docker engine runs the stack (the EC2 instance, or your laptop):

```sh
python3 -m pip install --user ansible-core     # or: sudo apt install ansible / brew install ansible
ansible-galaxy collection install -r ansible/requirements.yml
docker compose up -d --build --wait            # from the repository root
cd ansible
ansible-playbook install_monitoring.yml        # 1st run: changed=1 per container
ansible-playbook install_monitoring.yml        # 2nd run: changed=0 (idempotent)
```

From your laptop against the EC2 Docker engine instead:

```sh
DOCKER_HOST=ssh://ubuntu@<EC2-PUBLIC-IP> ansible-playbook install_monitoring.yml
```

Packages installed with `docker exec` live in the container's writable layer, so they are
gone when a container is recreated (for example after `docker compose up --build`).
Run the playbook again after each deployment.
