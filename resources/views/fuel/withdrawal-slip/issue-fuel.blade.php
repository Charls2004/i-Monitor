@extends('layouts.app')
@section('title', 'Issue Fuel Withdrawal Slip')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="rounded-xl px-6 py-5 mb-5 text-white" style="background:linear-gradient(110deg,#10203d,#203e67)">
        <h1 class="text-xl font-bold">Withdrawal Slip</h1>
        <p class="text-sm text-blue-100">Trip ticket #{{ $slip->slip_number }} has been approved. Enter the amount of fuel to issue.</p>
    </div>

    <form method="POST" action="{{ route('fuel.withdrawal-slip.save-fuel-issue', $slip) }}" class="bg-white rounded-xl shadow border border-slate-200 p-6 space-y-5">
        @csrf
        @method('PATCH')
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div><label class="block text-xs font-bold uppercase text-slate-500 mb-1">Reference No.</label><div class="rounded-lg border bg-slate-50 px-3 py-2 font-semibold">{{ $slip->slip_number }}</div></div>
            <div><label class="block text-xs font-bold uppercase text-slate-500 mb-1">Date</label><div class="rounded-lg border bg-slate-50 px-3 py-2 font-semibold">{{ $slip->date?->format('M d, Y') }}</div></div>
            <div><label class="block text-xs font-bold uppercase text-slate-500 mb-1">Driver / Operator</label><div class="rounded-lg border bg-slate-50 px-3 py-2 font-semibold">{{ $slip->driver_name }}</div></div>
            <div><label class="block text-xs font-bold uppercase text-slate-500 mb-1">Plate / Body No.</label><div class="rounded-lg border bg-slate-50 px-3 py-2 font-semibold">{{ $slip->plate_number }}</div></div>
            <div><label class="block text-xs font-bold uppercase text-slate-500 mb-1">Approved By</label><div class="rounded-lg border bg-slate-50 px-3 py-2 font-semibold">{{ $slip->approved_by }}</div></div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-t pt-5">
            <div>
                <label for="charged_to" class="block text-sm font-semibold mb-1">Charged To <span class="text-red-600">*</span></label>
                <input id="charged_to" name="charged_to" type="text" maxlength="255" required value="{{ old('charged_to', $slip->charged_to) }}" class="w-full rounded-lg border-slate-300" placeholder="Office or department">
                @error('charged_to') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="quantity" class="block text-sm font-semibold mb-1">Quantity of Fuel (Liters) <span class="text-red-600">*</span></label>
                <input id="quantity" name="quantity" type="number" step="0.01" min="0.01" max="999999.99" required value="{{ old('quantity', $slip->quantity) }}" class="w-full rounded-lg border-slate-300" placeholder="0.00">
                @error('quantity') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="particulars" class="block text-sm font-semibold mb-1">Particulars <span class="text-red-600">*</span></label>
                <select id="particulars" name="particulars" required class="w-full rounded-lg border-slate-300">
                    <option value="XCS" {{ old('particulars', $slip->particulars ?: 'XCS') === 'XCS' ? 'selected' : '' }}>XCS</option>
                </select>
                @error('particulars') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="block text-sm font-semibold mb-1">Unit</label>
                <div class="rounded-lg border bg-slate-50 px-3 py-2 font-semibold">LITERS</div>
            </div>
        </div>
        <div class="flex justify-end gap-2 border-t pt-5">
            <a href="{{ route('fuel.withdrawal-slip.index') }}" class="rounded-lg border px-4 py-2 text-sm font-semibold text-slate-700">Back</a>
            <button type="submit" class="rounded-lg px-4 py-2 text-sm font-semibold text-white" style="background:#1e3a5f">Save and Print Withdrawal Slip</button>
        </div>
    </form>
</div>
@endsection
