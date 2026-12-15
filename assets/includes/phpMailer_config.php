<?php
// +------------------------------------------------------------------------+
// | @author Pinkerusham
// | @author_url 1: http://www.mamisayol.in
// | @author_url 2: http://pinkerusham.in
// | @author_email: pinkerusham@gmail.com   
// +------------------------------------------------------------------------+
// | Mamisayol - Video Sharing Platform
// | Copyright (c) 2026 Mamisayol. All rights reserved.
// +------------------------------------------------------------------------+
require __DIR__ . '/../../assets/libs/PHPMailer/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer;