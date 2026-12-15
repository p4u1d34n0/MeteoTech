# Decisions & Trade-offs

A record of the choices made while planning and building this weather app: the options considered, what was chosen, and why.

| # | Decision | Options considered | Chosen | Why | Trade-off accepted |
|---|----------|--------------------|--------|-----|--------------------|
| 1 | What the project focuses on | (a) backend & architecture · (b) frontend & UX · (c) a product feature | **(a) backend-led**, with a reasonable frontend | The backend should show SOLID, DRY, clean code: self-explanatory names and types, not code weighed down by comments and docblocks. The frontend should be solid and usable, not the showcase. | Less UI polish and fewer UX extras (e.g. charts, animations) than a frontend-led submission |
| 2 | Data source & how external changes reach the UI | (A) poll Open-Meteo + Met Office RSS with a scheduler and Reverb · (B) Tomorrow.io inbound webhooks · (C) hybrid of polling plus our own signed webhook · (A-min) Livewire `wire:poll` re-fetching Open-Meteo through the cache | **A-min: `wire:poll` + Open-Meteo, cached** | The simplest way to pick up external changes and show them. Open-Meteo needs no API key, so reviewers can clone and run it. A webhook needs an endpoint, signature checks, storage and a public tunnel to test, which is far more code. Reverb, queues, a scheduler and a database aren't needed when the page fetches fresh data itself. The component depends on a `WeatherProvider` interface, so the code stays open to other providers. | No true push. Weather data changes slowly, so live updates are subtle. Webhooks and Reverb are documented as future work instead of built. |
| 3 | Runtime & installation | (a) native PHP via Homebrew · (b) Laravel Herd · (c) Laravel Sail (Docker) | **(c) Laravel Sail** | The goal is a hand-over: whoever picks up the repo must be able to install and run it without errors. Sail pins the PHP version and extensions in a container, so the only prerequisite is Docker. We develop on the same setup the reviewer will run, and Sail's built-in Xdebug gives test coverage. Sail is maintained by Laravel, so there's no custom Docker setup to review. Herd was ruled out as a personal preference. | Docker is required. First start downloads and builds an image, which is slower than native, and commands are prefixed with `sail`. Because `vendor/` isn't in the repo, the first install needs a one-off `docker run` to run `composer install`. |
| 4 | Project scaffold & auth | (a) blank Laravel + Livewire · (b) Livewire starter kit (auth, settings, Flux UI) | **(a) blank Laravel + Livewire, no auth** | Weather data is already public, and the brief doesn't ask for users or auth, so auth would be overkill. The starter kit's login, registration and settings code serves nothing in the brief but would still need reviewing and defending. | No per-user features (e.g. saved locations). Adding them later means adding auth then. |
| 5 | Admin backend | (a) admin panel now (e.g. Filament) · (b) settings in `config/weather.php` via `.env` | **(b) `.env` config now; Filament admin later** | The brief doesn't ask for an admin backend, so none is built unless it does. It's a small project with three settings (provider, cache time, poll interval). A config file handles them with no extra code. An admin panel would need auth, users and a database, which goes against decision #4. Filament becomes worth it once there's per-user data to manage. | Changing a setting means editing `.env` instead of using a UI. No runtime management. |
| 6 | Provider design | Strict SOLID (separate interfaces for search and forecast; separate search and forecast Livewire components linked by an event) · Pragmatic SOLID | **Pragmatic SOLID:** one `WeatherProvider` interface, one adapter per provider, our own `Condition` enum, caching in a `CachedWeatherProvider` decorator, and one Livewire component | Apply SOLID where change is likely: the weather provider. The app depends on the interface (D). A new provider is a new class (O). Adapters are interchangeable (L). Adapters translate and the decorator caches (S). Caching is written once (DRY). The enum stops vendor codes leaking into the app. It's the same driver pattern Laravel uses for Cache and Mail. Two deliberate simplifications (YAGNI), so the code stays simple and readable: **(i)** search and forecast share one interface, because Open-Meteo does both and splitting would solve a problem we don't have; **(ii)** one component, because it's one screen and the logic sits behind the interface, so the component stays thin. | **(i)** A future provider without location search would force an interface split (a small refactor). **(ii)** Search and forecast UI can't be reused separately. *Part (ii) was later superseded by decision 12; see Revisions.* |
| 7 | Test framework | PHPUnit · Pest | **PHPUnit** | Already installed with Laravel, so there's no extra dependency. Widely understood. | More verbose syntax than Pest. |
| 8 | Continuous integration | None · GitHub Actions running PHPUnit + Pint | **GitHub Actions: Pint (`--test`) + PHPUnit on every push and PR** | Proves on every commit that the code passes on a clean machine, which serves the hand-over goal. Reviewers see a green tick. One small workflow file. | CI runs PHP 8.5 directly instead of through Sail, so it doesn't test the Docker setup itself. The README is verified by a fresh-clone run-through instead. |
| 9 | Where adapter settings live | Hard-coded values · named constants in the adapter · `config/weather.php` with `.env` overrides | **API URLs in `.env` (through `config/weather.php`); search result count (5), forecast days (7) and HTTP timeout (5s) as named constants in the adapter** | URLs are environment details, so they belong in `.env`. Laravel only reads `env()` inside config files, so the adapter gets them through `#[Config]` constructor injection. The numbers are named so they're not magic. With a single provider they don't change between environments, so adding config plumbing would be YAGNI. | Result count and forecast days are really app-wide choices, not Open-Meteo ones. **When a second adapter is added**, move them into `config/weather.php` with `.env` overrides and have every adapter read them, so they aren't duplicated per adapter (DRY). *That trigger came with the fake provider: result count, forecast days (now 10) and forecast hours moved into config; see Revisions.* |
| 10 | Security (OWASP review) | Fix as found · review the whole codebase up front | **Reviewed against the OWASP Top 10 before building the UI** | Checked and fine: injection/SSRF (user input is only ever an encoded query value; URLs come from `.env` only), unsafe unserialize (cache allow-list limited to our data classes, proven by a test), secrets (`.env` never committed), dependencies (`composer audit` clean), TLS and timeouts. **CI hardened:** read-only token permissions, actions pinned to commit hashes, `composer audit` on every push. **Rules for the UI, each with a test:** escaped output only (XSS), search length limits plus rate limiting (abuse and API quota), validated and locked Livewire properties (tampering), and failures logged with `report()` (A09). | Accepted for local use: `APP_DEBUG=true` in `.env.example` (README says to turn it off in production), and Sail exposes ports 80 and 5173 on the local network (dev only). |
| 11 | Cache stampede | Cache-expiry jitter · retry with exponential backoff · `Cache::lock` around every fetch · `Cache::flexible` (stale-while-revalidate) | **`Cache::flexible` for forecasts**: fresh for `WEATHER_CACHE_SECONDS`, then served stale for the same time again while **one** request refreshes it in the background, under a lock | When a popular forecast expired, every visitor polling that city would call Open-Meteo at once. `flexible` turns that into one locked background refresh, in about 2 lines. Jitter only spreads load, and retries multiply calls during a stampede, so neither addresses the problem and neither was built. Search stays on `remember()` because it isn't polled. | A cold start (nobody viewed the city within twice the cache time, then many arrive at once) still fetches once per request; a lock around the first fetch would fix it but is YAGNI at this scale. `flexible()` isn't on Laravel's cache interface, so the decorator depends on the concrete `Illuminate\Cache\Repository`. Data can be up to twice the cache time old. Under Sail's dev server the "background" refresh may still delay the request that triggers it; under PHP-FPM it runs after the response. The k6 test to measure it is planned after the page exists. |
| 12 | Frontend structure | Ad-hoc Blade views · full atomic design (every element its own component) · **DRY-driven atomic design** | **DRY-driven atomic design**: tokens in the Tailwind `@theme`; atoms and molecules as stateless Blade components (`components/atoms`, `components/molecules`); organisms as Livewire components (state, events, polling); one layout template; one page | Gives the UI a clear, explainable structure, with one rule for what goes where: stateless markup is Blade, stateful behaviour is Livewire. **An atom or molecule is only extracted when it is used in two or more places or holds logic** (e.g. °C/°F conversion). Otherwise it stays inline in its organism, so the pattern never explodes into ceremony. | Fewer, larger organisms than a strict atomic breakdown; some reuse opportunities wait until a second use appears. |
| 13 | Unknown weather codes | Throw `WeatherUnavailable` (the original choice) · fall back to `Cloudy` · `null` condition · a new `Condition::Unknown` | **`Condition::Unknown`** ("Unknown conditions", no weather icon) **plus a logged warning** naming the code | **This reverses the original "throw on an unknown code" choice.** When only the current conditions were read, failing was acceptable. The forecast now reads 23 codes per request (1 current, 12 hourly, 10 daily), so one unfamiliar code in any slot would blank the whole page. Falling back to `Cloudy` would invent weather that may be wrong. A `null` condition would force every consumer to handle null. `Unknown` is honest, and PHP's exhaustive `match` makes every consumer handle it. The warning tells us to add the code to the table. The WMO code table stays a private array in the Open-Meteo adapter: the codes are that adapter's input vocabulary, not our domain. | A slot with an unknown code shows no icon until the table is updated. If a WMO code's meaning ever changed, the label would be wrong silently, because tests use recorded responses; accepted, as WMO codes are an international standard. **If a second WMO-based provider is added**, promote the table to a shared `WmoCode` enum. |
| 14 | When location search runs | Every keystroke · on Enter only · **live with a debounce, from 3 characters, results cached** | **Debounced live search from 3 characters, cached by the lower-cased, trimmed text** | Open-Meteo has no list of places, only search, so every search is an API call. Enter alone would be the most economical, but the aim is the best experience for the visitor while being savvy with requests. The debounce waits for a pause in typing, the 3-character minimum skips searches that match almost everything, and the cache answers repeated searches without calling the API. The search cache already existed in `CachedWeatherProvider`. | A slow typist can trigger 3 or 4 searches for one place. Place names shorter than 3 characters can't be searched. No metrics yet on how many calls searches really cost: counting outgoing calls is the first thing to add at scale. |
| 15 | Search limits | No limits · limit every search · **limit only searches that reach Open-Meteo** | **3 to 100 characters; 10 searches a minute per visitor, counting only cache misses**, enforced by a `RateLimitedWeatherProvider` decorator placed *inside* the cache | The limit protects the API allowance (about 10,000 calls a day on the free tier), so searches the cache answers shouldn't count against anyone. The cache is the only layer that knows hit from miss, but it doesn't know who the visitor is, so the limit is its own decorator wrapped inside the cache: everything that reaches it is a miss. Each layer keeps one job. 100 characters covers the longest real place names (58 for the Welsh village, 85 for the New Zealand hill) and stops pasted essays. When the limit is hit, a small notice says exactly how many seconds to wait, and the last results stay on screen. | With no logins, visitors are identified by IP. Everyone behind one office or mobile-network address shares one limit. **Behind a proxy or load balancer**, every visitor would look like the proxy; trusted proxies must then be set to that proxy only, so `X-Forwarded-For` can't be faked. Not needed until it's deployed. |
| 16 | How the chosen place reaches the other components | A Livewire event only · the URL only · **both** | **The coordinates go in the URL (`#[Url]`), and a Livewire event tells the other components straight away** | The URL makes a place shareable and bookmarkable, and it survives a refresh; an event alone only lives for that page visit. The event updates every component without a reload. The design (v4) put the place *name* in the URL; coordinates are used instead, because a name is ambiguous (Paris, France or Paris, Texas) and would need a fresh search on every load. | Coordinates make a less readable URL than a place name. |
| 17 | What a visitor sees before choosing a place | A default city · an empty "search for a city" prompt · the browser's location · a location guessed from the visitor's IP | **London by default** | From a product view, the visitor's own location would be best, because it saves a search. But the browser's location needs a permission pop-up and a fallback for anyone who says no, gives coordinates with no place name (Open-Meteo has no reverse geocoding), and its precise coordinates would give every visitor their own cache entry unless rounded. A location from the IP needs no pop-up, but it is often wrong (mobile networks, VPNs, offices), needs a third-party service or a GeoLite2 database kept up to date, depends on the real visitor IP behind proxies, and returns nothing on a private IP in development. A default city is simple, and because forecasts are cached per place, everyone landing on London shares one forecast: at most one call every few minutes however many visitors arrive, so it stays warm rather than stale. | Visitors outside London first see weather for somewhere they're not, and need one search. A "use my location" button is the natural next step. |
| 18 | How forecast components share the chosen place | A trait each component uses · a base class each extends · one parent component that owns the place and forecast and passes it to plain Blade components | **A `WithChosenLocation` trait** | The hourly strip needs exactly what current conditions has: the place from the URL, the London fallback, the range check, the `location-changed` listener and the forecast fetch, and the 10-day list and detail tiles will need it too. Decision 12 says to extract shared code once a second place uses it. A trait keeps each component an independent Livewire widget, and Livewire supports URL properties, event listeners and hooks on traits. Start with the trait and see how far it goes. | Each component polls and fetches on its own: the cache saves the API calls, but not the extra round trips each interval, and sections can briefly disagree after a refresh. **If that becomes a problem**, one parent component owning a single fetch and poll is the next step. |

