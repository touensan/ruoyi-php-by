<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB,Hash,Cache};

class RuoYiTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void {parent::setUp();if(getenv('EXPECT_DATABASE'))$this->assertSame(getenv('EXPECT_DATABASE'),DB::getDriverName());$this->seed();}
    private function token($username='admin',$password='test-only-password-123') {return $this->postJson('/api/login',compact('username','password'))->assertOk()->assertJson(['code'=>200])->json('token');}
    private function admin(){return $this->withToken($this->token());}
    private function limitedUser($scope='5')
    {
        DB::table('sys_user')->insert(['user_id'=>9,'user_name'=>'reader','nick_name'=>'Reader','password'=>Hash::make('reader-password-123'),'dept_id'=>105,'create_time'=>now()]);
        DB::table('sys_role')->where('role_id',2)->update(['data_scope'=>$scope]);
        DB::table('sys_user_role')->insert(['user_id'=>9,'role_id'=>2]);
        DB::table('sys_role_menu')->where('role_id',2)->delete();
        foreach(['system:user:list','system:user:query'] as $perm)DB::table('sys_role_menu')->insert(['role_id'=>2,'menu_id'=>DB::table('sys_menu')->where('perms',$perm)->value('menu_id')]);
    }
    public function test_authentication_and_logout_revoke_token()
    {
        $this->getJson('/api/getInfo')->assertStatus(401);$token=$this->token();
        $this->withToken($token)->getJson('/api/getInfo')->assertOk()->assertJsonPath('user.userName','admin')->assertJsonMissing(['password'=>'test-only-password-123']);
        $this->assertArrayNotHasKey('password',$this->getJson('/api/getInfo')->json('user'));
        $this->getJson('/api/getRouters')->assertOk()->assertJsonPath('data.0.component','Layout');
        $this->postJson('/api/logout')->assertOk();$this->getJson('/api/getInfo')->assertStatus(401);
    }
    public function test_unified_backend_inherits_common_without_granting_superuser()
    {
        $this->limitedUser();
        $commonMenus = DB::table('sys_role_menu')->where('role_id',2)->pluck('menu_id')->all();
        $configMenu = DB::table('sys_menu')->where('perms','system:config:list')->value('menu_id');
        DB::table('sys_menu')->where('menu_id',$configMenu)->update(['perms'=>'system:config:list,member:read']);
        DB::table('sys_role_menu')->where('role_id',1)->delete();
        DB::table('sys_role_menu')->insert(['role_id'=>1,'menu_id'=>$configMenu]);
        DB::table('sys_role')->where('role_id',1)->update(['data_scope'=>'5']);
        DB::table('sys_user_role')->where('user_id',9)->update(['role_id'=>1]);
        $manager = $this->token('reader','reader-password-123');
        $root = $this->token();
        $this->withToken($manager)->getJson('/api/getInfo')->assertOk()->assertJsonPath('user.admin',false);
        $info = $this->getJson('/api/getInfo')->json();
        $this->assertEqualsCanonicalizing(['admin','common'],$info['roles']);
        $this->assertCount(1,$info['user']['roles']);
        $this->assertNotContains('*:*:*',$info['permissions']);
        $this->assertContains('member:read',$info['permissions']);
        $this->assertContains('system:config:list',$info['permissions']);
        $this->getJson('/api/system/user/list')->assertOk()->assertJsonPath('total',1);
        $this->getJson('/api/system/config/list')->assertOk();
        $this->getJson('/api/system/user/profile')->assertOk();
        $this->postJson('/api/system/role',['roleName'=>'forbidden'])->assertStatus(403);
        $this->withToken($root)->getJson('/api/getInfo')->assertJsonPath('permissions',['*:*:*']);
        $this->assertContains('common',$this->getJson('/api/getInfo')->json('roles'));
        $this->getJson('/api/system/user/profile')->assertOk();

        DB::table('sys_role')->where('role_id',2)->update(['status'=>'1']);
        $this->withToken($manager)->getJson('/api/getInfo')->assertJsonPath('roles',['admin']);
        $this->getJson('/api/system/user/list')->assertStatus(403);
        $this->getJson('/api/system/config/list')->assertOk();
        DB::table('sys_role')->where('role_id',2)->update(['status'=>'0','delete_time'=>now()]);
        $this->getJson('/api/system/user/list')->assertStatus(403);
        DB::table('sys_role')->where('role_id',2)->update(['delete_time'=>null]);
        DB::table('sys_menu')->whereIn('menu_id',$commonMenus)->update(['status'=>'1']);
        $this->getJson('/api/system/user/list')->assertStatus(403);
        DB::table('sys_menu')->whereIn('menu_id',$commonMenus)->update(['status'=>'0']);
        DB::table('sys_role')->where('role_id',1)->update(['status'=>'1']);
        $this->getJson('/api/getInfo')->assertJsonPath('roles',[]);
        $this->getJson('/api/system/config/list')->assertStatus(403);
        $this->getJson('/api/system/user/list')->assertStatus(403);
        DB::table('sys_user_role')->where('user_id',9)->update(['role_id'=>2]);
        $this->getJson('/api/getInfo')->assertJsonPath('roles',['common']);
        $this->getJson('/api/system/user/list')->assertOk();
        $this->getJson('/api/system/config/list')->assertStatus(403);
        $this->getJson('/api/system/user/profile')->assertOk();
    }

    public function test_captcha_is_required_and_one_time()
    {
        config(['ruoyi.captcha'=>true]);Cache::put('captcha:test','4',120);
        $data=['username'=>'admin','password'=>'test-only-password-123','uuid'=>'test','code'=>'4'];
        $this->postJson('/api/login',$data)->assertOk();$this->postJson('/api/login',$data)->assertStatus(422);
    }
    public function test_permissions_and_data_scope_enforced_on_list_and_detail()
    {
        $this->limitedUser();$this->withToken($this->token('reader','reader-password-123'));
        $this->getJson('/api/system/user/list')->assertOk()->assertJsonPath('total',1)->assertJsonPath('rows.0.userName','reader');
        $this->getJson('/api/system/user/1')->assertStatus(404);
        $this->postJson('/api/system/user',['userName'=>'intruder'])->assertStatus(403);
        $this->getJson('/api/system/setting')->assertStatus(403);
    }
    public function test_user_crud_and_protected_admin()
    {
        $this->admin();$id=$this->postJson('/api/system/user',['userName'=>'newuser','nickName'=>'New','password'=>'new-user-pass-123','deptId'=>100,'roleIds'=>[2]])->assertOk()->json('data');
        $this->getJson('/api/system/user/'.$id)->assertOk()->assertJsonPath('data.userName','newuser')->assertJsonMissing(['password'=>'new-user-pass-123']);
        $this->putJson('/api/system/user',['userId'=>$id,'nickName'=>'Changed'])->assertOk();
        $this->assertDatabaseHas('sys_user',['user_id'=>$id,'nick_name'=>'Changed']);
        $this->deleteJson('/api/system/user/1')->assertStatus(403);
        $this->deleteJson('/api/system/user/'.$id)->assertOk();
        $this->getJson('/api/system/user/'.$id)->assertStatus(404);
    }
    public function test_password_change_revokes_all_sessions()
    {
        $one=$this->token();$two=$this->token();$this->withToken($one)->putJson('/api/system/user/profile/updatePwd',['oldPassword'=>'test-only-password-123','newPassword'=>'changed-password-123'])->assertOk();
        $this->withToken($two)->getJson('/api/getInfo')->assertStatus(401);
        $this->token('admin','changed-password-123');
    }
    public function test_menu_parent_cycles_are_rejected()
    {
        $this->admin();$this->putJson('/api/system/menu',['menuId'=>1,'parentId'=>100])->assertStatus(422);
        $this->putJson('/api/system/dept',['deptId'=>100,'parentId'=>103])->assertStatus(422);
    }
    public function test_settings_encrypt_secrets_and_mask_responses()
    {
        $this->admin();$data=['epayVersion'=>'v1','merchantKey'=>'test-key-not-real','enabledPayTypes'=>['alipay']];
        $this->putJson('/api/system/setting/payment',$data)->assertOk();
        $stored=DB::table('sys_system_setting')->where('setting_key','by.payment')->value('setting_value');$this->assertStringNotContainsString('test-key-not-real',$stored);
        $this->getJson('/api/system/setting')->assertOk()->assertJsonPath('data.payment.merchantKey','********');
        $this->getJson('/api/site/config')->assertOk()->assertJsonMissing(['merchantKey'=>'********']);
        $this->putJson('/api/system/setting/payment',array_merge($data,['merchantKey'=>'********']))->assertOk();
        $this->assertSame('test-key-not-real',\App\Http\Controllers\SettingController::settings('payment')['merchantKey']);
    }
    public function test_invalid_payment_callback_never_acknowledged()
    {
        $this->post('/api/system-config/payment/notify',['sign'=>'fake','trade_status'=>'TRADE_SUCCESS'])->assertSee('fail');
    }
    public function test_config_dictionary_and_generation()
    {
        $this->admin();$this->getJson('/api/system/dict/data/type/sys_user_sex')->assertOk()->assertJsonCount(3,'data');
        $this->getJson('/api/system/config/configKey/sys.account.captchaEnabled')->assertOk();
        $this->postJson('/api/tool/gen/importTable',['tables'=>'sys_post'])->assertOk();$id=DB::table('gen_table')->value('table_id');
        $response=$this->getJson('/api/tool/gen/preview/'.$id)->assertOk();$files=$response->json('data');
        $this->assertArrayHasKey('app/Models/SysPost.php',$files);$this->assertStringContainsString('class SysPost',$files['app/Models/SysPost.php']);
        $this->postJson('/api/tool/gen/importTable',['tables'=>'../../.env'])->assertStatus(422);
    }
    public function test_export_excludes_passwords()
    {
        $this->admin();$response=$this->post('/api/system/user/export')->assertOk();
        $csv=$response->streamedContent();$this->assertStringNotContainsString('password',$csv);$this->assertStringContainsString('userName',$csv);
    }
    public function test_failed_logins_are_rate_limited()
    {
        for($i=0;$i<5;$i++)$this->postJson('/api/login',['username'=>'admin','password'=>'wrong'])->assertStatus(422);
        $this->postJson('/api/login',['username'=>'admin','password'=>'wrong'])->assertStatus(429);
    }
    public function test_upload_rejects_scripts_and_accepts_image()
    {
        if(!extension_loaded('fileinfo'))$this->markTestSkipped('fileinfo is required for upload integration');
        $this->admin();\Illuminate\Support\Facades\Storage::fake('public');
        $file=\Illuminate\Http\UploadedFile::fake()->create('shell.php',1,'application/x-php');
        $this->postJson('/api/common/upload',['file'=>$file])->assertStatus(422);
        $file=\Illuminate\Http\UploadedFile::fake()->image('avatar.png',32,32);
        $response=$this->postJson('/api/system/user/profile/avatar',['avatarfile'=>$file])->assertOk();
        $this->assertStringContainsString('/storage/avatars/',$response->json('imgUrl'));
    }
    public function test_menu_sort_and_dept_move_update_descendants()
    {
        $this->admin();$this->putJson('/api/system/menu/updateSort',['menuIds'=>'100,101','orderNums'=>'2,1'])->assertOk();
        $this->assertDatabaseHas('sys_menu',['menu_id'=>100,'order_num'=>2]);
        $this->putJson('/api/system/dept',['deptId'=>101,'parentId'=>102])->assertOk();
        $this->assertDatabaseHas('sys_dept',['dept_id'=>103,'ancestors'=>'0,100,102,101']);
    }

}
