<?php
namespace App\Http\Controllers;
use App\Services\RuoYi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Storage};

class UtilityController extends Controller
{
    public function upload(Request $r)
    {
        $r->validate(['file'=>'required|file|max:5120|mimes:jpg,jpeg,png,gif,webp,ico,pdf,txt,csv']);
        $path=$r->file('file')->store('uploads','public');
        return ['code'=>200,'url'=>Storage::disk('public')->url($path),'fileName'=>Storage::disk('public')->url($path),'newFileName'=>basename($path),'originalFilename'=>$r->file('file')->getClientOriginalName()];
    }
    public function avatar(Request $r)
    {
        $r->validate(['avatarfile'=>'required|image|max:2048|mimes:jpg,jpeg,png,webp']);$path=$r->file('avatarfile')->store('avatars','public');
        $url=Storage::disk('public')->url($path);DB::table('sys_user')->where('user_id',$r->attributes->get('ruoyi_user')->user_id)->update(['avatar'=>$url]);return ['code'=>200,'imgUrl'=>$url];
    }
    public function resetPassword(Request $r)
    {
        RuoYi::authorize('system:user:resetPwd');$r->validate(['userId'=>'required|integer','password'=>'required|string|min:12|max:100']);
        abort_if(strlen($r->password)>72,422,'密码最多 72 字节');abort_if((int)$r->userId===1,403);$q=RuoYi::scopeUsers(DB::table('sys_user'),$r->attributes->get('ruoyi_user'));abort_unless($q->where('user_id',$r->userId)->whereNull('delete_time')->exists(),404);
        DB::transaction(function()use($r){DB::table('sys_user')->where('user_id',$r->userId)->update(['password'=>Hash::make($r->password)]);DB::table('sys_access_token')->where('user_id',$r->userId)->delete();});return ['code'=>200];
    }
    public function menuSort(Request $r)
    {
        $this->admin($r);RuoYi::authorize('system:menu:edit');
        $ids=explode(',',(string)$r->menuIds);$orders=explode(',',(string)$r->orderNums);abort_unless(count($ids)===count($orders) && count($ids)<=500,422);
        foreach($ids as $i=>$id)abort_unless(ctype_digit($id) && ctype_digit($orders[$i]) && DB::table('sys_menu')->where('menu_id',$id)->exists(),422);
        DB::transaction(function()use($ids,$orders){foreach($ids as $i=>$id)DB::table('sys_menu')->where('menu_id',$id)->update(['order_num'=>(int)$orders[$i]]);});return ['code'=>200];
    }
    public function excludeDept(Request $r,$id)
    {
        RuoYi::authorize('system:dept:list');$rows=DB::table('sys_dept')->whereNull('delete_time')->get()->filter(function($v)use($id){return (int)$v->dept_id!==(int)$id && !in_array((string)$id,explode(',',$v->ancestors),true);})->map([RuoYi::class,'camel'])->values();return ['code'=>200,'data'=>$rows];
    }
    private function admin(Request $r){abort_unless((int)$r->attributes->get('ruoyi_user')->user_id===1,403,'角色授权仅限超级管理员');}
    public function userRoles(Request $r,$id)
    {
        RuoYi::authorize('system:user:query');$q=RuoYi::scopeUsers(DB::table('sys_user'),$r->attributes->get('ruoyi_user'));$user=$q->where('user_id',$id)->whereNull('delete_time')->first();abort_unless($user,404);
        $assigned=DB::table('sys_user_role')->where('user_id',$id)->pluck('role_id')->all();return ['code'=>200,'user'=>RuoYi::camel($user),'roles'=>DB::table('sys_role')->whereNull('delete_time')->get()->map(function($v)use($assigned){$out=RuoYi::camel($v);$out['flag']=in_array($v->role_id,$assigned);$out['admin']=(int)$v->role_id===1;return $out;})];
    }
    public function assignRoles(Request $r)
    {
        $this->admin($r);$r->validate(['userId'=>'required|integer|exists:sys_user,user_id']);abort_if((int)$r->userId===1,403);
        $ids=is_array($r->roleIds)?$r->roleIds:array_filter(explode(',',(string)$r->roleIds));foreach($ids as $id)abort_unless(DB::table('sys_role')->where('role_id',$id)->whereNull('delete_time')->exists(),422);
        DB::transaction(function()use($r,$ids){DB::table('sys_user_role')->where('user_id',$r->userId)->delete();foreach(array_unique($ids) as $id)DB::table('sys_user_role')->insert(['user_id'=>$r->userId,'role_id'=>$id]);});return ['code'=>200];
    }
    public function roleUsers(Request $r,$allocation)
    {
        RuoYi::authorize('system:role:list');abort_unless(in_array($allocation,['allocatedList','unallocatedList']),404);$q=RuoYi::scopeUsers(DB::table('sys_user'),$r->attributes->get('ruoyi_user'))->whereNull('delete_time');
        $ids=DB::table('sys_user_role')->where('role_id',$r->roleId)->pluck('user_id');$allocation==='allocatedList'?$q->whereIn('user_id',$ids):$q->whereNotIn('user_id',$ids);
        if($r->filled('userName'))$q->where('user_name','like','%'.$r->userName.'%');$total=$q->count();$size=max(1,min(100,(int)$r->input('pageSize',10)));
        return ['code'=>200,'total'=>$total,'rows'=>$q->offset((max(1,(int)$r->input('pageNum',1))-1)*$size)->limit($size)->get()->map([RuoYi::class,'camel'])];
    }
    public function assignUsers(Request $r,$action)
    {
        $this->admin($r);abort_unless(in_array($action,['selectAll','cancelAll','cancel']),404);$r->validate(['roleId'=>'required|integer|exists:sys_role,role_id']);abort_if((int)$r->roleId===1,403);
        $ids=array_filter(explode(',',(string)$r->input('userIds',$r->input('userId',''))));
        foreach($ids as $id)abort_unless(ctype_digit($id) && (int)$id!==1 && DB::table('sys_user')->where('user_id',$id)->whereNull('delete_time')->exists(),422);
        DB::transaction(function()use($ids,$r,$action){foreach($ids as $id){$key=['user_id'=>$id,'role_id'=>$r->roleId];if($action==='selectAll')DB::table('sys_user_role')->updateOrInsert($key,[]);else DB::table('sys_user_role')->where($key)->delete();}});return ['code'=>200];
    }
    public function importTemplate(){RuoYi::authorize('system:user:import');return response("\xEF\xBB\xBFuserName,nickName,email,phonenumber,deptId\nexample,示例用户,user@example.com,,100\n",200,['Content-Type'=>'text/csv; charset=UTF-8','Content-Disposition'=>'attachment; filename="users.csv"']);}
    public function importUsers(Request $r)
    {
        $this->admin($r);$r->validate(['file'=>'required|file|max:2048']);abort_unless(strtolower($r->file('file')->getClientOriginalExtension())==='csv',422,'请上传 CSV 模板');
        $fh=fopen($r->file('file')->getRealPath(),'r');$header=fgetcsv($fh);abort_unless(is_array($header),422);$header[0]=ltrim($header[0],"\xEF\xBB\xBF");abort_unless($header===['userName','nickName','email','phonenumber','deptId'],422,'模板列不匹配');$rows=[];
        while(($line=fgetcsv($fh))!==false){abort_if(count($rows)>=1000,422,'一次最多导入 1000 行');abort_unless(count($line)===5,422,'CSV 列数错误');$row=array_combine($header,$line);validator($row,['userName'=>'required|alpha_dash|max:30','nickName'=>'required|string|max:30','email'=>'nullable|email|max:50','phonenumber'=>'nullable|string|max:11','deptId'=>'required|integer|exists:sys_dept,dept_id'])->validate();$rows[]=$row;}fclose($fh);
        DB::transaction(function()use($rows,$r){foreach($rows as $row){$data=['nick_name'=>$row['nickName'],'email'=>$row['email'],'phonenumber'=>$row['phonenumber'],'dept_id'=>$row['deptId']];$q=DB::table('sys_user')->where('user_name',$row['userName']);if($q->exists()){abort_unless($r->boolean('updateSupport') && (int)$q->value('user_id')!==1,422,'账号已存在或禁止覆盖');$q->update($data);}else DB::table('sys_user')->insert(array_merge($data,['user_name'=>$row['userName'],'password'=>Hash::make(bin2hex(random_bytes(32))),'create_time'=>now()]));}});
        return ['code'=>200,'msg'=>'导入 '.count($rows).' 条；新增账号请由管理员单独重置密码'];
    }
    public function online()
    {
        RuoYi::authorize('monitor:online:list');$rows=DB::table('sys_access_token')->join('sys_user','sys_user.user_id','=','sys_access_token.user_id')->where('expires_at','>',now())->get(['sys_access_token.id','user_name','ip','browser','created_at']);
        return ['code'=>200,'total'=>$rows->count(),'rows'=>$rows->map(function($r){return ['tokenId'=>$r->id,'userName'=>$r->user_name,'ipaddr'=>$r->ip,'browser'=>$r->browser,'loginTime'=>$r->created_at];})];
    }
    public function kick(Request $r,$id){RuoYi::authorize('monitor:online:forceLogout');DB::table('sys_access_token')->where('id',$id)->delete();return ['code'=>200];}
    public function unlockAccount(){abort(422,'锁定按账号与来源 IP 隔离，10 分钟自动解除；此入口不执行全局清缓存');}
    public function server()
    {
        RuoYi::authorize('monitor:server:list');
        $mem=[];foreach(file('/proc/meminfo',FILE_IGNORE_NEW_LINES) ?: [] as $line)if(preg_match('/^(MemTotal|MemAvailable):\s+(\d+)/',$line,$m))$mem[$m[1]]=(int)$m[2]*1024;
        $total=$mem['MemTotal']??0;$free=$mem['MemAvailable']??0;
        $cpu=is_readable('/proc/cpuinfo')?substr_count(file_get_contents('/proc/cpuinfo'),'processor'):null;
        $diskTotal=disk_total_space(base_path());$diskFree=disk_free_space(base_path());
        return ['code'=>200,'data'=>[
            'cpu'=>['cpuNum'=>$cpu,'used'=>null,'sys'=>null,'free'=>null],
            'mem'=>['total'=>round($total/1073741824,2),'used'=>round(($total-$free)/1073741824,2),'free'=>round($free/1073741824,2),'usage'=>$total?round(($total-$free)*100/$total,2):null],
            'jvm'=>['name'=>'PHP','version'=>PHP_VERSION,'total'=>null,'used'=>round(memory_get_usage(true)/1048576,2),'free'=>null,'usage'=>null,'startTime'=>null,'runTime'=>null,'home'=>PHP_BINDIR,'inputArgs'=>''],
            'sys'=>['computerName'=>gethostname(),'computerIp'=>'','osName'=>PHP_OS,'osArch'=>php_uname('m'),'userDir'=>base_path()],
            'sysFiles'=>[['dirName'=>base_path(),'sysTypeName'=>'filesystem','typeName'=>'','total'=>round($diskTotal/1073741824,2).' GB','free'=>round($diskFree/1073741824,2).' GB','used'=>round(($diskTotal-$diskFree)/1073741824,2).' GB','usage'=>$diskTotal?round(($diskTotal-$diskFree)*100/$diskTotal,2):0]]]];
    }
    public function topNotices(Request $r)
    {
        $seen=DB::table('sys_notice_read')->where('user_id',$r->attributes->get('ruoyi_user')->user_id)->pluck('notice_id')->all();$rows=DB::table('sys_notice')->where('status','0')->orderByDesc('notice_id')->limit(10)->get()->map(function($v)use($seen){$a=RuoYi::camel($v);$a['read']=in_array($v->notice_id,$seen);return $a;});return ['code'=>200,'data'=>$rows,'rows'=>$rows];
    }
    public function readNotice(Request $r)
    {
        $ids=$r->filled('noticeId')?[$r->noticeId]:DB::table('sys_notice')->where('status','0')->pluck('notice_id')->all();foreach($ids as $id)if(DB::table('sys_notice')->where('notice_id',$id)->where('status','0')->exists())DB::table('sys_notice_read')->updateOrInsert(['notice_id'=>$id,'user_id'=>$r->attributes->get('ruoyi_user')->user_id],['read_time'=>now()]);return ['code'=>200];
    }
    public function noticeReaders(Request $r)
    {
        RuoYi::authorize('system:notice:query');$q=DB::table('sys_notice_read')->join('sys_user','sys_user.user_id','=','sys_notice_read.user_id')->where('notice_id',$r->noticeId);return ['code'=>200,'total'=>$q->count(),'rows'=>$q->limit(100)->get(['sys_user.user_id','user_name','nick_name','read_time'])->map([RuoYi::class,'camel'])];
    }
}