## Revisions

Where a decision changed, this records the original thought, what changed our mind, the change, and why. Newest first.

### Settings got explicit limits

- **Original thought:** moving the result count, forecast days and forecast hours from constants into config (decision 9) was a like-for-like change.
- **Realisation:** constants carried guarantees for free: always 12 hours, never 0. As settings they could be anything, and a re-review that probed bad values found two crashes in code with 100% line coverage. `WEATHER_FORECAST_HOURS=2` crashed the pressure trend, which reads 3 hours ahead, because one number meant both "hours to fetch" and "hours to show". A value of 0 (or a typo, which `(int)` turns into 0) crashed the fake provider, because PHP's `range(0, -1)` counts backwards to `[0, -1]`.
- **Change:** the adapter fetches at least 4 hours and shows the configured number. The three settings are checked when the weather service is built: any value below 1 fails fast with a message naming the `.env` variable. Clamping was considered and rejected for settings, because it would silently hide a typo. Clamping is kept for visitor input.
- **Why:** a mistake in settings should be loud and fixed once, at setup. Coverage shows which lines ran, not which inputs were tried, so the guarantees had to become explicit.

### Enums left the cache allow-list

- **Original thought:** every class stored in the cache had to be on Laravel's unserialize allow-list, including the `Condition` and `PressureTrend` enums.
- **Realisation:** a re-check removed each entry in turn to see the file-cache test fail. Removing the enums didn't fail it. PHP's `unserialize` allow-list doesn't apply to enums at all: they can't carry the magic methods that make unsafe unserialize dangerous, so PHP always lets them through.
- **Change:** `Condition` and `PressureTrend` were removed from `serializable_classes`. The list now holds only our five data classes and Carbon.
- **Why:** the entries did nothing but suggested protection that wasn't there. The list now says exactly what it protects, and the test still fails if a data class is missing.

