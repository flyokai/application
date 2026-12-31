<?php

namespace Flyokai\Application\Acl;

use Amp\Injector\Meta\ParameterAttribute\ServiceParameter;
use Flyokai\Application\Dto\Acl\Resources;
use Flyokai\DataMate\ValidationException;

class ResourcesNormalizer
{
    public function __construct(
        #[ServiceParameter] private AclProvider $aclProvider,
    )
    {
    }

    /**
     * @param Resources $resources
     * @return Resources
     *
     * @throws ValidationException
     */
    public function normalize(Resources $resources): Resources
    {
        $acl = $this->aclProvider->get();
        $allowedPrivileges = array_column(Privilege::cases(), 'value');
        $normalized = [];
        foreach ($resources->resources as $key=>$value) {
            if (is_int($key)) {
                $resource = $value;
                $privileges = [];
            } else {
                $resource = $key;
                $privileges = $value;
            }
            if (!is_string($resource)) {
                throw new ValidationException(
                    sprintf('Invalidate resource type "%s".', gettype($resource))
                );
            }
            if (!$acl->hasResource($resource)) {
                throw new ValidationException(
                    sprintf('Resource "%s" not found.', $resource)
                );
            }
            if (($invalidPrivileges = array_diff($privileges, $allowedPrivileges))) {
                throw new ValidationException(sprintf('Invalidate privileges "%s".',
                    implode(", ", $invalidPrivileges)
                ));
            }
            $normalized[$resource] = $privileges;
        }
        return new Resources($normalized);
    }
}
