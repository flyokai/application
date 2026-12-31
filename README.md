# flyokai/application

> User docs → [`README.md`](README.md) · Agent quick-ref → [`CLAUDE.md`](CLAUDE.md) · Agent deep dive → [`AGENTS.md`](AGENTS.md)

> The Flyokai application framework — bootstrap lifecycle, AMPHP HTTP server, async CLI, DB connection pools, ACL, and DI configuration.

This is the heart of Flyokai. It defines the lifecycle every module participates in, the application types (Web, Cli, Worker, Cluster, Setup, Task) that scope which modules load, and the DI plumbing that turns `config/diconfig*.php` files across packages into a live container.

## Features

- **Bootstrap lifecycle** — Registry → RootBootstrap → init → build → bootstrap
- **`ApplicationType` enum** — Setup, Cluster, Worker, Task, Web, Cli
- **HTTP server** — AMPHP `SocketHttpServer` + `Router` + `HandlerGuard` chain
- **CLI** — async-friendly `AbstractCommand` and lazy `CommandLoader`
- **Connection pools** — `AmpConnectionPool`, `AsyncPdoConnectionPool`, `AsyncMysqliConnectionPool` (default), `TwoLevelConnectionPool`
- **ACL** — Laminas-based, with tunable Resource and Role compositions and a cluster-aware role repository
- **`ConfigPile`** — dual-layer (default + local) config with path-based access
- **Cluster + Worker** — multi-process coordination via watcher messages
- **Setup framework** — Repeatable steps, parameter tuners, deploy-asset templating

## Installation

```bash
composer require flyokai/application
```

## Application types

| Type | Purpose |
|------|---------|
| `Setup` | First-install / upgrade CLI commands |
| `Cluster` | Coordinator process; manages workers |
| `Worker` | Worker process; serves HTTP and listens for cluster messages (extends Web) |
| `Task` | One-off background tasks |
| `Web` | Plain HTTP server (no cluster) |
| `Cli` | Console commands |

The active type is passed to `RootBootstrap`; module bootstraps marked with the matching `Bootstrap\Type\*` interface are loaded.

## Bootstrap lifecycle

1. `Bootstrap\Registry::addModule($name, $bootstrapClass, before|after|depends)` is called from each module's `bootstrap.php` (autoloaded).
2. `Bootstrap\RootBootstrap` is instantiated with an `ApplicationType`.
3. **Init phase** — every matching module's `init()` runs and registers DI config files via `addDiConfigFile()`.
4. **Build phase** — the AMPHP Injector `Application` is built from the merged definitions.
5. **Bootstrap phase** — every matching module's `bootstrap()` runs against the live container.

## DI configuration

Each module ships `config/diconfig.php` (always loaded) and per-type files (`diconfig_web.php`, `diconfig_cli.php`, `diconfig_cluster.php`, `diconfig_worker.php`, `diconfig_setup.php`).

A diconfig file returns an array with four kinds of entries:

```php
return [
    'arguments'         => [...],
    'definitions'       => [...],
    'runtimeDefinitions'=> [...],
    'aliases'           => [...],
];
```

Helpers exposed in this package:

- `singleton()`, `object()`, `value()`, `factory()`, `injectableFactory()`
- `compositionFactory()`, `compositionItem()`
- `names()`, `types()`, `runtimeTypes()`

