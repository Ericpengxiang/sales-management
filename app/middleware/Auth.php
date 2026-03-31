<?php
declare(strict_types=1);
namespace app\middleware;

use think\Request;
use think\Response;
use think\facade\Session;

class Auth
{
    public function handle(Request $request, \Closure $next): Response
    {
        $uri = $request->pathinfo();
        // 登录页不拦截
        if (str_starts_with($uri, 'login')) {
            return $next($request);
        }
        if (!Session::get('admin_id')) {
            if ($request->isAjax()) {
                return json(['code' => 401, 'msg' => '请先登录']);
            }
            return redirect('/login');
        }
        return $next($request);
    }
}
