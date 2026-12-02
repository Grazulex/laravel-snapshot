# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [v2.6.0] - 2026-12-02

### Security

- Hidden attributes (and decrypted `encrypted` casts) are no longer copied into the `original` section of snapshots. See [GHSA-pmhg-vfjq-jjw7](https://github.com/Grazulex/laravel-snapshot/security/advisories/GHSA-pmhg-vfjq-jjw7).
- Values printed in the HTML report are escaped. See [GHSA-6m3w-h7xf-4jfv](https://github.com/Grazulex/laravel-snapshot/security/advisories/GHSA-6m3w-h7xf-4jfv).
- CSV report fields are quoted and formula prefixes are neutralised.
- `FileStorage` keeps labels inside the snapshot directory (empty, `.`, `..`, `/`, `\` and NUL are refused).

### Upgrade notes

- Existing snapshots are not rewritten: purge them and rotate any secret they may contain.
