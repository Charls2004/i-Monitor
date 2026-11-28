@extends('layouts.app')
@section('title', 'Issue Fuel Withdrawal Slip')

@section('content')
<style>
    .fuel-slip-wrap { max-width: 560px; margin: 0 auto 2rem; }
    .fuel-slip-paper { background: #fff; border: 1px solid #20242b; min-height: 575px; position: relative; box-shadow: 0 6px 20px rgba(15,23,42,.12); }
    .fuel-slip-banner { height: 104px; color: #fff; text-align: center; position: relative; background: url('{{ asset('images/withdrawal_header.jpeg') }}') center / 100% 100% no-repeat; }
    .fuel-slip-banner img { position: absolute; left: 14px; top: 30px; width: 70px; height: 70px; object-fit: contain; clip-path: circle(48% at 50% 50%); }
    .fuel-slip-location { padding-top: 5px; font-size: 12px; font-weight: 800; line-height: 1.05; letter-spacing: .02em; text-shadow: 1px 1px 2px #182d54; }
    .fuel-slip-ornament { position: absolute; top: 44px; left: 0; right: 0; color: #fff; font-size: 12px; font-weight: 700; letter-spacing: 1px; text-shadow: 1px 1px 2px #182d54; }
    .fuel-slip-office { margin-top: 24px; font-size: 26px; font-weight: 900; letter-spacing: .045em; white-space: nowrap; text-shadow: 1px 2px 3px #183054; }
    .fuel-slip-body { padding: 20px 24px 54px; }
    .fuel-slip-body h1 { margin: 0 0 8px; text-align: center; font-size: 22px; font-weight: 800; letter-spacing: .06em; }
    .fuel-slip-meta { width: 54%; margin-left: auto; font-size: 14px; }
    .fuel-slip-line { display: flex; align-items: baseline; gap: 6px; margin: 3px 0; }
    .fuel-slip-value { min-width: 0; flex: 1; border-bottom: 1px solid #20242b; text-align: center; font-weight: 700; padding: 1px 6px 2px; }
    .fuel-slip-details { margin-top: 24px; font-size: 15px; }
    .fuel-slip-details .fuel-slip-line { margin-bottom: 6px; }
    .fuel-slip-details label, .fuel-slip-details .fuel-slip-label { width: 160px; flex: none; font-weight: 700; }
    .fuel-slip-table input:focus { outline: 2px solid #1e3a5f; outline-offset: -3px; }
    .fuel-slip-table { width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 22px; text-align: center; }
    .fuel-slip-table th { background: #161616; color: #fff; font-size: 15px; padding: 5px; font-weight: 800; }
    .fuel-slip-table td { border: 1px solid #20242b; height: 29px; font-size: 14px; font-weight: 700; }
    .fuel-slip-table input, .fuel-slip-table select { width: 100%; height: 28px; border: 0; background: transparent; text-align: center; font: inherit; color: #111827; padding: 2px 5px; }
    .fuel-slip-table td.fuel-slip-particulars { position: relative; }
    .fuel-slip-table .fuel-slip-particulars select { box-sizing: border-box; appearance: none !important; -webkit-appearance: none !important; background: transparent !important; background-image: none !important; border-radius: 0 !important; box-shadow: none !important; outline: none; padding: 2px 20px; cursor: pointer; }
    .fuel-slip-table .fuel-slip-particulars select:focus-visible { outline: 2px solid #1e3a5f; outline-offset: -3px; }
    .fuel-slip-table .fuel-slip-particulars::after { content: ''; position: absolute; right: 8px; top: 50%; transform: translateY(-25%); border: 4px solid transparent; border-top-color: #334155; pointer-events: none; }
    .fuel-slip-table input[type=number] { appearance: textfield; -moz-appearance: textfield; }
    .fuel-slip-table input[type=number]::-webkit-inner-spin-button { -webkit-appearance: none; }
    .fuel-slip-table .fuel-slip-words { text-align: center; padding: 3px 7px; font-size: 11px; }
    .fuel-slip-approved { margin-top: 8px; font-size: 15px; font-weight: 700; }
    .fuel-slip-signature { width: 65%; margin: 45px auto 0; border-bottom: 1px solid #20242b; min-height: 21px; text-align: center; font-size: 14px; font-weight: 700; }
    .fuel-slip-note { position: absolute; bottom: 12px; left: 24px; font-size: 13px; }
    .fuel-slip-error { color: #b91c1c; font-size: 12px; margin: 3px 0 0 160px; }
    .fuel-slip-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
    .fuel-slip-actions a, .fuel-slip-actions button { display: inline-flex; align-items: center; border-radius: 7px; padding: 10px 16px; font-size: 14px; font-weight: 700; text-decoration: none; cursor: pointer; }
    .fuel-slip-actions a { border: 1px solid #cbd5e1; color: #334155; background: #fff; }
    .fuel-slip-actions button { border: 1px solid #1e3a5f; background: #1e3a5f; color: #fff; }
    @media (max-width: 650px) {
        .fuel-slip-paper { min-height: 575px; }
        .fuel-slip-banner { height: 108px; }
        .fuel-slip-banner img { width: 65px; height: 65px; left: 7px; top: 38px; }
        .fuel-slip-location { font-size: 11px; }
        .fuel-slip-office { margin-top: 24px; font-size: clamp(15px,4vw,23px); }
        .fuel-slip-body { padding: 20px 14px 65px; }
        .fuel-slip-body h1 { font-size: 23px; }
        .fuel-slip-meta, .fuel-slip-details { font-size: 14px; }
        .fuel-slip-meta { width: 67%; }
        .fuel-slip-details label, .fuel-slip-details .fuel-slip-label { width: 120px; }
        .fuel-slip-table th, .fuel-slip-table td { font-size: 14px; }
        .fuel-slip-table .fuel-slip-words { font-size: 12px; }
        .fuel-slip-error { margin-left: 120px; }
        .fuel-slip-note { left: 14px; font-size: 12px; }
    }
</style>

<div class="fuel-slip-wrap">
    <form method="POST" action="{{ route('fuel.withdrawal-slip.save-fuel-issue', $slip) }}">
        @csrf
        @method('PATCH')
        <div class="fuel-slip-paper">
            <div class="fuel-slip-banner">
                <img src="{{ asset('images/orglogo.png') }}" alt="Municipality of Carmen seal">
                <div class="fuel-slip-location">Republic of the Philippines<br>Province of Davao del Norte<br>Municipality of Carmen</div>
                <div class="fuel-slip-ornament" aria-hidden="true">-oOo-</div>
                <div class="fuel-slip-office">OFFICE OF THE MAYOR</div>
            </div>
            <div class="fuel-slip-body">
                <h1>WITHDRAWAL SLIP</h1>
                <div class="fuel-slip-meta">
                    <div class="fuel-slip-line"><span>No.</span><span class="fuel-slip-value"></span></div>
                    <div class="fuel-slip-line"><span>Date:</span><span class="fuel-slip-value">{{ $slip->date?->format('F j, Y') }}</span></div>
                </div>
                <div class="fuel-slip-details">
                    <div class="fuel-slip-line"><span class="fuel-slip-label">Charged to:</span><span class="fuel-slip-value" style="text-align:left">M.O</span></div>
                    <div class="fuel-slip-line"><span class="fuel-slip-label">Driver/Operator:</span><span class="fuel-slip-value" style="text-align:left">{{ $slip->driver_name }}</span></div>
                    <div class="fuel-slip-line"><span class="fuel-slip-label">Plate/Body No.:</span><span class="fuel-slip-value" style="text-align:left">{{ $slip->plate_number }}</span></div>
                </div>
                <table class="fuel-slip-table">
                    <thead><tr><th>Quantity <span style="color:#fca5a5">*</span></th><th>Unit</th><th>Particulars <span style="color:#fca5a5">*</span></th></tr></thead>
                    <tbody>
                        <tr>
                            <td><input id="quantity" name="quantity" type="number" step="0.01" min="0.01" max="999999.99" required value="{{ old('quantity', $slip->quantity !== null ? rtrim(rtrim(number_format((float) $slip->quantity, 2, '.', ''), '0'), '.') : '') }}" aria-label="Quantity of fuel in liters" placeholder="0.00"></td>
                            <td>LITERS</td>
                            <td class="fuel-slip-particulars"><select id="particulars" name="particulars" required aria-label="Particulars"><option value="XCS" {{ old('particulars', $slip->particulars ?: 'XCS') === 'XCS' ? 'selected' : '' }}>XCS</option><option value="DIESEL" {{ old('particulars', $slip->particulars) === 'DIESEL' ? 'selected' : '' }}>DIESEL</option></select></td>
                        </tr>
                        <tr><td class="fuel-slip-words" id="fuelSlipWords">&nbsp;</td><td></td><td></td></tr>
                        <tr><td></td><td></td><td></td></tr>
                        <tr><td></td><td></td><td></td></tr>
                    </tbody>
                </table>
                @error('quantity') <p style="color:#b91c1c;font-size:13px;margin-top:5px">{{ $message }}</p> @enderror
                @error('particulars') <p style="color:#b91c1c;font-size:13px;margin-top:5px">{{ $message }}</p> @enderror
                <div class="fuel-slip-approved">Approved by:</div>
                <div class="fuel-slip-signature"></div>
            </div>
            <div class="fuel-slip-note">Note: Any alteration on this slip is invalid.</div>
        </div>
        <div class="fuel-slip-actions"><a href="{{ route('fuel.withdrawal-slip.index') }}">Back</a><button type="submit">Save and Print Withdrawal Slip</button></div>
    </form>
</div>
<script>
(() => {
    const input = document.getElementById('quantity');
    const output = document.getElementById('fuelSlipWords');
    const ones = ['', 'ONE', 'TWO', 'THREE', 'FOUR', 'FIVE', 'SIX', 'SEVEN', 'EIGHT', 'NINE', 'TEN', 'ELEVEN', 'TWELVE', 'THIRTEEN', 'FOURTEEN', 'FIFTEEN', 'SIXTEEN', 'SEVENTEEN', 'EIGHTEEN', 'NINETEEN'];
    const tens = ['', '', 'TWENTY', 'THIRTY', 'FORTY', 'FIFTY', 'SIXTY', 'SEVENTY', 'EIGHTY', 'NINETY'];
    const spell = n => n < 20 ? ones[n] : n < 100 ? tens[Math.floor(n / 10)] + (n % 10 ? ' ' + ones[n % 10] : '') : n < 1000 ? ones[Math.floor(n / 100)] + ' HUNDRED' + (n % 100 ? ' ' + spell(n % 100) : '') : spell(Math.floor(n / 1000)) + ' THOUSAND' + (n % 1000 ? ' ' + spell(n % 1000) : '');
    function updateWords() {
        const n = Number(input.value);
        if (!input.value || !Number.isFinite(n) || n <= 0) { output.textContent = ''; return; }
        const whole = Math.floor(n);
        const cents = Math.round((n - whole) * 100);
        output.textContent = (whole ? spell(whole) : 'ZERO') + (cents ? ' AND ' + String(cents).padStart(2, '0') + '/100' : '');
    }
    input.addEventListener('input', updateWords);
    updateWords();
})();
</script>
@endsection
