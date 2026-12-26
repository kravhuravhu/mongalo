<?php

return [
    // These limits apply to paid orders identified by normalized buyer email.
    'max_completed_orders' => 15,
    'rolling_months' => 5,
    'max_units_per_order' => 30,
    'digital_resend_per_hour' => 3,
];
