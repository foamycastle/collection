<?php
/*
 *  Author: Aaron Sollman
 *  Email:  unclepong@gmail.com
 *  Date:   12/24/26
 *  Time:   15:47
*/


namespace Foamycastle\Collection;

use Traversable;

class ScalarCollection extends AbstractCollection implements CollectionInterface
{
    protected bool $uniqueKeys = false;
    protected bool $uniqueValues = false;
    public function __construct(array $collection=[])
    {
        $this->data=[];
        foreach ($collection as $key => $value) {
            $this->add($key, $value);
        }
    }

    protected static function checkKeyAndValue(mixed $key, mixed $value):void
    {
        if(!is_string($key) && !is_int($key)) {
            throw new CollectionException('Keys must be string or int');
        }
        if(!is_scalar($value)) {
            throw new CollectionException('Values must be scalar');
        }
    }
    public function preserveKeys(bool $uniqueKeys = true): ScalarCollection
    {
        $this->uniqueKeys = $uniqueKeys;
        return $this;
    }
    public function uniqueValues(bool $uniqueValues = true): ScalarCollection
    {
        $this->uniqueValues = $uniqueValues;
        return $this;
    }
    public function nonUniqueValues(bool $nonUniqueValues = true): ScalarCollection
    {
        $this->uniqueValues = !$nonUniqueValues;
        return $this;
    }
    public function overwriteKeys(bool $overwriteKeys = true): ScalarCollection
    {
        $this->uniqueKeys = !$overwriteKeys;
        return $this;
    }
    public function toArray(): array
    {
        return $this->data;
    }

    /**
     * @inheritDoc
     */
    public function clear(): self
    {
        $this->data = [];
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function add(mixed $key, mixed $value): CollectionInterface
    {
        self::checkKeyAndValue($key, $value);
        if($this->uniqueKeys) {
            if (array_key_exists($key, $this->data)) {
                throw new CollectionException('Keys must be unique');
            }
        }
        if($this->uniqueValues) {
            if (in_array($value, $this->data, true)) {
                throw new CollectionException('Values must be unique');
            }
        }
        $this->data[$key] = $value;
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function addMany(array $array): CollectionInterface
    {
        array_walk($array, function ($value, $key) {
            $this->add($key, $value);
        });
        return $this;
    }

    /**
     * Only accepts instances of `ScalarCollection::class`.  Silently ignores other instances of `CollectionInterface::class`
     * @inheritDoc
     */
    public function addCollections(CollectionInterface ...$collections): CollectionInterface
    {
        $scalarCollections = array_filter($collections, fn($item) => $item instanceof ScalarCollection);
        foreach ($scalarCollections as $scalarCollection) {
            $this->addMany($scalarCollection->toArray());
        }
        return $this;
    }

    /**
     * Add a value to the collection that is unique. If the value already exists in the collection, the existing collection is returned without adding anything.
     * @return CollectionInterface Returns the existing collection with only a unique item added
     * @throws CollectionException If key is not unique
     */
    public function addUnique(mixed $key, mixed $value): CollectionInterface
    {
        self::checkKeyAndValue($key, $value);
        if($this->findOneByValue($value)!==null){
            return $this;
        }
        $this->add($key, $value);
        return $this;
    }

    /**
     * Add a value to the collection where the key is unique, despite the `uniqueKeys` setting
     * @inheritDoc
     */
    public function addUniqueByKey(mixed $key, mixed $value): CollectionInterface
    {
        self::checkKeyAndValue($key, $value);
        if(array_key_exists($key, $this->data)) {
            return $this;
        }
        $this->add($key, $value);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function addUniqueByValue(mixed $key, mixed $value): CollectionInterface
    {
        self::checkKeyAndValue($key, $value);
        if(in_array($value, array_values($this->data), true)) {
            return $this;
        }
        $this->add($key, $value);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function removeFirstByKey(mixed $key): static
    {
        $copy = clone $this;
        if(!is_string($key) && !is_int($key)) {
            throw new CollectionException('Keys must be string or int');
        }
        if(array_key_exists($key, $copy->data)) {
            unset($copy[$key]);
        }
        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function removeAllByKey(mixed $key): static
    {
        //remove all items in the supplied list
        if(is_array($key)) {
            if(!$this->acceptableList($key)) {
                throw new CollectionException('Keys must be an array of strings and ints');
            }
            $newArray = array_diff_key($this->data, array_flip($key));
            return new static($newArray)->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);
        }

        if(!is_string($key) && !is_int($key)) {
            throw new CollectionException('Keys must be string or int');
        }

        return new static(
            array_diff_key($this->data, array_flip([$key]))
        )->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);

    }

    /**
     * @inheritDoc
     */
    public function removeFirstByValue(mixed $value): static
    {
        $copy = clone $this;
        if(!is_scalar($value)) {
            throw new CollectionException('Values must be scalar');
        }
        $result = array_search($value, $copy->data,true);
        if($result !== false) {
            unset($copy[$result]);
        }
        return $copy;
    }

    /**
     * Find a single value or an array of values in the collection and remove all items matching $value
     * @inheritDoc
     */
    public function removeAllByValue(mixed $value): static
    {
        //remove all items in the supplied list
        if(is_array($value)) {
            if(!$this->isScalarList($value)) {
                throw new CollectionException('argument must be an array of scalar values');
            }
            $newArray = array_reduce($value, function($carry, $item){
                return array_filter($carry, function($tValue) use ($item) {
                    return $tValue !== $item;
                });
            },$this->data);
            return new static($newArray)->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);
        }

        //else value is a single
        if(!is_scalar($value)) {
            throw new CollectionException('Values must be scalar');
        }

        return new static(
            array_filter($this->data, function($item) use ($value) {
                return $item !== $value;
            })
        )->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);
    }

    /**
     * @inheritDoc
     */
    public function removeWhere(callable $callback): static
    {
        $newArray=[];
        return new static(
            array_filter($this->data, function($tValue,$Key) use ($callback){
                return !$callback($tValue,$Key);
            },ARRAY_FILTER_USE_BOTH)
        )->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);
    }

