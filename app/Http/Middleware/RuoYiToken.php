<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Support\Facades\DB;
class RuoYiToken
{
    public function handle($request, Closure $next)
    {
        $plain=$request->bearerToken();
        abort_unless(is_string($plain) && strlen($plain)===64,401,'登录已过期');
        $token=DB::table('sys_access_token')->where('token_hash',hash('sha256',$plain))->where('expires_at','>',now())->first();
        abort_unless($token,401,'登录已过期');
        $user=DB::table('sys_user')->where('user_id',$token->user_id)->where('status','0')->whereNull('delete_time')->first();
        abort_unless($user,401,'账号已停用');
        $request->attributes->set('ruoyi_user',$user);
        $request->attributes->set('ruoyi_token',$token);
        $response=$next($request);
        if (!$request->isMethod('GET') && strpos($request->path(),'monitor/operlog')===false) {
            DB::table('sys_oper_log')->insert(['title'=>substr($request->path(),0,50),'business_type'=>0,
                'method'=>$request->method(),'request_method'=>$request->method(),
                'oper_name'=>$user->user_name,'oper_url'=>'/'.$request->path(),'oper_ip'=>$request->ip(),
                'status'=>$response->getStatusCode()<400 ? 0:1,'oper_time'=>now()]);
        }
        return $response;
    }
}
