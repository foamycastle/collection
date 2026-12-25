<?php
/*
 *  Author: Aaron Sollman
 *  Email:  unclepong@gmail.com
 *  Date:   12/24/26
 *  Time:   20:44
*/


namespace Foamycastle\Utilities\tests;

use Foamycastle\Collection\AggregateDataProvider;
use Foamycastle\Collection\CollectionException;
use Foamycastle\Collection\ScalarCollection;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use stdClass;

class ScalarCollectionTest extends TestCase
{
    public static function aggregateDataProvider():\Generator
    {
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

    #[AggregateDataProvider]
    public static function uniqueKeyDataProvider():array
    {
        return [
            ['key'=>'value','star'=>'fruit',23=>'the-mountain','unique'=>'decisions'], 4
        ];
    }

    #[AggregateDataProvider]
    public static function nonUniqueKeyDataProvider():array
    {
        return [
            ['key'=>'value','Key'=>'fruit'],2
        ];
    }

    public static function nonScalarDataProvider():array
    {
        return [
            [['key'=>'value','Key'=>['non-scalar-value'=>'this-one']]],
            [['key'=>'value','Key'=>null]],
            [['key'=>'value','Key'=>new stdClass()]],
        ];
    }

    public static function nonUniqueValueDataProvider():array
    {
        return [
            [['key'=>'value','Key'=>'value']],
            [['telephone'=>'value','Key'=>'value']],
        ];
    }

    #[DataProvider('aggregateDataProvider')]
    public function test__construct(array $inputArray, int $expectedCount)
    {
        $collection = new ScalarCollection($inputArray);
        if($expectedCount!=0) {
            $this->assertCount($expectedCount, $collection);
        }else{
            $this->expectException(CollectionException::class);
        }
    }
    #[DataProvider('aggregateDataProvider')]
    public function testAddNonUniqueKeyWithPreserveKeys(array $inputArray, int $expectedCount)
    {
        $collection = new ScalarCollection($inputArray)->preserveKeys();
        $this->assertCount($expectedCount, $collection);
        $this->expectException(CollectionException::class);
        $collection->add('key','Non-unique key');
        $this->assertEquals('value', $collection->get('key'));
    }

    #[DataProvider('aggregateDataProvider')]
    public function testAddNonUniqueKeyWithoutPreserveKeys(array $inputArray, int $expectedCount)
    {
        $collection = new ScalarCollection($inputArray)->overwriteKeys();
        $this->assertCount($expectedCount, $collection);
        $collection->add('key','Non-unique key');
        $this->assertEquals('Non-unique key', $collection->get('key'));
    }

    #[DataProvider('nonUniqueValueDataProvider')]
    public function testNonUniqueValuesWithUniqueValuesOn(array $inputArray)
    {
        $collection = new ScalarCollection($inputArray);
        $this->assertCount(2, $collection);
        $collection->clear()->uniqueValues();
        $this->expectException(CollectionException::class);
        $collection->addMany($inputArray);
    }

    #[DataProvider('nonUniqueValueDataProvider')]
    public function testNonUniqueValuesWithoutUniqueValues(array $inputArray)
    {
        $collection = new ScalarCollection($inputArray);
        $this->assertCount(2, $collection);
        $collection->clear();
        $collection->addMany($inputArray);
        $this->assertCount(2, $collection);
    }

    #[DataProvider('nonScalarDataProvider')]
    public function testAddNonScalarValuesInConstruction(array $inputArray)
    {
        $this->expectException(CollectionException::class);
        $collection = new ScalarCollection($inputArray);
    }
    #[DataProvider('nonScalarDataProvider')]
    public function testAddNonScalarValuesWithAddMany(array $inputArray)
    {
        $this->expectException(CollectionException::class);
        $collection = new ScalarCollection();
        $collection->addMany($inputArray);
    }

    public function testReplaceAllValuesByKeyWhereKeyIsList()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);

        $this->assertEquals('value',$collection->get('key'));
        $this->assertEquals('fruit',$collection->get('star'));
        $this->assertEquals('decisions',$collection->get('unique'));

        $collection->replaceAllValuesByKey(['key','star','unique'],'replaced');

