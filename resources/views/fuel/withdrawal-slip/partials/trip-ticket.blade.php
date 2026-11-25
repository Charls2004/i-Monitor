<section class="trip-ticket" aria-label="Driver's Trip Ticket">
    <header class="trip-ticket__header">
        <img
            class="trip-ticket__logo"
            src="{{ asset('images/main-report.png') }}"
            alt="Municipality of Carmen seal"
        >
        <div class="trip-ticket__heading">
            <div>Province of Davao del Norte</div>
            <div>MUNICIPALITY OF CARMEN</div>
            <h2>DRIVER'S TRIP TICKET</h2>
        </div>
    </header>

    <div class="trip-ticket__date">
        <span class="trip-ticket__write-line">{{ $slip->date?->format('F d, Y') }}</span>
        <span>(Date)</span>
    </div>

    <div class="trip-ticket__section">
        <p class="trip-ticket__section-title"><strong>A.</strong> To be filled by the administrative Official Authorizing Official Travel:</p>

        <div class="trip-ticket__row">
            <span class="trip-ticket__number">1.</span>
            <span>Name of Driver of the Vehicle:</span>
            <span class="trip-ticket__line trip-ticket__line--value">{{ $slip->driver_name }}</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">2.</span>
            <span>Government Car to be used, Plate No.</span>
            <span class="trip-ticket__line trip-ticket__line--value">{{ $slip->plate_number }}</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">3.</span>
            <span>Name of Authorized Passenger</span>
            <span class="trip-ticket__line trip-ticket__line--value">{{ $slip->passenger_name }}</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">4.</span>
            <span>Place/s to be Visited/Inspected</span>
            <span class="trip-ticket__line trip-ticket__line--value">{{ $slip->destinations }}</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">5.</span>
            <span>Purpose</span>
            <span class="trip-ticket__line trip-ticket__line--value">{{ strtoupper($slip->purpose ?? '') }}</span>
        </div>
    </div>

    <div class="trip-ticket__section trip-ticket__section--driver">
        <p class="trip-ticket__section-title"><strong>B.</strong> To be Filled by The Driver:</p>

        <div class="trip-ticket__row">
            <span class="trip-ticket__number">1.</span>
            <span>Time of departure from Office/Garage</span>
            <span class="trip-ticket__line"></span><span class="trip-ticket__unit">a.m./p.m.</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">2.</span>
            <span>Issue by Office from stock</span>
            <span class="trip-ticket__line"></span><span class="trip-ticket__unit">a.m./p.m.</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">3.</span>
            <span>Time of Departure from (per No. 4)</span>
            <span class="trip-ticket__line"></span><span class="trip-ticket__unit">a.m./p.m.</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">4.</span>
            <span>Time of Arrival back to Office/Garage</span>
            <span class="trip-ticket__line"></span><span class="trip-ticket__unit">a.m./p.m.</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">5.</span>
            <span>Approximate distance Travelled (to and from)</span>
            <span class="trip-ticket__line"></span><span class="trip-ticket__unit">km</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--label">
            <span class="trip-ticket__number">6.</span>
            <span>Gasoline issued, purchased and consumed:</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--sub">
            <span>a.</span><span>Balance in tank</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">liters</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--sub">
            <span>b.</span><span>Issued by Office from Stock</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">liters</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--sub">
            <span>c.</span><span>Add-purchased during Trip</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">liters</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--sub trip-ticket__row--total">
            <span></span><span>TOTAL</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">liters</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--sub">
            <span>d.</span><span>Deduct: Used during the trip (to and from)</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">liters</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--sub">
            <span>e.</span><span>Balance in Tank at the End of Trip</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">liters</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">7.</span><span>Gear Oil Issued</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">liters</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">8.</span><span>Lubricants Oil Issued</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">liters</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">9.</span><span>Grease Issued</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">liters</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--label">
            <span class="trip-ticket__number">10.</span><span>Speedometer readings, if any:</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--reading">
            <span>At beginning of trip</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">miles/kms</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--reading">
            <span>At end of trip</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">miles/kms</span>
        </div>
        <div class="trip-ticket__row trip-ticket__row--reading">
            <span>Distance travelled (per 5 above)</span><span class="trip-ticket__line"></span><span class="trip-ticket__unit">miles/kms</span>
        </div>
        <div class="trip-ticket__row">
            <span class="trip-ticket__number">11.</span><span>Remarks:</span><span class="trip-ticket__line"></span>
        </div>
    </div>

    <p class="trip-ticket__certification">I hereby and certify to the correctness of the above statement of record of travel.</p>
    <div class="trip-ticket__signature trip-ticket__signature--driver">
        <span class="trip-ticket__signature-line">{{ strtoupper($slip->driver_name ?? '') }}</span>
        <span>Driver</span>
    </div>

    <p class="trip-ticket__certification trip-ticket__certification--vehicle">I hereby certify that this vehicle used for official business as stated above.</p>
    <div class="trip-ticket__noted">
        <span>Noted:</span>
        <span class="trip-ticket__signature-line">{{ strtoupper($notedByName ?? $slip->departmentHead?->name ?? '') }}</span>
        <span class="trip-ticket__noted-title">Department Head / Superior</span>
    </div>

    <div class="trip-ticket__approval">
        <span>Approved by:</span>
        <div class="trip-ticket__mayor">
            <strong>{{ config('fuel_reports.approved_by.name') }}</strong>
            <span>{{ config('fuel_reports.approved_by.title') }}</span>
        </div>
    </div>
</section>
