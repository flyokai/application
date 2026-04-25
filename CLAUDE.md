# flyokai/application

> User docs → [`README.md`](README.md) · Agent quick-ref → [`CLAUDE.md`](CLAUDE.md) · Agent deep dive → [`AGENTS.md`](AGENTS.md)

Main application framework: bootstrap lifecycle, HTTP server (AMPHP), CLI (Symfony Console), DB connection pooling, ACL, DI configuration.

See [AGENTS.md](AGENTS.md) for detailed module knowledge.

## Quick Reference

- **Bootstrap entry**: `bootstrap.php` registers via `Registry::addModule()`
- **DI configs**: `config/diconfig*.php` — one per ApplicationType + base
- **HTTP flow**: AMPHP Server → Router → HandlerGuard → Controller → Response
- **DB default**: `AsyncMysqliConnectionPool` (configurable via DI alias)
- **CLI base class**: `Console\AbstractCommand`
- **Config access**: `ConfigPile::get('path/to/key')`
