<div class="overflow-x-auto w-full maint-table-card__scroll">
    <table data-auto-refresh-table class="maint-dashboard-table {{ !empty($scrollRows) ? 'dashboard-scroll-table' : '' }} w-full table-fixed divide-y divide-gray-200" @if(!empty($scrollRows)) data-sticky-table="off" @endif>
        <colgroup>
            <col style="width: 28%;">
            <col style="width: 18%;">
            <col style="width: 23%;">
            <col style="width: 21%;">
            <col style="width: 10%;">
        </colgroup>
        <thead>
            <tr>
                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Vehicle</th>
                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Remarks</th>
                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Latest Registration (LTO)</th>
                <th scope="col" class="px-5 py-3 text-left text-xs font-bold uppercase tracking-wider text-slate-800">Latest Insurance</th>
                <th scope="col" class="px-5 py-3 text-center text-xs font-bold uppercase tracking-wider text-slate-800">Action</th>
            </tr>
        </thead>
        <tbody id="tbody-fleet-status" data-paginated="true" class="bg-white divide-y divide-gray-200">
            @foreach($vehicles as $vehicle)
                @php
                    $latestReg = $vehicle->registrations->sortByDesc('expiry_date')->first();
                    $latestIns = $vehicle->insurances->sortByDesc('expiry_date')->first();

                    $regStatus = 'None';
                    $regColor = 'text-slate-400';
                    if ($latestReg) {
                        $daysReg = \Carbon\Carbon::parse($latestReg->expiry_date)->diffInDays(now(), false);
                        if ($daysReg > 0) {
                            $regStatus = "Expired on " . $latestReg->expiry_date;
                            $regColor = "text-rose-600 font-semibold";
                        } elseif ($daysReg > -30) {
                            $regStatus = "Expiring soon (" . $latestReg->expiry_date . ")";
                            $regColor = "text-amber-600 font-semibold";
                        } else {
                            $regStatus = "Valid until " . $latestReg->expiry_date;
                            $regColor = "text-emerald-700 font-medium";
                        }
                    }

                    $insStatus = 'None';
                    $insColor = 'text-slate-400';
                    if ($latestIns) {
                        $daysIns = \Carbon\Carbon::parse($latestIns->expiry_date)->diffInDays(now(), false);
                        if ($daysIns > 0) {
                            $insStatus = "Expired on " . $latestIns->expiry_date;
                            $insColor = "text-rose-600 font-semibold";
                        } elseif ($daysIns > -30) {
                            $insStatus = "Expiring soon (" . $latestIns->expiry_date . ")";
                            $insColor = "text-amber-600 font-semibold";
                        } else {
                            $insStatus = "Valid until " . $latestIns->expiry_date;
                            $insColor = "text-emerald-700 font-medium";
                        }
                    }
                @endphp
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-5 py-3.5">
                        <div class="flex items-center min-w-0">
                            <div class="flex-shrink-0 h-9 w-9 bg-slate-100 rounded-lg flex items-center justify-center overflow-hidden border border-slate-200">
                                @if($vehicle->image_url)
                                    <img src="{{ $vehicle->image_url }}" class="h-9 w-9 object-cover">
                                @else
                                    <svg class="h-5 w-5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
                                @endif
                            </div>
                            <div class="ml-3 min-w-0">
                                <div class="text-xs font-bold text-slate-900 truncate">{{ $vehicle->vehicle_display_identifier }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $vehicle->specific_vehicle_type ?: $vehicle->classification_model }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-5 py-3.5 align-middle" data-fleet-remarks>
                        @if($vehicle->remarks)
                            <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full bg-slate-100 text-slate-700 truncate max-w-full inline-block" title="{{ $vehicle->remarks }}">
                                {{ $vehicle->remarks }}
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 text-[10px] font-bold rounded-full {{ $vehicle->status === 'serviceable' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ strtoupper($vehicle->status) }}
                            </span>
                        @endif
                    </td>
                    <td class="px-5 py-3.5 text-xs {{ $regColor }}" data-fleet-document>
                        {{ $regStatus }}
                    </td>
                    <td class="px-5 py-3.5 text-xs {{ $insColor }}" data-fleet-document>
                        {{ $insStatus }}
                    </td>
                    <td class="px-5 py-3.5 whitespace-nowrap text-center">
                        <div class="flex justify-center items-center">
                            <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View vehicle profile" aria-label="View {{ $vehicle->vehicle_display_identifier }}">@include('partials.action-icons', ['name' => 'view'])</a>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if($vehicles->isEmpty())
                <tr>
                    <td colspan="5" class="px-6 py-12 text-center bg-white">
                        <svg class="w-12 h-12 text-slate-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/></svg>
                        <p class="text-sm font-semibold text-slate-700 mb-1">No active vehicles found in the system.</p>
                        <p class="text-xs text-slate-400 mb-4">Add your fleet vehicles to unlock fuel management, maintenance tracking, and document compliance.</p>
                        <a href="{{ route('vehicles.index') }}" class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg shadow-sm transition-colors">
                            <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            + Add your first vehicle
                        </a>
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
<div class="dash-pagination" data-for="tbody-fleet-status"></div>

