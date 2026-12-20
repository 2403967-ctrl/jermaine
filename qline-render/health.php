<?php
// Used by Render's health check. Must answer fast and never touch the database.
header('Content-Type: text/plain');
echo 'ok';
