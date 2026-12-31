# flyokai/application

> User docs → [`README.md`](README.md) · Agent quick-ref → [`CLAUDE.md`](CLAUDE.md) · Agent deep dive → [`AGENTS.md`](AGENTS.md)

Main application framework module providing bootstrap lifecycle, HTTP server, CLI integration, database connection pooling, ACL, and DI configuration.

## Key Abstractions

### ApplicationType Enum
`Application\ApplicationType` — defines app modes: Setup, Cluster, Worker, Task, Web, Cli. Each type controls which module bootstraps are loaded. Uses separator ":" for name building: `{baseName}:{typeValue}`.

### Bootstrap Lifecycle
1. `Bootstrap\Registry::addModule()` — called during composer autoload to register modules with ordering (`before`, `after`, `depends`)
2. `Bootstrap\RootBootstrap` — main orchestrator, two-phase initialization:
   - **Init phase**: calls `init()` on each `ModuleBootstrap` — loads DI config files
   - **Bootstrap phase**: builds Amp Injector Application, calls `bootstrap()` on each module
3. Module bootstrap types are marker interfaces in `Bootstrap\Type\`: Base, Web, Cli, Cluster, Worker, Setup, Task
4. `Application\ApplicationBootstrap` uses `CompositionBootstrap` trait to conditionally load type-specific sub-bootstraps

### DI Configuration
- Config files: `config/diconfig.php` (base), `diconfig_web.php`, `diconfig_cli.php`, `diconfig_cluster.php`, `diconfig_worker.php`, `diconfig_setup.php`
- `Di\DiConfig` manages four types: arguments, definitions, runtimeDefinitions, aliases
- Helper functions: `singleton()`, `object()`, `value()`, `injectableFactory()`, `compositionFactory()`, `compositionItem()`, `names()`, `types()`, `runtimeTypes()`
- `ClassArguments` handles property/constructor argument merging with conflict detection

### HTTP Server
- `Http\ServerRunnerImpl` — lifecycle: None → Starting → Started → Stopping → Stopped
- `Http\ServerBuilderImpl` — creates `Amp\Http\Server\SocketHttpServer`, manages socket addresses
- `Http\RouterBuilderImpl` — wraps `Amp\Http\Server\Router`, auto-wraps routes with `HandlerGuard`
- `Http\HandlerGuardImpl` — checks `Authorization.isAllowed()` before delegating; skips for `GuestHandler`
- Flow: AMPHP HTTP Server → Router → HandlerGuard (auth) → Controller → JSON Response

### Database Connection Pooling
- `DB\ConnectionPool` interface with implementations:
  - `AmpConnectionPool` — native AMPHP MySQL (primary, non-blocking)
  - `AsyncPdoConnectionPool` — PDO via amphp/parallel worker pools
  - `AsyncMysqliConnectionPool` — MySQLi via worker pools (DEFAULT)
  - `TwoLevelConnectionPool` — hybrid with first/second level pools
- `DB\DefaultConfig` reads from app config: `db/connection/default/{hostname,port,username,password,database,max_connections,worker_limit}`

### Configuration System
- `Application\Config\ConfigPile` — dual-layer: default + local (local overrides)
- Nested path access: `get('db/connection/default/hostname')`
- Loaded via `Laminas\Config\Factory::fromFile()` from `FLYOK_CONFIG_FILE` constant

### ACL System
- `Acl\AclProvider` — lazy singleton building Laminas ACL
- `Acl\Builder` with tuner composition (Resource tuner, DefaultRole tuner)
- `Acl\RoleRepository` interface with `RoleRepositoryImpl`, `RoleRepositoryCached`, `ClusterAclRoleRepository` implementations
- `Acl\RoleManagement` for role create/delete

### CLI/Console
- `Console\AbstractCommand` — base for all commands, uses InputDefinitionBuilder + InputTuner + Execution composition
- `Console\CommandLoader` — lazy-loads commands from DI Composition
- Commands registered via DI: each gets definition:tuner, input:tuner, execution compositions
- Built-in: `http:start/restart/stop`, `acl:role:create/delete`, `ping`

### Cluster & Worker
- `ClusterBootstrap` — coordinator with WatcherMessageProcessor, cached repositories
- `WorkerBootstrap` — extends WebBootstrap (HTTP + worker messaging)
- Workers execute HTTP requests while listening for cluster messages
- Logger detects `Cluster::isWorker()` and routes logs via IPC

### Setup/Installation
- Phases: root → init → prepare → db → finalize (for both install and upgrade)
- `DbStepHelper` factory for package-specific DB steps
- Uses `BootstrapRegistry::compositionSorter()` for DB step ordering

### Setup Command Parameter Architecture

The `install` and `upgrade` commands collect their parameters from **InputDefinition tuners** — composable units registered across packages via DI config. This makes the parameter set extensible: any module can add its own parameters.

#### Two Tuner Types Per Command

Each setup command has two tuner compositions:

1. **InputDefinition tuners** (`command:{install|upgrade}:definition:tuner`) — add `InputOption`s to the Symfony `InputDefinition`. These define *what* parameters exist (name, mode, description, default, validation).
2. **Input tuners** (`command:{install|upgrade}:input:tuner`) — process/validate user input at runtime. These define *how* parameters are collected (required prompts, file validation, auto-generation).

#### DI Registration Pattern

In each package's `config/diconfig_setup.php`:

```php
'command:install:definition:tuner' => [
    'items' => [
        'my-key' => compositionItem(object(MyDefinitionTuner::class)),
    ]
],
'command:install:input:tuner' => [
    'items' => [
        'my-key' => compositionItem(object(MyInputTuner::class)),
    ]
],
```

Items are merged across packages via `DiConfig::merge()`. The `TunerContainer` iterates them in composition order.

#### Discovery: Finding All Parameters

To find all parameters for `install` or `upgrade`:

1. **Find all `diconfig_setup.php` files** that reference `command:install:definition:tuner`
2. **Read the tuner classes** referenced in the `items` — each tuner's `tune()` method calls `$inputDefinition->addOption()` with `RequiredOption` or `FileOption` instances
3. **Constants on the tuner class** name the parameter (e.g., `const DB_HOST = 'db-host'`)

#### Option Types

- **`RequiredOption`** (`Flyokai\SymfonyConsole\InputDefinition\RequiredOption`) — standard option. In interactive mode, prompts if missing. In non-interactive mode (`--no-interaction`), throws if missing and no default.
- **`FileOption`** (`Flyokai\SymfonyConsole\InputDefinition\FileOption`) — extends RequiredOption, adds filesystem validation (`shouldExist`). In non-interactive mode, uses backup/default value silently.

#### Input Handler Types

Input tuners delegate to handlers in `Flyokai\SymfonyConsole\Input\Helper\`:

- **`RequiredOptionHandler::handleOptions()`** — prompts interactively or throws in non-interactive mode
- **`FilesystemOptionHandler::handleFileOptions()`** / `handleDirectoryOptions()` — validates paths, prompts for alternatives interactively
- **Custom logic** (e.g., `CryptTuner`) — checks `$state->input->isInteractive()` directly, may auto-generate values

#### Non-Interactive Mode (`--no-interaction` / `-n`)

- Required options with no default and no value → exception
- Required options with defaults → default used silently
- File/directory options with backup values → backup used silently
- `crypt-key` → auto-generated via `HashImpl::generateKey()`
- Hidden-input options (`db-pass`, `ssl-pass`) → must be passed on command line

### Deployment Lifecycle

**Initial install** uses the original vendor script `vendor/bin/flyok-setup` (→ `bin/flyok-setup` + `bin/flyok-bootstrap.php`). These discover paths relatively from their own `__DIR__`. Run: `vendor/bin/flyok-setup install`

During install, the `DeployAssets` finalize step generates **deployed scripts** from templates in `script/`:
- `flyok-bootstrap.deploy` → deployed `flyok-bootstrap` — hardcoded absolute paths for `FLYOK_BP`, `FLYOK_VENDOR_PATH`, etc.
- `flyok-console.deploy` → deployed `flyok-setup`, `flyok-console`, `flyok-cluster` — hardcoded paths + error handler, UTC timezone, profiler off
- `cluster-worker.deploy` → deployed `cluster-worker`

Placeholder replacement: `$$FLYOK_BP$$`, `$$FLYOK_BOOTSTRAP$$`, `$$FLYOK_APP_TYPE$$`, etc. are resolved from runtime constants at install time.

**Upgrades must use the deployed `flyok-setup`**, not the vendor original, because:
1. Deployed scripts have absolute paths baked in (environment-specific)
2. They include production bootstrapping (error handler, profiler, timezone)
3. `DeployAssets` is NOT `Repeatable` — it only runs during install, so upgrade assumes deployed scripts already exist

## Extension Points

- **Routes**: In `TypeWeb` bootstrap, get `httpRouterBuilder:default` and call `addRoute()`
- **CLI commands**: Register in DI config `cli:command:loader` commands composition
- **DB pools**: Implement `ConnectionPool`, configure alias
- **ACL**: Add tuner to ACL builder composition
- **Setup steps**: Call `addSetupDbPackageStep()` in setup DI config
- **Setup parameters**: Add items to `command:install:definition:tuner` and `command:install:input:tuner` in `diconfig_setup.php`
- **Repositories**: Register in `RepositoryContainer` compositions

## Gotchas

- **Two-phase bootstrap**: DI config files cannot access the container (it doesn't exist during init phase). Use `RootBootstrap` methods only.
- **ServerRunnerImpl injection timing**: Do NOT DI-inject until after app startup — injecting during bootstrap starts the server prematurely.
- **Config file paths**: Must be absolute in `addDiConfigFile()`.
- **Aliases are one-way**: `InterfaceA => ImplB` means requesting InterfaceA yields ImplB, not vice versa.
- **No blocking in handlers**: HTTP handlers must use `Amp\delay()` not `sleep()`.
- **Module ordering**: `Registry::compositionSorter()` uses topological sort with `before/after/depends`. Circular deps throw.
- **Composition ordering**: Setup DB steps use special composition sorter respecting module load order.
