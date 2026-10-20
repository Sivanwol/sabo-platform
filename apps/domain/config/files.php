<?php

use App\Models\User;

return [
    /*
    | The model used for file allow lists and role checks. Tests may swap it
    | for a lightweight variant.
    */
    'user_model' => env('FILES_USER_MODEL', User::class),
];
