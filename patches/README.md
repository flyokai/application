# Vendor patches

Canonical, version-controlled home for patches a service install must apply to
its `vendor/` tree. This directory is the source of truth; **each service
install keeps its own copy** under its root `patches/`, matching the convention
the Magento roots already use for their scoped `magento/framework` patches.

Copying rather than referencing `vendor/flyokai/application/patches/` directly
is deliberate: installs pin a tagged release of this package, so a vendor-path
reference would not reach a deployed box until the next release — exactly when
you most want the fix applied.

To wire one up, copy the `.patch` into the install's root `patches/` and add to
the **service install's** `composer.json` — not this package's, since composer
only runs scripts from the root package:

```json
"scripts": {
    "apply-vendor-patches": [
        "grep -q 'flyokai-patch: close on normal driver return' vendor/amphp/http-server/src/SocketHttpServer.php || patch -p1 -d vendor/amphp/http-server < patches/amphp-http-server-close-client-on-driver-return.patch"
    ],
    "post-install-cmd": ["@apply-vendor-patches"],
    "post-update-cmd":  ["@apply-vendor-patches"]
}
```

The `grep -q … ||` guard makes re-runs idempotent, matching the pattern the
Magento roots already use for their scoped `magento/framework` patches. Guard on
the `flyokai-patch:` marker the patch inserts, **not** on `client->close` — that
string already occurs elsewhere in `SocketHttpServer.php`, so the looser guard
would report success while never applying the patch.

## Current patches

| Patch | Package | Fixed upstream? |
|---|---|---|
| `amphp-http-server-close-client-on-driver-return.patch` | `amphp/http-server` 3.4.5, 3.4.6 | [#390](https://github.com/amphp/http-server/issues/390) / [PR #391](https://github.com/amphp/http-server/pull/391) — open |
| `amphp-byte-stream-fail-write-at-eof.patch` | `amphp/byte-stream` 2.1.2 | [#115](https://github.com/amphp/byte-stream/issues/115) / [PR #116](https://github.com/amphp/byte-stream/pull/116) — open |

Guard the byte-stream patch on `flyokai-patch: treat a no-progress write` in
`vendor/amphp/byte-stream/src/WritableResourceStream.php`.

Both patches address the same production symptom — a cluster worker pinned at
100% of one core by a writable watcher left enabled on a dead descriptor — from
different ends. The `http-server` one stops the socket being abandoned; the
`byte-stream` one stops the write loop misreading a failed write as a partial
one, which is the case the caller-side close cannot reach because the fiber
inside `write()` never returns.

Drop a patch once the upstream release lands and the constraint is bumped.