### Forecast sizes moved into config (decision 9, `4a05116`, `8e996d8`)

- **Original thought:** the search result count (5) and forecast days (7) were named constants in the Open-Meteo adapter, to move into config only when a second adapter arrived.
- **Realisation:** the design asked for a 10-day list and a 12-hour strip, and the fake provider became that second adapter, needing the same numbers.
- **Change:** forecast days went from 7 to 10. Result count, forecast days and forecast hours now live in `config/weather.php` with `.env` overrides, and both adapters read them. The HTTP timeout stays a constant, because only Open-Meteo uses it.
- **Why:** decision 9's own trigger was met; one source for each number (DRY).

### Unknown weather codes no longer fail the page (decision 13, `35f7bb4`)

- **Original thought:** an unknown WMO code should throw `WeatherUnavailable`, so the page shows a friendly error instead of crashing.
- **Realisation:** that was safe while only the current conditions were read. Extending the forecast meant 23 codes per request (1 current, 12 hourly, 10 daily), so one unfamiliar code in any slot would blank the whole page.
- **Change:** an unknown code becomes `Condition::Unknown` ("Unknown conditions", no weather icon) and logs a warning naming the code.
- **Why:** a single odd slot shouldn't take the page down, and the warning tells us to add the code. Falling back to `Cloudy` was rejected because it invents weather.

