<?php
// php tests/run.php : offline checks, then client checks against a local stub of the API.

declare(strict_types=1);

spl_autoload_register(function (string $c): void {
    $p = __DIR__ . '/../src/' . substr($c, strlen('MentorSync\\DateFirme\\')) . '.php';
    if (is_file($p)) require $p;
});

use MentorSync\DateFirme\{Client, Cui, DateFirmeException};

$fails = 0;
function check(string $name, bool $ok): void { global $fails; echo ($ok ? 'ok   ' : 'FAIL ') . $name . "\n"; if (!$ok) $fails++; }

check('normalize strips RO, spaces, dots', Cui::normalize(' ro 14.399.840 ') === '14399840');
check('normalize rejects letters', Cui::normalize('12A45') === '');
check('valid CUI', Cui::isValid('RO14399840'));
check('valid short CUI', Cui::isValid('19'));
check('wrong control digit', !Cui::isValid('14399841'));

$port = 8000 + random_int(100, 900);
$stub = __DIR__ . '/stub.php';
$proc = proc_open(['php', '-S', "127.0.0.1:$port", $stub], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
usleep(400000);
$key = 'ms_' . str_repeat('a', 40);
$c = new Client($key, "http://127.0.0.1:$port/v1");

$f = $c->lookup('RO14399840');
check('lookup returns the company', $f['name'] === 'DANTE INTERNATIONAL SA');
check('remaining read from header', $c->remainingThisMonth() === 41);

foreach (['14399841' => 'invalid_cui', '19' => 'not_found', '27' => 'quota_exceeded'] as $cui => $want) {
    try { $c->lookup((string) $cui); check("$want raised", false); }
    catch (DateFirmeException $e) { check("$want raised", $e->error === $want); }
}
try { (new Client('ms_' . str_repeat('b', 40), "http://127.0.0.1:$port/v1"))->lookup('14399840'); check('invalid_key raised', false); }
catch (DateFirmeException $e) { check('invalid_key raised', $e->error === 'invalid_key' && $e->httpStatus === 401); }
try { new Client('nope'); check('bad key format refused', false); } catch (\InvalidArgumentException) { check('bad key format refused', true); }

proc_terminate($proc);
echo $fails ? "$fails failed\n" : "all passed\n";
exit($fails ? 1 : 0);
