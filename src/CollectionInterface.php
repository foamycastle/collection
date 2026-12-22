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
}