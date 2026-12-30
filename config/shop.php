<?php

return [

    'name' => 'Alder & Ember',

    // All money is stored in whole pence (GBP).
    'currency' => 'GBP',

    // Prices include VAT at this rate.
    'vat_rate' => 20,

    // Delivery in pence.
    'free_delivery_threshold_cents' => 4000,
    'standard_delivery_cents' => 495,
    'express_delivery_cents' => 795,

    // A variant at or below this level is listed in the nightly stock warning.
    'low_stock_threshold' => 5,

    'staff_email' => 'shop@alderandember.example',
    'staff_name' => 'Alder & Ember shop',

];
