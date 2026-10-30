<?php

return [
    /*
    | Increment either version whenever the corresponding approved document
    | changes and every user must acknowledge it again.
    */
    'privacy_policy_version' => env('PRIVACY_POLICY_VERSION', '2026-10-30'),
    'terms_of_use_version' => env('TERMS_OF_USE_VERSION', '2026-10-30'),
];
