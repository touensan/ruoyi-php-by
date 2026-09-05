<?php
namespace App\Http\Controllers;
use App\Services\RuoYi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema,Hash,Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SystemController extends Controller
{
    public const ENTITIES=[
        'user'=>['sys_user','user_id','system:user'],'role'=>['sys_role','role_id','system:role'],
        'menu'=>['sys_menu','menu_id','system:menu'],'dept'=>['sys_dept','dept_id','system:dept'],
        'post'=>['sys_post','post_id','system:post'],'dict/type'=>['sys_dict_type','dict_id','system:dict'],
        'dict/data'=>['sys_dict_data','dict_code','system:dict'],'config'=>['sys_config','config_id','system:config'],
        'notice'=>['sys_notice','notice_id','system:notice'],
        'operlog'=>['sys_oper_log','oper_id','monitor:operlog'],'logininfor'=>['sys_logininfor','info_id','monitor:logininfor']
    ];
    private function spec($entity) {abort_unless(isset(self::ENTITIES[$entity]),404);return self::ENTITIES[$entity];}
    private function query($entity)
    {
        [$table]=$this->spec($entity);$q=DB::table($table);
        if(Schema::hasColumn($table,'delete_time')) $q->whereNull('delete_time');
        if($entity==='user') RuoYi::scopeUsers($q,request()->attributes->get('ruoyi_user'));
        return $q;
    }
    private function output($entity,$row)
    {
        $out=RuoYi::camel($row);
        if($out && $entity==='user') $out['dept']=RuoYi::camel(DB::table('sys_dept')->where('dept_id',$row->dept_id)->first());
        if($out && $entity==='role') { $out['admin']=(int)$row->role_id===1;$out['menuCheckStrictly']=(bool)$row->menu_check_strictly;$out['deptCheckStrictly']=(bool)$row->dept_check_strictly; }
        return $out;
    }
    public function listing(Request $r,$entity)
    {
        [$table,$pk,$perm]=$this->spec($entity);RuoYi::authorize($perm.':list');$q=$this->query($entity);
        $cols=Schema::getColumnListing($table);
        foreach($r->query() as $key=>$v) {
            $col=Str::snake($key);
            if(!in_array($col,$cols,true) || !is_scalar($v) || $v==='')continue;
            if(in_array($col,['password','token_hash']))continue;
            if(preg_match('/(_id|status|sex|notice_type)$/',$col))$q->where($col,$v);
            else $q->where($col,'like','%'.$v.'%');
        }
        foreach(['beginTime'=>'>=','endTime'=>'<='] as $key=>$op) if($r->input('params.'.$key) && in_array('create_time',$cols))$q->where('create_time',$op,$r->input('params.'.$key).($op==='>='?' 00:00:00':' 23:59:59'));
        $q->orderBy(in_array('order_num',$cols)?'order_num':$pk);
        if(in_array($entity,['dept','menu']))return ['code'=>200,'data'=>$q->get()->map(function($row)use($entity){return $this->output($entity,$row);})];
        $total=$q->count();$size=max(1,min(100,(int)$r->input('pageSize',10)));$page=max(1,(int)$r->input('pageNum',1));
        return ['code'=>200,'rows'=>$q->offset(($page-1)*$size)->limit($size)->get()->map(function($row)use($entity){return $this->output($entity,$row);}), 'total'=>$total];
    }
    public function detail(Request $r,$entity,$id=null)
    {
        [$table,$pk,$perm]=$this->spec($entity);RuoYi::authorize($perm.':query');
        $row=$id ? $this->query($entity)->where($pk,$id)->first():null;
        if($id)abort_unless($row,404,'记录不存在或无数据权限');
        $result=['code'=>200,'data'=>$this->output($entity,$row)];
        if($entity==='user') {
            $result['roles']=DB::table('sys_role')->where('status','0')->whereNull('delete_time')->get()->map(function($v){return $this->output('role',$v);});
            $result['posts']=DB::table('sys_post')->where('status','0')->whereNull('delete_time')->get()->map([RuoYi::class,'camel']);
            $result['roleIds']=DB::table('sys_user_role')->where('user_id',$id)->pluck('role_id');
            $result['postIds']=DB::table('sys_user_post')->where('user_id',$id)->pluck('post_id');
        }
        return $result;
    }
    public function save(Request $r,$entity)
    {
        [$table,$pk,$perm]=$this->spec($entity);abort_if(in_array($entity,['operlog','logininfor']),405);
        $id=$r->input(Str::camel($pk));$update=$r->isMethod('PUT');
        RuoYi::authorize($perm.($update?':edit':':add'));
        $actor=$r->attributes->get('ruoyi_user');
        // Role/menu/dept mutations and role assignments are privileged operations.
        if(in_array($entity,['role','menu','dept']) || $r->has('roleIds'))abort_unless((int)$actor->user_id===1,403,'该操作仅限超级管理员');
        if($update) {abort_unless($id && $this->query($entity)->where($pk,$id)->exists(),404);if(in_array($entity,['user','role']) && (int)$id===1)abort(403,'请通过个人资料维护超级管理员');}
        $rules=[];
        if($entity==='user')$rules=['userName'=>[($update?'sometimes':'required'),'alpha_dash','max:30',Rule::unique($table,'user_name')->ignore($id,$pk)],'nickName'=>($update?'sometimes':'required').'|string|max:30','password'=>($update?'nullable':'required').'|string|min:12|max:100','email'=>'nullable|email|max:50','phonenumber'=>'nullable|string|max:11'];
        if($entity==='role')$rules=['roleName'=>($update?'sometimes':'required').'|string|max:30','roleKey'=>[($update?'sometimes':'required'),'alpha_dash','max:100',Rule::unique($table,'role_key')->ignore($id,$pk)],'dataScope'=>'sometimes|in:1,2,3,4,5'];
        foreach(['dept'=>'deptName','menu'=>'menuName','post'=>'postName','dict/type'=>'dictName','dict/data'=>'dictLabel','config'=>'configName','notice'=>'noticeTitle'] as $e=>$field)if($entity===$e)$rules[$field]=($update?'sometimes':'required').'|string|max:100';
        $rules['status']='sometimes|in:0,1';$r->validate($rules);
        if($entity==='user' && $r->has('deptId'))$r->validate(['deptId'=>'integer|exists:sys_dept,dept_id']);
        if($r->filled('password'))abort_if(strlen($r->password)>72,422,'密码最多 72 字节');
        $columns=Schema::getColumnListing($table);$data=[];
        foreach($r->all() as $key=>$value) {
            $col=Str::snake($key);
            if(in_array($col,$columns,true) && !in_array($col,[$pk,'password','create_by','create_time','update_by','update_time','delete_time','login_ip','login_date','user_type','avatar']) && is_scalar($value))$data[$col]=$value;
        }
        if($entity==='user' && $r->filled('password'))$data['password']=Hash::make($r->password);
        if($entity==='user' && (int)$actor->user_id!==1) {abort_if($r->has('deptId') && (int)$r->deptId!==(int)$actor->dept_id,403);if(!$update)$data['dept_id']=$actor->dept_id;}
        if(in_array($entity,['menu','dept'])) {
            $parent=(int)($data['parent_id']??0);abort_if($id && $parent===(int)$id,422,'不能选择自己为上级');
            $seen=[];$cursor=$parent;
            while($cursor) {abort_if(isset($seen[$cursor]) || ($id && $cursor===(int)$id),422,'上级关系形成循环');$seen[$cursor]=true;$record=$this->query($entity)->where($pk,$cursor)->first();abort_unless($record,422,'上级不存在');$cursor=(int)$record->parent_id;}
            if($entity==='dept' && array_key_exists('parent_id',$data))$data['ancestors']=$parent ? trim(($this->query('dept')->where('dept_id',$parent)->value('ancestors')??'0').','.$parent,','):'0';
        }
        foreach(['roleIds'=>['sys_role','role_id'],'postIds'=>['sys_post','post_id'],'menuIds'=>['sys_menu','menu_id'],'deptIds'=>['sys_dept','dept_id']] as $field=>$target)if($r->has($field))$r->validate([$field=>'array',$field.'.*'=>'integer|exists:'.$target[0].','.$target[1]]);
        return DB::transaction(function()use($r,$entity,$table,$pk,$id,$update,$data,$columns,$actor){
            if($update){if(in_array('update_time',$columns))$data['update_time']=now();if(in_array('update_by',$columns))$data['update_by']=$actor->user_name;$this->query($entity)->where($pk,$id)->update($data);}
            else {if(in_array('create_time',$columns))$data['create_time']=now();if(in_array('create_by',$columns))$data['create_by']=$actor->user_name;$id=DB::table($table)->insertGetId($data);}
            $relations=$entity==='user'?['roleIds'=>['sys_user_role','role_id'],'postIds'=>['sys_user_post','post_id']]:($entity==='role'?['menuIds'=>['sys_role_menu','menu_id'],'deptIds'=>['sys_role_dept','dept_id']]:[]);
            foreach($relations as $field=>$rel)if($r->has($field)){DB::table($rel[0])->where($pk,$id)->delete();foreach(array_unique($r->input($field,[])) as $rid)DB::table($rel[0])->insert([$pk=>$id,$rel[1]=>$rid]);}
            if($entity==='dept' && isset($data['parent_id'])) {
                $depts=DB::table('sys_dept')->whereNull('delete_time')->get()->keyBy('dept_id');
                foreach($depts as $dept) { $chain=[];$cursor=(int)$dept->parent_id;while($cursor && isset($depts[$cursor])) {array_unshift($chain,$cursor);$cursor=(int)$depts[$cursor]->parent_id;}array_unshift($chain,0);DB::table('sys_dept')->where('dept_id',$dept->dept_id)->update(['ancestors'=>implode(',',$chain)]); }
            }
            if($entity==='user' && isset($data['password']))DB::table('sys_access_token')->where('user_id',$id)->delete();
            return ['code'=>200,'msg'=>'操作成功','data'=>$id];
        });
    }
    public function remove(Request $r,$entity,$ids)
    {
        [$table,$pk,$perm]=$this->spec($entity);RuoYi::authorize($perm.':remove');$ids=explode(',',$ids);
        foreach($ids as $id)abort_unless(ctype_digit($id),422,'ID 格式错误');
        if(in_array($entity,['user','role']))abort_if(in_array('1',$ids,true),403,'禁止删除超级管理员');
        if(in_array($entity,['role','menu','dept']))abort_unless((int)$r->attributes->get('ruoyi_user')->user_id===1,403);
        abort_unless($this->query($entity)->whereIn($pk,$ids)->count()===count(array_unique($ids)),404);
        if(in_array($entity,['dept','menu']))abort_if($this->query($entity)->whereIn('parent_id',$ids)->exists(),422,'请先删除子级');
        if($entity==='dept')abort_if(DB::table('sys_user')->whereIn('dept_id',$ids)->whereNull('delete_time')->exists(),422,'部门仍有用户');
        DB::transaction(function()use($entity,$table,$pk,$ids){
            if($entity==='user')foreach(['sys_user_role','sys_user_post','sys_access_token'] as $t)DB::table($t)->whereIn('user_id',$ids)->delete();
            if($entity==='role')foreach(['sys_user_role','sys_role_menu','sys_role_dept'] as $t)DB::table($t)->whereIn('role_id',$ids)->delete();
            if($entity==='menu')DB::table('sys_role_menu')->whereIn('menu_id',$ids)->delete();
            if(Schema::hasColumn($table,'delete_time'))$this->query($entity)->whereIn($pk,$ids)->update(['delete_time'=>now()]);else $this->query($entity)->whereIn($pk,$ids)->delete();
        });return ['code'=>200,'msg'=>'删除成功'];
    }
    public function options(Request $r,$entity) {[$table]=$this->spec($entity);return ['code'=>200,'data'=>$this->query($entity)->get()->map([RuoYi::class,'camel'])];}
    public function dict(Request $r,$type) {return ['code'=>200,'data'=>$this->query('dict/data')->where('dict_type',$type)->where('status','0')->orderBy('dict_sort')->get()->map([RuoYi::class,'camel'])];}
    public function configKey(Request $r,$key) {return ['code'=>200,'msg'=>(string)$this->query('config')->where('config_key',$key)->value('config_value')];}
    public function tree(Request $r,$entity,$roleId=null)
    {
        RuoYi::authorize($entity==='menu'?'system:role:query':'system:user:list');
        [$table,$pk]=$this->spec($entity);$label=$entity==='menu'?'menu_name':'dept_name';
        $rows=$this->query($entity)->get()->map(function($v)use($pk,$label){return ['id'=>$v->$pk,'label'=>$v->$label,'parentId'=>$v->parent_id];})->all();
        $tree=RuoYi::tree($rows,'id');$out=['code'=>200,'data'=>$tree];
        if($roleId){$rel=$entity==='menu'?'sys_role_menu':'sys_role_dept';$out=['code'=>200,($entity==='menu'?'menus':'depts')=>$tree,'checkedKeys'=>DB::table($rel)->where('role_id',$roleId)->pluck($pk)];}
        return $out;
    }
    public function profile(Request $r)
    {
        $u=$r->attributes->get('ruoyi_user');
        if($r->isMethod('GET'))return ['code'=>200,'data'=>$this->output('user',$u),'roleGroup'=>RuoYi::roles($u->user_id)->pluck('role_name')->implode(','),'postGroup'=>DB::table('sys_post')->whereIn('post_id',DB::table('sys_user_post')->where('user_id',$u->user_id)->pluck('post_id'))->pluck('post_name')->implode(',')];
        $r->validate(['nickName'=>'required|string|max:30','email'=>'nullable|email|max:50','phonenumber'=>'nullable|string|max:11','sex'=>'sometimes|in:0,1,2']);
        $data=[];foreach(['nickName','email','phonenumber','sex'] as $key)if($r->has($key))$data[Str::snake($key)]=$r->input($key)??'';
        DB::table('sys_user')->where('user_id',$u->user_id)->update($data);return ['code'=>200,'msg'=>'保存成功'];
    }
    public function password(Request $r)
    {
        $r->validate(['oldPassword'=>'required|string','newPassword'=>'required|string|min:12|max:100']);$u=$r->attributes->get('ruoyi_user');
        abort_if(strlen($r->newPassword)>72,422,'密码最多 72 字节');
        abort_unless(Hash::check($r->oldPassword,$u->password),422,'旧密码不正确');
        DB::transaction(function()use($u,$r){DB::table('sys_user')->where('user_id',$u->user_id)->update(['password'=>Hash::make($r->newPassword)]);DB::table('sys_access_token')->where('user_id',$u->user_id)->delete();});
        return ['code'=>200,'msg'=>'密码已修改，请重新登录'];
    }
    public function export(Request $r,$entity)
    {
        [$table,$pk,$perm]=$this->spec($entity);RuoYi::authorize($perm.':export');
        return response()->streamDownload(function()use($entity){$out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");$header=false;foreach($this->query($entity)->cursor() as $row){$data=RuoYi::camel($row);if(!$header){fputcsv($out,array_keys($data));$header=true;}fputcsv($out,array_map(function($v){$v=(string)$v;return preg_match('/^[=+@\-\t\r]/',$v)?"'".$v:$v;},array_values($data)));}fclose($out);},str_replace('/','-',$entity).'.csv',['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
