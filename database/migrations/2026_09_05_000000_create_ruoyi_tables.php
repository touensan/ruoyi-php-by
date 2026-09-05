<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
class CreateRuoyiTables extends Migration
{
    public function up()
    {
        foreach (json_decode(file_get_contents(database_path('schema/ruoyi.json')), true) as $name => $spec) {
            Schema::create($name, function (Blueprint $t) use ($spec) {
                foreach ($spec['columns'] as $c) {
                    if ($c['auto']) { $t->bigIncrements($c['name']); continue; }
                    if (in_array($c['type'], ['BIGINT','INT','TINYINT','SMALLINT'])) $col = $t->bigInteger($c['name']);
                    elseif (in_array($c['type'], ['TEXT','LONGTEXT','MEDIUMTEXT'])) $col = $t->text($c['name']);
                    elseif (in_array($c['type'], ['DATETIME','TIMESTAMP'])) $col = $t->dateTime($c['name']);
                    else $col = $t->string($c['name'], $c['size'] ?: 255);
                    if ($c['nullable']) $col->nullable();
                    if ($c['default'] !== null) $col->default($c['default']);
                }
                $auto = array_filter($spec['columns'], function ($c) { return $c['auto']; });
                if (!$auto && $spec['primary']) $t->primary($spec['primary']);
            });
        }
        Schema::table('sys_user', function (Blueprint $t) { $t->unique('user_name'); });
        Schema::table('sys_role', function (Blueprint $t) { $t->unique('role_key'); });
        Schema::create('sys_access_token', function (Blueprint $t) {
            $t->bigIncrements('id'); $t->unsignedBigInteger('user_id')->index();
            $t->string('token_hash', 64)->unique(); $t->string('ip', 45)->default('');
            $t->string('browser')->default(''); $t->dateTime('created_at'); $t->dateTime('expires_at')->index();
        });
        Schema::create('sys_notice', function (Blueprint $t) {
            $t->bigIncrements('notice_id'); $t->string('notice_title'); $t->string('notice_type', 1)->default('1');
            $t->text('notice_content')->nullable(); $t->string('status',1)->default('0');
            $t->string('create_by')->default(''); $t->dateTime('create_time'); $t->dateTime('update_time')->nullable();
            $t->string('remark')->nullable();
        });
        Schema::create('sys_notice_read', function (Blueprint $t) {
            $t->unsignedBigInteger('notice_id'); $t->unsignedBigInteger('user_id'); $t->dateTime('read_time');
            $t->primary(['notice_id','user_id']);
        });
        Schema::create('gen_table', function (Blueprint $t) {
            $t->bigIncrements('table_id'); $t->string('table_name')->unique(); $t->string('table_comment')->default('');
            $t->string('class_name'); $t->string('module_name')->default('business'); $t->string('business_name');
            $t->string('function_name')->default(''); $t->string('function_author')->default('touensan');
            $t->string('tpl_category')->default('crud'); $t->text('options')->nullable(); $t->dateTime('create_time');
        });
    }
    public function down()
    {
        foreach (['gen_table','sys_notice_read','sys_notice','sys_access_token'] as $name) Schema::dropIfExists($name);
        foreach (array_reverse(array_keys(json_decode(file_get_contents(database_path('schema/ruoyi.json')), true))) as $name) Schema::dropIfExists($name);
    }
}
