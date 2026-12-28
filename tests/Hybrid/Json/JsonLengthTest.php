<?php

namespace SingleStore\Laravel\Tests\Hybrid\Json;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use SingleStore\Laravel\Tests\BaseTest;
use SingleStore\Laravel\Tests\Hybrid\HybridTestHelpers;

class JsonLengthTest extends BaseTest
{
    use HybridTestHelpers;

    #[Test]
    public function json_length_with_path()
    {
        $query = DB::table('test')->whereJsonLength('data->value1->array', '>', 1);

        $this->assertEquals(
            "select * from `test` where JSON_LENGTH(JSON_EXTRACT_JSON(data, 'value1', 'array')) > ?",
            $query->toSql()
        );

        $this->assertSame(1, $query->getBindings()[0]);

        if (! $this->runHybridIntegrations()) {
            return;
        }

        [$id1] = $this->insertJsonData([
            ['value1' => ['array' => [1, 2, 3]]],
            ['value1' => ['array' => [1]]],
            ['value1' => []],
        ]);

        $this->assertEquals($id1, $query->first()->id);
        $this->assertEquals(1, $query->count());
    }

    #[Test]
    public function json_length_without_path()
    {
        $query = DB::table('test')->whereJsonLength('data', 2);

        $this->assertEquals(
            'select * from `test` where JSON_LENGTH(data) = ?',
            $query->toSql()
        );

        if (! $this->runHybridIntegrations()) {
            return;
        }

        [, $id2] = $this->insertJsonData([
            [1],
            [1, 2],
        ]);

        $this->assertEquals($id2, $query->first()->id);
        $this->assertEquals(1, $query->count());
    }
}
