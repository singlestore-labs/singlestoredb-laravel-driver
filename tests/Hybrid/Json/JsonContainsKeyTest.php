<?php

namespace SingleStore\Laravel\Tests\Hybrid\Json;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use SingleStore\Laravel\Tests\BaseTest;
use SingleStore\Laravel\Tests\Hybrid\HybridTestHelpers;

class JsonContainsKeyTest extends BaseTest
{
    use HybridTestHelpers;

    #[Test]
    public function json_contains_key()
    {
        $query = DB::table('test')->whereJsonContainsKey('data->value1->value2')->orderBy('id');

        $this->assertEquals(
            "select * from `test` where (JSON_EXTRACT_JSON(data, 'value1', 'value2') IS NOT NULL) order by `id` asc",
            $query->toSql()
        );

        if (! $this->runHybridIntegrations()) {
            return;
        }

        // A key holding a JSON null still exists.
        [$id1, $id2] = $this->insertJsonData([
            ['value1' => ['value2' => 'string']],
            ['value1' => ['value2' => null]],
            ['value1' => ['value3' => 1]],
        ]);

        $this->assertEquals([$id1, $id2], $query->pluck('id')->all());
    }

    #[Test]
    public function json_contains_key_array_index()
    {
        $query = DB::table('test')->whereJsonContainsKey('data->array[1]');

        $this->assertEquals(
            "select * from `test` where (JSON_EXTRACT_JSON(data, 'array', 1) IS NOT NULL)",
            $query->toSql()
        );

        if (! $this->runHybridIntegrations()) {
            return;
        }

        [$id1] = $this->insertJsonData([
            ['array' => ['a', 'b']],
            ['array' => ['a']],
        ]);

        $this->assertEquals([$id1], $query->pluck('id')->all());
    }

    #[Test]
    public function json_doesnt_contain_key()
    {
        $query = DB::table('test')->whereJsonDoesntContainKey('data->value1');

        $this->assertEquals(
            "select * from `test` where not (JSON_EXTRACT_JSON(data, 'value1') IS NOT NULL)",
            $query->toSql()
        );

        if (! $this->runHybridIntegrations()) {
            return;
        }

        [, , $id3] = $this->insertJsonData([
            ['value1' => 'string'],
            ['value1' => null],
            ['value2' => 1],
        ]);

        $this->assertEquals([$id3], $query->pluck('id')->all());
    }
}
