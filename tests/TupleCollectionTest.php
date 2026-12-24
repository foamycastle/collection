<?php
/*
 *  Author: Aaron Sollman
 *  Email:  unclepong@gmail.com
 *  Date:   12/22/26
 *  Time:   10:19
*/


namespace Foamycastle\Utilities\tests;

use Foamycastle\Collection\AggregateDataProvider;
use Foamycastle\Collection\TupleCollection;
use Foamycastle\Collection\CollectionException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

class TupleCollectionTest extends TestCase
{


    public static function isTuple(mixed $tuple): bool
    {
        return is_array($tuple) && count($tuple)==2 && array_is_list($tuple);
    }

    #[AggregateDataProvider]
    public static function basicGoodDataProvider():array
    {
        return [
            [ //collection
                [0,'first element'],
                [1,'second element'],
                [2,'third element'],
                [3,'fourth element'],
            ],
            4 //expected count
        ];
    }

    public static function mapArrayProvider():array
    {
        return [
            [1,'first element'],
            [2,'second element'],
            [3,'third element'],
            [4,'fourth element'],
        ];
    }

    #[AggregateDataProvider]
    public static function nonTupleDataProvider():array
    {
        return [
            [ //collection
                ['non-tuple']
            ],
            0 //expected count
        ];
    }

    public static function basicBadDataProvider():array
    {
        return [
            'this'=>'is bad data'
        ];
    }

    #[AggregateDataProvider]
    public static function goodCollectionDataProviderArray():array
    {
        return [
            [
                [[1,2],'first element'],
                [1,'second element'],
                [2,['third element']],
            ],
            3
        ];
    }

    public static function sortDataProvider():array
    {
        return [
            [1,'first element'],
            [[7,6],'second element'],
            [[5,7],'third element'],
            [2,'fourth element'],
        ];
    }

    public static function aggregateDataProvider():\Generator
    {
        /** @var array $dataProviderList */
        $dataProviderList=[];
        $staticMethods=
            new ReflectionClass(self::class)
                ->getMethods(\ReflectionMethod::IS_STATIC);

        foreach ($staticMethods as $method) {
            if(count($method->getAttributes(AggregateDataProvider::class))==1){
                $dataProviderList[]=$method;
            }
        }

        foreach($dataProviderList as $dataProvider){
            yield $dataProvider->invoke(null);
        }
    }

    #[DataProvider('aggregateDataProvider')]
    public function testClear(array $inputCollection, int $expectedCount)
    {
        $collection = new TupleCollection($inputCollection);
        $this->assertCount($expectedCount, $collection);
        $collection->clear();
        $this->assertCount(0, $collection);

    }

    public function test__constructThrowWhenArrayIsNotAList()
    {
        $this->expectException(CollectionException::class);
        $collection=new TupleCollection(self::basicBadDataProvider());
    }

    #[DataProvider('aggregateDataProvider')]
    public function test__constructDiscardsNonTuples($inputCollection, int $expectedCount){
        $collection = new TupleCollection($inputCollection);
        $this->assertCount($expectedCount, $collection);
    }

    #[DataProvider('aggregateDataProvider')]
    public function testToArray($inputCollection, int $expectedCount)
    {
        $collection = new TupleCollection($inputCollection);
        $result = $collection->toArray();
        $this->assertIsArray($result);
        $this->assertCount($expectedCount, $result);
    }

    #[DataProvider('aggregateDataProvider')]
    public function testOffsetGet($inputCollection, int $expectedCount)
    {
        $collection = new TupleCollection($inputCollection);
        $comparator = self::isTuple($collection[0]);
        if($comparator){
            $this->assertTrue($comparator);
        }else{
            $this->assertFalse($comparator);
        }
    }

    public function testOffsetSetNormal()
    {
        $collection = new TupleCollection();
        $collection[0] = ['first','first element'];
        $this->assertCount(1, $collection);
    }

