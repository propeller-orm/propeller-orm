<?php

/**
 * This file is part of the Propel package.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @license    MIT License
 */

/**
 * Test class for PHP5ObjectBuilder.
 *
 * @author     François Zaninotto
 * @version    $Id$
 * @package    generator.builder.om
 */
class PHP5ObjectBuilderTest extends \PHPUnit\Framework\TestCase
{
    protected $builder;

    public function setUp(): void
    {
        $builder = new TestablePHP5ObjectBuilder(new Table('Foo'));
        $builder->setPlatform(new MysqlPlatform());
        $this->builder = $builder;
    }

    public static function getDefaultValueStringProvider()
    {
        $col1 = new Column('Bar');
        $col1->setDomain(new Domain('VARCHAR'));
        $col1->setDefaultValue(new ColumnDefaultValue('abc', ColumnDefaultValue::TYPE_VALUE));
        $val1 = "'abc'";
        $col2 = new Column('Bar');
        $col2->setDomain(new Domain('INTEGER'));
        $col2->setDefaultValue(new ColumnDefaultValue(1234, ColumnDefaultValue::TYPE_VALUE));
        $val2 = "1234";
        $col3 = new Column('Bar');
        $col3->setDomain(new Domain('DATE'));
        $col3->setDefaultValue(new ColumnDefaultValue('0000-00-00', ColumnDefaultValue::TYPE_VALUE));
        $val3 = "NULL";

        return array(
            array($col1, $val1),
            array($col2, $val2),
            array($col3, $val3),
        );
    }

    /**
     * @dataProvider getDefaultValueStringProvider
     */
    public function testGetDefaultValueString($column, $value)
    {
        $this->assertEquals($value, $this->builder->getDefaultValueString($column));
    }

    public function testGetDefaultKeyType()
    {
        $this->assertEquals('TYPE_PHPNAME', $this->builder->getDefaultKeyType());
    }

    public function testCanonicalCastsAndUnsavedObjectExport()
    {
        $builder = new PropelQuickBuilder();
        $builder->setSchema('<database name="cast_test">
            <table name="cast_example">
                <column name="id" type="DOUBLE" primaryKey="true" />
                <column name="active" type="BOOLEAN" />
                <column name="score" type="DOUBLE" />
            </table>
        </database>');
        $this->assertDoesNotMatchRegularExpression('/\((boolean|integer|double|binary)\)/', $builder->getClasses());
        $builder->buildClasses();
        $this->assertSame(1.25, CastExamplePeer::getPrimaryKeyFromRow(['1.25']));
        $model = new CastExample();
        $model->hydrate([null, '1', '1.25']);
        $this->assertSame(['Id' => null, 'Active' => true, 'Score' => 1.25], $model->toArray());
        $this->assertSame('*RECURSION*', $model->toArray(BasePeer::TYPE_PHPNAME, true, ['CastExample' => ['' => true]]));
    }
}

class TestablePHP5ObjectBuilder extends PHP5ObjectBuilder
{
    public function getDefaultValueString(Column $col)
    {
        return parent::getDefaultValueString($col);
    }
}
