<?php
declare(strict_types=1);

namespace app;

use think\App;
use think\exception\ValidateException;
use think\Validate;

/**
 * 控制器基础类
 * 提供请求实例、应用实例及通用验证方法
 */
abstract class BaseController
{
    /**
     * Request 实例
     * @var \think\Request
     */
    protected $request;

    /**
     * 应用实例
     * @var App
     */
    protected $app;

    /**
     * 是否批量验证
     * @var bool
     */
    protected $batchValidate = false;

    /**
     * 控制器中间件
     * @var array
     */
    protected $middleware = [];

    /**
     * 构造方法：注入应用与请求，并执行 initialize
     *
     * @param App $app 应用对象
     */
    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $this->app->request;

        $this->initialize();
    }

    /**
     * 控制器初始化（子类可重写）
     */
    protected function initialize(): void
    {
    }

    /**
     * 验证数据
     *
     * @param array        $data     待验证数据
     * @param string|array $validate 验证器类名或规则数组
     * @param array        $message  自定义错误提示
     * @param bool         $batch    是否批量验证
     * @return array|string|true
     * @throws ValidateException
     */
    protected function validate(array $data, $validate, array $message = [], bool $batch = false)
    {
        if (is_array($validate)) {
            $v = new Validate();
            $v->rule($validate);
        } else {
            if (strpos((string) $validate, '.')) {
                [$validate, $scene] = explode('.', (string) $validate);
            }
            $class = false !== strpos((string) $validate, '\\')
                ? $validate
                : $this->app->parseClass('validate', (string) $validate);
            $v = new $class();
            if (!empty($scene)) {
                $v->scene($scene);
            }
        }

        $v->message($message);

        if ($batch || $this->batchValidate) {
            $v->batch(true);
        }

        return $v->failException(true)->check($data);
    }
}
