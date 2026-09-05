<?php
namespace App\Http\Controllers;
use App\Services\RuoYi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Schema};
use Illuminate\Support\Str;

class GenController extends Controller
{
    private function guard(){RuoYi::authorize('tool:gen:list');abort_unless((int)request()->attributes->get('ruoyi_user')->user_id===1,403,'代码生成仅限超级管理员');}
    private function names()
    {
        if(DB::getDriverName()==='mysql')return array_map(function($r){return array_values((array)$r)[0];},DB::select('SHOW TABLES'));
        return array_map(function($r){return $r->name;},DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'"));
    }
    private function table($name){abort_unless(is_string($name) && preg_match('/^[a-zA-Z][a-zA-Z0-9_]*$/D',$name) && in_array($name,$this->names(),true),422,'数据库表名无效');}
    public function tables(Request $r)
    {
        $this->guard();$names=array_filter($this->names(),function($n)use($r){return !$r->filled('tableName') || strpos($n,$r->tableName)!==false;});$rows=array_map(function($n){return ['tableName'=>$n,'tableComment'=>$n,'createTime'=>null];},array_values($names));return ['code'=>200,'total'=>count($rows),'rows'=>array_slice($rows,(max(1,(int)$r->input('pageNum',1))-1)*10,10)];
    }
    public function listing(Request $r){$this->guard();$q=DB::table('gen_table');if($r->filled('tableName'))$q->where('table_name','like','%'.$r->tableName.'%');$total=$q->count();return ['code'=>200,'total'=>$total,'rows'=>$q->limit(100)->get()->map([RuoYi::class,'camel'])];}
    public function import(Request $r)
    {
        $this->guard();$names=explode(',',(string)$r->input('tables',''));foreach($names as $name)$this->table($name);
        DB::transaction(function()use($names){foreach($names as $name)if(!DB::table('gen_table')->where('table_name',$name)->exists())DB::table('gen_table')->insert(['table_name'=>$name,'table_comment'=>$name,'class_name'=>Str::studly($name),'business_name'=>$name,'function_name'=>$name,'create_time'=>now()]);});return ['code'=>200];
    }
    private function columns($name)
    {
        $this->table($name);$primary=[];$types=[];
        if(DB::getDriverName()==='mysql')foreach(DB::select('SHOW COLUMNS FROM `'.$name.'`') as $c){if($c->Key==='PRI')$primary[]=$c->Field;$types[$c->Field]=$c->Type;}
        else foreach(DB::select('PRAGMA table_info("'.$name.'")') as $c){if($c->pk)$primary[]=$c->name;$types[$c->name]=$c->type;}
        $rows=[];foreach(Schema::getColumnListing($name) as $i=>$c)$rows[]=['columnId'=>$i+1,'columnName'=>$c,'columnComment'=>$c,'columnType'=>$types[$c]??'varchar','javaType'=>'String','javaField'=>Str::camel($c),'isPk'=>in_array($c,$primary)?'1':'0','isIncrement'=>in_array($c,$primary)?'1':'0','isRequired'=>'0','isInsert'=>'1','isEdit'=>'1','isList'=>'1','isQuery'=>'0','queryType'=>'EQ','htmlType'=>'input','sort'=>$i];return $rows;
    }
    public function detail(Request $r,$id){$this->guard();$record=DB::table('gen_table')->where('table_id',$id)->first();abort_unless($record,404);return ['code'=>200,'data'=>['info'=>RuoYi::camel($record),'rows'=>$this->columns($record->table_name),'tables'=>DB::table('gen_table')->get()->map([RuoYi::class,'camel'])]];}
    public function save(Request $r)
    {
        $this->guard();$r->validate(['tableId'=>'required|integer|exists:gen_table,table_id','className'=>'required|regex:/^[A-Z][A-Za-z0-9]*$/','businessName'=>'required|alpha_dash','moduleName'=>'required|alpha_dash']);
        $data=[];foreach(['className','businessName','moduleName','tableComment','functionName','functionAuthor'] as $key)if($r->has($key))$data[Str::snake($key)]=$r->input($key);DB::table('gen_table')->where('table_id',$r->tableId)->update($data);return ['code'=>200];
    }
    private function files($record)
    {
        $name=$record->table_name;$class=$record->class_name;$this->table($name);abort_unless(preg_match('/^[A-Z][A-Za-z0-9]*$/D',$class),422);
        $columns=$this->columns($name);$keys=array_values(array_filter($columns,function($c){return $c['isPk']==='1';}));abort_unless(count($keys)===1,422,'生成器要求单列主键');$pk=$keys[0]['columnName'];
        $fillable=[];foreach($columns as $c)if($c['isPk']!=='1' && !preg_match('/password|secret|token|created_at|updated_at/i',$c['columnName']))$fillable[]=$c['columnName'];
        $fields=var_export($fillable,true);$rules=[];foreach($fillable as $f)$rules[$f]='sometimes|nullable|string|max:255';$validation=var_export($rules,true);
        return [
            'app/Models/'.$class.'.php'=>"<?php\nnamespace App\\Models;\nuse Illuminate\\Database\\Eloquent\\Model;\nclass $class extends Model\n{\n    protected \$table = '$name';\n    protected \$primaryKey = '$pk';\n    public \$timestamps = false;\n    protected \$fillable = $fields;\n}\n",
            'app/Http/Controllers/'.$class.'Controller.php'=>"<?php\nnamespace App\\Http\\Controllers;\nuse App\\Models\\$class;\nuse Illuminate\\Http\\Request;\nclass {$class}Controller extends Controller\n{\n    public function index(Request \$request) { return {$class}::query()->paginate(min(100,max(1,(int)\$request->input('pageSize',10)))); }\n    public function store(Request \$request) { return {$class}::create(\$request->validate($validation)); }\n    public function show(\$id) { return {$class}::findOrFail(\$id); }\n    public function update(Request \$request, \$id) { \$row={$class}::findOrFail(\$id); \$row->update(\$request->validate($validation)); return \$row; }\n    public function destroy(\$id) { {$class}::findOrFail(\$id)->delete(); return response()->noContent(); }\n}\n",
            'README.md'=>"# $class 生成结果\n\n来自数据库表 `$name`。这是待审查的 Laravel CRUD 模板，不自动部署。\n\n接入前必须按真实列类型调整验证规则、定义数据范围，并在 `routes/api.php` 中为各操作添加 RuoYiToken 和对应按钮权限。生成器不自动注册路由，避免生成后直接暴露业务数据。\n"
        ];
    }
    public function preview(Request $r,$id){$this->guard();$record=DB::table('gen_table')->where('table_id',$id)->first();abort_unless($record,404);return ['code'=>200,'data'=>$this->files($record)];}
    public function download(Request $r,$table=null)
    {
        $this->guard();$names=$table?[$table]:explode(',',(string)$r->input('tables',''));abort_unless(count($names)<=20,422);$files=[];foreach($names as $name){$record=DB::table('gen_table')->where('table_name',$name)->first();abort_unless($record,404);foreach($this->files($record) as $path=>$content)$files[$name.'/'.$path]=$content;}
        abort_unless(class_exists('ZipArchive'),503,'下载生成代码需要 ZIP 扩展');$path=tempnam(storage_path('app'),'gen-');$zip=new \ZipArchive();abort_unless($zip->open($path,\ZipArchive::OVERWRITE)===true,500);foreach($files as $name=>$content)$zip->addFromString($name,$content);$zip->close();return response()->download($path,'ruoyi-php-by-generated.zip')->deleteFileAfterSend(true);
    }
    public function sync(Request $r,$table){$this->guard();$this->table($table);abort_unless(DB::table('gen_table')->where('table_name',$table)->exists(),404);$this->columns($table);return ['code'=>200,'msg'=>'列元数据实时读取，已核对当前表结构'];}
    public function remove(Request $r,$ids){$this->guard();$ids=explode(',',$ids);foreach($ids as $id)abort_unless(ctype_digit($id),422);DB::table('gen_table')->whereIn('table_id',$ids)->delete();return ['code'=>200];}
}
