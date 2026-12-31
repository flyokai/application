<?php

namespace Flyokai\Application\DB;

/**
 * Marker interface — same shape as {@see Config} but bound to the cluster's
 * own MySQL (the "infra" DB that backs `flyok_*` bootstrap tables). See
 * {@see InfraConnectionPool} for the rationale.
 */
interface InfraConfig extends Config
{
}