    /**
     * @inheritDoc
     */
    public function findAllByKey(mixed $key): static
    {
        if(is_array($key)) {

            if(!$this->acceptableList($key)) {
                throw new CollectionException('Keys must be a single value or a list of strings and ints');
            }

            return new static(
                array_intersect_key($this->data, array_flip($key))
            )->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);
        }

        if(!is_string($key) && !is_int($key)) {
            throw new CollectionException('Keys must be string or int');
        }

        return new static(
            array_filter($this->data, function($item) use ($key) {
                return $item==$key;
            }, ARRAY_FILTER_USE_KEY)
        )->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);
    }

    /**
     * @inheritDoc
     */
    public function findAllByValue(mixed $value): static
    {
        if(!is_scalar($value)) {
            throw new CollectionException('Values must be scalar');
        }
        return new static(
            array_filter($this->data, function($item) use ($value) {
                return $item === $value;
            })
        )->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);
    }

    /**
     * @inheritDoc
     */
    public function findOneByKey(mixed $key): mixed
    {
        if(!is_string($key) && !is_int($key)) {
            throw new CollectionException('Keys must be string or int');
        }
        return $this->hasKey($key) ? $this->data[$key] : null;
    }

    /**
     * @inheritDoc
     */
    public function findOneByValue(mixed $value): mixed
    {
        if(!is_scalar($value)) {
            throw new CollectionException('Values must be scalar');
        }
        return array_find($this->data, fn($item) => $item===$value);
    }

    /**
     * @inheritDoc
     */
    public function findWhere(callable $callback): static
    {
        return new static(array_filter($this->data, $callback, ARRAY_FILTER_USE_BOTH))->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);
    }

    /**
     * @inheritDoc
     */
    public function replaceFirstValueByKey(mixed $key, mixed $value): static
    {
        self::checkKeyAndValue($key, $value);
        if($this->hasKey($key)) $this->data[$key] = $value;
        return $this;
    }

    /**
     * Replace all values associated with the supplied keys with one value
     * @param list<string|int>|string|int $key can either be a list of strings and ints, or a single value
     * @param mixed $value
     */
    public function replaceAllValuesByKey(mixed $key, mixed $value): static
    {
        if(!is_scalar($value)) {
            throw new CollectionException('Values must be scalar');
        }
        if(is_array($key)) {

            //determine if the supplied list is acceptable
            if(!$this->acceptableList($key)) {
                throw new CollectionException('Keys must be string or int');
            }

            foreach ($key as $item) {
                //keys that are not in the internal array are ignored, not written
                $this->replaceFirstValueByKey($item, $value);
            }
        }elseif((is_string($key) || is_int($key)) && $this->hasKey($key)) {
            $this->data[$key] = $value;
        }
        return $this;
    }

    /**
     * Determine if the provided list is a suitable list of array keys, either strings or ints
     * @param array $list
     * @return bool
     */
    protected function acceptableList(array $list):bool
    {
        if(!array_is_list($list)) return false;
        return array_all($list, fn($item) => is_string($item) || is_int($item));
    }

    /**
     * Determine if the provided list is composed entirely of scalar values
     * @param array $list
     * @return bool
     */
    protected function isScalarList(array $list):bool
    {
        if(!array_is_list($list)) return false;
        return array_all($list, fn($item) => is_scalar($item));
    }
    /**
     * @inheritDoc
     */
    public function first(): mixed
    {
        return $this->isEmpty() ? null : reset($this->data);
    }

    /**
     * @inheritDoc
     */
    public function last(): mixed
    {
        return $this->isEmpty() ? null : end($this->data);
    }

    /**
     * @inheritDoc
     */
    public function keys(): array
    {
        return array_keys($this->data);
    }

    /**
     * @inheritDoc
     */
    public function values(): array
    {
        return array_values($this->data);
    }

    /**
     * @inheritDoc
     */
    public function hasKey(mixed $key): bool
    {
        return array_key_exists($key, $this->data);
    }

    /**
     * @inheritDoc
     */
    public function hasValue(mixed $value): bool
    {
        return array_find($this->data, fn($item) => $item===$value) !== null;
    }

    /**
     * @inheritDoc
     */
    public function isEmpty(): bool
    {
        return empty($this->data);
    }

    /**
     * @inheritDoc
     */
    public function sortByKey(bool $ascending = true): static
    {
        uksort($this->data, function($a, $b) use ($ascending) {
            return $ascending
                ? ($a <=> $b)
                : ($b <=> $a);
        });
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function sortByValue(bool $ascending = true): static
    {
        uasort($this->data, function($a, $b) use ($ascending) {
            return $ascending
                ? ($a <=> $b)
                : ($b <=> $a);
        });
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function map(callable $callback): static
    {
        $mappedArray = [];
        foreach ($this->toArray() as $key=>$value) {

            $result = call_user_func($callback,$value,$key);
            if(!is_scalar($result)){
                throw new CollectionException("the map callback must return a scalar value");
            }
            $mappedArray[$key] = $result;
        }
        return new static($mappedArray)->preserveKeys($this->uniqueKeys)->uniqueValues($this->uniqueValues);
    }

    /**
     * @inheritDoc
     */
    public function getIterator(): Traversable
    {
        yield from $this->data;
    }

    /**
     * @inheritDoc
     */
    public function offsetExists(mixed $offset): bool
    {
        if(!is_string($offset) && !is_int($offset)) return false;
        return isset($this->data[$offset]);
    }

    /**
     * @inheritDoc
     */
    public function offsetGet(mixed $offset): mixed
    {
        if(!is_string($offset) && !is_int($offset)) return null;
        return $this->hasKey($offset) ? $this->data[$offset] : null;
    }

    /**
     * @inheritDoc
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if(!is_scalar($value)){
            throw new CollectionException("the value must be scalar");
        }
        if(!is_string($offset) && !is_int($offset)) throw new CollectionException("the offset must be string or int");
        $this->data[$offset] = $value;
    }

    /**
     * @inheritDoc
     */
    public function offsetUnset(mixed $offset): void
    {
        unset($this->data[$offset]);
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return count($this->data);
    }

    /**
     * Return a value by its key
     * @param string|int $key
     * @return scalar
     */
    public function get(string|int $key): mixed
    {
        return ($this->data[$key] ?? null);
    }
}