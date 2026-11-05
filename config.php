<?php
/* Central host/port configuration. Change ports HERE only.
   Optional environment overrides: LAND_DB_HOST, LAND_DB_PORT, LAND_DB_USER,
   LAND_DB_PASS, LAND_DB_NAME, LAND_AI_URL */

if(!defined('DB_HOST')) define('DB_HOST', getenv('LAND_DB_HOST') ?: '127.0.0.1');   // 127.0.0.1 forces TCP so the port is honoured
if(!defined('DB_PORT')) define('DB_PORT', (int)(getenv('LAND_DB_PORT') ?: 3307));   // your MySQL/MariaDB port (XAMPP default is 3306)
if(!defined('DB_USER')) define('DB_USER', getenv('LAND_DB_USER') ?: 'root');
if(!defined('DB_PASS')) define('DB_PASS', getenv('LAND_DB_PASS') !== false ? getenv('LAND_DB_PASS') : '');
if(!defined('DB_NAME')) define('DB_NAME', getenv('LAND_DB_NAME') ?: 'survey_db');

/* Flask AI service (ai_service/app.py) */
if(!defined('LI_AI_URL')) define('LI_AI_URL', getenv('LAND_AI_URL') ?: 'http://127.0.0.1:5000/analyze');

/* Connects on DB_PORT; if that port refuses, falls back to the other common
   MySQL port (3306 <-> 3307) so a wrong port never takes the whole app down. */
if(!function_exists('li_db_connect')){
    function li_db_connect(){
        mysqli_report(MYSQLI_REPORT_OFF);
        $ports = array_values(array_unique([DB_PORT, 3306, 3307]));
        $lastErr = '';
        foreach($ports as $p){
            $c = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, $p);
            if(!$c->connect_errno) return $c;
            $lastErr = $c->connect_error;
        }
        die("Database connection failed on ports " . implode('/', $ports) . ": " . $lastErr);
    }
}

/* ---------- EMAIL ---------- */
if(!defined('MAIL_HOST'))        define('MAIL_HOST', getenv('LAND_MAIL_HOST') ?: 'smtp.gmail.com');
if(!defined('MAIL_PORT'))        define('MAIL_PORT', (int)(getenv('LAND_MAIL_PORT') ?: 587));
if(!defined('MAIL_SECURE'))      define('MAIL_SECURE', getenv('LAND_MAIL_SECURE') ?: 'tls');
if(!defined('MAIL_USER'))        define('MAIL_USER', getenv('LAND_MAIL_USER') ?: 'bnsahana02@gmail.com');
if(!defined('MAIL_PASS'))        define('MAIL_PASS', getenv('LAND_MAIL_PASS') ?: 'xehfkwsycsobznvg');
if(!defined('MAIL_FROM'))        define('MAIL_FROM', getenv('LAND_MAIL_FROM') ?: MAIL_USER);
if(!defined('MAIL_TO'))          define('MAIL_TO', getenv('LAND_MAIL_TO') ?: 'bnsahana02@gmail.com');
if(!defined('MAIL_FROM_NAME'))   define('MAIL_FROM_NAME', 'Land Survey Mgmt System');
if(!defined('MAIL_VERIFY_SSL'))  define('MAIL_VERIFY_SSL', false);