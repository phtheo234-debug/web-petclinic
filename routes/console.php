<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Tự hủy lịch khám đã quá giờ hẹn nhưng chưa thanh toán phí khám trước.
Schedule::command('petclinic:huy-lich-qua-han')->everyMinute()->withoutOverlapping();
