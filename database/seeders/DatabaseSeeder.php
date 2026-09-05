<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $password = env('ADMIN_INITIAL_PASSWORD');
        if (!$password || (strlen($password) < 12 || strlen($password) > 72)) throw new \RuntimeException('Set ADMIN_INITIAL_PASSWORD to at least 12 characters before seeding.');
        if (DB::table('sys_user')->exists()) throw new \RuntimeException('Database already initialized; refusing to overwrite users.');
        DB::transaction(function () use ($password) {
            foreach (json_decode(file_get_contents(__DIR__.'/ruoyi.json'), true) as $table => $rows) {
                foreach ($rows as $row) {
                    if ($table === 'sys_user') { if ((int)$row['user_id'] !== 1) continue; $row['password'] = Hash::make($password); }
                    if ($table === 'sys_user_role' || $table === 'sys_user_post') { if ((int)$row['user_id'] !== 1) continue; }
                    DB::table($table)->insert($row);
                }
            }
            DB::table('sys_config')->where('config_key','sys.account.captchaEnabled')->update(['config_value'=>'true']);
        });
    }
}
