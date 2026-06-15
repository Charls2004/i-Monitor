<div class="overflow-x-auto w-full maint-table-card__scroll">
    <table class="maint-dashboard-table w-full table-fixed divide-y divide-gray-200">
        <colgroup>
            <col style="width: 28%;">
            <col style="width: 16%;">
            <col style="width: 23%;">
            <col style="width: 23%;">
            <col style="width: 10%;">
        </colgroup>
        <thead>
            <tr>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Vehicle</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Remarks</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Latest Registration (LTO)</th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">Latest Insurance</th>
                <th scope="col" class="pl-6 pr-4 py-3 text-left text-xs font-medium uppercase tracking-wider">Action</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            @foreach($vehicles as $vehicle)
                @php
                    $latestReg = $vehicle->registrations->sortByDesc('expiry_date')->first();
                    $latestIns = $vehicle->insurances->sortByDesc('expiry_date')->first();

                    $regStatus = 'None';
                    $regColor = 'text-gray-400';
                    if ($latestReg) {
                        $daysReg = \Carbon\Carbon::parse($latestReg->expiry_date)->diffInDays(now(), false);
                        if ($daysReg > 0) {
                            $regStatus = "Expired on " . $latestReg->expiry_date;
                            $regColor = "text-red-600 font-medium";
                        } elseif ($daysReg > -30) {
                            $regStatus = "Expiring soon (" . $latestReg->expiry_date . ")";
                            $regColor = "text-orange-500 font-medium";
                        } else {
                            $regStatus = "Valid until " . $latestReg->expiry_date;
                            $regColor = "text-green-600";
                        }
                    }

                    $insStatus = 'None';
                    $insColor = 'text-gray-400';
                    if ($latestIns) {
                        $daysIns = \Carbon\Carbon::parse($latestIns->expiry_date)->diffInDays(now(), false);
                        if ($daysIns > 0) {
                            $insStatus = "Expired on " . $latestIns->expiry_date;
                            $insColor = "text-red-600 font-medium";
                        } elseif ($daysIns > -30) {
                            $insStatus = "Expiring soon (" . $latestIns->expiry_date . ")";
                            $insColor = "text-orange-500 font-medium";
                        } else {
                            $insStatus = "Valid until " . $latestIns->expiry_date;
                            $insColor = "text-green-600";
                        }
                    }
                @endphp
                <tr class="hover:bg-gray-50 transition-colors">
                    <td class="px-6 py-4">
                        <div class="flex items-start min-w-0">
                            <div class="flex-shrink-0 h-10 w-10 bg-gray-100 rounded flex items-center justify-center overflow-hidden">
                                @if($vehicle->image_url)
                                    <img src="{{ $vehicle->image_url }}" class="h-10 w-10 object-cover">
                                @else
                                    <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                                @endif
                            </div>
                            <div class="ml-4 min-w-0">
                                <div class="text-sm font-medium text-gray-900">{{ $vehicle->display_identifier }}</div>
                                <div class="text-xs text-gray-500 break-words">{{ $vehicle->specific_vehicle_type ?: $vehicle->classification_model }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 align-top">
                        <div class="pl-3">
                            @if($vehicle->remarks)
                                <span class="maint-badge maint-badge--info inline-flex max-w-full align-middle" title="{{ $vehicle->remarks }}">
                                    <span class="truncate">{{ $vehicle->remarks }}</span>
                                </span>
                            @else
                                <span class="maint-badge {{ $vehicle->status === 'serviceable' ? 'maint-badge--success' : 'maint-badge--danger' }}">
                                    {{ strtoupper($vehicle->status) }}
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm {{ $regColor }}">
                        {{ $regStatus }}
                    </td>
                    <td class="px-6 py-4 text-sm {{ $insColor }}">
                        {{ $insStatus }}
                    </td>
                    <td class="pl-6 pr-4 py-4 whitespace-nowrap text-left">
                        <div class="maint-row-actions" style="justify-content: flex-start;">
                            <a href="{{ route('vehicle.profile', $vehicle) }}" class="maint-icon-btn maint-icon-btn--view" title="View vehicle profile" aria-label="View {{ $vehicle->display_identifier }}">@include('partials.action-icons', ['name' => 'view'])</a>
                        </div>
                    </td>
                </tr>
            @endforeach

            @if($vehicles->isEmpty())
                <tr>
                    <td colspan="5" class="px-6 py-8 text-center text-gray-500 text-sm">
                        No vehicles found in the system.
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
