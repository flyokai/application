<?php

namespace Flyokai\Application\Application;

class ConfigPath
{
    public const BASE_URL = 'url/base';
    public const DB_ACTIVE = 'db/connection/active';
    public const DB_PORT = 'db/connection/default/port';
    public const DB_HOST = 'db/connection/default/hostname';
    public const DB_USER = 'db/connection/default/username';
    public const DB_PASS = 'db/connection/default/password';
    public const DB_NAME = 'db/connection/default/database';
    public const DB_POOL_SIZE = 'db/connection/default/max_connections';
    public const DB_WORKER_LIMIT = 'db/connection/default/worker_limit';
    public const CRYPT_KEY = 'crypt/key';
    public const HTTP_ADDRESS = 'http/address/default';
    public const HTTP_TRUSTED_PROXIES = 'http/trusted_proxies';
    public const HTTP_FORWARDED_HEADER_TYPE = 'http/forwarded_header_type';
    public const HTTP_SOCKET = 'http/socket/default';
    public const SSL_CERT = 'ssl/cert';
    public const SSL_KEY = 'ssl/key';
    public const SSL_PASS = 'ssl/pass';
}
