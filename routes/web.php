<?php
use Illuminate\Support\Facades\Route;
Route::redirect('/', '/admin/');
Route::get('/{path?}',function(){
    $file=public_path('admin/index.html');
    if(is_file($file))return response(file_get_contents($file),200,['Content-Type'=>'text/html; charset=UTF-8']);
    return response('RuoYi-PHP BY API is ready. Build the frontend or run Vite on port 5173.',200,['Content-Type'=>'text/plain; charset=utf-8']);
})->where('path','^(?!api(?:/|$)).*');
