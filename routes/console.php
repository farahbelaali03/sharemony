<?php

use Illuminate\Support\Facades\Schedule;

// EF-25 : tâche quotidienne, chaque nuit à 1 h (sur le serveur, une seule ligne cron lance schedule:run)
Schedule::command('sharemony:quotidienne')->dailyAt('01:00');
