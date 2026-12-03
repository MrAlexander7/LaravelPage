# Flow 3 — IP Lookup Fetch

Archetype strategy: Full-stack application (follow the server-rendered `$clientIp` fallback from `PageController::home` into `pages/home.blade.php`, then trace the progressive `fetch.js` enhancement to `api.ipify.org` and back to `#ip-display`). Diagram: [ip-lookup-fetch.mmd](./ip-lookup-fetch.mmd)

```mermaid
sequenceDiagram
    actor User
    participant Controller as "PageController::home"
    participant HomeView as "pages/home.blade.php"
    participant FetchJS as "public/scripts/fetch.js"
    participant Ipify as "https://api.ipify.org/?format=json"
    participant DOM as "p#ip-display"

    User->>Controller: GET /
    Controller->>HomeView: pass clientIp = request->ip() ?? '127.0.0.1'
    HomeView-->>User: render #ip-display fallback + push fetch.js
    Note over DOM: Initial text: "Ваша IP-адреса: {clientIp}"
    FetchJS->>FetchJS: DOMContentLoaded -> check #ip-display exists
    FetchJS->>Ipify: fetch GET ?format=json
    alt HTTP 2xx and JSON contains data.ip
        Ipify-->>FetchJS: 200 OK JSON {ip}
        FetchJS->>DOM: set textContent = "Ваша IP-адреса: " + data.ip
    else HTTP non-2xx, network error, or missing data.ip
        Ipify-->>FetchJS: error response or rejected promise
        FetchJS->>FetchJS: console.warn(...) and leave fallback intact
        Note over DOM: Server-rendered clientIp remains visible
    end
```

## Trigger

- Visiting `GET /` (`routes/web.php:7`) causes `PageController::home` (`app/Http/Controllers/PageController.php:28-31`) to render `pages/home.blade.php` with `$clientIp`, which pushes `public/scripts/fetch.js` into `@stack('scripts')` (`home.blade.php:132-134`, `layouts/app.blade.php:57`).
- When `DOMContentLoaded` fires (`public/scripts/fetch.js:1`), the listener runs once automatically if `#ip-display` exists (`fetch.js:2-5`).

## Path — [CONFIRMED unless labelled]

1. `PageController::home` (`app/Http/Controllers/PageController.php:29`) resolves `$request->ip() ?? '127.0.0.1'` and passes it as `$clientIp` to `pages/home.blade.php`.
2. `home.blade.php:121-126` renders `<section class="ip-section">` with `<p id="ip-display" class="ip-value">Ваша IP-адреса: {{ $clientIp }}</p>`.
3. `home.blade.php:132-134` pushes `<script src="{{ asset('scripts/fetch.js') }}"></script>` so `layouts/app.blade.php:57` renders it at the bottom of `<body>`.
4. Inside `DOMContentLoaded` (`public/scripts/fetch.js:1-24`), `fetch.js:2-5` queries `document.getElementById('ip-display')` and exits early if missing.
5. `fetch.js:7` calls `fetch('https://api.ipify.org/?format=json')`.
6. The first `.then` (`fetch.js:8-14`) checks `if (!response.ok)` and throws `new Error("HTTP ${response.status}")` before parsing JSON with `response.json()`.
7. The second `.then` (`fetch.js:15-19`) checks `if (data && data.ip)` and updates `ipDisplay.textContent = "Ваша IP-адреса: ${data.ip}"`.
8. Any rejection in the chain enters `.catch` (`fetch.js:20-23`), logging `console.warn('Не вдалося отримати IP-адресу з ipify:', error)` while keeping the server-rendered `$clientIp` text intact.

## Data touched

| Value | Where it is stored | Which flow writes it |
| --- | --- | --- |
| `$clientIp` fallback (`$request->ip() ?? '127.0.0.1'`) | Server-rendered text node inside `#ip-display` (`home.blade.php:125`) | `PageController::home` and Blade SSR |
| Public IP string (`data.ip`) | Client DOM `textContent` of `#ip-display` (`fetch.js:17`) | `public/scripts/fetch.js:17` |

Notice that `ContactMessageService::storeMessage` (`app/Services/ContactMessageService.php:20`) separately records `$request->ip()` on `POST /contact` into `contact_messages.ip_address`; `fetch.js` does not send the Ipify IP to Laravel.

## Failure modes — [CONFIRMED from code, not observed]

| Failure | What the code does | What the user sees |
| --- | --- | --- |
| Offline browser, DNS failure, blocked third-party domain, or CORS rejection | `fetch` rejects; `.catch` logs `console.warn` (`fetch.js:20-23`) without touching `#ip-display` | Server-rendered `"Ваша IP-адреса: {clientIp}"` remains visible |
| Non-2xx HTTP status (for example `502` or `429`) | `if (!response.ok)` throws `Error("HTTP ${status}")` (`fetch.js:9-11`), handled by `.catch` | Server-rendered `$clientIp` remains visible |
| HTTP 200 JSON missing `ip` field | `if (data && data.ip)` evaluates false (`fetch.js:16`); `#ip-display` is not overwritten | Server-rendered `$clientIp` remains visible (no `undefined` interpolation) |
| `fetch.js` loaded on a page without `#ip-display` | `if (!ipDisplay) return;` exits before calling `fetch` (`fetch.js:3-5`) | Silent no-op; no network request or console error |

## What is NOT in this flow

- **Server-side outbound HTTP request to Ipify**: Laravel never queries Ipify; `$clientIp` comes strictly from the incoming HTTP `Request::ip()` (`PageController.php:29`).
- **Retry, timeout, or caching**: `fetch()` uses browser defaults without `AbortController`, retries, or local storage.
- **Air-raid alert widget**: The mismatched `<!-- Блок для повітряної тривоги -->` comment from the static site was removed in the Laravel Blade templates.

## Observations — [INFERRED, not verified at runtime]

- When running locally on `127.0.0.1`, `$clientIp` displays `127.0.0.1` immediately on SSR and upgrades to the visitor's public IPv4/IPv6 address once Ipify responds; when Ipify is offline or blocked in tests, the user still sees a valid IP string rather than an indefinite loading message.

## Where the trace stops

The trace stops at the outbound browser request `GET https://api.ipify.org/?format=json` (`public/scripts/fetch.js:7`). Ipify's service implementation and availability sit outside the repository.
