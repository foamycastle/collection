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
     * Remove all tuples whose first element (key) matches the given key
     * @param mixed $key
     * @return self
     */
    public function removeAllByKey(mixed $key):self;

    /**
     * Remove the first tuple whose second element (value) matches the given value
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
}