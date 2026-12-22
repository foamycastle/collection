<?php
declare(strict_types=1);
/*
 *  Author: Aaron Sollman
 *  Email:  unclepong@gmail.com
 *  Date:   12/19/26
 *  Time:   13:04
*/


namespace Foamycastle\Collection;

use Generator;

abstract class AbstractCollection implements CollectionInterface
{
    protected ComparatorInterface $comparator;
    protected array $data;




}