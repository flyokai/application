<?php

namespace Flyokai\Application\Http;

use League\Uri\Uri;
use Flyokai\ApplicationCore\Application\Config as AppConfig;
use Flyokai\ApplicationCore\Application\Config\ConfigPile as AppConfigPile;
use Flyokai\Application\Application\ConfigPath;
use Flyokai\SymfonyConsole\Input\Helper\HttpUrlValidator;

class UrlBuilder
{
    protected ?Uri $baseUrl = null;
    /**
     * @param AppConfigPile $appConfig
     */
    public function __construct(
        protected AppConfig $appConfig
    )
    {
    }

    protected string $path = '';
    public function setPath(string $path): self
    {
        $this->path = $path;
        return $this;
    }

    protected string $query = '';
    public function setQuery(string $query): self
    {
        $this->query = $query;
        return $this;
    }

    protected string $fragment = '';
    public function setFragment(string $fragment): UrlBuilder
    {
        $this->fragment = $fragment;
        return $this;
    }

    public function build(): Uri
    {
        $url = $this->baseUrl();
        if ($this->path) {
            $basePath = trim($url->getPath(), '/');
            $myPath = trim($this->path, '/');
            $path = $basePath.'/'.$myPath;
            $path = trim($path, '/');
            $url = $url->withPath($path ? '/'.$path.'/' : '/');
        }
        if ($this->query) {
            $url = $url->withQuery($this->query);
        }
        if ($this->fragment) {
            $url = $url->withFragment($this->fragment);
        }
        return $url;
    }

    protected function baseUrl(): Uri
    {
        if (null === $this->baseUrl) {
            $baseUrl = $this->appConfig->get(ConfigPath::BASE_URL);
            $validator = new HttpUrlValidator(true);
            $baseUrl = $validator->validate($baseUrl);
            $this->baseUrl = Uri::new($baseUrl);
        }
        return $this->baseUrl;
    }

}
