<?php

namespace Flyokai\Application\Console\Command\Http;

use Amp\Injector\Application;
use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use Amp\Injector\Provider\SingletonProvider;
use Amp\Socket;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\ApplicationCore\Application\ApplicationType;
use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\Application\Application\ConfigPath;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Bootstrap\Registry as BootstrapRegistry;
use Flyokai\Application\Bootstrap\RootBootstrap;
use Flyokai\Application\Di\DiException;
use Flyokai\Application\Http\ServerRunner;
use Flyokai\Application\Http\ServerRunner\Config as ServerRunnerConfig;
use Flyokai\DataMate\Helper\SelfFactory;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Revolt\EventLoop;
use Revolt\EventLoop\UnsupportedFeatureException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use function Amp\trapSignal;

class ServerStart extends Command
{
    use SelfFactory;
    public function __construct(
        protected AppConfig $appConfig,
        ?string $name = null
    )
    {
        parent::__construct($name);
    }

    protected function configure()
    {
        $this->setName('http:start');
        $this
            ->addOption(
                'pid-file',
                'p',
                InputOption::VALUE_OPTIONAL,
                'File which holds http server PID',
            )
            ->addArgument(
                'address',
                InputArgument::IS_ARRAY | InputArgument::REQUIRED,
                'http server addresses to bind in format [host]:[port] or unix socket file'
            )
        ;
        $this->setHelp("Example: http:start '0.0.0.0:1339' '[::]:1339'");
    }

    /**
     * @throws ContainerExceptionInterface
     * @throws UnsupportedFeatureException
     * @throws \Throwable
     * @throws LifecycleException
     * @throws NotFoundExceptionInterface
     * @throws BootstrapException
     * @throws InjectionException
     * @throws DiException
     * @throws CircularDependencyException
     * @throws \ReflectionException
     * @throws ElementNotFoundException
     * @throws MappingError
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $rootBootstrap = new RootBootstrap(
            ApplicationType::Web,
            'web',
            BootstrapRegistry::modules(),
        );

        $application = $rootBootstrap->bootstrapApplication();

        $application->start();

        if ($pidFile = $input->getOption("pid-file")) {
            if (!file_put_contents($pidFile, getmypid())) {
                throw new \InvalidArgumentException("PID file $pidFile is not writable.");
            }
            $pidFilePath = realpath($pidFile);
            register_shutdown_function(static fn () => $pidFilePath && @unlink($pidFilePath));
        }

        $container = $application->getContainer();

        /** @var ServerRunnerConfig $serverRunnerConfig */
        $serverRunnerConfig = $container->get('httpServerRunner:config:default');

        $serverBuilder = $serverRunnerConfig->getState()->getServerBuilder();

        $context = $this->createSocketBindContext();
        foreach ($input->getArgument('address') as $address) {
            $serverBuilder->addAddress($address, $context);
        }

        /** @var SingletonProvider $serverRunnerProvider */
        $serverRunnerProvider = $container->getProvider('httpServerRunner:default');
        /** @var ServerRunner $serverRunner */
        $serverRunner = $container->get('httpServerRunner:default');

        $serverRunner->tuneConfig(...$serverRunnerConfig->getState()->children());
        $serverRunner->start();
        $serverRunnerProvider->onStop($serverRunner->stop(...));

        $stopHandler = function (string $watcherId, int $signalNumber) use ($serverRunner, $application): void {
            $this->stopHandler($watcherId, $signalNumber, $serverRunner, $application);
        };

        foreach ($this->getStopSignalList() as $signo) {
            EventLoop::unreference(EventLoop::onSignal($signo, $stopHandler));
        }

        $restartHandler = function (string $watcherId, int $signalNumber) use ($serverRunner): void {
            $this->restartHandler($watcherId, $signalNumber, $serverRunner);
        };

        foreach ($this->getRestartSignalList() as $signo) {
            EventLoop::unreference(EventLoop::onSignal($signo, $restartHandler));
        }

        $signal = trapSignal($this->getStopSignalList());

        return \Symfony\Component\Console\Command\Command::SUCCESS;
    }

    private function createSocketBindContext(): Socket\BindContext
    {
        $context = (new Socket\BindContext);
        if (($sslCertPath = $this->appConfig->get(ConfigPath::SSL_CERT))) {
            if (empty($sslPass = $this->appConfig->get(ConfigPath::SSL_PASS))) {
                $sslPass = null;
            }
            if (empty($sslKeyPath = $this->appConfig->get(ConfigPath::SSL_KEY))) {
                $sslKeyPath = null;
            }
            $cert = new Socket\Certificate($sslCertPath, $sslKeyPath, $sslPass);
            $context = $context->withTlsContext((new Socket\ServerTlsContext)
                ->withDefaultCertificate($cert));
        }
        return $context;
    }

    protected function restartHandler(
        string $watcherId,
        int $signalNumber,
        ServerRunner $runner
    ): void {
        EventLoop::disable($watcherId);
        $runner->restart();
        EventLoop::enable($watcherId);
    }

    protected function stopHandler(
        string $watcherId,
        int $signalNumber,
        ServerRunner $runner,
        Application $application,
    ): void {
        EventLoop::cancel($watcherId);
        $application->stop();
    }

    /**
     * @return int[]
     */
    protected function getRestartSignalList(): array
    {
        return [
            defined('SIGUSR1') ? \SIGUSR1 : 10
        ];
    }

    /**
     * @return int[]
     */
    protected function getStopSignalList(): array
    {
        return [
            \defined('SIGHUP') ? \SIGHUP : 1,
            \defined('SIGINT') ? \SIGINT : 2,
            \defined('SIGQUIT') ? \SIGQUIT : 3,
            \defined('SIGTERM') ? \SIGTERM : 15,
        ];
    }
}
