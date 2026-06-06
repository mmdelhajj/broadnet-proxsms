<?php

/*
|--------------------------------------------------------------------------
| SMS gateway presets
|--------------------------------------------------------------------------
| Ready-to-configure provider definitions. Coded providers map to their driver;
| everything else uses the `generic_http` custom-server engine with a params
| template (placeholders {to}{from}{message}). An admin picks a preset, the form
| pre-fills, and they just paste credentials. Combined with the free-form custom
| builder this covers the long tail of 250+ providers without new code.
*/

return [
    // --- Coded drivers ---
    ['name' => 'Twilio', 'driver' => 'twilio', 'settings' => ['sid' => '', 'token' => '', 'from' => '']],
    ['name' => 'Vonage / Nexmo', 'driver' => 'vonage', 'settings' => ['api_key' => '', 'api_secret' => '', 'from' => '']],
    ['name' => 'Plivo', 'driver' => 'plivo', 'settings' => ['auth_id' => '', 'auth_token' => '', 'from' => '']],
    ['name' => 'Infobip', 'driver' => 'infobip', 'settings' => ['base_url' => '', 'api_key' => '', 'from' => '']],
    ['name' => 'MessageBird', 'driver' => 'messagebird', 'settings' => ['access_key' => '', 'from' => '']],
    ['name' => 'Telnyx', 'driver' => 'telnyx', 'settings' => ['api_key' => '', 'from' => '']],
    ['name' => 'SignalWire', 'driver' => 'signalwire', 'settings' => ['space' => '', 'project_id' => '', 'token' => '', 'from' => '']],
    ['name' => 'Sinch', 'driver' => 'sinch', 'settings' => ['service_plan_id' => '', 'api_token' => '', 'from' => '']],
    ['name' => 'BulkSMS', 'driver' => 'bulksms', 'settings' => ['token_id' => '', 'token_secret' => '', 'from' => '']],
    ['name' => 'MSG91', 'driver' => 'msg91', 'settings' => ['authkey' => '', 'from' => '']],
    ['name' => 'Clickatell', 'driver' => 'clickatell', 'settings' => ['api_key' => '', 'from' => '']],
    ['name' => 'Broadnet / Advance Messaging', 'driver' => 'broadnet', 'settings' => [
        'base_url' => 'http://smppa3.broadnet.me:8080', 'user' => '', 'pass' => '', 'sid' => '', 'cost' => '0']],

    // --- Generic HTTP presets (paste credentials into the placeholders) ---
    ['name' => 'EasySendSMS', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://api.easysendsms.app/bulksms', 'method' => 'POST', 'body_format' => 'form',
        'params' => ['username' => 'USERNAME', 'password' => 'PASSWORD', 'from' => '{from}', 'to' => '{to}', 'text' => '{message}', 'type' => '0'],
        'success_http' => '200', 'cost' => '0']],
    ['name' => 'TextLocal', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://api.textlocal.in/send/', 'method' => 'POST', 'body_format' => 'form',
        'params' => ['apikey' => 'APIKEY', 'numbers' => '{to}', 'sender' => '{from}', 'message' => '{message}'],
        'success_http' => '200', 'message_id_path' => 'messages.0.id']],
    ['name' => 'SMSGlobal', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://api.smsglobal.com/v2/sms/', 'method' => 'POST', 'body_format' => 'json',
        'headers' => ['Authorization' => 'Bearer TOKEN'],
        'params' => ['origin' => '{from}', 'destination' => '{to}', 'message' => '{message}'], 'success_http' => '200,201']],
    ['name' => 'D7 Networks', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://api.d7networks.com/messages/v1/send', 'method' => 'POST', 'body_format' => 'json',
        'headers' => ['Authorization' => 'Bearer TOKEN'],
        'params' => ['messages' => [['recipients' => ['{to}'], 'content' => '{message}', 'originator' => '{from}']]], 'success_http' => '200']],
    ['name' => 'CM.com', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://gw.cmtelecom.com/v1.0/message', 'method' => 'POST', 'body_format' => 'json',
        'params' => ['from' => '{from}', 'to' => '{to}', 'body' => '{message}'], 'success_http' => '200']],
    ['name' => 'GatewayAPI', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://gatewayapi.com/rest/mtsms', 'method' => 'POST', 'body_format' => 'json',
        'headers' => ['Authorization' => 'Token TOKEN'],
        'params' => ['sender' => '{from}', 'message' => '{message}', 'recipients' => [['msisdn' => '{to}']]], 'success_http' => '200']],
    ['name' => 'SMS.to', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://api.sms.to/sms/send', 'method' => 'POST', 'body_format' => 'json',
        'headers' => ['Authorization' => 'Bearer TOKEN'],
        'params' => ['to' => '{to}', 'message' => '{message}', 'sender_id' => '{from}'], 'success_http' => '200']],
    ['name' => 'Textbelt', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://textbelt.com/text', 'method' => 'POST', 'body_format' => 'form',
        'params' => ['phone' => '{to}', 'message' => '{message}', 'key' => 'APIKEY'],
        'success_http' => '200', 'success_contains' => '"success":true', 'message_id_path' => 'textId']],
    ['name' => 'BulkGate', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://portal.bulkgate.com/api/1.0/simple/transactional', 'method' => 'POST', 'body_format' => 'json',
        'params' => ['application_id' => 'APP_ID', 'application_token' => 'TOKEN', 'number' => '{to}', 'text' => '{message}', 'sender_id' => 'gText', 'sender_id_value' => '{from}'], 'success_http' => '200']],
    ['name' => 'Telesign', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://rest-api.telesign.com/v1/messaging', 'method' => 'POST', 'body_format' => 'form',
        'params' => ['phone_number' => '{to}', 'message' => '{message}', 'message_type' => 'ARN'], 'success_http' => '200,290']],
    ['name' => 'SendPulse', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://api.sendpulse.com/sms/send', 'method' => 'POST', 'body_format' => 'json',
        'headers' => ['Authorization' => 'Bearer TOKEN'],
        'params' => ['sender' => '{from}', 'phones' => ['{to}'], 'body' => '{message}'], 'success_http' => '200']],
    ['name' => 'Fast2SMS', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://www.fast2sms.com/dev/bulkV2', 'method' => 'POST', 'body_format' => 'form',
        'headers' => ['authorization' => 'APIKEY'],
        'params' => ['route' => 'q', 'message' => '{message}', 'numbers' => '{to}'], 'success_http' => '200', 'message_id_path' => 'request_id']],
    ['name' => 'ClickSend', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://rest.clicksend.com/v3/sms/send', 'method' => 'POST', 'body_format' => 'json',
        'headers' => ['Authorization' => 'Basic BASE64(user:key)'],
        'params' => ['messages' => [['source' => 'php', 'from' => '{from}', 'to' => '{to}', 'body' => '{message}']]], 'success_http' => '200']],
    ['name' => 'smsmode', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://rest.smsmode.com/sms/v1/messages', 'method' => 'POST', 'body_format' => 'json',
        'headers' => ['X-Api-Key' => 'APIKEY'],
        'params' => ['recipient' => ['to' => '{to}'], 'body' => ['text' => '{message}'], 'from' => '{from}'], 'success_http' => '200,201']],
    ['name' => "Africa's Talking", 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://api.africastalking.com/version1/messaging', 'method' => 'POST', 'body_format' => 'form',
        'headers' => ['apiKey' => 'APIKEY', 'Accept' => 'application/json'],
        'params' => ['username' => 'USERNAME', 'to' => '{to}', 'message' => '{message}', 'from' => '{from}'], 'success_http' => '201']],
    ['name' => 'SMSALA', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://api.smsala.com/api/SendSMS', 'method' => 'GET', 'body_format' => 'query',
        'params' => ['api_id' => 'API_ID', 'api_password' => 'PASSWORD', 'sms_type' => 'T', 'sender_id' => '{from}', 'phonenumber' => '{to}', 'textmessage' => '{message}'], 'success_http' => '200']],
    ['name' => 'Routee', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://connect.routee.net/sms', 'method' => 'POST', 'body_format' => 'json',
        'headers' => ['Authorization' => 'Bearer TOKEN'],
        'params' => ['body' => '{message}', 'to' => '{to}', 'from' => '{from}'], 'success_http' => '200']],
    ['name' => 'Termii', 'driver' => 'generic_http', 'settings' => [
        'url' => 'https://api.ng.termii.com/api/sms/send', 'method' => 'POST', 'body_format' => 'json',
        'params' => ['to' => '{to}', 'from' => '{from}', 'sms' => '{message}', 'type' => 'plain', 'channel' => 'generic', 'api_key' => 'APIKEY'], 'success_http' => '200']],
    ['name' => 'Custom (blank)', 'driver' => 'generic_http', 'settings' => [
        'url' => '', 'method' => 'POST', 'body_format' => 'form', 'params' => ['to' => '{to}', 'text' => '{message}'], 'success_http' => '200']],
];
