<?php
// +----------------------------------------------------------------------
// | 应用路由（客户管理模块）
// +----------------------------------------------------------------------

use think\facade\Route;

Route::group('customer', function () {
    Route::get('/', 'Customer/index');
    Route::get('/add', 'Customer/add');
    Route::post('/add', 'Customer/add');
    Route::get('/edit/:id', 'Customer/edit');
    Route::post('/edit/:id', 'Customer/edit');
    Route::post('/delete/:id', 'Customer/delete');
    // 可选：Ajax 获取统计数据
    Route::get('/stats', 'Customer/getStats');
});
