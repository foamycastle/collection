<?php
/*
 *  Author: Aaron Sollman
 *  Email:  unclepong@gmail.com
 *  Date:   12/19/26
 *  Time:   16:20
*/


namespace Foamycastle\Collection;

use Generator;

class TupleCollection extends AbstractCollection
{
    /**
     * Contains an array of tuples that are `<key, value>` pairs. Data array is cleansed on input meaning that any array element that is not shaped like a tuple is silently discarded
     * @param array $data
     * @throws CollectionException
     */
    public function __construct(
        array $data = []
    )
    {
        if(count($data)==0){
            $this->data = [];
            return;
        }

        if(!array_is_list($data)) {
            throw new CollectionException('data array must be a list of tuples');
        }

        //filter data for elements that are not tuples.
        $this->data = array_values(array_filter($data,fn($item) => is_array($item) && array_is_list($item) && count($item) == 2));
    }

    protected function isTuple(mixed $tuple): bool
    {
        return is_array($tuple) && count($tuple)==2 && array_is_list($tuple);
    }
    /**
     * @inheritDoc
     */
    public function clear(): CollectionInterface
    {
        $this->data = [];
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function count(): int
    {
        return count($this->data);
    }

    /**
     * Yields Tuples
     * @return Generator
     */
    public function getIterator(): Generator
    {
        yield from $this->data;
    }

    /**
     * @return array An array of tuples
     */
    public function toArray(): array
    {
        return array_values($this->data);
    }

    /**
     * @inheritDoc
     */
    public function offsetExists(mixed $offset): bool
    {
        if(!is_int($offset) || $offset<0) return false;
        return isset($this->data[$offset]);
    }

    /**
     * @inheritDoc
     */
    public function offsetGet(mixed $offset): array|null
    {
        if(!is_int($offset) || $offset<0) return null;
        if(!isset($this->data[$offset])) return null;
        return $this->data[$offset];
    }

    /**
     * @inheritDoc
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        if(!$this->isTuple($value)){
            throw new CollectionException('value must be a tuple');
        }
        if($offset===null)
        {
            $this->data[] = $value;
            return;
        }
        if(!is_int($offset) || $offset < 0){
            throw new CollectionException('offset must be a positive integer');
        }
        $this->data[$offset] = $value;
    }

    /**
     * @inheritDoc
     */
    public function offsetUnset(mixed $offset): void
    {
        if(!is_int($offset) || $offset < 0){
            throw new CollectionException('offset must be a positive integer');
        }
        unset($this->data[$offset]);
    }

    /**
     * @inheritDoc
     */
    public function add(mixed $key, mixed $value=null): CollectionInterface
    {
        if($this->isTuple($key) && $value===null){
            $this->data[]=$key;
            return $this;
        }
        $this->data[] = [$key, $value];
        return $this;
    }

    /**
     * Add many tuples to the collection. Non-tuple items are ignored.
     * @param array $array
     * @return CollectionInterface
     */
    public function addMany(array $array): CollectionInterface
    {
        foreach($array as $item){
            if(!$this->isTuple($item)) continue;
            $this->add($item);
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function addCollections(CollectionInterface ...$collections): CollectionInterface
    {
        foreach($collections as $collection){
            $this->addMany($collection->toArray());
        }
        return $this;
    }


    /**
     * @inheritDoc
     */
    public function addUnique(mixed $key, mixed $value=null): CollectionInterface
    {
        //check for tuples in the first argument. if so, break the tuple down into `<key, value>`

        if($this->isTuple($key) && $value===null){
            [$key, $value] = $key;
        }
        //flatten the tuples into one long array to search
        $keyElements = array_column($this->data, 0);
        $valueElements = array_column($this->data, 1);

        //search for both the key and value
        $foundElement =
            in_array($key, $keyElements, true) || in_array($value, $valueElements, true) ||
            in_array($key, $valueElements, true) || in_array($value, $keyElements, true);

        if($foundElement === false){
            $this->data[]=[$key, $value];
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function addUniqueByKey(mixed $key, mixed $value=null): CollectionInterface
    {
        //check for tuples in the first argument. if so, break the tuple down into `<key, value>`
        if($this->isTuple($key) == 2 && $value===null){
            [$key, $value] = $key;
        }

        //extract all keys for search
        $keys = array_column($this->data, 0);

        //test if the key is found
        $foundElement = in_array($key, $keys, true);

        if($foundElement === false){
            $this->data[]=[$key, $value];
        }
        return $this;
    }

    public function addUniqueByValue(mixed $key, mixed $value=null): CollectionInterface
    {
        //check for tuples in the first argument. if so, break the tuple down into `<key, value>`
        if($this->isTuple($key) && $value===null){
            [$key, $value] = $key;
        }

        //extract all values for search
        $values = array_column($this->data, 1);

        //test if the value is found
        $foundElement = in_array($value, $values, true);

        if($foundElement === false){
            $this->data[]=[$key, $value];
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function removeFirstByKey(mixed $key): CollectionInterface
    {
        $foundElements = array_filter($this->data,function($item) use ($key){
            return $item[0] === $key;
        });
        if(count($foundElements) === 0) return $this;
        $key=key($foundElements);
        unset($this->data[$key]);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function removeAllByKey(mixed $key): CollectionInterface
    {
        $foundElements = array_filter($this->data,function($item) use ($key){
            return $item[0] === $key;
        });

        foreach ($foundElements as $key=>$matchingElement) {
            unset($this->data[$key]);
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    public function removeFirstByValue(mixed $value): CollectionInterface
    {
        $foundElements = array_filter($this->data,function($item) use ($value){
            return $item[1] === $value;
        });
        if(count($foundElements) === 0) return $this;
        $key=key($foundElements);
        unset($this->data[$key]);
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function removeAllByValue(mixed $value): CollectionInterface
    {
        $foundElements = array_filter($this->data,function($item) use ($value){
            return $item[1] === $value;
        });
        if(count($foundElements) === 0) return $this;

        foreach ($foundElements as $key=>$tuple) {
            unset($this->data[$key]);
        }
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function removeWhere(callable $callback): static
    {
        foreach ($this->data as $key=>$item) {
            $result = $callback($item[1],$item[0]);
            if($result !== true) continue;
            unset($this->data[$key]);
        }
        return $this;
    }


    /**
     * @inheritDoc
     */
    public function findAllByKey(mixed $key): static
    {
        return new static(
            array_values(
                array_filter($this->data,function($item) use ($key){
                    return $item[0] === $key;
                })
            )
        );
    }

    /**
     * @inheritDoc
     */
    public function findAllByValue(mixed $value): static
    {
        return new static(
            array_values(
                array_filter($this->data,function($item) use ($value){
                    return $item[1] === $value;
                })
            )
        );
    }

    /**
     * Return the first tuple whose first element (key) matches that of the given key
     * @param mixed $key
     * @return array|null
     */
    public function findOneByKey(mixed $key): array|null
    {
        return array_find($this->data,function($item) use ($key){
            return $item[0] === $key;
        });
    }

    /**
     * Return the first tuple whose second element (value) matches that of the given value
     * @param mixed $value
     * @return array|null
     */
    public function findOneByValue(mixed $value): array|null
    {
        return array_find($this->data,function($item) use ($value){
            return $item[1] === $value;
        });
    }

    /**
     * @inheritDoc
     */
    public function findWhere(callable $callback): static
    {
        $newArray = [];
        foreach ($this->data as $key=>$item) {
            $result = $callback($item[1],$item[0]);
            if($result !== true) continue;
            $newArray[] = $item;
        }
        return new static($newArray);
    }

    public function replaceFirstValueByKey(mixed $key, mixed $value): static
    {
        foreach ($this as $Tkey=>$item) {
            if($item[0] === $key) {
                $this->data[$Tkey]=[$key, $value];
                return $this;
            }
        }
        return $this;
    }

    public function replaceAllValuesByKey(mixed $key, mixed $value): static
    {
        foreach ($this as $Tkey=>$item) {
            if($item[0] === $key) {
                $this->data[$Tkey]=[$key, $value];
            }
        }
        return $this;
    }


    /**
     * @inheritDoc
     */
    public function first(): mixed
    {
        return reset($this->data) ?: null;
    }

    /**
     * @inheritDoc
     */
    public function last(): mixed
    {
        return end($this->data) ?: null;
    }

    /**
     * @inheritDoc
     */
    public function keys(): array
    {
        return array_column($this->data, 0);
    }

    /**
     * @inheritDoc
     */
    public function values(): array
    {
        return array_column($this->data, 1);
    }

    /**
     * @inheritDoc
     */
    public function hasKey(mixed $key): bool
    {
        $find = $this->findOneByKey($key);
        return !($find === null);
    }

    /**
     * @inheritDoc
     */
    public function hasValue(mixed $value): bool
    {
        $find = $this->findOneByValue($value);
        return !($find === null);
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
    public function sortByKey(bool $ascending = true): self
    {
        usort($this->data,fn($a,$b)=>$ascending
            ? $a[0] <=> $b[0]
            : $b[0] <=> $a[0]
        );
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function sortByValue(bool $ascending = true): self
    {
        usort($this->data,fn($a,$b)=>$ascending
            ? $a[1] <=> $b[1]
            : $b[1] <=> $a[1]
        );
        return $this;
    }

    /**
     * @inheritDoc
     * @param callable $callback The callback that is applied to each tuple in the collection. **This callback must return a tuple**.
     * @throws CollectionException
     */
    public function map(callable $callback):CollectionInterface
    {
        $mappedArray = [];
        foreach ($this->toArray() as $key=>$item) {

            $result = call_user_func($callback,$item[1],$item[0]);
            if(!self::isTuple($result)){
                throw new CollectionException("the map callback must return a tuple");
            }
            $mappedArray[] = $result;
        }
        return new static($mappedArray);
    }

}