### Mainly clear shows a sun (`4a05116`)

- **Original thought:** WMO codes 1 and 2 both mapped to `PartlyCloudy`.
- **Realisation:** the design (v4) maps code 1, "Mainly clear", to the sun icon and code 2 to the cloud.
- **Change:** code 1 now maps to `Clear`, with its own label "Mainly clear".
- **Why:** to match the agreed design; the label still says it isn't fully clear.

### One Livewire component became five organisms (decision 6 → decision 12)

- **Original thought:** one Livewire component for the whole screen (decision 6), because it was one screen and the logic sat behind the interface.
- **Realisation:** the brief asks for Tailwind and Livewire "for any components", and the agreed design splits the page into a top bar, current conditions, hourly, details and a 10-day list, sharing units and location through events.
- **Change:** five Livewire organisms built with DRY-driven atomic design: atoms and molecules as stateless Blade components, extracted only when used twice or holding logic.
- **Why:** it matches the design and the brief, and gives each component one job, without splitting for ceremony.

### The refresh lock now expires (`db1d576`)

- **Original thought:** `Cache::flexible` with its defaults was enough to stop the stampede.
- **Realisation:** a re-review found that Laravel's default refresh lock never expires. A refresh killed mid-flight would leave the lock behind and stop background refreshes for that location.
- **Change:** the lock expires after 10 seconds, longer than the adapter's 5-second timeout.
- **Why:** an orphaned lock now clears itself.

