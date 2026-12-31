# Changelog — `flyokai/application`

> User docs → [`README.md`](README.md) · Agent quick-ref → [`CLAUDE.md`](CLAUDE.md) · Agent deep dive → [`AGENTS.md`](AGENTS.md)

All notable changes to this package will be documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html) once 1.0 is tagged.

> Until 1.0, the only Composer constraint that resolves is `dev-dev`.

## [Unreleased]

### Fixed
- Ship `patches/amphp-http-server-close-client-on-driver-return.patch`, which makes
  `Amp\Http\Server\SocketHttpServer::handleClient()` close the client when the HTTP
  driver returns normally. Without it, a peer that RSTs a connection sitting idle in
  HTTP/1.1 keep-alive leaves the socket unclosed forever; if a write was still queued
  the writability watcher stays enabled and retries a failing write at roughly 30k
  EPIPE writes/sec, per descriptor, indefinitely. Observed in production as two
  cluster workers pinned at 100% CPU for 19 days. See `patches/README.md` for wiring.

### Added
- Initial public-style README and FORK notes (where applicable).
- Doc-contract header on every doc file.

### Changed
- Author email in `composer.json` updated to `sergey@flyokai.com`.
- Copyright in `LICENSE` updated to `Flyokai <sergey@flyokai.com>`.
