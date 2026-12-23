<?php
declare(strict_types=1);
/*
 *  Author: Aaron Sollman
 *  Email:  unclepong@gmail.com
 *  Date:   12/21/26
 *  Time:   13:19
*/


namespace Foamycastle\Collection;

final readonly class Comparator implements ComparatorInterface
{
    private string $debugTestType;
    private string $debugAgainstType;
    public function __construct(
        private mixed $test=null, 
        private mixed $against=null
    )
    {
        $this->debugAgainstType = get_debug_type($this->against);
        $this->debugTestType = get_debug_type($this->test);
    }

    public function test(mixed $test): ComparatorInterface
    {
        return new self($test,$this->against);
    }

    public function against(mixed $against): ComparatorInterface
    {
        return new self($this->test,$against);
    }

    public function matchObjectsStrict():bool
    {
        return spl_object_id($this->test) === spl_object_id($this->against);
    }
    public function matchObjectsLax():bool
    {
        return get_class($this->test) === get_class($this->against);
    }
    public function matchStringStrict():bool
    {
        return strcmp($this->test, $this->against) === 0;
    }
    public function matchStringLax():bool
    {
        return strcasecmp($this->test, $this->against) === 0;
    }
    public function matchArrayStrict():bool
    {
        return $this->test === $this->against;
    }
    public function matchArrayLax(): bool
    {
        return $this->test == $this->against;
    }

    public function matchIntStrict(): bool
    {
        return $this->test === $this->against;
    }
    public function matchNumericLax(): bool
    {
        if(!is_numeric($this->test) || !is_numeric($this->against)) return false;
        return (string)$this->test == (string)$this->against;
    }
    public function matchFloatStrict(): bool
    {
        return $this->test == $this->against;
    }

    public function isTuple(): bool
    {
        if(!is_array($this->test)) return false;
        return count($this->test)==2 && array_is_list($this->test);
    }

    public function matchType(): bool
    {
        return $this->debugTestType == $this->debugAgainstType;
    }

    public function matchTypeAndValue(): bool
    {
        return (
            $this->debugTestType == $this->debugAgainstType
            && $this->test == $this->against
        );
    }


}