<?php
declare(strict_types=1);

namespace app\validate;

use think\Validate;

/**
 * 客户数据验证器
 * 用于新增、编辑时校验表单字段
 */
class Customer extends Validate
{
    /**
     * 验证规则
     * @var array
     */
    protected $rule = [
        'name'    => 'require|max:50',
        'gender'  => 'require|in:1,2',
        'phone'   => 'require|regex:/^1[3-9]\d{9}$/',
        'email'   => 'checkEmailOptional',
        'company' => 'max:100',
        'address' => 'max:255',
        'level'   => 'in:1,2,3',
        'status'  => 'in:0,1',
        'remark'  => 'max:65535',
    ];

    /**
     * 错误提示信息（中文）
     * @var array
     */
    protected $message = [
        'name.require'    => '客户姓名不能为空',
        'name.max'        => '姓名最多50个字符',
        'gender.require'  => '请选择性别',
        'gender.in'       => '性别参数无效',
        'phone.require'   => '联系电话不能为空',
        'phone.regex'     => '请输入正确的手机号码',
        'email.checkEmailOptional' => '请输入正确的邮箱格式',
        'company.max'     => '公司名称过长',
        'address.max'     => '联系地址过长',
        'level.in'        => '客户等级无效',
        'status.in'       => '客户状态无效',
        'remark.max'      => '备注内容过长',
    ];

    /**
     * 邮箱选填：空则通过，非空则校验格式
     *
     * @param mixed $value 表单值
     * @return bool
     */
    protected function checkEmailOptional($value)
    {
        if ($value === null || $value === '') {
            return true;
        }

        return filter_var((string) $value, FILTER_VALIDATE_EMAIL) !== false;
    }
}
