# MeteoTech

**Weather thru Technology.** A Laravel 13 + Livewire weather app powered by [Open-Meteo](https://open-meteo.com), which needs no API key.

[![CI](https://github.com/p4u1d34n0/MeteoTech/actions/workflows/ci.yml/badge.svg)](https://github.com/p4u1d34n0/MeteoTech/actions/workflows/ci.yml)

The reasoning behind every design choice, and what each one traded away, is in [DECISIONS.md](DECISIONS.md).

## Requirements

The app runs in Docker through [Laravel Sail](https://laravel.com/docs/sail), so you don't need PHP, Composer or Node on your machine.

| Your system | You need |
|---|---|
| **macOS** | [Docker Desktop](https://www.docker.com/products/docker-desktop/) and Git |
| **Linux** | [Docker Engine](https://docs.docker.com/engine/install/) with the Compose plugin, and Git. Your user must be able to run `docker` without `sudo` ([how](https://docs.docker.com/engine/install/linux-postinstall/)). |
| **Windows** | [WSL2](https://learn.microsoft.com/windows/wsl/install) with Ubuntu, and [Docker Desktop](https://www.docker.com/products/docker-desktop/) with WSL integration turned on for Ubuntu (Settings → Resources → WSL integration). **Run every command below in the Ubuntu terminal, not PowerShell or CMD**, and clone into your Linux home folder (`~`), not `/mnt/c/`. |

Docker must be running before you start.

## Install

Run these from a terminal (on Windows, the Ubuntu terminal):

```bash
# 1. Get the code
git clone https://github.com/p4u1d34n0/MeteoTech.git
cd MeteoTech

# 2. Create your environment file
cp .env.example .env

# 3. Install the PHP dependencies (one-off; this is what makes the `sail` command exist)
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/app" \
    -w /app \
    composer:2 composer install --ignore-platform-reqs --no-interaction

# 4. Start the app (the first run builds the image, which takes a few minutes)
./vendor/bin/sail up -d

# 5. Generate the app key, then install and build the frontend
./vendor/bin/sail artisan key:generate
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

Open **http://localhost** in your browser.

## Everyday use

| Task | Command |
|---|---|
| Start the app | `./vendor/bin/sail up -d` |
| Stop the app | `./vendor/bin/sail down` |
| Run the tests | `./vendor/bin/sail artisan test` |
| Run the browser tests (WebKit and Chromium, fake weather data) | `./vendor/bin/sail npm run build`, then `./vendor/bin/sail npx playwright test` |
| Check code style | `./vendor/bin/sail pint --test` |
| Rebuild the frontend on every change | `./vendor/bin/sail npm run dev` |
| Watch the application log | `./vendor/bin/sail artisan pail` |

Tip: `alias sail='./vendor/bin/sail'` lets you type `sail up -d` and so on.

The browser tests need their browsers installed in the container once (again after the container is rebuilt):

```bash
./vendor/bin/sail exec laravel.test npx playwright install-deps chromium webkit
./vendor/bin/sail npx playwright install chromium webkit
```

## Configuration

Everything is set in `.env`. The defaults work as they are.

| Variable | Default | What it does |
|---|---|---|
| `APP_PORT` | `80` | The port the app is served on |
| `WEATHER_PROVIDER` | `open-meteo` | Which weather adapter to use: `open-meteo` for live data, or `fake` for fixed sample data that needs no internet |
| `WEATHER_SEARCH_RESULTS` | `5` | How many places a search returns |
| `WEATHER_FORECAST_DAYS` | `10` | Days in the forecast (Open-Meteo allows up to 16) |
| `WEATHER_FORECAST_HOURS` | `12` | Hours in the hourly strip |
| `WEATHER_SEARCHES_PER_MINUTE` | `10` | Searches one visitor (by IP) may send to the weather service each minute. Searches answered from the cache don't count. |
| `WEATHER_FORECASTS_PER_MINUTE` | `30` | Forecasts for new places one visitor (by IP) may fetch from the weather service each minute. Forecasts answered from the cache don't count. |
| `WEATHER_CACHE_SECONDS` | `300` | How long a forecast stays fresh before it is refreshed in the background |
| `WEATHER_POLL_SECONDS` | `60` | How often the page checks for new weather |
| `OPEN_METEO_SEARCH_URL` | Open-Meteo geocoding API | Location search endpoint |
| `OPEN_METEO_FORECAST_URL` | Open-Meteo forecast API | Forecast endpoint |

`APP_DEBUG=true` is for local development only. Set it to `false` anywhere else.

## Troubleshooting

**Port 80 is already in use** (common on Windows with IIS, or on Linux with Apache or nginx). Add `APP_PORT=8080` to `.env`, run `./vendor/bin/sail up -d` again, and open **http://localhost:8080**.

**`permission denied` from Docker on Linux.** Your user isn't in the `docker` group yet. Follow Docker's [post-install steps](https://docs.docker.com/engine/install/linux-postinstall/), then log out and back in.

**`./vendor/bin/sail: No such file or directory`.** Step 3 hasn't run, or it failed. Run it again and check its output.

**Windows: commands fail or files are very slow.** Make sure you are in the Ubuntu (WSL2) terminal and the project is in your Linux home folder, not under `/mnt/c/`.

## Tests

The test suite uses PHPUnit and never calls the real Open-Meteo API: recorded responses stand in for it. GitHub Actions runs Pint, a Composer security audit and the tests on every push.
