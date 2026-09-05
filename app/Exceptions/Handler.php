<?php
namespace App\Exceptions;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;
class Handler extends ExceptionHandler
{
    protected $dontFlash=['current_password','password','password_confirmation','merchantKey','merchantPrivateKey'];
    public function register() {}
    public function render($request, Throwable $e)
    {
        if ($request->is('api/*')) {
            $status=$e instanceof ValidationException ? 422 : ($e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500);
            $msg=$e instanceof ValidationException ? collect($e->errors())->flatten()->first() : ($status<500 ? $e->getMessage() : '服务器处理失败，请联系管理员');
            return response()->json(['code'=>$status,'msg'=>$msg],$status);
        }
        return parent::render($request,$e);
    }
}
