{{-- Dialog pembayaran: JS membukanya dengan showModal() dan mengirim formulir lewat fetch --}}
<dialog id="checkout-dialog" class="at-dialog">
    <div class="d-flex justify-content-between align-items-start px-4 py-3 border-bottom">
        <div>
            <h2 class="h6 mb-1">Konfirmasi pemesanan</h2>
            <span id="checkout-seat-summary" class="at-seatcode">S05 · B14 · K18</span>
        </div>
        <button type="button" id="btn-close-checkout" class="btn-close" aria-label="Tutup konfirmasi pembayaran"></button>
    </div>

    <form id="checkout-form" class="p-4 d-grid gap-3">
        <div id="checkout-error-box" class="alert alert-danger d-none py-2 mb-0 small" role="alert"></div>

        @guest
            <div class="at-summary p-3 small d-grid gap-2">
                <p class="mb-0">Masuk dengan akun suporter terlebih dahulu untuk memesan kursi ini.</p>
                <div class="d-flex gap-2">
                    <a href="{{ route('login') }}" class="btn btn-accent btn-sm">Masuk</a>
                    <a href="{{ route('register') }}" class="btn btn-quiet btn-sm">Daftar akun</a>
                </div>
            </div>
        @elseif(! auth()->user()->isSupporter())
            <div class="alert alert-warning py-2 mb-0 small" role="alert">
                Kamu sedang masuk sebagai <strong>{{ \App\Support\RoleHomeRedirect::labelFor(auth()->user()) }}</strong>. Pemesanan tiket hanya tersedia untuk akun suporter.
            </div>
        @endguest

        <div>
            <label for="buyer_name" class="form-label small mb-1">Nama lengkap</label>
            <input type="text" id="buyer_name" name="buyer_name" value="{{ auth()->user()?->name }}" class="form-control at-form-control" required autofocus placeholder="Contoh: Theo Pratama" autocomplete="name">
        </div>

        <div class="row g-3">
            <div class="col-sm-6">
                <label for="buyer_email" class="form-label small mb-1">Surel</label>
                <input type="email" id="buyer_email" name="buyer_email" value="{{ auth()->user()?->email }}" class="form-control at-form-control" required placeholder="nama@contoh.id" autocomplete="email">
            </div>
            <div class="col-sm-6">
                <label for="buyer_phone" class="form-label small mb-1">Telepon</label>
                <input type="tel" id="buyer_phone" name="buyer_phone" value="{{ auth()->user()?->phone }}" class="form-control at-form-control" required placeholder="081234567890" autocomplete="tel">
            </div>
        </div>

        <div>
            <label for="payment_method" class="form-label small mb-1">Metode pembayaran simulasi</label>
            <select id="payment_method" name="payment_method" class="form-select at-form-control">
                <option value="Virtual Account">Virtual Account</option>
                <option value="QRIS">QRIS</option>
                <option value="Transfer Bank Virtual">Transfer bank virtual</option>
                <option value="Dompet Digital">Dompet digital</option>
                <option value="Kartu Debit atau Kredit">Kartu debit atau kredit</option>
            </select>
        </div>

        <div class="at-summary p-3 small d-grid gap-2">
            <div class="d-flex justify-content-between at-text-2">
                <span>Harga kursi · <span id="checkout-qty-text">1 tiket</span></span>
                <span id="checkout-subtotal" class="text-body at-num">Rp 450.000</span>
            </div>
            <div class="d-flex justify-content-between at-text-2">
                <span>Biaya layanan</span>
                <span class="text-body at-num">Rp 10.000</span>
            </div>
            <div class="d-flex justify-content-between pt-2 border-top">
                <span>Total pembayaran</span>
                <span id="checkout-grand-total" class="at-accent at-num">Rp 460.000</span>
            </div>
        </div>

        <button type="submit" id="btn-submit-booking" class="btn btn-accent py-2">Kunci kursi &amp; lanjut bayar</button>
    </form>
</dialog>
