<?php

/*
| Friendlier English wording on top of Laravel's own messages (the rest still come from the framework).
*/

return [
    'required_unless' => 'The :attribute field is required.',
    'required_if' => 'The :attribute field is required.',
    'email' => 'Enter a valid :attribute, like name@example.com.',

    'attributes' => [
        'recipient_name' => 'recipient name',
        'recipient_phone' => 'recipient phone',
        'building' => 'building number',
        'address_notes' => 'address notes',
        'delivery_date' => 'delivery date',
        'payment_method' => 'payment method',
        'sender_name' => 'your name',
        // uploaded files: "The photo must be an image." instead of "The images.0 field ..."
        'images.*' => 'photo',
        'avatar' => 'profile photo',
        'voice' => 'voice message',
    ],
];