### Presentation left the Condition enum (`d04ecb2`)

- **Original thought:** `Condition::icon()` returned an emoji for each condition.
- **Realisation:** that put display logic in the domain, and the agreed design uses SVG icons with their own colours and no emoji.
- **Change:** `icon()` was removed. Icons move to a Blade component with the page.
- **Why:** the domain says what the weather is, not how it's drawn (single responsibility).

### Sail ports are bound to localhost (`f0345eb`)

- **Original thought:** Sail publishing ports 80 and 5173 to the local network was accepted as dev-only (decision 10).
- **Realisation:** on shared wifi anyone nearby could open the dev app, and the fix is one line per port on every operating system.
- **Change:** both ports bind to `127.0.0.1`.
- **Why:** the risk was cheap to remove, so it was no longer worth accepting.

### Jitter and backoff gave way to stale-while-revalidate (decision 11, `4062184`)

- **Original thought:** stave off the cache stampede with a random timer and retries with exponential backoff.
- **Realisation:** jitter only spreads load, and retries multiply upstream calls during a stampede. Neither stops many requests refreshing the same entry at once.
- **Change:** forecasts use `Cache::flexible`: stale data is served while one request refreshes it under a lock. Jitter and backoff were not built.
- **Why:** it addresses the actual cause in about two lines.

### The HTTP-error tests now prove something (`7751ad9`)

- **Original thought:** fake 400/429/500/503 responses with empty bodies and expect `WeatherUnavailable`.
- **Realisation:** those tests still passed with `->throw()` deleted, because the empty-body check caught the responses instead. They weren't testing the error handling.
- **Change:** the fake errors carry a realistic Open-Meteo error body. With `->throw()` removed, all four now fail.
- **Why:** a test that can't fail proves nothing.

### Adapter URLs moved into `.env` (decision 9, `b2afe71`)

- **Original thought:** the Open-Meteo URLs were private constants in the adapter.
- **Realisation:** URLs are environment details. They differ for a mock server, a proxy or a load test.
- **Change:** they come from `.env` through `config/weather.php`, injected with `#[Config]`. The result count, forecast days and timeout stayed as named constants.
- **Why:** environment settings belong in the environment. The numbers don't vary between environments, so config plumbing for them would be YAGNI until a second adapter arrives.

### The cache decorator was adopted after all (decision 6)

- **Original thought:** a `CachedWeatherProvider` decorator was an extra layer to skip, in the name of simplicity.
- **Realisation:** once switching providers became a requirement, the alternative was copying caching into every adapter.
- **Change:** caching lives in one decorator that wraps whichever provider is configured.
- **Why:** caching is written once (DRY), and each class has one job.

## Constraints & context

- **Guiding principle: as simple as possible.** More features mean more code, and all of it has to be checked, understood and defended. Where options tie, take the one with less code.

- Timebox: brief allows ~two evenings; **actual: one day (2026-12-15)**.
- Git: a clean, readable commit history. Small local commits after each logical step, using [Conventional Commits](https://www.conventionalcommits.org/). Nothing is pushed without explicit approval.
- Required stack: Laravel; Tailwind + Livewire recommended; PHPUnit or Pest for tests.
- Submission: public GitHub repo (commit as you go), a .zip export, and a README with install/run instructions.
- Starting point (2026-12-15): empty directory with no git repo. PHP/Composer not installed; Node 24 available.
