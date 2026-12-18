<?php

namespace Fei\Entities\Hydrator;

use Fei\Entities\ContextAwareEntityInterface;
use ObjectivePHP\Gateway\Entity\EntityInterface;
use ObjectivePHP\Gateway\Hydrator\DenormalizedDataExtractorInterface;
use Laminas\Hydrator\ClassMethodsHydrator;

/**
 * Created by PhpStorm.
 * User: gauthier
 * Date: 09/08/2017
 * Time: 10:02
 */
class ContextAwareEntityHydrator extends ClassMethodsHydrator implements DenormalizedDataExtractorInterface
{
    public function __construct($underscoreSeparatedKeys = true)
    {
        parent::__construct($underscoreSeparatedKeys);
        
        $this->removeFilter('is');
    }

    public function extract($object): array
    {
        $data = parent::extract($object);
        foreach ($data as $key => $value) {
            if ($value instanceof \DateTime) {
                $data[$key] = $value->format(\DateTime::ISO8601);
            }
        }

        return $data;
    }


    public function hydrate(array $data, $object)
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
        
        // setters are called from this file, not from parent::hydrate(): laminas-hydrator declares strict_types,
        // which would refuse the scalar conversions (numeric string to int or float...) applied until now
        foreach ($processedData as $property => $value) {
            $setter = 'set' . ucfirst($this->hydrateName($property, $processedData));

            if (is_callable([$object, $setter]) && (!$this->getMethodExistsCheck() || method_exists($object, $setter))) {
                $object->$setter($this->hydrateValue($property, $value, $processedData));
            }
        }

        return $object;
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
