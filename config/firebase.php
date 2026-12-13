<?php

return [
    'project_id' => env('FIREBASE_PROJECT_ID', 'web-todolist-32dfb'),

    'web' => [
        'apiKey' => env('FIREBASE_API_KEY'),
        'authDomain' => env('FIREBASE_AUTH_DOMAIN', 'web-todolist-32dfb.firebaseapp.com'),
        'projectId' => env('FIREBASE_PROJECT_ID', 'web-todolist-32dfb'),
        'storageBucket' => env('FIREBASE_STORAGE_BUCKET', 'web-todolist-32dfb.firebasestorage.app'),
        'messagingSenderId' => env('FIREBASE_MESSAGING_SENDER_ID', '309639839244'),
        'appId' => env('FIREBASE_APP_ID', '1:309639839244:web:6c383bfb73f299566ff829'),
        'measurementId' => env('FIREBASE_MEASUREMENT_ID', 'G-HTHPBW7MW8'),
    ],
];
