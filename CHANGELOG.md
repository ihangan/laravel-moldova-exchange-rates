# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.0.0/) and the project uses
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0]

First release.

- Fetch the official BNM exchange-rate XML feed, normalised to MDL per 1 unit,
  with a fallback across non-publishing days.
- Store rates in a `bnm_exchange_rates` table, idempotently per currency and date.
- `bnm:update-rates` command (run now or `--queue` it) and a queued job.
- `Bnm` facade: `rates()`, `rate()`, `convert()`, `date()`, `trends()`.
- Optional auto-scheduling via config.
