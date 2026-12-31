# Changelog — `flyokai/application`

> User docs → [`README.md`](README.md) · Agent quick-ref → [`CLAUDE.md`](CLAUDE.md) · Agent deep dive → [`AGENTS.md`](AGENTS.md)

All notable changes to this package will be documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html) once 1.0 is tagged.

> Until 1.0, the only Composer constraint that resolves is `dev-dev`.

## [Unreleased]

### Fixed
- Require `amphp/http-server` ^3.4.8, which closes the client when the HTTP/1.x driver
  finishes (amphp/http-server#397). Older versions could leak descriptors and pin a
  worker at 100% CPU. The patch previously shipped in `patches/` for this is removed.
- Require `amphp/byte-stream` ^2.1.3, which fails writes to a dead peer instead of
  retrying forever (amphp/byte-stream#116). Its patch is removed too, and `patches/`
  with it.

### Added
- Initial public-style README and FORK notes (where applicable).
- Doc-contract header on every doc file.

### Changed
- Author email in `composer.json` updated to `sergey@flyokai.com`.
- Copyright in `LICENSE` updated to `Flyokai <sergey@flyokai.com>`.
