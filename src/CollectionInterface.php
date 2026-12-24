<?php
/*
 *  Author: Aaron Sollman
 *  Email:  unclepong@gmail.com
 *  Date:   12/19/26
 *  Time:   13:04
*/


namespace Foamycastle\Collection;


interface CollectionInterface extends \IteratorAggregate, \ArrayAccess, \Countable, Arrayable
{


    /**
     * Clear all items
     * @return self
     */
    public function clear():self;

    /**
     * Add an item to the collection
     * @param mixed $key
     * @param mixed $value
     * @return self
     */
    public function add(mixed $key, mixed $value):self;

    /**
     * Add many collection items.
     * @param array $array
     * @return self
     */
    public function addMany(array $array):self;

    /**
     * Merge the contents of one or many collection(s)
     * @param CollectionInterface ...$collections
     * @return self
     */
    public function addCollections(CollectionInterface ...$collections):self;

    /**
     * Add an item to collection only if the key _AND_ value are unique. If the key _AND_ value are not unique, nothing is added.
     * @param mixed $key
     * @param mixed $value
     * @return self
     */
    public function addUnique(mixed $key, mixed $value):self;

    /**
     * Add an item to the collection only if the key is unique
     * @param mixed $key
     * @param mixed $value
     * @return self
     */
    public function addUniqueByKey(mixed $key, mixed $value):self;

    /**
     * Add an item to the collection only if the value is unique
     * @param mixed $key
     * @param mixed $value
     * @return self
     */
    public function addUniqueByValue(mixed $key, mixed $value):self;

    /**
     * Remove the first item that matches with the given key
     * @param mixed $key
     * @return self
     */
    public function removeFirstByKey(mixed $key):self;

    /**
     * Remove all items whose (key) matches the given key
     * @param mixed $key
     * @return self
     */
    public function removeAllByKey(mixed $key):self;

    /**
     * Remove the first item whose (value) matches the given value
     * @param mixed $value
     * @return self
     */
    public function removeFirstByValue(mixed $value):self;

    /**
     * Remove all items whose value matches that of the given value
     * @param mixed $value
     * @return self
     */
    public function removeAllByValue(mixed $value):self;

    /**
     * Remove items in a collection from the result of a callback
     * @param callable $callback The callable takes two arguments: the first argument is
     * the value of the internal array and the second being the corresponding key. The callback
     * must return a bool of `true` when removable _is_ desired and `false` when remove _is not_ desired.
     * @return self
     */
    public function removeWhere(callable $callback): static;

    /**
     * Find all items whose key matches that of the given key
     * @param mixed $key
     * @return $this
     */
    public function findAllByKey(mixed $key):static;

    /**
     * Find all items whose value matches that of the given value
     * @param mixed $value
     * @return $this
     */
    public function findAllByValue(mixed $value):static;

    /**
     * Find the first item whose key matches that of the given key
     * @param mixed $key
     * @return mixed
     */
    public function findOneByKey(mixed $key):mixed;

    /**
     * Find the first item whose value matches that of the given value
     * @param mixed $value
     * @return mixed
     */
    public function findOneByValue(mixed $value):mixed;

    /**
     * Find items in a collection by the result of a callable
     * @param callable $callback The callable takes two arguments: the first argument is the value
     * of the tuple (tuple[1]) and the second being the corresponding key (tuple[0]). The callback must return a
     * bool of true when a match is found and false when a negative match is found.
     * @return $this
     */
    public function findWhere(callable $callback):static;

    /**
     * Replace the value of the item located first in the internal array.
     * @param mixed $key
     * @param mixed $value
     * @return $this The same collection with the value first value changed
     */
    public function replaceFirstValueByKey(mixed $key, mixed $value):static;

    /**
     * Replace all of the values with `$value` that are paired with `$key`
     * @param mixed $key
     * @param mixed $value
     * @return $this The same collection will all values changed that are paired with `$key`
     */
    public function replaceAllValuesByKey(mixed $key, mixed $value):static;

    /**
     * Return the first item in the collection
     * @return mixed
     */
    public function first():mixed;

    /**
     * Return the last item in the collection
     * @return mixed
     */
    public function last():mixed;

    /**
     * Return all of the collection's keys
     * @return array
     */
    public function keys():array;

    /**
     * Return all of the collection's values
     * @return array
     */
    public function values():array;

    /**
     * Determine if the collection contains a certain key
     * @param mixed $key
     * @return bool
     */
    public function hasKey(mixed $key):bool;

    /**
     * Determine if the collection contains a certain value
     * @param mixed $value
     * @return bool
     */
    public function hasValue(mixed $value):bool;

    /**
     * Determine if the collection is empty
     * @return bool
     */
    public function isEmpty():bool;

    /**
     * Sort the collection by the item's key
     * @param bool $ascending
     * @return self
     */
    public function sortByKey(bool $ascending=true):self;

    /**
     * Sort the collection by the item's value
     * @param bool $ascending
     * @return self
     */
    public function sortByValue(bool $ascending=true):self;

    /**
     * Apply a callback to each element of the collection
     * @param callable $callback
     * @return self
     */
    public function map(callable $callback):CollectionInterface;
}