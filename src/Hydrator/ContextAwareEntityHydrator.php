<?php

namespace Fei\Entities\Hydrator;

use Fei\Entities\ContextAwareEntityInterface;
use ObjectivePHP\Gateway\Entity\EntityInterface;
use ObjectivePHP\Gateway\Hydrator\DenormalizedDataExtractorInterface;
use Laminas\Hydrator\ClassMethodsHydrator;
use Laminas\Hydrator\Filter\FilterCondition;
use Laminas\Hydrator\HydratorInterface;

/**
 * Created by PhpStorm.
 * User: gauthier
 * Date: 09/08/2017
 * Time: 10:02
 */
class ContextAwareEntityHydrator implements HydratorInterface, DenormalizedDataExtractorInterface
{
    // ClassMethodsHydrator is final since laminas-hydrator 5: it is wrapped, and its public methods are forwarded
    private $hydrator;

    public function __construct($underscoreSeparatedKeys = true)
    {
        $this->hydrator = new ClassMethodsHydrator($underscoreSeparatedKeys);
        $this->hydrator->removeFilter('is');
    }

    public function extract($object): array
    {
        $data = $this->hydrator->extract($object);
        foreach ($data as $key => $value) {
            if ($value instanceof \DateTime) {
                $data[$key] = $value->format(\DateTime::ISO8601);
            }
        }

        return $data;
    }


    public function hydrate(array $data, $object): object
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
        
        // setters are called from this file, not by the Laminas hydrator: laminas-hydrator declares strict_types,
        // which would refuse the scalar conversions (numeric string to int or float...) applied until now
        foreach ($processedData as $property => $value) {
            $setter = 'set' . ucfirst($this->hydrator->hydrateName($property, $processedData));

            if (is_callable([$object, $setter]) && (!$this->hydrator->getMethodExistsCheck() || method_exists($object, $setter))) {
                $object->$setter($this->hydrator->hydrateValue($property, $value, $processedData));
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

    public function setOptions($options)
    {
        $this->hydrator->setOptions($options);

        return $this;
    }

    public function setUnderscoreSeparatedKeys($underscoreSeparatedKeys)
    {
        $this->hydrator->setUnderscoreSeparatedKeys($underscoreSeparatedKeys);

        return $this;
    }

    public function getUnderscoreSeparatedKeys()
    {
        return $this->hydrator->getUnderscoreSeparatedKeys();
    }

    public function setMethodExistsCheck($methodExistsCheck)
    {
        $this->hydrator->setMethodExistsCheck($methodExistsCheck);

        return $this;
    }

    public function getMethodExistsCheck()
    {
        return $this->hydrator->getMethodExistsCheck();
    }

    public function addStrategy($name, $strategy)
    {
        $this->hydrator->addStrategy($name, $strategy);

        return $this;
    }

    public function getStrategy($name)
    {
        return $this->hydrator->getStrategy($name);
    }

    public function hasStrategy($name)
    {
        return $this->hydrator->hasStrategy($name);
    }

    public function removeStrategy($name)
    {
        $this->hydrator->removeStrategy($name);

        return $this;
    }

    public function addFilter($name, $filter, $condition = 1)
    {
        if (!$condition instanceof FilterCondition) {
            $condition = FilterCondition::from($condition);
        }

        $this->hydrator->addFilter($name, $filter, $condition);

        return $this;
    }

    public function getFilter()
    {
        return $this->hydrator->getFilter();
    }

    public function hasFilter($name)
    {
        return $this->hydrator->hasFilter($name);
    }

    public function removeFilter($name)
    {
        $this->hydrator->removeFilter($name);

        return $this;
    }

    public function setNamingStrategy($strategy)
    {
        $this->hydrator->setNamingStrategy($strategy);

        return $this;
    }

    public function getNamingStrategy()
    {
        return $this->hydrator->getNamingStrategy();
    }

    public function hasNamingStrategy()
    {
        return $this->hydrator->hasNamingStrategy();
    }

    public function removeNamingStrategy()
    {
        $this->hydrator->removeNamingStrategy();

        return $this;
    }

    public function extractValue($name, $value, $object = null)
    {
        return $this->hydrator->extractValue($name, $value, $object);
    }

    public function hydrateValue($name, $value, $data = null)
    {
        return $this->hydrator->hydrateValue($name, $value, $data);
    }

    public function extractName($name, $object = null)
    {
        return $this->hydrator->extractName($name, $object);
    }

    public function hydrateName($name, $data = null)
    {
        return $this->hydrator->hydrateName($name, $data);
    }
}
