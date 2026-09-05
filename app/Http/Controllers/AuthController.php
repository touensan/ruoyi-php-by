<?php
namespace App\Http\Controllers;
use App\Services\RuoYi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Cache,Hash,RateLimiter};
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function captcha()
    {
        if (!config('ruoyi.captcha')) return response()->json(['code'=>200,'captchaEnabled'=>false]);
        abort_unless(function_exists('imagecreatetruecolor'),503,'验证码需要 GD 扩展');
        $uuid=(string)Str::uuid();$a=random_int(1,9);$b=random_int(1,9);
        Cache::put('captcha:'.$uuid,(string)($a+$b),120);
        $im=imagecreatetruecolor(150,44);imagefill($im,0,0,imagecolorallocate($im,245,248,252));
        imagestring($im,5,18,14,"$a + $b = ?",imagecolorallocate($im,35,69,110));
        ob_start();imagepng($im);$png=ob_get_clean();imagedestroy($im);
        return response()->json(['code'=>200,'captchaEnabled'=>true,'uuid'=>$uuid,'img'=>base64_encode($png)]);
    }
    private function checkCaptcha(Request $r)
    {
        if(config('ruoyi.captcha')) {
            $answer=Cache::pull('captcha:'.$r->input('uuid',''));
            abort_unless($answer!==null && hash_equals((string)$answer,(string)$r->input('code','')),422,'验证码错误或已过期');
        }
    }
    public function login(Request $r)
    {
        $r->validate(['username'=>'required|string|max:30','password'=>'required|string|max:200']);
        $key='login:'.hash('sha256',Str::lower($r->username).'|'.$r->ip());
        abort_if(RateLimiter::tooManyAttempts($key,5),429,'尝试过多，请稍后再试');
        $this->checkCaptcha($r);
        $u=DB::table('sys_user')->where('user_name',$r->username)->where('status','0')->whereNull('delete_time')->first();
        $ok=$u && Hash::check($r->password,$u->password);
        DB::table('sys_logininfor')->insert(['user_name'=>$r->username,'ipaddr'=>$r->ip(),'status'=>$ok?'0':'1','msg'=>$ok?'登录成功':'登录失败','login_time'=>now()]);
        if(!$ok) {RateLimiter::hit($key,600);abort(422,'用户名或密码错误');}
        RateLimiter::clear($key);$plain=bin2hex(random_bytes(32));
        DB::table('sys_access_token')->insert(['user_id'=>$u->user_id,'token_hash'=>hash('sha256',$plain),'ip'=>$r->ip(),
            'browser'=>substr($r->userAgent() ?? '',0,255),'created_at'=>now(),'expires_at'=>now()->addMinutes(config('ruoyi.token_minutes'))]);
        DB::table('sys_user')->where('user_id',$u->user_id)->update(['login_ip'=>$r->ip(),'login_date'=>now()]);
        return ['code'=>200,'msg'=>'操作成功','token'=>$plain];
    }
    public function register(Request $r)
    {
        abort_unless(config('ruoyi.registration'),403,'注册未开放');$this->checkCaptcha($r);
        $r->validate(['username'=>'required|alpha_dash|min:3|max:30|unique:sys_user,user_name','password'=>'required|string|min:12|max:100']);
        abort_if(strlen($r->password)>72,422,'密码最多 72 字节');
        DB::table('sys_user')->insert(['user_name'=>$r->username,'nick_name'=>$r->username,'password'=>Hash::make($r->password),'create_time'=>now()]);
        return ['code'=>200,'msg'=>'注册成功'];
    }
    public function info(Request $r)
    {
        $u=$r->attributes->get('ruoyi_user');$user=RuoYi::camel($u);$user['admin']=(int)$u->user_id===1;
        $roles=RuoYi::roles($u->user_id);$user['roles']=$roles->map([RuoYi::class,'camel']);
        $user['dept']=RuoYi::camel(DB::table('sys_dept')->where('dept_id',$u->dept_id)->first());
        return ['code'=>200,'user'=>$user,'roles'=>$roles->pluck('role_key')->all(),
            'permissions'=>$user['admin']?['*:*:*']:RuoYi::menus($u->user_id)->pluck('perms')->filter()->values()->all()];
    }
    public function routers(Request $r) {return ['code'=>200,'data'=>RuoYi::routers(RuoYi::menus($r->attributes->get('ruoyi_user')->user_id))];}
    public function logout(Request $r) {DB::table('sys_access_token')->where('id',$r->attributes->get('ruoyi_token')->id)->delete();return ['code'=>200,'msg'=>'已退出'];}
    public function unlock(Request $r) {abort_unless(Hash::check((string)$r->password,$r->attributes->get('ruoyi_user')->password),422,'密码错误');return ['code'=>200];}
}
