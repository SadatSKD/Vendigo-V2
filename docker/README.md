# Run Vendigo with Docker

One command starts everything: the website, MySQL, live updates (Reverb), the queue, the scheduler
(offline detection every minute) and the vending-machine simulator. Nothing else to install but Docker.

## 1. Install Docker Desktop (once)
Download from https://www.docker.com/products/docker-desktop/ and install with the default options
(on Windows it uses WSL 2; restart if asked). Open Docker Desktop and wait until it says **Engine running**.

## 2. Start Vendigo
In a terminal (VS Code → Terminal → New Terminal), inside the `Vendigo-V2` folder:

    docker compose up -d --build

The first time takes 5–10 minutes (it downloads PHP, MySQL and Node and builds the app). Later starts take seconds.
When `docker compose ps` shows `vendigo-app-1 ... (healthy)`, open **http://localhost:8000**.

Logins (password `password` for all): `admin@vendigo.test` (User tab), `pran@vendigo.test` (Replenisher tab),
`rahim4821` (Operator tab). Simulator: http://localhost:8001

## 3. Google Maps key (optional)
Open `docker/vendigo.env`, paste your key after `MAPS_KEY=`, save, then: `docker compose up -d`

## Everyday commands

| What | Command |
|---|---|
| Is it running? | `docker compose ps` |
| See the app's log | `docker compose logs -f app` |
| Stop (keeps the data) | `docker compose down` |
| Start again | `docker compose up -d` |
| Fresh demo data | `docker compose exec app php artisan migrate:fresh --seed --force` |
| Offline demo (time travel) | `docker compose exec app php artisan machines:detect-offline --now="+2 days"` |
| Run the tests | `docker compose exec app php artisan test` |
| After pulling new code | `docker compose up -d --build` |
| Wipe everything (database too) | `docker compose down -v` |

## If something goes wrong
- **"port is already allocated"**: something else uses 8000, 8080 or 8001. Stop it, or change the left number in
  `docker-compose.yml` (e.g. `"8100:8000"` and open http://localhost:8100; for 8080 also change `VITE_REVERB_PORT` in
  `docker/Dockerfile` and rebuild). MySQL is not published, so XAMPP/another MySQL never clashes.
- **Page opens but nothing updates live**: `docker compose ps` should show `reverb` and `queue` running.
- **`docker` is not recognised / cannot connect**: Docker Desktop is not running; open it and wait for *Engine running*.
- Anything else: `docker compose logs app` shows the error.
