<?php

declare(strict_types=1);

namespace OFFLINE\Mall\Updates;

use DB;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;
use Schema;

return new class extends Migration
{
    protected $tables = [
        'offline_mall_product_custom_field',
        'offline_mall_product_service',
    ];

    public function up()
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasColumn($tableName, 'sort_order')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->integer('sort_order')->unsigned()->nullable();
            });

            // Keep the order in which the existing records were attached.
            DB::table($tableName)->update(['sort_order' => DB::raw('id')]);
        }
    }

    public function down()
    {
        foreach ($this->tables as $tableName) {
            if (Schema::hasColumn($tableName, 'sort_order')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('sort_order');
                });
            }
        }
    }
};
