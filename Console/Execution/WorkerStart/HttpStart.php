<?php

namespace Flyokai\Application\Console\Execution\WorkerStart;

use Amp\Http\Server\Middleware\ForwardedHeaderType;
use Amp\Http\Server\Middleware\ForwardedMiddleware;
use Amp\Injector\Container;
use Amp\Injector\InjectionException;
use Amp\Injector\LifecycleException;
use Amp\Injector\Provider\SingletonProvider;
use Amp\Socket;
use CuyZ\Valinor\Mapper\MappingError;
use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\Application\Application\ConfigPath;
use Flyokai\Application\Bootstrap\BootstrapException;
use Flyokai\Application\Console\Execution\SymfonyContext;
use Flyokai\Application\Console\InputDefinition\WorkerStart\BaseTuner as BaseDefinition;
use Flyokai\Application\Di\DiException;
use Flyokai\Application\Http\ServerRunner;
use Flyokai\Application\Http\ServerRunner\Config as ServerRunnerConfig;
use Flyokai\Generic\Execution;
use MJS\TopSort\CircularDependencyException;
use MJS\TopSort\ElementNotFoundException;
use function Flyokai\Application\createForwardedHeaderType;

/**
 * @implements Execution<SymfonyContext>
 */
class HttpStart implements Execution
{
    public function __construct(
        protected AppConfig $appConfig,
        protected Container $container,
    )
    {
    }

    /**
     * @param SymfonyContext $context
     *
     * @throws BootstrapException
     * @throws CircularDependencyException
     * @throws DiException
     * @throws ElementNotFoundException
     * @throws InjectionException
     * @throws LifecycleException
     * @throws MappingError
     * @throws \ReflectionException
     * @throws \Throwable
     */
    public function execute(mixed $context): void
    {
        $this->_execute($context);
    }

    /**
     * @throws CircularDependencyException
     * @throws DiException
     * @throws ElementNotFoundException
     * @throws InjectionException
     * @throws MappingError
     * @throws LifecycleException
     * @throws \ReflectionException
     * @throws \Throwable
     * @throws BootstrapException
     */
    protected function _execute(SymfonyContext $context): void
    {
        $input = $context->input;
        $address = $input->getOption(BaseDefinition::ADDRESS);
        $socket = $input->getOption(BaseDefinition::SOCKET);

        $container = $this->container;

        /** @var ServerRunnerConfig $serverRunnerConfig */
        $serverRunnerConfig = $container->get('httpServerRunner:config:default');

        $serverBuilder = $serverRunnerConfig->getState()->getServerBuilder();

        if ($this->appConfig->get(ConfigPath::HTTP_TRUSTED_PROXIES)) {
            $middleware = $serverBuilder->getState()->getMiddleware();
            $trustedProxies = array_filter(
                explode(',', (string)$this->appConfig->get(ConfigPath::HTTP_TRUSTED_PROXIES))
            );
            $forwardedHeaderTypeVal = (string)$this->appConfig->get(ConfigPath::HTTP_FORWARDED_HEADER_TYPE);
            $forwardedHeaderType = match ($forwardedHeaderTypeVal) {
                '' => ForwardedHeaderType::XForwardedFor,
                default => createForwardedHeaderType($forwardedHeaderTypeVal),
            };
            $middleware[] = new ForwardedMiddleware($forwardedHeaderType, $trustedProxies);
            $serverBuilder->tune(middleware: $middleware);
        }

        $context = $this->createSocketBindContext();
        foreach (array_filter(explode(',', $address)) as $__address) {
            $serverBuilder->addAddress(Socket\InternetAddress::fromString($__address), $context);
        }
        foreach (array_filter(explode(',', $socket)) as $__address) {
            $serverBuilder->addAddress(new Socket\UnixAddress($__address), $context);
        }

        /** @var SingletonProvider $serverRunnerProvider */
        $serverRunnerProvider = $container->getProvider('httpServerRunner:default');
        /** @var ServerRunner $serverRunner */
        $serverRunner = $container->get('httpServerRunner:default');

        $serverRunner->tuneConfig(...$serverRunnerConfig->getState()->children());
        $serverRunner->start();
        $serverRunnerProvider->onStop($serverRunner->stop(...));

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

}