See [`docs/dependency-injection.md`](https://docs.flyokai.com/dependency-injection/) in `flyokai/flyokai` for the full diconfig structure, build flow, and arguments-merging rules.

## HTTP flow

```
AMPHP SocketHttpServer → Router → HandlerGuard (Authorization) → Controller → JSON Response
```

- `Http\ServerBuilderImpl` — builds the AMPHP server with socket addresses
- `Http\RouterBuilderImpl` — wraps every route with `HandlerGuard`
- `Http\HandlerGuardImpl` — calls `Authorization::isAllowed()` before delegating; skips for `GuestHandler`
- `Http\ServerRunnerImpl` — manages lifecycle (None → Starting → Started → Stopping → Stopped)

Adding a route from a module:

```php
// In Bootstrap\TypeWeb\WebBootstrap
public function bootstrap(): void
{
    $routerBuilder = $this->container->get('httpRouterBuilder:default');
    $routerBuilder->addRoute('GET', '/api/users/{id}', $this->container->get(GetUser::class));
}
```

## Database

`DB\ConnectionPool` is the factory contract; concrete pools:

- `AmpConnectionPool` — native AMPHP MySQL
- `AsyncPdoConnectionPool` — PDO via `amphp/parallel` worker pool
- `AsyncMysqliConnectionPool` — MySQLi via worker pools (**default**)
- `TwoLevelConnectionPool` — hybrid first/second-level pools

Configuration (`local.config.php`):

```php
return [
    'db' => [
        'connection' => [
            'default' => [
                'hostname'        => 'localhost',
                'port'            => 3306,
                'username'        => 'app',
                'password'        => 'secret',
                'database'        => 'app',
                'max_connections' => 32,
                'worker_limit'    => 32,
            ],
        ],
    ],
];
```

`DB\DefaultConfig` reads these via `ConfigPile::get('db/connection/default/...')`.

Switch to a different pool by overriding the alias in `diconfig.php`.

## CLI

```php
use Flyokai\ApplicationCore\Console\AbstractCommand;

final class HelloCommand extends AbstractCommand
{
    public static function getDefaultName(): string { return 'hello'; }

    protected function configure(): void
    {
        $this->setDescription('Says hi');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Hi!');
        return 0;
    }
}
```

Register via the `cli:command:loader` composition in your module's `diconfig_cli.php`. The `Console\CommandLoader` lazily resolves commands from DI — none are instantiated until invoked.

Built-in: `http:start`, `http:restart`, `http:stop`, `acl:role:create`, `acl:role:delete`, `ping`.

## ACL

`Acl\AclProvider` lazily builds a Laminas ACL. Modules contribute resources and default roles via tuner compositions (`acl:resource:tuner`, `acl:default-role:tuner`). The `RoleRepository` interface has three implementations: plain `RoleRepositoryImpl`, `RoleRepositoryCached`, and `ClusterAclRoleRepository` for cluster mode.

## ConfigPile

```php
$pile = $container->get(ConfigPile::class);
$pile->get('db/connection/default/hostname');     // path-based access
$pile->get('app/feature/x', default: false);
```

Two layers — default (shipped with the package) and local (user-supplied). Local overrides default. Loaded via `Laminas\Config\Factory::fromFile()` from `FLYOK_CONFIG_FILE`.

## Setup framework

The `install` and `upgrade` commands collect their parameters from **InputDefinition tuners** — composable units registered across packages. This makes the parameter set extensible: any module can add its own.

Per command, two tuner compositions are merged:

1. **`command:{install|upgrade}:definition:tuner`** — adds `InputOption`s (defines what parameters exist).
2. **`command:{install|upgrade}:input:tuner`** — processes/validates user input at runtime.

Register from a module's `diconfig_setup.php`:

```php
'command:install:definition:tuner' => [
    'items' => [
        'my-key' => compositionItem(object(MyDefinitionTuner::class)),
    ],
],
'command:install:input:tuner' => [
    'items' => [
        'my-key' => compositionItem(object(MyInputTuner::class)),
    ],
],
```

Setup phases: `root → init → prepare → db → finalize` (for both install and upgrade). Add DB steps via `addSetupDbPackageStep()`.

### Deployment lifecycle

Initial install uses the **vendor** scripts: `vendor/bin/flyok-setup`. During install, the `DeployAssets` finalize step generates **deployed** scripts from templates in `script/`:

| Template | Deployed |
|----------|---------|
| `flyok-bootstrap.deploy` | `bin/flyok-bootstrap` (hardcoded paths for `FLYOK_BP`, `FLYOK_VENDOR_PATH`, …) |
| `flyok-console.deploy` | `bin/flyok-setup`, `bin/flyok-console`, `bin/flyok-cluster` |
| `cluster-worker.deploy` | `bin/cluster-worker` |

**Upgrades must use the deployed `bin/flyok-setup`**, not the vendor original — the deployed scripts have absolute paths and the `DeployAssets` step is not `Repeatable`.

## Cluster & worker

- `ClusterBootstrap` — coordinator with `WatcherMessageProcessor` and cached repositories
- `WorkerBootstrap` — extends `WebBootstrap`; serves HTTP while listening for cluster messages
- The logger detects `Cluster::isWorker()` and routes logs through IPC

## Extension points (cheatsheet)

| What | Where |
|------|-------|
| HTTP routes | `httpRouterBuilder:default` (composition `addRoute()`) |
| CLI commands | `cli:command:loader` composition |
| DB pool | implement `ConnectionPool`, override the alias |
| ACL resources/roles | `acl:resource:tuner`, `acl:default-role:tuner` compositions |
| Setup steps | `addSetupDbPackageStep()` in `diconfig_setup.php` |
| Setup parameters | `command:install:{definition,input}:tuner` |
| Repositories | `RepositoryContainer` compositions |

## Gotchas

- **Two-phase bootstrap** — DI config files cannot access the container; the container does not exist during init. Use `RootBootstrap` methods only.
- **`ServerRunnerImpl` injection timing** — do **not** inject during bootstrap; that would start the server prematurely.
- **Config file paths must be absolute** in `addDiConfigFile()`.
- **Aliases are one-way** — `InterfaceA → ImplB` resolves the interface to the implementation, not the other way.
- **No blocking in HTTP handlers** — use `Amp\delay()` not `sleep()`.
- **Module ordering** — `Registry::compositionSorter()` uses topological sort with `before`/`after`/`depends`. Cycles throw.
- **Setup DB step composition** — uses a special composition sorter that respects module load order.

## See also

- [`flyokai/flyokai`](https://docs.flyokai.com/) — central docs hub & framework metapackage
- [`flyokai/amphp-injector`](https://github.com/flyokai/amphp-injector) — the DI engine
- [`flyokai/composition`](https://github.com/flyokai/composition) — module ordering primitives
- [`flyokai/laminas-db-driver-async`](https://github.com/flyokai/laminas-db-driver-async) — default async DB driver
- [`flyokai/symfony-console`](https://github.com/flyokai/symfony-console) — input definitions / handlers used in setup commands

## License

MIT
