<?php
if (!defined('ABSPATH')) exit;

/**

* IntegriCMS - Email Configuration File
* IMPORTANT:
* This file contains the email configuration structure.

* The user must replace the values ​​with their own
* or define them using environment variables.

*/

return [
    'mailer' => [
        'from_email' => 'TU_CORREO@DOMINIO.COM',  
        'from_name'  => 'IntegriCMS',
        'smtp_host'  => 'in-v3.mailjet.com',
        'smtp_port'  => 587,
        'smtp_user'  => 'API KEY MAILJET',
        'smtp_pass'  => 'SECRET KEY MAILJET',
        'smtp_secure'=> 'tls'
    ]
];
