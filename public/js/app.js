(function (w) {
  var KEY_TOKEN = 'access_token', KEY_USER = 'current_user', COOKIE = 'petclinic_token';
  var PC = {
    token: function () { return localStorage.getItem(KEY_TOKEN); },
    user: function () { try { return JSON.parse(localStorage.getItem(KEY_USER)); } catch (e) { return null; } },
    saveSession: function (token, user) {
      localStorage.setItem(KEY_TOKEN, token);
      localStorage.setItem(KEY_USER, JSON.stringify(user));
      document.cookie = COOKIE + '=' + encodeURIComponent(token) + '; path=/; max-age=604800; SameSite=Lax';
    },
    saveUser: function (user) { localStorage.setItem(KEY_USER, JSON.stringify(user)); },
    clearSession: function () {
      localStorage.removeItem(KEY_TOKEN);
      localStorage.removeItem(KEY_USER);
      document.cookie = COOKIE + '=; path=/; max-age=0; SameSite=Lax';
    },
    api: function (method, url, body) {
      var headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
      if (PC.token()) headers['Authorization'] = 'Bearer ' + PC.token();
      return fetch(url, { method: method, headers: headers, body: body ? JSON.stringify(body) : undefined })
        .then(function (r) {
          return r.json().catch(function () { return {}; }).then(function (data) {
            if (r.status === 401 && PC.token() && url.indexOf('/auth/login') < 0) {
              PC.clearSession();
              w.location.href = '/login';
            }
            return { ok: r.ok, status: r.status, data: data };
          });
        })
        .catch(function () { return { ok: false, status: 0, data: { message: 'Không kết nối được máy chủ.' } }; });
    },
    loi: function (res) {
      var d = res.data || {};
      if (d.errors) { var k = Object.keys(d.errors)[0]; if (k) return d.errors[k][0]; }
      return d.message || 'Đã có lỗi xảy ra.';
    },
    alert: function (id, loai, text) {
      var el = document.getElementById(id);
      if (!el) return;
      el.innerHTML = '<div class="alert alert-' + loai + '" role="alert"></div>';
      el.firstChild.textContent = text;
    },
    nutBan: function (btn, ban, nhan) { btn.disabled = ban; if (nhan) btn.textContent = nhan; },
    esc: function (t) {
      return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) {
        return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
      });
    },
    hsdTrangThai: function (s) {
      if (!s) return null;
      var d = new Date(String(s).slice(0, 10) + 'T00:00:00'), t = new Date(); t.setHours(0, 0, 0, 0);
      var con = Math.round((d - t) / 86400000);
      return { con: con, het: con < 0, cam: con < 15, sap: con < 92 };
    },
    ngay: function (s) {
      if (!s) return '';
      var p = String(s).slice(0, 10).split('-');
      return p.length === 3 ? p[2] + '/' + p[1] + '/' + p[0] : s;
    },
    gio: function (s) {
      if (!s) return '';
      var d = new Date(s);
      return isNaN(d) ? s : d.toLocaleString('vi-VN', { hour12: false });
    },
    tien: function (n) {
      return Number(n || 0).toLocaleString('vi-VN') + 'đ';
    },
    ktoken: function () { return localStorage.getItem('customer_token'); },
    kSave: function (t) { localStorage.setItem('customer_token', t); },
    kapi: function (method, url, body) {
      var headers = { 'Accept': 'application/json', 'Content-Type': 'application/json' };
      if (PC.ktoken()) headers['Authorization'] = 'Bearer ' + PC.ktoken();
      return fetch(url, { method: method, headers: headers, body: body ? JSON.stringify(body) : undefined })
        .then(function (r) {
          return r.json().catch(function () { return {}; }).then(function (data) {
            if (r.status === 401 && PC.ktoken()) { localStorage.removeItem('customer_token'); w.location.href = '/login-khach'; }
            return { ok: r.ok, status: r.status, data: data };
          });
        })
        .catch(function () { return { ok: false, status: 0, data: { message: 'Không kết nối được máy chủ.' } }; });
    },
    kLogout: function () {
      var xong = function () { localStorage.removeItem('customer_token'); w.location.href = '/login-khach'; };
      PC.kapi('POST', '/api/v1/customer/logout').then(xong, xong);
    },
    pttt: { TIEN_MAT: 'Tiền mặt', CHUYEN_KHOAN: 'Chuyển khoản', THE: 'Thẻ' },
    hoaDonHtml: function (h) {
      var e = PC.esc, c = h.chu_nuoi || {}, p = h.thu_cung || {};
      var dong = (h.chi_tiet || []).map(function (d, i) {
        return '<tr><td>' + (i + 1) + '</td><td>' + e(d.ten_sanpham) + '</td><td>' + e(d.donvitinh || '') +
          '</td><td style="text-align:right">' + d.soluong + '</td><td style="text-align:right">' + PC.tien(d.dongia) +
          '</td><td style="text-align:right">' + PC.tien(d.thanhtien) + '</td></tr>';
      }).join('');
      return '<h4>PET CLINIC</h4><h2>HÓA ĐƠN THANH TOÁN</h2>' +
        '<p style="text-align:center;margin:2px 0 12px">Số: <b>' + e(h.mahoadon) + '</b> · ' + PC.gio(h.ngaytao) + '</p>' +
        '<p style="margin:2px 0"><b>Khách hàng:</b> ' + e(c.ho_ten || 'Khách lẻ') + (c.phone ? ' · ' + c.phone : '') + '</p>' +
        '<p style="margin:2px 0 10px"><b>Thú cưng:</b> ' + (p.ten_thucung ? e(p.mathucung) + ' · ' + e(p.ten_thucung) : '–') + '</p>' +
        '<table style="width:100%;border-collapse:collapse" border="1" cellpadding="5"><thead><tr><th>#</th><th>Khoản mục</th><th>ĐVT</th>' +
        '<th>SL</th><th>Đơn giá</th><th>Thành tiền</th></tr></thead><tbody>' + dong + '</tbody>' +
        '<tfoot><tr><td colspan="5" style="text-align:right"><b>Tổng cộng</b></td><td style="text-align:right"><b>' + PC.tien(h.tongtien) + '</b></td></tr></tfoot></table>' +
        '<p style="margin-top:10px">Thanh toán: <b>' + e(PC.pttt[h.phuongthucthanhtoan] || h.phuongthucthanhtoan) + '</b> · Trạng thái: Đã thanh toán</p>';
    },
    inHoaDon: function (html) {
      var w = window.open('', '_blank');
      w.document.write('<html><head><title>Hóa đơn</title><style>body{font-family:Arial,sans-serif;padding:24px;font-size:14px}th,td{border:1px solid #444}h2,h4{text-align:center;margin:4px 0}</style></head><body>' + html + '</body></html>');
      w.document.close(); w.print();
    },
    debounce: function (fn, ms) {
      var t;
      return function () {
        var a = arguments, c = this;
        clearTimeout(t);
        t = setTimeout(function () { fn.apply(c, a); }, ms);
      };
    },
    requireLogin: function () { if (!PC.token()) { PC.clearSession(); w.location.href = '/login'; } },
    logout: function () {
      var xong = function () { PC.clearSession(); w.location.href = '/login'; };
      PC.api('POST', '/api/v1/auth/logout').then(xong, xong);
    }
  };
  w.PC = PC;
})(window);
/* Nút hiện/ẩn mật khẩu cho mọi ô mật khẩu */
document.addEventListener('DOMContentLoaded', function () {
  Array.prototype.forEach.call(document.querySelectorAll('input[type="password"]'), function (inp) {
    var w = document.createElement('div');
    w.className = 'pc-pw';
    inp.parentNode.insertBefore(w, inp);
    w.appendChild(inp);
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'pc-eye'; b.tabIndex = -1;
    b.setAttribute('aria-label', 'Hiện mật khẩu'); b.title = 'Hiện/ẩn mật khẩu';
    b.innerHTML = '<i class="fas fa-eye"></i>';
    b.addEventListener('click', function () {
      var an = inp.type === 'password';
      inp.type = an ? 'text' : 'password';
      b.innerHTML = '<i class="fas fa-eye' + (an ? '-slash' : '') + '"></i>';
    });
    w.appendChild(b);
  });
});