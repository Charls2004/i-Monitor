<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Policy &amp; Terms of Use - i-Monitor</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/agreement.css') }}">
</head>
<body>
    <main class="agreement-shell">
        <section class="agreement-card" aria-labelledby="agreement-title">
            <header class="agreement-header">
                <img src="{{ asset('images/logo.png') }}" alt="i-Monitor" class="agreement-logo">
                <div>
                    <p class="agreement-kicker">GSO Carmen &middot; i-Monitor</p>
                    <h1 id="agreement-title">Privacy Policy &amp; Terms of Use</h1>
                    <p class="agreement-intro">
                        Please review both documents. You must acknowledge the current Privacy Policy and agree
                        to the Terms of Use before accessing protected i-Monitor functions.
                    </p>
                </div>
            </header>

            <div class="review-notice" role="note">
                <strong>Draft for official review:</strong> This policy and these terms require review and approval
                by the responsible GSO Carmen officials or Data Protection Officer before production use.
            </div>

            <nav class="document-tabs" aria-label="Agreement documents" role="tablist">
                <button type="button" id="privacy-tab" class="document-tab is-active" role="tab"
                    aria-selected="true" aria-controls="privacy-panel" data-document-tab="privacy-panel">
                    Privacy Policy
                </button>
                <button type="button" id="terms-tab" class="document-tab" role="tab"
                    aria-selected="false" aria-controls="terms-panel" data-document-tab="terms-panel">
                    Terms of Use
                </button>
            </nav>

            <div class="document-window" tabindex="0" aria-label="Policy document content">
                <article id="privacy-panel" class="document-panel is-active" role="tabpanel" aria-labelledby="privacy-tab">
                    <div class="document-heading">
                        <h2>Privacy Policy</h2>
                        <span>Version {{ $versions['privacy_policy_version'] }}</span>
                    </div>

                    <h3>1. Introduction</h3>
                    <p>
                        This Privacy Policy explains how i-Monitor, the Web-Based Vehicle Transaction and Maintenance
                        Tracking System with QR Code Integration for GSO Carmen, processes information needed to support
                        official fleet operations. It is intended to support transparent and responsible handling of
                        personal and operational information under Republic Act No. 10173, the Data Privacy Act of 2012,
                        its implementing rules, and applicable National Privacy Commission guidance.
                    </p>
                    <p>
                        Acknowledging this notice confirms that it has been presented and understood. It is not blanket
                        consent to every processing activity. GSO Carmen must rely on the lawful basis applicable to each
                        activity, such as a legal obligation, public authority function, contract, legitimate interest,
                        or valid consent where the law specifically requires consent.
                    </p>

                    <h3>2. Purpose of Data Processing</h3>
                    <p>Information in i-Monitor is processed as necessary to:</p>
                    <ul>
                        <li>manage and monitor government vehicles, machinery, and their office assignments;</li>
                        <li>maintain vehicle registration and insurance records and expiry reminders;</li>
                        <li>document maintenance, parts, inspections, defect reports, and related transactions;</li>
                        <li>manage fuel assets, fuel records, trip tickets, receipts, and withdrawal slips;</li>
                        <li>maintain transaction history, generate authorized reports, and support administrative oversight; and</li>
                        <li>protect system access, investigate operational issues, and maintain accountability.</li>
                    </ul>

                    <h3>3. Information Collected</h3>
                    <p>Depending on a user's duties and the transaction involved, i-Monitor processes:</p>
                    <ul>
                        <li>user account information, including name, email address, assigned role, office or department, and account status;</li>
                        <li>driver, employee, personnel, and vehicle assignment information;</li>
                        <li>vehicle details, including identifying, classification, status, and QR-linked record information;</li>
                        <li>registration, insurance, maintenance, parts, expenses, and defect information;</li>
                        <li>fuel transactions, trip tickets, withdrawal slips, and related approval information;</li>
                        <li>uploaded vehicle documents, images, supplier receipts, and supporting records; and</li>
                        <li>account activity, transaction timestamps, notifications, and security or accountability logs maintained by the system.</li>
                    </ul>

                    <h3>4. Use of Information</h3>
                    <p>
                        Information is used only for authorized government fleet administration, document and expiry
                        monitoring, maintenance and fuel workflows, report preparation, audit support, user support,
                        security, and other compatible official purposes approved by GSO Carmen. Users must not reuse
                        information for unrelated personal, commercial, or unauthorized purposes.
                    </p>

                    <h3>5. Data Access</h3>
                    <p>
                        Access is limited through authenticated accounts and the roles and permissions assigned by
                        authorized administrators. A user's access depends on official duties. Possession of an account
                        does not authorize access to every record, nor may a user disclose information to an unauthorized person.
                    </p>

                    <h3>6. Data Protection</h3>
                    <p>
                        Verified application controls include password hashing, authenticated sessions, login-attempt
                        throttling, role-based route controls, server-side request validation, CSRF protection for web
                        forms, session regeneration at login, secure session invalidation at logout, and authorization
                        checks in protected workflows. Users also share responsibility for protecting credentials,
                        devices, downloaded files, and information viewed through their accounts.
                    </p>

                    <h3>7. Data Retention</h3>
                    <p>
                        Records are retained according to applicable law, government records requirements, audit needs,
                        and approved GSO Carmen retention and disposal policies. This notice does not establish a specific
                        retention period. Records should be securely disposed of when retention is no longer authorized or required.
                    </p>

                    <h3>8. Sharing and Disclosure</h3>
                    <p>
                        Information may be made available to authorized GSO Carmen personnel, other authorized government
                        offices, auditors, service providers acting under appropriate safeguards, or lawful authorities
                        when necessary for an official purpose and permitted or required by law. It must not be disclosed
                        outside these circumstances without proper authority and an applicable lawful basis.
                    </p>

                    <h3>9. Data Subject Rights</h3>
                    <p>
                        Subject to the Data Privacy Act, its implementing rules, and applicable legal limitations, a data
                        subject may have rights to be informed, object, access, correct or rectify, erase or block, obtain
                        data portability where applicable, file a complaint, and seek damages. Requests may be subject to
                        identity verification and may be limited where processing is required by law or an official public function.
                    </p>

                    <h3>10. Privacy Contact</h3>
                    <p>
                        Questions, requests, or privacy concerns may be directed to the responsible GSO Carmen office or
                        Data Protection Officer through the approved organizational channel.
                    </p>
                    <address>
                        Data Protection Officer / Responsible Office: <strong>[TO BE CONFIRMED]</strong><br>
                        Email: <strong>[TO BE CONFIRMED]</strong><br>
                        Telephone / Office Address: <strong>[TO BE CONFIRMED]</strong>
                    </address>

                    <h3>11. Policy Updates</h3>
                    <p>
                        GSO Carmen may update this notice to reflect approved operational, legal, or system changes.
                        Material updates will be communicated through an appropriate channel. When a new version requires
                        acknowledgment, i-Monitor will present it before protected functions can be accessed.
                    </p>
                </article>

                <article id="terms-panel" class="document-panel" role="tabpanel" aria-labelledby="terms-tab" hidden>
                    <div class="document-heading">
                        <h2>Terms of Use</h2>
                        <span>Version {{ $versions['terms_of_use_version'] }}</span>
                    </div>

                    <h3>1. Authorized Use</h3>
                    <p>
                        i-Monitor is for authorized personnel performing approved GSO Carmen functions. Users may access
                        only the areas and information necessary for their assigned duties and must follow applicable
                        organizational policies and instructions.
                    </p>

                    <h3>2. Account Security</h3>
                    <p>
                        Each user is responsible for safeguarding assigned credentials, using only their own account,
                        preventing unauthorized use of logged-in devices, and logging out when work is complete. Suspected
                        compromise must be reported promptly through the approved channel.
                    </p>

                    <h3>3. Accurate Information</h3>
                    <p>
                        Users must enter and update vehicle, registration, insurance, maintenance, fuel, expense, defect,
                        and transaction information accurately and in a timely manner. Errors should be corrected through
                        the authorized workflow or reported to an authorized administrator.
                    </p>

                    <h3>4. Confidentiality</h3>
                    <p>
                        Restricted personal, vehicle, financial, operational, and security information must be viewed,
                        used, downloaded, printed, and shared only for authorized official purposes. Users must take
                        reasonable care to prevent disclosure to unauthorized individuals.
                    </p>

                    <h3>5. Uploaded Documents</h3>
                    <p>
                        Uploaded documents and images must be legitimate, relevant to the transaction, appropriate for
                        official records, and free from content that is malicious, misleading, or unrelated. Users must
                        have authority to submit the material and must verify it before upload.
                    </p>

                    <h3>6. Prohibited Activities</h3>
                    <p>Users must not:</p>
                    <ul>
                        <li>access or attempt to access accounts, functions, or records without authorization;</li>
                        <li>share accounts, passwords, authentication information, or active sessions;</li>
                        <li>alter, conceal, delete, or manipulate records without proper authority;</li>
                        <li>intentionally submit false, misleading, fraudulent, or incomplete information;</li>
                        <li>download, copy, distribute, or disclose information for an unauthorized purpose;</li>
                        <li>probe, disable, evade, or attempt to bypass security, validation, access, or audit mechanisms;</li>
                        <li>introduce malicious code or interfere with the availability or integrity of the system; or</li>
                        <li>misuse confidential information obtained through i-Monitor.</li>
                    </ul>

                    <h3>7. Accountability</h3>
                    <p>
                        Relevant system and transaction actions, timestamps, and account activity may be recorded for
                        operational security, troubleshooting, records management, and accountability. Users are
                        responsible for actions performed through their accounts, subject to proper investigation.
                    </p>

                    <h3>8. Incident Reporting</h3>
                    <p>
                        Suspected unauthorized access, credential compromise, inaccurate or improper records, privacy
                        incidents, vulnerabilities, and unusual system behavior should be reported promptly through the
                        approved GSO Carmen incident-reporting or supervisory channel.
                    </p>

                    <h3>9. Administrative Policies</h3>
                    <p>
                        Use of i-Monitor remains subject to applicable laws and approved GSO Carmen policies, records
                        procedures, and lawful administrative directions. These terms do not create or specify disciplinary
                        penalties. Any response to misuse must follow applicable law and officially approved procedures.
                    </p>

                    <h3>10. Updates to These Terms</h3>
                    <p>
                        These terms may be revised following official review. When a revised version requires renewed
                        agreement, it will be presented in i-Monitor and access to protected functions will remain limited
                        until the user deliberately agrees.
                    </p>
                </article>
            </div>

            <div class="agreement-form-area">
                @if ($errors->has('acknowledgment'))
                    <p id="acknowledgment-error" class="agreement-error" role="alert">
                        {{ $errors->first('acknowledgment') }}
                    </p>
                @endif

                <form action="{{ route('agreements.store') }}" method="POST" id="agreement-form">
                    @csrf
                    <label class="acknowledgment-control" for="acknowledgment">
                        <input type="checkbox" name="acknowledgment" id="acknowledgment" value="1"
                            required autocomplete="off"
                            @if ($errors->has('acknowledgment')) aria-describedby="acknowledgment-error" @endif>
                        <span>
                            I acknowledge that I have read and understood the Privacy Policy and agree to the
                            Terms of Use of the i-Monitor system.
                        </span>
                    </label>
                    <button type="submit" class="agreement-button agreement-button--primary" id="agree-button" disabled>
                        Agree and Continue
                    </button>
                </form>

                <form action="{{ route('agreements.decline') }}" method="POST">
                    @csrf
                    <button type="submit" class="agreement-button agreement-button--secondary">
                        Decline and Logout
                    </button>
                </form>
            </div>
        </section>
    </main>

    <script>
        (function () {
            var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-document-tab]'));
            var panels = Array.prototype.slice.call(document.querySelectorAll('.document-panel'));
            var checkbox = document.getElementById('acknowledgment');
            var agreeButton = document.getElementById('agree-button');

            // Do not allow browser form-state restoration to preselect consent.
            checkbox.checked = false;
            agreeButton.disabled = true;

            tabs.forEach(function (tab) {
                tab.addEventListener('click', function () {
                    tabs.forEach(function (item) {
                        item.classList.remove('is-active');
                        item.setAttribute('aria-selected', 'false');
                    });
                    panels.forEach(function (panel) {
                        panel.classList.remove('is-active');
                        panel.hidden = true;
                    });

                    var panel = document.getElementById(tab.getAttribute('data-document-tab'));
                    tab.classList.add('is-active');
                    tab.setAttribute('aria-selected', 'true');
                    panel.hidden = false;
                    panel.classList.add('is-active');
                });
            });

            checkbox.addEventListener('change', function () {
                agreeButton.disabled = !checkbox.checked;
            });
        }());
    </script>
</body>
</html>
