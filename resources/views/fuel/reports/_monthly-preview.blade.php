<div class="fuel-report-preview" data-report-preview>
    <div class="fuel-report-tabs" role="tablist" aria-label="Report value">
        <button type="button" class="fuel-report-tab is-active" data-report-metric="liters" role="tab" aria-selected="true">Liters</button>
        <button type="button" class="fuel-report-tab" data-report-metric="cost" role="tab" aria-selected="false">Cost (PHP)</button>
    </div>

    @if(empty($report['categories']))
        <div class="fuel-report-empty" role="status">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 17v-2m3 2v-4m3 4v-6m4 10H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2Z"/></svg>
            <p>No fuel records found for these filters. Try changing the year or category.</p>
        </div>
    @else
        <div class="fuel-report-title">{{ $report['title'] }}</div>
        <div class="fuel-report-table-scroll">
            <table class="fuel-report-table">
                <thead>
                    <tr>
                        <th class="fuel-report-asset-col">Asset / Vehicle Plate No.</th>
                        <th class="fuel-report-unit-col">Unit</th>
                        @foreach(['Jan', 'Feb', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] as $monthName)
                            <th>{{ $monthName }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($report['categories'] as $category)
                        <tr class="fuel-report-category-row">
                            <td colspan="14">{{ strtoupper($category['name']) }}</td>
                        </tr>
                        @foreach($category['assets'] as $assetIndex => $asset)
                            <tr>
                                <td class="fuel-report-asset-col">
                                    <span class="fuel-report-asset-name">{{ $assetIndex + 1 }}. {{ $asset['identifier'] }}</span>
                                    @if($asset['descriptor'])
                                        <span class="fuel-report-asset-detail">{{ $asset['descriptor'] }}</span>
                                    @endif
                                </td>
                                <td class="fuel-report-unit-col" data-report-unit>LTRS</td>
                                @foreach(range(1, 12) as $month)
                                    @php($monthData = $asset['months'][$month])
                                    <td class="fuel-report-value"
                                        data-liters="{{ $monthData ? number_format($monthData['liters'], 2) : '' }}"
                                        data-cost="{{ $monthData ? number_format($monthData['cost'], 2) : '' }}">{{ $monthData ? number_format($monthData['liters'], 2) : '' }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="fuel-report-total-row">
                        <td class="fuel-report-asset-col">TOTAL</td>
                        <td class="fuel-report-unit-col"></td>
                        @foreach(range(1, 12) as $month)
                            @php($monthTotal = $report['month_totals'][$month])
                            <td class="fuel-report-value"
                                data-liters="{{ $monthTotal['liters'] !== null ? number_format($monthTotal['liters'], 2) : '' }}"
                                data-cost="{{ $monthTotal['cost'] !== null ? number_format($monthTotal['cost'], 2) : '' }}">{{ $monthTotal['liters'] !== null ? number_format($monthTotal['liters'], 2) : '' }}</td>
                        @endforeach
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="fuel-report-grand-total">
            <span data-grand-label
                  data-liters-label="GRAND TOTAL OF LITERS AS OF JAN TO {{ $report['last_month_label'] }} {{ $report['year_label'] }}"
                  data-cost-label="GRAND TOTAL AMOUNT AS OF JAN TO {{ $report['last_month_label'] }} {{ $report['year_label'] }}">GRAND TOTAL OF LITERS AS OF JAN TO {{ $report['last_month_label'] }} {{ $report['year_label'] }}</span>
            <strong data-grand-value
                    data-liters="{{ number_format($report['totals']['liters'], 2) }}"
                    data-cost="{{ number_format($report['totals']['expense'], 2) }}">{{ number_format($report['totals']['liters'], 2) }}</strong>
        </div>
        @if($report['has_uncategorized'])
            <p class="fuel-report-uncategorized-note">Assets without a fuel service category are included under UNCATEGORIZED.</p>
        @endif
        @foreach([
            'Cost by Charged To' => $report['cost_by_charged_to'] ?? [],
            'Activity by Requesting Department' => $report['activity_by_requesting_department'] ?? [],
            'Driver Lending by Home Department' => $report['driver_lending_by_home_department'] ?? [],
        ] as $summaryTitle => $summaryRows)
            <h3 style="margin-top:1rem;font-weight:700">{{ $summaryTitle }}</h3>
            <table class="fuel-report-table">
                <thead><tr><th>Group</th><th>Activities</th><th>Fuel Cost (PHP)</th></tr></thead>
                <tbody>
                    @forelse($summaryRows as $row)
                        <tr><td>{{ $row['label'] }}</td><td>{{ $row['activity_count'] }}</td><td>{{ number_format($row['cost'], 2) }}</td></tr>
                    @empty
                        <tr><td colspan="3">No data</td></tr>
                    @endforelse
                </tbody>
            </table>
        @endforeach
    @endif

    <p class="fuel-report-note">Preview shows the same data as the Excel download.</p>
</div>
