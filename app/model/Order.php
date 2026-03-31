<?php
declare(strict_types=1);
namespace app\model;
use think\Model;

class Order extends Model
{
    protected $name = 'orders';
    protected $field = ['order_no', 'customer_id', 'total_amount', 'status', 'remark', 'created_by'];
    protected $autoWriteTimestamp = true;
    protected $type = [
        'total_amount' => 'float',
        'status'       => 'integer',
    ];
    protected $append = ['status_text'];

    public static $statusMap = [
        0 => '待确认',
        1 => '已确认',
        2 => '已发货',
        3 => '已完成',
        4 => '已取消',
    ];

    public static $statusClass = [
        0 => 'badge-pending',
        1 => 'badge-confirmed',
        2 => 'badge-shipped',
        3 => 'badge-done',
        4 => 'badge-cancel',
    ];

    public function getStatusTextAttr($value, $data): string
    {
        return self::$statusMap[$data['status'] ?? 0] ?? '未知';
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public static function generateOrderNo(): string
    {
        return 'ORD' . date('Ymd') . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    public static function getStats(): array
    {
        $todayStart = strtotime(date('Y-m-d 00:00:00'));
        $monthStart = strtotime(date('Y-m-01 00:00:00'));
        return [
            'total_orders'   => (int)self::count(),
            'today_orders'   => (int)self::where('create_time', '>=', $todayStart)->count(),
            'month_orders'   => (int)self::where('create_time', '>=', $monthStart)->count(),
            'total_amount'   => (float)self::where('status', '<>', 4)->sum('total_amount'),
            'month_amount'   => (float)self::where('status', '<>', 4)->where('create_time', '>=', $monthStart)->sum('total_amount'),
            'pending'        => (int)self::where('status', 0)->count(),
            'completed'      => (int)self::where('status', 3)->count(),
        ];
    }

    public static function getMonthlyTrend(): array
    {
        $result = [];
        for ($i = 5; $i >= 0; $i--) {
            $ts    = strtotime("-{$i} month");
            $start = strtotime(date('Y-m-01 00:00:00', $ts));
            $end   = strtotime(date('Y-m-01 00:00:00', strtotime('+1 month', $ts)));
            $amount = (float)self::where('status', '<>', 4)
                ->where('create_time', '>=', $start)
                ->where('create_time', '<', $end)
                ->sum('total_amount');
            $count  = (int)self::where('create_time', '>=', $start)
                ->where('create_time', '<', $end)
                ->count();
            $result[] = [
                'month'  => date('Y-m', $ts),
                'amount' => $amount,
                'count'  => $count,
            ];
        }
        return $result;
    }
}
