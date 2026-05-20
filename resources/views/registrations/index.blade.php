@extends('layouts.app')
@section('title', 'Registrations')

@section('content')
<div class="mb-6 flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-900">LTO Registrations</h2>
        <p class="text-sm text-gray-500 mt-1">Manage and track official vehicle registrations (non-floaters only).</p>
    </div>
    <form method="GET" action="{{ route('registrations.index') }}" class="flex w-full md:w-auto">
        <div class="relative w-full sm:w-64">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Search plate or ID..." class="w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm pl-10 px-3 py-2 border">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            </div>
        </div>
        <button type="submit" class="ml-2 px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700">Search</button>
        @if($search ?? false)
            <a href="{{ route('registrations.index') }}" class="ml-2 px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">Clear</a>
        @endif
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Form Section -->
    <div class="lg:col-span-1">
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
            <div class="p-4 border-b border-gray-200 bg-gray-50">
                <h3 class="font-medium text-gray-900">Record New Registration</h3>
            </div>
            <form method="POST" action="{{ route('registrations.store') }}" enctype="multipart/form-data" class="p-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-gray-700">Vehicle</label>
                    <div class="mt-1 relative">
                        <input type="text" id="vehicleSearch" onkeyup="filterVehicles()" placeholder="Search plate..." class="block w-full rounded-t-md border-gray-300 border-b-0 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                        <select name="vehicle_id" id="vehicleSelect" required class="block w-full rounded-b-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border h-32" size="5">
                            @foreach($vehicles as $vehicle)
                                <option value="{{ $vehicle->id }}">{{ $vehicle->plate_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <p class="mt-1 text-[10px] text-gray-400 italic">Type to filter the list above.</p>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">OR Number</label>
                    <input type="text" name="or_number" placeholder="Official Receipt No." required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">CR Number</label>
                    <input type="text" name="cr_number" placeholder="Certificate of Registration No." required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Issue Date</label>
                        <input type="date" name="issue_date" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Expiry Date</label>
                        <input type="date" name="expiry_date" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-700">Amount (PHP)</label>
                    <input type="number" step="0.01" name="amount" placeholder="0.00" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm px-3 py-2 border">
                </div>

                <div class="border-t border-gray-200 pt-4 space-y-3">
                    <h4 class="text-sm font-semibold text-gray-800">Upload Registration Documents</h4>
                    <p class="text-xs text-gray-500 -mt-2">Optional. Upload OR and/or CR images or PDFs (max 5MB each). Replaces the previous file of the same type for this vehicle.</p>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">OR Document (image or PDF)</label>
                        <input type="file" name="or_document" accept="image/*,.pdf" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-gray-700 mb-1">CR Document (image or PDF)</label>
                        <input type="file" name="cr_document" accept="image/*,.pdf" class="block w-full text-xs text-slate-500 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full flex justify-center py-2 px-4 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                        Save Registration
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Table Section -->
    <div class="lg:col-span-2">
        <div class="bg-white shadow-sm rounded-lg border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vehicle Plate</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Documents (OR/CR)</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Validity</th>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Amount</th>
                            <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($registrations as $row)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-bold text-gray-900">{{ $row->vehicle->plate_number }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm text-gray-900"><span class="font-semibold text-gray-500">OR:</span> {{ $row->or_number }}</div>
                                    <div class="text-xs text-gray-900 mt-1"><span class="font-semibold text-gray-500">CR:</span> {{ $row->cr_number }}</div>
                                    @php
                                        $regDocs = $row->vehicle->documents->whereIn('document_type', ['or_document', 'cr_document']);
                                    @endphp
                                    @if ($regDocs->isNotEmpty())
                                        <div class="flex flex-wrap gap-2 mt-2">
                                            @foreach ($regDocs as $doc)
                                                <a href="{{ $doc->file_url }}" target="_blank" rel="noopener" class="text-xs font-medium text-blue-600 hover:text-blue-800 underline">{{ $doc->label }}</a>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">Issued: {{ \Carbon\Carbon::parse($row->issue_date)->format('M d, Y') }}</div>
                                    @php
                                        $days = \Carbon\Carbon::parse($row->expiry_date)->diffInDays(now(), false);
                                        $expColor = 'text-gray-500';
                                        if ($days > 0) $expColor = 'text-red-600 font-bold';
                                        elseif ($days > -30) $expColor = 'text-orange-500 font-bold';
                                    @endphp
                                    <div class="text-xs {{ $expColor }}">Expires: {{ \Carbon\Carbon::parse($row->expiry_date)->format('M d, Y') }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 font-medium">
                                    ₱{{ number_format($row->amount, 2) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a href="{{ route('registrations.edit', $row) }}" class="text-indigo-600 hover:text-indigo-900">Edit</a>
                                </td>
                            </tr>
                        @endforeach
                        
                        @if($registrations->isEmpty())
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-gray-500 text-sm">
                                    No registration records found.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function filterVehicles() {
        const input = document.getElementById('vehicleSearch');
        const filter = input.value.toUpperCase();
        const select = document.getElementById('vehicleSelect');
        const options = select.getElementsByTagName('option');

        for (let i = 0; i < options.length; i++) {
            const txtValue = options[i].textContent || options[i].innerText;
            if (txtValue.toUpperCase().indexOf(filter) > -1) {
                options[i].style.display = "";
            } else {
                options[i].style.display = "none";
            }
        }
    }
</script>
@endsection
