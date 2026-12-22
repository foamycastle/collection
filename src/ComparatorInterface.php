<?php
/*
 *  Author: Aaron Sollman
 *  Email:  unclepong@gmail.com
 *  Date:   12/21/26
 *  Time:   13:22
*/


namespace Foamycastle\Collection;

interface ComparatorInterface
{
    public function test(mixed $test):self;
    public function against(mixed $against):self;
    public function matchObjectsStrict():bool;

    public function matchObjectsLax():bool;

    public function matchStringStrict():bool;

    public function matchStringLax():bool;

    public function matchArrayStrict():bool;

    public function matchArrayLax(): bool;


    public function matchIntStrict(): bool;

    public function matchNumericLax(): bool;

    public function matchFloatStrict(): bool;

    public function isTuple(): bool;

    public function matchType():bool;
    public function matchTypeAndValue():bool;

}