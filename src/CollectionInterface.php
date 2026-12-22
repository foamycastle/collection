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
}