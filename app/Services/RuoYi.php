<?php
namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RuoYi
{
    public static function camel($row)
    {
        if ($row === null) return null;
        $out = [];
        foreach ((array)$row as $key => $value) {
            if (in_array($key, ['password','token_hash','delete_time'])) continue;
            $out[Str::camel($key)] = $value;
        }
        return $out;
    }

    public static function roles($userId)
    {
        return DB::table('sys_role')->whereIn('role_id', DB::table('sys_user_role')->where('user_id', $userId)->pluck('role_id'))
            ->where('status','0')->whereNull('delete_time')->get();
    }

    // 功能权限继承；保留 roles() 的显式分配结果供编辑和数据范围使用。
    public static function effectiveRoles($userId)
    {
        $roles = self::roles($userId);
        if ((int)$userId === 1 || $roles->contains('role_key', 'admin')) {
            $base = DB::table('sys_role')->where('role_key', 'common')->where('status', '0')->whereNull('delete_time')->get();
            $roles = $roles->merge($base)->unique('role_id')->values();
        }
        return $roles;
    }

    public static function roleKeys($userId)
    {
        $keys = self::effectiveRoles($userId)->pluck('role_key');
        if ((int)$userId === 1) $keys->push('admin');
        return $keys->unique()->values()->all();
    }

    public static function menus($userId)
    {
        $q = DB::table('sys_menu')->where('status','0')->whereNull('delete_time')->orderBy('order_num')->orderBy('menu_id');
        if ((int)$userId !== 1) $q->whereIn('menu_id', DB::table('sys_role_menu')->whereIn('role_id', self::effectiveRoles($userId)->pluck('role_id'))->pluck('menu_id'));
        return $q->get();
    }

    public static function permissions($userId)
    {
        if ((int)$userId === 1) return ['*:*:*'];
        return self::menus($userId)->flatMap(function ($m) {
            return explode(',', $m->perms ?? '');
        })->filter()->unique()->values()->all();
    }

    public static function permits($userId, $permission)
    {
        return (int)$userId === 1 || in_array($permission, self::permissions($userId), true);
    }

    public static function authorize($permission)
    {
        abort_unless(self::permits(request()->attributes->get('ruoyi_user')->user_id, $permission),403,'没有操作权限');
    }

    public static function tree($rows, $idKey, $parent = 0)
    {
        $out = [];
        foreach ($rows as $row) {
            $row = (array)$row;
            if ((int)($row['parentId'] ?? 0) !== (int)$parent) continue;
            $children = self::tree($rows, $idKey, $row[$idKey]);
            if ($children) $row['children'] = $children;
            $out[] = $row;
        }
        return $out;
    }

    public static function routers($rows, $parent = 0)
    {
        $out=[];
        foreach ($rows as $m) {
            if ((int)$m->parent_id !== (int)$parent || $m->menu_type === 'F') continue;
            $path=$m->path; $component=$m->component ?: ($parent ? 'ParentView' : 'Layout');
            $r=['name'=>$m->route_name ?: ucfirst($path), 'path'=>$parent ? $path : '/'.ltrim($path,'/'),
                'component'=>$component, 'hidden'=>$m->visible==='1', 'meta'=>['title'=>$m->menu_name,'icon'=>$m->icon,'noCache'=>(bool)$m->is_cache]];
            $children=self::routers($rows,$m->menu_id);
            if ($children) {$r['children']=$children;$r['alwaysShow']=true;$r['redirect']='noRedirect';}
            elseif (!$parent && $m->menu_type==='C') {
                $child=$r;$child['path']=$path;$r['path']='/';$r['component']='Layout';$r['name']='';$r['children']=[$child];
            }
            $out[]=$r;
        }
        return $out;
    }

    // SQL constraints apply before pagination and before single-record access.
    public static function scopeUsers($query, $actor)
    {
        if ((int)$actor->user_id === 1) return $query;
        $roles=self::roles($actor->user_id);
        if ($roles->contains('data_scope','1')) return $query;
        $deptIds=[];
        foreach ($roles as $role) {
            if ((string)$role->data_scope==='2') $deptIds=array_merge($deptIds,DB::table('sys_role_dept')->where('role_id',$role->role_id)->pluck('dept_id')->all());
            if (in_array((string)$role->data_scope,['3','4'])) $deptIds[]=$actor->dept_id;
            if ((string)$role->data_scope==='4') {
                foreach (DB::table('sys_dept')->get(['dept_id','ancestors']) as $dept) {
                    if (in_array((string)$actor->dept_id,explode(',',$dept->ancestors),true)) $deptIds[]=$dept->dept_id;
                }
            }
        }
        return $query->where(function ($q) use ($actor,$deptIds) {$q->where('user_id',$actor->user_id);if($deptIds)$q->orWhereIn('dept_id',array_unique($deptIds));});
    }
}
