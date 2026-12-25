# IrSmsGates
send sms with iranian sms gateways
## installation
use the composer to install IrSmsGates.
```bash
composer require sajjad-rakhshani/ir-sms-gates
```
## usage
### log to file
```php
//log to IrSms.log in your document root
$log = new IrSmsGates\GateWays\Log();
$log->send(); //bool

//log to your specific log file
$log = new IrSmsGates\Gateways\Log('your_file');
$log->send(); //bool
```
### MeliPayamak
```php
$melipayamak = new IrSmsGates\Gateways\MeliPayamak($username, $passowrd);

//simple send
$melipayamak
    ->from($from) // send from
    ->to($to) // a number or array of numbers
    ->text($text)
    ->send(); //bool

//send with pattern
$melipayamak
    ->to($to) // only one number
    ->text($pattern_vars) // an array of your pattern variables (only values). ['var1', 'var2', ...]
    ->pattern($pattern) //your pattern code in melipayamak
    ->send(); //bool
```
### Faraz SMS
Official docs: [https://docs.farazsms.com](https://docs.farazsms.com)  
Website: [https://farazsms.com](https://farazsms.com)
```php
$farazsms = new IrSmsGates\Gateways\FarazSms($api_key);

//simple send
$farazsms
    ->from($from) // line number
    ->to($to) // a number or array of numbers
    ->text($text)
    ->send(); //bool

//send with pattern / OTP
$farazsms
    ->from($from) // line number
    ->to($to) // only one number
    ->pattern($pattern) // pattern code
    ->text($pattern_vars) // an array of your pattern variables. ['var1' => 'value1', 'var2' => 'value2', ...]
    ->send(); //bool
```
all error log to IrSms.log in your document root