    public function testOffsetSetNullOffset()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $this->assertCount(1, $collection);
        $collection[] = ['second','second element'];
        $this->assertCount(2, $collection);
    }

    public function testOffsetSetThrowsWhenOffsetIsNotAnInt()
    {
        $collection = new TupleCollection();
        $this->expectException(CollectionException::class);
        $collection['first'] = ['first','first element'];
    }
    public function testOffsetSetThrowsWhenOffsetIsNotATuple()
    {
        $collection = new TupleCollection();
        $this->expectException(CollectionException::class);
        $collection[0] = ['not a'=>'tuple'];
    }

    public function testOffsetIsNegative()
    {
        $collection = new TupleCollection();
        $this->assertNull($collection[-1]);
        $this->expectException(CollectionException::class);
        $collection[-1] = ['not a'=>'tuple'];
    }

    public function testUnsetNegativeOffset()
    {
        $collection = new TupleCollection();
        $collection[0] = ['first','first element'];
        $this->expectException(CollectionException::class);
        unset($collection[-1]);
    }

    public function testGetMissingOffset()
    {
        $collection = new TupleCollection();
        $this->assertEquals(0, $collection->count());
        $this->assertNull($collection[5]);
    }

    public function testTupleAdd()
    {
        $collection = new TupleCollection();
        $collection
            ->add('first','first element')
            ->add('second','second element');
        [$firstKey, $firstValue] = $collection[0];
        [$secondKey, $secondValue] = $collection[1];
        $this->assertCount(2, $collection);
        $this->assertEquals('first', $firstKey);
        $this->assertEquals('second', $secondKey);
        $this->assertEquals('first element', $firstValue);
        $this->assertEquals('second element', $secondValue);
    }

    public function testTupleAddUniqueStrings()
    {
        $collection = new TupleCollection();
        $collection->addUnique('first','first element');
        $collection->addUnique('second','second element');
        $this->assertCount(2, $collection);
        $collection->addUnique('first','second element');
        $this->assertCount(2, $collection);
    }

    public function testTupleAddUniqueObjects()
    {
        $collection = new TupleCollection();
        $newObj1 = new stdClass();
        $newObj2 = new stdClass();
        $collection->addUnique('first',$newObj1);
        $collection->addUnique('second',$newObj2);
        $collection->addUnique('third',$newObj2);
        $collection->addUnique($newObj2,"object 2");
        $this->assertCount(2, $collection);
    }

    public function testTupleAddUniqueByKey()
    {
        $collection = new TupleCollection();
        $collection->addUniqueByKey('first','first element');
        $collection->addUniqueByKey('second','second element');
        $collection->addUniqueByKey('third','third element');
        $this->assertCount(3, $collection);
        $collection->addUniqueByKey('third','third element');
        $this->assertCount(3, $collection);
    }

    public function testTupleAddUniqueByKeyArray()
    {
        $collection = new TupleCollection();
        $collection->addUniqueByKey(['1,2,3'],'first element');
        $collection->addUniqueByKey(['1,2,3,4'],'second element');
        $collection->addUniqueByKey(['1,2,3,4'],'third element');
        $this->assertCount(2, $collection);
    }

    public function testTupleAddUniqueByValue()
    {
        $collection = new TupleCollection();
        $collection->addUniqueByValue('first','first element');
        $collection->addUniqueByValue('second','second element');
        $collection->addUniqueByValue('third','third element');
        $this->assertCount(3, $collection);
        $collection->addUniqueByValue('third','third element');
        $this->assertCount(3, $collection);
    }

    public function testTupleRemoveFirstByKey()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->addUnique('second','second element');
        $collection->addUniqueByKey('third','third element');
        $collection->addUniqueByValue('fourth','fourth element');
        $this->assertCount(4, $collection);
        $collection->removeFirstByKey('second');
        $this->assertCount(3, $collection);
        $collection->removeFirstByKey('third');
        $this->assertCount(2, $collection);
        $findFirst=$collection->findOneByKey('first');
        $findFourth=$collection->findOneByKey('fourth');
        $this->assertEquals(['first','first element'],$findFirst);
        $this->assertEquals(['fourth','fourth element'],$findFourth);
    }

    public function testTupleRemoveAllByKey()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('first','first element');
        $collection->add('third','third element');
        $collection->add('third','third element');
        $this->assertCount(4, $collection);
        $collection->removeAllByKey('third');
        $this->assertCount(2, $collection);
        $collection->removeAllByKey('first');
        $this->assertCount(0, $collection);
    }

    public function testTupleRemoveFirstByValue()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);
        $collection->removeFirstByValue('third');
        $this->assertCount(4, $collection);
        $collection->removeFirstByValue('third element');
        $this->assertCount(3, $collection);
    }

    public function testTupleRemoveAllByValue()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','third element');
        $this->assertCount(4, $collection);
        $collection->removeAllByValue('third');
        $this->assertCount(4, $collection);
        $collection->removeAllByValue('third element');
        $this->assertCount(2, $collection);
    }

    public function testTupleRemoveWhere()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);
        $collection->removeWhere(fn($value,$key)=>str_contains($value,'third'));
        $this->assertCount(3, $collection);
        $this->assertNull($collection[2]);
    }
    public function testTupleFindOneByValue()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);

        $return = $collection->findOneByValue('third');
        $this->assertNull($return);

        $return = $collection->findOneByValue('third element');
        $this->assertIsArray($return);
        $this->assertEquals(['third','third element'],$return);
    }

    public function testTupleFindOneByKey()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);

        $return = $collection->findOneByKey('fifth');
        $this->assertNull($return);

        $return = $collection->findOneByKey('third');
        $this->assertIsArray($return);
        $this->assertEquals(['third','third element'],$return);
    }

    public function testTupleFindAllByValue()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('first','first element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);

        $result = $collection->findAllByValue('first element');
        $this->assertCount(2, $result);
    }
    public function testTupleFindAllByKey()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);

        $result = $collection->findAllByKey('third element');
        $this->assertCount(0, $result);

        $result = $collection->findAllByKey('fourth');
        $this->assertCount(1, $result);
    }
    public function testTupleFindWhere()
    {
        $collection = new TupleCollection();
        $collection->add(1,'first element');
        $collection->add('second','second element');
        $collection->add(3,'third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);
        $result = $collection->findWhere($this->findWhereCallable(...));
        $this->assertCount(2, $result);
    }

    private function findWhereCallable(mixed $value, mixed $key):bool
    {
        return is_int($key) && is_string($value);
    }

    public function testKeys()
    {
        $collection = new TupleCollection();
        $collection->add(1,'first element');
        $collection->add('second','second element');
        $collection->add(3,'third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);
        $keys = $collection->findWhere($this->findWhereCallable(...))->keys();
        $this->assertIsArray($keys);
        $this->assertEquals([1,3],$keys);
    }

    public function testValues()
    {
        $collection = new TupleCollection();
        $collection->add(1,'first element');
        $collection->add('second','second element');
        $collection->add(3,'third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);
        $values = $collection->findWhere($this->findWhereCallable(...))->values();
        $this->assertIsArray($values);
        $this->assertEquals(['first element','third element'],$values);
    }

    public function testFirst()
    {
        $collection = new TupleCollection();
        $collection->add(1,'first element');
        $collection->add('second','second element');
        $collection->add(3,'third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);
        $first = $collection->findWhere($this->findWhereCallable(...))->first();
        $this->assertIsArray($first);
        $this->assertEquals([1,'first element'],$first);
    }

    public function testLast()
    {
        $collection = new TupleCollection();
        $collection->add(1,'first element');
        $collection->add('second','second element');
        $collection->add(3,'third element');
        $collection->add('fourth','fourth element');
        $last = $collection->last();
        $this->assertIsArray($last);
        $this->assertEquals(['fourth','fourth element'],$last);
    }

    public function testIsEmpty()
    {
        $collection = new TupleCollection();
        $this->assertTrue($collection->isEmpty());
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $newCollection = $collection->findWhere(function($value,$key){
            return !str_contains($value,'element');
        });
        $this->assertTrue($newCollection->isEmpty());
    }

    public function testHasKey()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);
        $hasKey = $collection->hasKey('second');
        $this->assertTrue($hasKey);
    }

    public function testHasValue()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(4, $collection);
        $hasValue = $collection->hasValue('third element');
        $this->assertTrue($hasValue);
    }

    public function testReplaceFirstValueByKey()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('second','second element');
        $collection->add('second','second element');
        $collection->add('third','third element');
        $collection->add('fourth','fourth element');
        $this->assertCount(5, $collection);
        $result = $collection->replaceFirstValueByKey('second','second amendment');
        $this->assertEquals('second amendment',$result[1][1]);
        $this->assertEquals('second element',$result[2][1]);
        $this->assertCount(5, $collection);
    }
    public function testReplaceAllValuesByKey()
    {
        $collection = new TupleCollection();
        $collection->add('first','first element');
        $collection->add('first','second element');
        $collection->add('first','third element');
        $collection->add('first','fourth element');
        $this->assertCount(4, $collection);
        $result = $collection->replaceAllValuesByKey('second','second amendment');
        $this->assertEquals('second element',$result[1][1]);
        $result = $collection->replaceAllValuesByKey('first','second amendment');
        $this->assertEquals('second amendment',$result[2][1]);
        $this->assertEquals('second amendment',$result[3][1]);

    }
    #[DataProvider('aggregateDataProvider')]
    public function testAddMany(array $inputCollection, int $expectedCount)
    {
        $collection = new TupleCollection();
        $collection->addMany($inputCollection);
        $this->assertCount($expectedCount, $collection);
        if ($expectedCount === 0) return;
        $this->assertEquals($inputCollection[0],$collection->first());
    }

    #[DataProvider('aggregateDataProvider')]
    public function testAddCollection(array $inputCollection, int $expectedCount)
    {
        $firstCollection = new TupleCollection();
        $firstCollection->addMany($inputCollection);
        $this->assertCount($expectedCount, $firstCollection);

        $secondCollection = new TupleCollection();
        $secondCollection->addMany($inputCollection);
        $this->assertCount($expectedCount, $secondCollection);

        $thirdCollection = new TupleCollection();
        $thirdCollection->addMany($inputCollection);
        $this->assertCount($expectedCount, $thirdCollection);

        $firstCollection->addCollections($secondCollection, $thirdCollection);
        $this->assertCount($expectedCount*3, $firstCollection);
    }

    public function testSortByKeyAscending()
    {
        $collection = new TupleCollection();
        $collection->addMany(self::sortDataProvider());
        $collection->sortByKey();
        $this->assertCount(4, $collection);
        $this->assertEquals('first element',$collection->first()[1]);
        $this->assertEquals('fourth element',$collection[1][1]);
    }
    public function testSortByKeyDescending()
    {
        $collection = new TupleCollection();
        $collection->addMany(self::sortDataProvider());
        $collection->sortByKey(false);
        $this->assertCount(4, $collection);
        $this->assertEquals('second element',$collection->first()[1]);
        $this->assertEquals('third element',$collection[1][1]);
    }
    public function testSortByValueAscending()
    {
        $collection = new TupleCollection();
        $collection->addMany(self::sortDataProvider());
        $collection->sortByValue();
        $this->assertCount(4, $collection);
        $this->assertEquals('first element',$collection->first()[1]);
        $this->assertEquals('fourth element',$collection[1][1]);
    }
    public function testSortByValueDescending()
    {
        $collection = new TupleCollection();
        $collection->addMany(self::sortDataProvider());
        $collection->sortByValue(false);
        $this->assertCount(4, $collection);
        $this->assertEquals('third element',$collection->first()[1]);
        $this->assertEquals('second element',$collection[1][1]);
    }

    public function testTupleMap()
    {
        $collection = new TupleCollection(self::mapArrayProvider());
        $result = $collection->map(function($value,$key) {
            return [$key*2,strtoUpper($value)];
        });
        $this->assertCount(4, $result);
        $this->assertEquals('FIRST ELEMENT',$result->first()[1]);
        $this->assertEquals(2,$result->first()[0]);
    }

    #[DataProvider('aggregateDataProvider')]
    public function testTupleMapAfterRemove(array $inputCollection, int $expectedCount)
    {
        $collection = new TupleCollection($inputCollection);
        $this->assertCount($expectedCount, $collection);
        if ($expectedCount === 0) return;
        $collection->removeFirstByKey($inputCollection[0][0]);
        $this->assertCount($expectedCount-1, $collection);
        $collection = $collection->map(function($value,$key) {
            return [$key,$value];
        });
    }
}
