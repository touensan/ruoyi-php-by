<?php
namespace App\Http\Controllers;
use App\Services\RuoYi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Crypt};

class SettingController extends Controller
{
    private const SECRETS=['merchantKey','merchantPrivateKey','password'];
    public static function defaults($group)
    {
        return [
            'site'=>['title'=>'RuoYi-PHP BY','logo'=>'','favicon'=>'','description'=>'Laravel 后台管理系统','keywords'=>'','frontendHeadCode'=>'','siteUrl'=>'','icpNo'=>'','publicSecurityNo'=>'','customerServiceEmail'=>'','copyright'=>'RuoYi-PHP BY','defaultLanguage'=>'zh-CN','enableSeo'=>true],
            'payment'=>['enabled'=>false,'provider'=>'epay','epayVersion'=>'v1','gatewayUrl'=>'','merchantId'=>'','merchantKey'=>'','merchantPrivateKey'=>'','platformPublicKey'=>'','enabledPayTypes'=>[],'notifyUrl'=>'','returnUrl'=>''],
            'mail'=>['enabled'=>false,'provider'=>'smtp','host'=>'','port'=>465,'username'=>'','password'=>'','fromEmail'=>'','fromName'=>'RuoYi-PHP BY','encryption'=>'ssl','testRecipient'=>'']
        ][$group];
    }
    public static function settings($group,$redact=false)
    {
        $value=DB::table('sys_system_setting')->where('setting_key','by.'.$group)->value('setting_value');
        $data=array_merge(self::defaults($group),$value?json_decode($value,true):[]);
        foreach(self::SECRETS as $key)if(!empty($data[$key]))$data[$key]=$redact?'********':Crypt::decryptString($data[$key]);
        return $data;
    }
    public function site(){return ['code'=>200,'data'=>self::settings('site')];}
    public function show()
    {
        RuoYi::authorize('system:setting:query');return ['code'=>200,'data'=>['site'=>self::settings('site',true),'payment'=>self::settings('payment',true),'mail'=>self::settings('mail',true),'generated'=>$this->urls()]];
    }
    private function urls(){return ['notifyUrl'=>rtrim(config('app.url'),'/').'/api/system-config/payment/notify','returnUrl'=>rtrim(config('app.url'),'/').'/api/system-config/payment/return'];}
    public function save(Request $r,$group)
    {
        RuoYi::authorize('system:setting:edit');abort_unless(in_array($group,['site','payment','mail']),404);
        $data=self::settings($group);foreach(self::defaults($group) as $k=>$v)if($r->has($k))$data[$k]=$r->input($k)??(is_string($v)?'':$v);
        if($group==='site'){$r->validate(['title'=>'required|string|max:100','siteUrl'=>'nullable|url|max:500']);$data['frontendHeadCode']='';}
        if($group==='payment')$r->validate(['epayVersion'=>'required|in:v1,v2','gatewayUrl'=>'nullable|url|max:500','enabledPayTypes'=>'array','enabledPayTypes.*'=>'in:alipay,wxpay']);
        if($group==='mail')$r->validate(['port'=>'required|integer|min:1|max:65535','encryption'=>'required|in:ssl,tls,none','fromEmail'=>'nullable|email','host'=>'nullable|string|max:253']);
        $old=self::settings($group);
        foreach(self::SECRETS as $k)if(isset($data[$k])){$plain=$data[$k]==='********'?$old[$k]:$data[$k];$data[$k]=$plain!==''?Crypt::encryptString($plain):'';}
        DB::table('sys_system_setting')->updateOrInsert(['setting_key'=>'by.'.$group],['setting_group'=>$group,'setting_value'=>json_encode($data,JSON_UNESCAPED_UNICODE),'remark'=>'','create_by'=>'admin','create_time'=>now(),'update_by'=>$r->attributes->get('ruoyi_user')->user_name,'update_time'=>now()]);
        return ['code'=>200,'msg'=>'保存成功'];
    }
    private function sign($params,$cfg)
    {
        unset($params['sign'],$params['sign_type']);$params=array_filter($params,function($v){return $v!=='' && $v!==null;});ksort($params);
        $parts=[];foreach($params as $k=>$v){abort_unless(is_scalar($v),422);$parts[]=$k.'='.$v;}$text=implode('&',$parts);
        if($cfg['epayVersion']==='v1')return md5($text.$cfg['merchantKey']);
        $key=openssl_pkey_get_private($cfg['merchantPrivateKey']);abort_unless($key,422,'商户私钥无效');
        openssl_sign($text,$signature,$key,OPENSSL_ALGO_SHA256);return base64_encode($signature);
    }
    public function paymentTest(Request $r)
    {
        RuoYi::authorize('system:setting:pay:test');$cfg=self::settings('payment');
        abort_unless($cfg['enabled'] && $cfg['gatewayUrl'] && $cfg['merchantId'] && $cfg['enabledPayTypes'],422,'请先启用并填写支付配置');
        abort_unless(parse_url($cfg['gatewayUrl'],PHP_URL_SCHEME)==='https',422,'支付网关必须使用 HTTPS');
        abort_unless($cfg['epayVersion']==='v1'?$cfg['merchantKey']:$cfg['merchantPrivateKey'],422,'请设置签名密钥');
        $urls=$this->urls();$order='PHPBY'.date('YmdHis').bin2hex(random_bytes(4));
        $params=['pid'=>$cfg['merchantId'],'type'=>$cfg['enabledPayTypes'][0],'out_trade_no'=>$order,'notify_url'=>$cfg['notifyUrl']?:$urls['notifyUrl'],'return_url'=>$cfg['returnUrl']?:$urls['returnUrl'],'name'=>'配置测试','money'=>'0.01'];
        $params['sign']=$this->sign($params,$cfg);$params['sign_type']=$cfg['epayVersion']==='v1'?'MD5':'RSA';
        $url=rtrim($cfg['gatewayUrl'],'/').'/'.($cfg['epayVersion']==='v1'?'submit.php':'api/pay/submit').'?'.http_build_query($params);
        return ['code'=>200,'data'=>['success'=>true,'action'=>'function','version'=>$cfg['epayVersion'],'outTradeNo'=>$order,'payType'=>$params['type'],'payInfo'=>$url,'steps'=>[['name'=>'签名生成','status'=>'success','message'=>'已生成支付跳转链接；未向网关发送请求，也未确认支付成功','elapsedMs'=>0]]]];
    }
    public function callback(Request $r)
    {
        $cfg=self::settings('payment');$p=$r->all();$sig=$p['sign']??'';unset($p['sign'],$p['sign_type']);
        if(!$cfg['enabled'] || !is_string($sig) || ($p['pid']??'')!==$cfg['merchantId'] || ($p['trade_status']??'')!=='TRADE_SUCCESS')return response('fail');
        if($cfg['epayVersion']==='v1')$valid=$cfg['merchantKey']!=='' && hash_equals($this->sign($p,$cfg),$sig);
        else {ksort($p);$parts=[];foreach($p as $k=>$v){if(!is_scalar($v))return response('fail');if($v!=='' && $v!==null)$parts[]=$k.'='.$v;}$key=openssl_pkey_get_public($cfg['platformPublicKey']);$valid=$key && openssl_verify(implode('&',$parts),base64_decode($sig,true)?:'',$key,OPENSSL_ALGO_SHA256)===1;}
        // Configuration-level verification only: no order or balance mutation.
        return response($valid?'success':'fail');
    }
    public function mailTest(Request $r)
    {
        RuoYi::authorize('system:setting:mail:test');$r->validate(['to'=>'required|email','subject'=>'required|string|max:150','body'=>'required|string|max:10000']);$cfg=self::settings('mail');
        abort_unless($cfg['enabled'] && $cfg['host'] && $cfg['fromEmail'],422,'请先启用并填写邮箱配置');
        abort_unless(preg_match('/^[a-zA-Z0-9.-]+$/D',$cfg['host']),422,'SMTP 主机无效');
        $ips=gethostbynamel($cfg['host'])?:[];abort_unless($ips,422,'无法解析 SMTP 主机');
        if(!config('ruoyi.allow_private_services'))foreach($ips as $ip)abort_unless(filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE),422,'默认不允许连接内网 SMTP');
        $transport=new \Swift_SmtpTransport($ips[0],(int)$cfg['port'],$cfg['encryption']==='none'?null:$cfg['encryption']);
        $transport->setStreamOptions(['ssl'=>['peer_name'=>$cfg['host'],'verify_peer'=>true,'verify_peer_name'=>true]]);
        $transport->setTimeout(10);$transport->setUsername($cfg['username']);$transport->setPassword($cfg['password']);
        $message=(new \Swift_Message($r->subject))->setFrom([$cfg['fromEmail']=>$cfg['fromName']])->setTo($r->to)->setBody($r->body,'text/plain');
        try{$sent=(new \Swift_Mailer($transport))->send($message);}catch(\Throwable $e){abort(422,'SMTP 发送失败，请检查配置和连接');}
        return ['code'=>200,'data'=>['success'=>$sent>0,'message'=>$sent>0?'测试邮件已发送':'邮件发送失败','server'=>$cfg['host'],'elapsedMs'=>0]];
    }
}
