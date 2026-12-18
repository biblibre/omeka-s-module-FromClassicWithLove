<?php

namespace FromClassicWithLove\Job;

use Doctrine\ORM\UnitOfWork;
use FromClassicWithLove\Entity\FromClassicWithLoveResourceMap;
use Omeka\Api\Exception\NotFoundException;

/**
 * Resource maps are deleted by the database (resource_id ON DELETE CASCADE),
 * behind Doctrine's back: managed resource maps must be detached, otherwise
 * Doctrine sees their deleted resource as a new entity and every flush fails.
 */
trait DeleteMappedResourceTrait
{
    protected function getResourceMapRows(int $jobId): array
    {
        return $this->getServiceLocator()->get('Omeka\Connection')->fetchAllAssociative(
            'SELECT id, resource_id, classic_resource_id, mapped_resource_name
            FROM from_classic_with_love_resource_map
            WHERE job_id = ?
            ORDER BY id',
            [$jobId]
        );
    }

    protected function deleteMappedResource(string $mappedResourceName, int $resourceId): void
    {
        $resourceNames = [
            'item' => 'items',
            'item_set' => 'item_sets',
            'media' => 'media',
        ];
        if (!isset($resourceNames[$mappedResourceName])) {
            throw new \InvalidArgumentException(sprintf('Invalid resource name: %s.', $mappedResourceName));
        }

        try {
            $this->getServiceLocator()->get('Omeka\ApiManager')
                ->delete($resourceNames[$mappedResourceName], $resourceId);
        } catch (NotFoundException $e) {
            // Already deleted.
        } finally {
            $this->detachStaleResourceMaps();
        }
    }

    protected function detachStaleResourceMaps(): void
    {
        $entityManager = $this->getServiceLocator()->get('Omeka\EntityManager');
        if (!$entityManager->isOpen()) {
            return;
        }
        $unitOfWork = $entityManager->getUnitOfWork();
        $identityMap = $unitOfWork->getIdentityMap();
        foreach ($identityMap[FromClassicWithLoveResourceMap::class] ?? [] as $resourceMap) {
            $resource = $resourceMap->getResource();
            if ($resource
                && $unitOfWork->getEntityState($resource, UnitOfWork::STATE_NEW) !== UnitOfWork::STATE_MANAGED
            ) {
                $entityManager->detach($resourceMap);
            }
        }
    }
}
