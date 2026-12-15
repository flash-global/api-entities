<?php

namespace Fei\Entities\Hydrator;

use Fei\Entities\ContextAwareEntityInterface;
use ObjectivePHP\Gateway\Entity\EntityInterface;
use ObjectivePHP\Gateway\Hydrator\DenormalizedDataExtractorInterface;
use Laminas\Hydrator\ClassMethodsHydrator;
use Laminas\Hydrator\HydratorInterface;

/**
 * Created by PhpStorm.
 * User: gauthier
 * Date: 09/08/2017
 * Time: 10:02
 */
class ContextAwareEntityHydrator implements HydratorInterface, DenormalizedDataExtractorInterface
{
    private ClassMethodsHydrator $hydrator;

    public function __construct(bool $underscoreSeparatedKeys = true)
    {
        $this->hydrator = new ClassMethodsHydrator($underscoreSeparatedKeys);
        $this->hydrator->removeFilter('is');
    }

    public function extract(object $object): array
    {
        $data = $this->hydrator->extract($object);
        foreach ($data as $key => $value) {
            if ($value instanceof \DateTime) {
                $data[$key] = $value->format(\DateTime::ISO8601);
            }
        }

        return $data;
    }


    public function hydrate(array $data, object $object): object
    {
        if (!$object instanceof ContextAwareEntityInterface) {
            return $object;
        }
        
        // process denormalized context
        $processedData = ['context' => []];
        foreach ($data as $key => $value) {
            if (strpos($key, 'context_') === 0) {
                $processedData['context'][substr($key, 8)] = $value;
            } else {
                $processedData[$key] = $value;
            }
        }
        unset($data);
        
        return $this->hydrator->hydrate($processedData, $object);
    }
    
    public function extractDenormalized($entity)
    {
        $data = $this->extract($entity);
        
        if ($entity instanceof EntityInterface) {
            // remove Entity specific fields
            $fields = $entity->getEntityFields();
            foreach ($data as $key => $value) {
                if (!in_array($key, $fields)) {
                    unset($data[$key]);
                }
            }
        }
        
        
        return $this->denormalizeData($data);
    }
    
    public function denormalizeData(array $data) : array
    {
        if (!isset($data['context'])) {
            return $data;
        }
        
        foreach ($data['context'] as $key => $value) {
            $data['context_' . $key] = $value;
        }
        
        unset($data['context']);
        
        return $data;
    }
}
