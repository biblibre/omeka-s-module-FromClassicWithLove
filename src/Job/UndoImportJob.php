<?php

namespace FromClassicWithLove\Job;

use Omeka\Job\AbstractJob;
use Omeka\Stdlib\Message;

class UndoImportJob extends AbstractJob
{
    use DeleteMappedResourceTrait;

    public function perform()
    {
        $logger = $this->getServiceLocator()->get('Omeka\Logger');

        $resourceMaps = $this->getResourceMapRows((int) $this->getArg('jobId'));
        if (!$resourceMaps) {
            $logger->info('No resources found to undo.'); // @translate
            return;
        }

        $total = count($resourceMaps);
        foreach ($resourceMaps as $index => $resourceMap) {
            if ($this->shouldStop()) {
                $logger->warn(new Message(
                    'The job "Undo" was stopped: %d/%d resources processed.', // @translate
                    $index, $total
                ));
                break;
            }
            try {
                $this->deleteMappedResource(
                    $resourceMap['mapped_resource_name'],
                    (int) $resourceMap['resource_id']
                );
            } catch (\Exception $e) {
                $logger->warn(new Message(
                    'Error when trying to delete resource #%d: %s', // @translate
                    $resourceMap['resource_id'], $e->getMessage()
                ));
            }
        }
    }
}
