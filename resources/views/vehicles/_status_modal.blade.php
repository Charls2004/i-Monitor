<div id="vehicleStatusModal" class="vehicle-status-modal hidden" role="dialog" aria-modal="true" aria-labelledby="vehicleStatusTitle" aria-describedby="vehicleStatusMessage">
    <div class="vehicle-status-modal__backdrop" data-status-close></div>
    <form id="vehicleStatusForm" method="POST" class="vehicle-status-modal__panel" novalidate>
        @csrf
        <div class="vehicle-status-modal__heading">
            <span id="vehicleStatusIcon" class="vehicle-status-modal__icon" aria-hidden="true"></span>
            <h2 id="vehicleStatusTitle"></h2>
        </div>
        <p id="vehicleStatusMessage"></p>
        <label for="vehicleStatusReason">Reason <span aria-hidden="true">*</span></label>
        <select id="vehicleStatusReason" name="reason" required aria-describedby="vehicleStatusReasonError">
            <option value="">Select a reason</option>
        </select>
        <p id="vehicleStatusReasonError" class="vehicle-status-modal__error" role="alert" hidden></p>
        <div id="vehicleStatusDetailsWrap" hidden>
            <label for="vehicleStatusDetails">Details <span aria-hidden="true">*</span></label>
            <textarea id="vehicleStatusDetails" name="details" maxlength="1000" rows="3"></textarea>
            <p id="vehicleStatusDetailsError" class="vehicle-status-modal__error" role="alert" hidden></p>
        </div>
        <p id="vehicleStatusSubmitError" class="vehicle-status-modal__error" role="alert" hidden></p>
        <div class="vehicle-status-modal__actions">
            <button type="button" class="vehicle-status-modal__cancel" data-status-close>Cancel</button>
            <button type="submit" id="vehicleStatusConfirm" class="vehicle-status-modal__confirm"></button>
        </div>
    </form>
</div>
