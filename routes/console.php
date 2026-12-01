<?php

use Illuminate\Support\Facades\Schedule;

// Purge des jetons API expirés.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
