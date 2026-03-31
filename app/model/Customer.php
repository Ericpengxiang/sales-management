<?php
declare(strict_types=1);

namespace app\model;

use think\Model;

/**
 * 客户模型
 * 对应数据表 customers，支持搜索器、获取器及统计方法
 */
class Customer extends Model
{
    /**
     * 数据表名（不含前缀）
     * @var string
     */
    protected $name = 'customers';

    /**
     * 允许批量赋值的字段（与表字段一致，防止异常字段写入）
     * @var array|true
     */
    protected $field = [
        'name', 'gender', 'phone', 'email', 'company', 'address', 'level', 'status', 'remark',
    ];

    /**
     * 自动写入时间戳（create_time / update_time）
     * @var bool|string
     */
    protected $autoWriteTimestamp = true;

    /**
     * 字段类型转换（与表结构一致，时间存为整型时间戳）
     * @var array
     */
    protected $type = [
        'gender'      => 'integer',
        'level'       => 'integer',
        'status'      => 'integer',
        'create_time' => 'integer',
        'update_time' => 'integer',
    ];

    /**
     * 追加到模型数组/JSON 的获取器字段
     * @var array
     */
    protected $append = ['level_text', 'status_text'];

    /**
     * 等级文本获取器（虚拟字段 level_text）
     *
     * @param mixed $value 当前属性值（虚拟字段通常为 null）
     * @param array $data  当前行数据
     * @return string
     */
    public function getLevelTextAttr($value, $data): string
    {
        $level = isset($data['level']) ? (int) $data['level'] : 0;
        $map   = [
            1 => 'VIP',
            2 => '高级',
            3 => '普通',
        ];

        return $map[$level] ?? '普通';
    }

    /**
     * 状态文本获取器（虚拟字段 status_text）
     *
     * @param mixed $value 当前属性值
     * @param array $data  当前行数据
     * @return string
     */
    public function getStatusTextAttr($value, $data): string
    {
        $status = isset($data['status']) ? (int) $data['status'] : 0;

        return $status === 1 ? '活跃' : '停用';
    }

    /**
     * 关键词搜索器：姓名 / 电话 / 公司 模糊匹配
     *
     * @param \think\db\Query $query 查询对象
     * @param string|mixed    $value 关键词
     */
    public function searchKeywordAttr($query, $value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $kw = '%' . addcslashes((string) $value, '%_\\') . '%';
        $query->where(function ($q) use ($kw) {
            $q->where('name', 'like', $kw)
                ->whereOr('phone', 'like', $kw)
                ->whereOr('company', 'like', $kw);
        });
    }

    /**
     * 等级筛选搜索器
     *
     * @param \think\db\Query $query 查询对象
     * @param string|int|null $value 等级 1/2/3
     */
    public function searchLevelAttr($query, $value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $query->where('level', '=', (int) $value);
    }

    /**
     * 状态筛选搜索器
     *
     * @param \think\db\Query $query 查询对象
     * @param string|int|null $value 0 停用 1 活跃
     */
    public function searchStatusAttr($query, $value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $query->where('status', '=', (int) $value);
    }

    /**
     * 获取客户统计数据（列表页顶部卡片）
     *
     * @return array{total:int, active:int, vip:int, today:int}
     */
    public static function getStats(): array
    {
        $todayStart = strtotime(date('Y-m-d 00:00:00'));

        return [
            'total'  => (int) self::count(),
            'active' => (int) self::where('status', 1)->count(),
            'vip'    => (int) self::where('level', 1)->count(),
            'today'  => (int) self::where('create_time', '>=', $todayStart)->count(),
        ];
    }
}
