<?php

namespace App\Console\Commands;

use App\Models\HangDoiKham;
use App\Models\LichHenKhach;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class TuDongHuyLichChuaThanhToan extends Command
{
    protected $signature = 'petclinic:huy-lich-qua-han';

    protected $description = 'Tự hủy lịch khám đã quá giờ hẹn nhưng chưa thanh toán phí khám trước';

    public function handle(): int
    {
        $soHuy = 0;

        LichHenKhach::where('trang_thai', 'DA_XAC_NHAN')
            ->whereNotNull('queue_id')
            ->whereDate('ngay_hen', '<=', today())
            ->orderBy('id')
            ->chunkById(100, function ($ds) use (&$soHuy) {
                foreach ($ds as $lich) {
                    $daQuaGio = Carbon::parse(
                        $lich->ngay_hen->toDateString() . ' ' . ($lich->gio_bat_dau ?: '23:59')
                    )->isPast();

                    if (!$daQuaGio) {
                        continue;
                    }

                    $daHuy = DB::transaction(function () use ($lich) {
                        $b = LichHenKhach::lockForUpdate()->find($lich->id);
                        if (!$b || $b->trang_thai !== 'DA_XAC_NHAN' || !$b->queue_id) {
                            return false;
                        }

                        $hang = HangDoiKham::lockForUpdate()->find($b->queue_id);

                        // Chỉ tự hủy ca khám chưa thanh toán và vẫn đang chờ đóng phí.
                        if (!$hang || $hang->invoice_id || $hang->trangthai !== 'CHO_DONG_PHI') {
                            return false;
                        }

                        // Giữ lịch sử lịch hẹn, chỉ đánh dấu đã hủy và gỡ liên kết hàng đợi.
                        $b->update([
                            'trang_thai' => 'DA_HUY',
                            'huy_luc' => now(),
                            'queue_id' => null,
                        ]);

                        $hang->delete();
                        return true;
                    });

                    if ($daHuy) {
                        $soHuy++;
                    }
                }
            });

        $this->info("Đã tự hủy {$soHuy} lịch khám quá giờ chưa thanh toán.");

        return self::SUCCESS;
    }
}
