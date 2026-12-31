<?php

namespace Flyokai\Application;

use Amp\Http\Server\Middleware\ForwardedHeaderType;
use Amp\Http\Server\Middleware\ForwardedMiddleware;
use Amp\Http\Server\Request;

function createForwardedHeaderType(string|null $value): ForwardedHeaderType
{
    return forwardedHeaderTypeValues()[$value] ?? throw new \ValueError(sprintf(
        'Invalid forwarded header type value "%s" should be one of "%s"',
        $value,
        implode(",", array_keys(forwardedHeaderTypeValues()))
    ));
}

/**
 * @return array<string, ForwardedHeaderType>
 */
function forwardedHeaderTypeValues(): array
{
    static $forwardedHeaderTypeValues;
    return $forwardedHeaderTypeValues ??= array_combine(
        array_map(fn($c) => $c->getHeaderName(), ForwardedHeaderType::cases()),
        ForwardedHeaderType::cases()
    );
}

function getRealRemoteAddress(Request $request): string
{
    $fm = forwardedMiddleware();
    $__forwarded = $fm->forwardedFor->invoke($fm->subject, $request);
    $__forwarded ??= $fm->forwarded->invoke($fm->subject, $request);
    return $__forwarded?->getFor()->toString() ?? $request->getClient()->getRemoteAddress()->toString();
}

/**
 * @return object{
 *     'subject': ForwardedMiddleware,
 *     'forwardedFor': \ReflectionMethod,
 *     'forwarded': \ReflectionMethod,
 * }
 */
function forwardedMiddleware(): \stdClass
{
    static $forwardedMiddleware;
    if (is_null($forwardedMiddleware)) {
        $__fm = new ForwardedMiddleware(ForwardedHeaderType::XForwardedFor, []);
        $__fmRefl = new \ReflectionObject($__fm);
        $forwardedMiddleware = (object)[
            'subject' => $__fm,
            'forwardedFor' => $__fmRefl->getMethod('getForwardedFor'),
            'forwarded' => $__fmRefl->getMethod('getForwarded'),
        ];
    }
    return $forwardedMiddleware;
}