        $this->assertEquals('replaced',$collection->get('key'));
        $this->assertEquals('replaced',$collection->get('star'));
        $this->assertEquals('replaced',$collection->get('unique'));
    }
    public function testReplaceAllValuesByKeyWhenKeyIsNotList()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $this->expectException(CollectionException::class);
        $collection->replaceAllValuesByKey(['key'=>'value'],'replaced');
    }

    public function testReplaceAllValuesByKeyWhenKeyIsSingleValue()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $this->assertEquals('value',$collection->get('key'));
        $collection->replaceAllValuesByKey('key','replaced');
        $this->assertEquals('replaced',$collection->get('key'));
    }
    public function testReplaceFirstValueByKey()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $this->assertEquals('value',$collection->get('key'));
        $collection->replaceFirstValueByKey('key','replaced');
        $this->assertEquals('replaced',$collection->get('key'));
    }

    public function testFindOneByKey()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->findOneByKey(23);
        $this->assertEquals('the-mountain', $result);
    }
    public function testFindOneByValue()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->findOneByValue('the-mountain');
        $this->assertNotNull($result);
    }
    public function testFindOneByKeyWhereNotFound()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->findOneByKey(999);
        $this->assertNull($result);
    }
    public function testFindOneByValueWhereNotFound()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->findOneByValue('the-billygoat');
        $this->assertNull($result);
    }
    public function testFindAllByKeyWhereKeyIsList(){
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->findAllByKey(['key',23]);
        $this->assertCount(2, $result);
        $this->assertEquals('value',$collection->get('key'));
        $this->assertEquals('the-mountain',$collection->get(23));
    }

    public function testFindAllByKeyWhereKeyIsSingleValue()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->findAllByKey('key');
        $this->assertCount(1, $result);
        $this->assertEquals('value',$collection->first());
    }
    public function testFindAllByKeyWhereListIsNotAccepted()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $this->expectException(CollectionException::class);
        $result = $collection->findAllByKey(['key'=>'value']);
    }
    public function testRemoveAllByValueWhenValueIsList()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->removeAllByValue(['value','the-mountain','beef cheeks','gloat powder']);
        $this->assertCount(2, $result);
        $this->assertEquals('fruit',$result->first());
    }

    public function testRemoveAllByKeyWhenKeyIsArray()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->removeAllByKey(['key',23]);
        $this->assertCount(2, $result);
        $this->assertEquals('fruit',$result->first());
    }

    public function testRemoveAllByKeyWhenKeyIsString()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->removeAllByKey('key');
        $this->assertCount(3, $result);
        $this->assertEquals('fruit',$result->first());
    }

    public function testRemoveAllByKeyWhenKeyIsNumeric()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->removeAllByKey(23);
        $this->assertCount(3, $result);
        $this->assertEquals('value',$result->first());
    }

    public function testRemoveOneByKey()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->removeFirstByKey('key');
        $this->assertCount(3, $result);
        $this->assertEquals('fruit',$result->first());
    }

    public function testRemoveOneByValue()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->removeFirstByValue('the-mountain');
        $this->assertCount(3, $result);
        $this->assertNull($result->findOneByKey(23));
    }

    public function testRemoveWhere()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->removeWhere(fn($tValue) => $tValue == 'the-mountain');
        $this->assertCount(3, $result);
        $this->assertNull($result->findOneByValue('the-mountain'));
    }

    public function testFindWhere()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->findWhere(fn($tValue) => $tValue == 'the-mountain');
        $this->assertCount(1, $result);
        $this->assertEquals('the-mountain',$result->first());
    }

    public function testSortByKey()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->sortByKey(true);
        $this->assertEquals('the-mountain',$result->first());
        $this->assertEquals('decisions',$result->last());
    }
    public function testSortByValue()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->sortByValue(true);
        $this->assertEquals('decisions',$result->first());
        $this->assertEquals('value',$result->last());
    }

    public function testMap()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->map(fn($tValue,$tKey)=> $tValue.$tKey);
        $this->assertEquals('valuekey',$result->first());
    }

    public function testForeach()
    {
        $array = self::uniqueKeyDataProvider()[0];
        $collection = new ScalarCollection($array);
        foreach ($collection as $tKey=>$tValue){
            $this->assertEquals(key($array),$tKey);
            $this->assertEquals(current($array),$tValue);
            next($array);
        }
    }

    public function testHasValue()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->hasValue('value');
        $this->assertTrue($result);
    }

    public function testHasKey()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->hasKey('key');
        $this->assertTrue($result);
    }

    public function testValues()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->values();
        $this->assertCount(4, $result);
    }

    public function testKeys()
    {
        $collection = new ScalarCollection(self::uniqueKeyDataProvider()[0]);
        $result = $collection->keys();
        $this->assertCount(4, $result);
    }

}
