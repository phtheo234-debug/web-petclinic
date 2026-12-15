<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ChuNuoi;
use App\Models\HoaDon;
use App\Models\LichSuDiem;
use App\Models\TaiKhoanKhach;
use App\Support\MatKhau;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerAuthController extends Controller
{
    private const OTP_GIAY = 300; // OTP hiệu lực 5 phút

    private function khoa(string $phone): string
    {
        return 'kh_dk:' . sha1($phone);
    }

    private function loi(string $truong, string $msg, int $ma = 422): never
    {
        throw ValidationException::withMessages([$truong => $msg]);
    }

    private function thongTin(TaiKhoanKhach $a): array
    {
        $o = $a->chuNuoi;

        return [
            'account_id' => $a->account_id,
            'ho_ten' => $o?->ho_ten,
            'phone' => $a->phone,
            'email' => $a->email,
            'diachi' => $o?->diachi,
            'diem_tich_luy' => (int) $a->diem_tich_luy,
        ];
    }

    /** FR-CUS-01 bước 1: kiểm tra và gửi OTP qua email. */
    public function register(Request $request)
    {
        $d = $request->validate([
            'phone' => 'required|digits_between:9,15',
            'email' => 'required|email|max:120',
            'ho_ten' => 'required|string|max:100',
            'mat_khau' => 'required|string|confirmed',
        ], [
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.digits_between' => 'Số điện thoại gồm 9–15 chữ số.',
            'email.required' => 'Vui lòng nhập email.',
            'ho_ten.required' => 'Vui lòng nhập họ tên.',
            'mat_khau.confirmed' => 'Hai mật khẩu chưa khớp.',
        ]);

        if (!MatKhau::dat($d['mat_khau'])) {
            $this->loi('mat_khau', MatKhau::THONG_BAO);
        }

        $email = strtolower(trim($d['email']));
        $owner = ChuNuoi::where('phone', $d['phone'])->first();

        $daCo = TaiKhoanKhach::where('phone', $d['phone'])->orWhere('email', $email)
            ->when($owner, fn ($q) => $q->orWhere('owner_id', $owner->owner_id))->exists();
        if ($daCo) {
            $this->loi('phone', 'Số điện thoại hoặc email này đã được sử dụng. Vui lòng đăng nhập.');
        }

        // Chủ nuôi đã có hồ sơ tại phòng khám thì email phải khớp email đã lưu, tránh chiếm hồ sơ người khác
        if ($owner && $owner->email && strtolower($owner->email) !== $email) {
            $this->loi('email', 'Email không khớp với hồ sơ đã đăng ký tại phòng khám cho số điện thoại này. Hãy dùng đúng email đã đăng ký hoặc liên hệ phòng khám.');
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->khoa($d['phone']), [
            'otp' => Hash::make($otp),
            'thu' => 0,
            'het_han' => time() + self::OTP_GIAY,
            'du_lieu' => [
                'phone' => $d['phone'], 'email' => $email, 'ho_ten' => trim($d['ho_ten']),
                'mk' => Crypt::encryptString($d['mat_khau']),
            ],
        ], self::OTP_GIAY);

        try {
            Mail::raw(
                "Mã OTP đăng ký tài khoản Pet Clinic của bạn là: {$otp}. Mã có hiệu lực trong 5 phút.",
                fn ($m) => $m->to($email)->subject('Mã OTP đăng ký tài khoản')
            );
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['message' => 'Đã gửi mã OTP 6 số tới ' . $email . '. Mã có hiệu lực trong 5 phút.']);
    }

    /** FR-CUS-01 bước 2: xác thực OTP, tạo tài khoản, tự đăng nhập. */
    public function verify(Request $request)
    {
        $d = $request->validate([
            'phone' => 'required|digits_between:9,15',
            'otp' => 'required|digits:6',
        ], ['otp.digits' => 'Mã OTP gồm 6 chữ số.']);

        $khoa = $this->khoa($d['phone']);
        $p = Cache::get($khoa);

        if (!$p || $p['het_han'] < time()) {
            Cache::forget($khoa);
            $this->loi('otp', 'Mã OTP không đúng hoặc đã hết hạn.');
        }
        if (!Hash::check($d['otp'], $p['otp'])) {
            $p['thu']++;
            if ($p['thu'] >= 5) {
                Cache::forget($khoa);
                $this->loi('otp', 'Nhập sai quá 5 lần, vui lòng đăng ký lại để nhận mã mới.');
            }
            Cache::put($khoa, $p, max(1, $p['het_han'] - time()));
            $this->loi('otp', 'Mã OTP không đúng.');
        }

        $du = $p['du_lieu'];

        $acc = DB::transaction(function () use ($du) {
            $owner = ChuNuoi::where('phone', $du['phone'])->lockForUpdate()->first();
            if (!$owner) {
                $owner = ChuNuoi::create(['ho_ten' => $du['ho_ten'], 'phone' => $du['phone'], 'email' => $du['email']]);
            } elseif (!$owner->email) {
                $owner->update(['email' => $du['email']]);
            }

            if (TaiKhoanKhach::where('owner_id', $owner->owner_id)->orWhere('email', $du['email'])->exists()) {
                $this->loi('phone', 'Số điện thoại hoặc email này đã được sử dụng.');
            }

            $acc = TaiKhoanKhach::create([
                'owner_id' => $owner->owner_id,
                'mat_khau' => Crypt::decryptString($du['mk']),
                'email' => $du['email'],
                'phone' => $du['phone'],
                'trangthai' => 'HOAT_DONG',
                'email_xac_thuc_luc' => now(),
                'diem_tich_luy' => 0,
            ]);

            // Tính điểm bù một lần cho các hóa đơn đã thanh toán trước khi có tài khoản
            $tong = 0;
            $cu = HoaDon::where('owner_id', $owner->owner_id)->where('trangthai', 'DA_THANH_TOAN')
                ->whereDoesntHave('lichSuDiem')->get();
            foreach ($cu as $hd) {
                $diem = 0 /* đã bỏ tích điểm */;
                if ($diem > 0) {
                    LichSuDiem::create([
                        'account_id' => $acc->account_id, 'invoice_id' => $hd->invoice_id,
                        'diem' => $diem, 'ghi_chu' => 'Tích điểm bù hóa đơn ' . $hd->mahoadon,
                    ]);
                    $tong += $diem;
                }
            }
            if ($tong > 0) {
                $acc->update(['diem_tich_luy' => $tong]);
            }

            return $acc;
        });

        Cache::forget($khoa);

        return response()->json([
            'message' => 'Đăng ký thành công.',
            'token' => $acc->createToken('khach', ['customer'])->plainTextToken,
            'account' => $this->thongTin($acc->load('chuNuoi')),
        ], 201);
    }


    /** Gửi OTP đặt lại mật khẩu cho tài khoản khách hàng. */
    public function forgotPassword(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        $account = $email !== '' ? TaiKhoanKhach::where('email', $email)->first() : null;

        if ($account && $account->trangthai === 'HOAT_DONG') {
            $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            Cache::put('otp_quen_mk_khach:' . sha1($email), Hash::make($otp), 300);

            try {
                Mail::raw(
                    "Mã OTP đặt lại mật khẩu Pet Clinic của bạn là: {$otp}. Mã có hiệu lực trong 5 phút.",
                    fn ($m) => $m->to($account->email)->subject('Mã OTP đặt lại mật khẩu khách hàng')
                );
            } catch (\\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'message' => 'Nếu email hợp lệ, mã OTP đã được gửi. Mã có hiệu lực trong 5 phút.',
        ]);
    }

    /** Xác thực OTP và đặt lại mật khẩu khách hàng. */
    public function resetPassword(Request $request)
    {
        $d = $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6',
            'mat_khau_moi' => 'required|string|confirmed',
        ], [
            'otp.digits' => 'Mã OTP gồm 6 chữ số.',
            'mat_khau_moi.confirmed' => 'Nhập lại mật khẩu mới chưa khớp.',
        ]);

        if (!MatKhau::dat($d['mat_khau_moi'])) {
            $this->loi('mat_khau_moi', MatKhau::THONG_BAO);
        }

        $email = strtolower(trim($d['email']));
        $key = 'otp_quen_mk_khach:' . sha1($email);
        $bamOtp = Cache::get($key);
        $account = TaiKhoanKhach::where('email', $email)->first();

        if (!$bamOtp || !Hash::check($d['otp'], $bamOtp) || !$account || $account->trangthai !== 'HOAT_DONG') {
            return response()->json(['message' => 'Mã OTP không đúng hoặc đã hết hạn.'], 422);
        }

        $account->update(['mat_khau' => $d['mat_khau_moi']]);
        $account->tokens()->delete();
        Cache::forget($key);

        return response()->json(['message' => 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập lại.']);
    }

    /** FR-CUS-02 */
    public function login(Request $request)
    {
        $dinhDanh = strtolower(trim((string) $request->input('dinh_danh')));
        $mk = (string) $request->input('mat_khau');

        if ($dinhDanh === '' || $mk === '') {
            return response()->json(['message' => 'Vui lòng nhập số điện thoại hoặc email và mật khẩu.'], 401);
        }

        $acc = TaiKhoanKhach::where('phone', $dinhDanh)->orWhere('email', $dinhDanh)->first();

        if (!$acc || !Hash::check($mk, $acc->mat_khau)) {
            return response()->json(['message' => 'Sai thông tin đăng nhập.'], 401);
        }
        if ($acc->trangthai !== 'HOAT_DONG') {
            return response()->json(['message' => 'Tài khoản đã bị khóa.'], 403);
        }

        return response()->json([
            'message' => 'Đăng nhập thành công.',
            'token' => $acc->createToken('khach', ['customer'])->plainTextToken,
            'account' => $this->thongTin($acc->load('chuNuoi')),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Đã đăng xuất.']);
    }

    public function me(Request $request)
    {
        return response()->json(['account' => $this->thongTin($request->user()->load('chuNuoi'))]);
    }

    /** Khách chỉ sửa email và địa chỉ; SĐT và hồ sơ thú cưng là dữ liệu lưu trữ (BR-01). */
    public function updateProfile(Request $request)
    {
        $acc = $request->user();

        $d = $request->validate([
            'email' => ['required', 'email', 'max:120', Rule::unique('tai_khoan_khach', 'email')->ignore($acc->account_id, 'account_id')],
            'diachi' => 'nullable|string|max:255',
        ], ['email.unique' => 'Email này đã được tài khoản khác sử dụng.']);

        $email = strtolower(trim($d['email']));
        DB::transaction(function () use ($acc, $email, $d) {
            $acc->update(['email' => $email]);
            $acc->chuNuoi?->update(['email' => $email, 'diachi' => $d['diachi'] ?? null]);
        });

        return response()->json(['message' => 'Đã cập nhật hồ sơ.', 'account' => $this->thongTin($acc->fresh()->load('chuNuoi'))]);
    }

    public function changePassword(Request $request)
    {
        $acc = $request->user();

        $d = $request->validate([
            'mat_khau_cu' => 'required|string',
            'mat_khau_moi' => 'required|string|confirmed',
        ], ['mat_khau_moi.confirmed' => 'Xác nhận mật khẩu mới chưa khớp.']);

        if (!Hash::check($d['mat_khau_cu'], $acc->mat_khau)) {
            return response()->json(['message' => 'Mật khẩu hiện tại không đúng.'], 400);
        }
        if (!MatKhau::dat($d['mat_khau_moi'])) {
            return response()->json(['message' => MatKhau::THONG_BAO], 422);
        }
        if (Hash::check($d['mat_khau_moi'], $acc->mat_khau)) {
            return response()->json(['message' => 'Mật khẩu mới phải khác mật khẩu cũ.'], 422);
        }

        $acc->update(['mat_khau' => $d['mat_khau_moi']]);
        // Thu hồi các phiên khác, giữ phiên hiện tại
        $acc->tokens()->where('id', '!=', $acc->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Đổi mật khẩu thành công.']);
    }
}