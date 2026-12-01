<?php
// Choose how verification codes are sent:
//  'log'       = TEST MODE: code is only saved in sms_log.txt (no real SMS)
//  'semaphore' = Semaphore (Philippines) API key
//  'android'   = your own Android phone running "SMS Gateway for Android" (local server)
return [
  'driver' => 'log',
  'semaphore' => ['apikey' => 'PUT_YOUR_SEMAPHORE_API_KEY', 'sendername' => 'SEMAPHORE'],
  'android'   => ['url' => 'http://192.168.1.50:8080/message', 'username' => 'sms', 'password' => 'PASSWORD_FROM_APP'],
  'otp'       => ['ttl' => 300, 'max_attempts' => 5, 'cooldown' => 60],
];
