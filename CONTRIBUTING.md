# Contributing

Thanks for taking the time to contribute.

## Reporting bugs and ideas

Open an issue. For bugs, include the package version, your Laravel and PHP versions, and a
short snippet that reproduces the problem. If BNM changes its feed format, paste the part of
the response that broke parsing.

## Pull requests

- Branch off `main`.
- Keep the change focused. One concern per pull request.
- Match the existing style. The code is strict-typed and analysed at PHPStan level max.
- Add or update tests. Network calls are faked with `Http::fake()`, so tests never hit BNM.

Before pushing, run the checks:

```bash
composer test       # PHPUnit
composer analyse    # PHPStan
composer format     # Pint
```

CI runs the same checks against Laravel 12 and 13 on PHP 8.3 and 8.4.
