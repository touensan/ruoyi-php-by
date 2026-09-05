<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{AuthController,SystemController,SettingController,UtilityController,GenController};
use Illuminate\Http\Request;

Route::get('captchaImage',[AuthController::class,'captcha']);
Route::post('login',[AuthController::class,'login'])->middleware('throttle:10,1');
Route::post('register',[AuthController::class,'register'])->middleware('throttle:5,1');
Route::get('site/config',[SettingController::class,'site']);
Route::match(['get','post'],'system-config/payment/notify',[SettingController::class,'callback']);
Route::match(['get','post'],'system-config/payment/return',[SettingController::class,'callback']);
Route::middleware(\App\Http\Middleware\RuoYiToken::class)->group(function(){
    Route::get('getInfo',[AuthController::class,'info']);Route::get('getRouters',[AuthController::class,'routers']);
    Route::post('logout',[AuthController::class,'logout']);Route::post('unlockscreen',[AuthController::class,'unlock']);
    Route::match(['get','put'],'system/user/profile',[SystemController::class,'profile']);
    Route::put('system/user/profile/updatePwd',[SystemController::class,'password']);
    Route::post('system/user/profile/avatar',[UtilityController::class,'avatar']);
    Route::post('common/upload',[UtilityController::class,'upload']);
    Route::put('system/menu/updateSort',[UtilityController::class,'menuSort']);
    Route::post('tool/gen/createTable',function(){\App\Services\RuoYi::authorize('tool:gen:list');return response()->json(['code'=>422,'msg'=>'请使用 Laravel migration 创建数据表，再在此导入'],422);});
    Route::get('system/user/deptTree',function(Request $r){return app(SystemController::class)->tree($r,'dept');});
    Route::get('system/menu/treeselect',function(Request $r){return app(SystemController::class)->tree($r,'menu');});
    Route::get('system/menu/roleMenuTreeselect/{roleId}',function(Request $r,$id){return app(SystemController::class)->tree($r,'menu',$id);});
    Route::get('system/role/deptTree/{roleId}',function(Request $r,$id){return app(SystemController::class)->tree($r,'dept',$id);});
    Route::get('system/dept/list/exclude/{id}',[UtilityController::class,'excludeDept']);
    Route::put('system/user/resetPwd',[UtilityController::class,'resetPassword']);
    Route::get('system/user/authRole/{id}',[UtilityController::class,'userRoles']);
    Route::put('system/user/authRole',[UtilityController::class,'assignRoles']);
    Route::get('system/role/authUser/{allocation}',[UtilityController::class,'roleUsers']);
    Route::match(['put'],'system/role/authUser/{action}',[UtilityController::class,'assignUsers']);
    Route::post('system/user/importTemplate',[UtilityController::class,'importTemplate']);
    Route::post('system/user/importData',[UtilityController::class,'importUsers']);
    Route::get('system/dict/type/optionselect',function(Request $r){return app(SystemController::class)->options($r,'dict/type');});
    Route::get('system/dict/data/type/{type}',[SystemController::class,'dict']);
    Route::get('system/config/configKey/{key}',[SystemController::class,'configKey']);
    Route::get('system/setting',[SettingController::class,'show']);
    Route::put('system/setting/{group}',[SettingController::class,'save']);
    Route::post('system/setting/payment/test',[SettingController::class,'paymentTest']);
    Route::post('system/setting/mail/test',[SettingController::class,'mailTest']);
    Route::get('system/notice/listTop',[UtilityController::class,'topNotices']);
    Route::post('system/notice/markRead',[UtilityController::class,'readNotice']);
    Route::post('system/notice/markReadAll',[UtilityController::class,'readNotice']);
    Route::get('system/notice/readUsers/list',[UtilityController::class,'noticeReaders']);
    foreach(SystemController::ENTITIES as $entity=>$spec){
        $prefix=(in_array($entity,['operlog','logininfor'])?'monitor/':'system/').$entity;
        Route::get($prefix.'/list',function(Request $r)use($entity){return app(SystemController::class)->listing($r,$entity);});
        Route::post($prefix.'/export',function(Request $r)use($entity){return app(SystemController::class)->export($r,$entity);});
        Route::delete($prefix.'/refreshCache',function()use($spec){\App\Services\RuoYi::authorize($spec[2].':remove');return ['code'=>200,'msg'=>'配置直接读取数据库，无额外缓存'];});
        if(in_array($entity,['operlog','logininfor']))Route::delete($prefix.'/clean',function()use($spec){\App\Services\RuoYi::authorize($spec[2].':remove');\Illuminate\Support\Facades\DB::table($spec[0])->delete();return ['code'=>200];});
        else {
            Route::match(['post','put'],$prefix,function(Request $r)use($entity){return app(SystemController::class)->save($r,$entity);});
            Route::put($prefix.'/changeStatus',function(Request $r)use($entity){return app(SystemController::class)->save($r,$entity);});
        }
        Route::get($prefix.'/{id}',function(Request $r,$id)use($entity){return app(SystemController::class)->detail($r,$entity,$id);});
        Route::delete($prefix.'/{ids}',function(Request $r,$ids)use($entity){return app(SystemController::class)->remove($r,$entity,$ids);});
    }
    Route::get('system/user',function(Request $r){return app(SystemController::class)->detail($r,'user');});
    Route::get('system/dict/list',function(Request $r){return app(SystemController::class)->listing($r,'dict/type');});
    Route::put('system/role/dataScope',function(Request $r){return app(SystemController::class)->save($r,'role');});
    Route::get('monitor/online/list',[UtilityController::class,'online']);
    Route::delete('monitor/online/{id}',[UtilityController::class,'kick']);
    Route::get('monitor/logininfor/unlock/{name}',[UtilityController::class,'unlockAccount']);
    Route::get('monitor/server',[UtilityController::class,'server']);
    Route::get('tool/gen/db/list',[GenController::class,'tables']);
    Route::get('tool/gen/list',[GenController::class,'listing']);
    Route::post('tool/gen/importTable',[GenController::class,'import']);
    Route::get('tool/gen/preview/{id}',[GenController::class,'preview']);
    Route::get('tool/gen/batchGenCode',[GenController::class,'download']);
    Route::get('tool/gen/genCode/{table}',[GenController::class,'download']);
    Route::get('tool/gen/synchDb/{table}',[GenController::class,'sync']);
    Route::get('tool/gen/{id}',[GenController::class,'detail']);
    Route::put('tool/gen',[GenController::class,'save']);
    Route::delete('tool/gen/{ids}',[GenController::class,'remove']);
});

Route::fallback(function(){return response()->json(["code"=>404,"msg"=>"接口不存在"],404);});
