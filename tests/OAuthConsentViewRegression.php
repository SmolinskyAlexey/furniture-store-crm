<?php
declare(strict_types=1);
define('PATH',dirname(__DIR__));require PATH.'/System/Auth.php';
\System\Auth::$auth_user=['display_name'=>'"><script>alert(1)</script>'];
$client='ChatGPT';$nonce='nonce"<script>'; $styleNonce='fixture-style-nonce';
ob_start();require PATH.'/Tpl/oauth_consent.php';$html=ob_get_clean();
function check(bool $ok,string $why):void { if(!$ok)throw new RuntimeException($why); }
check(!str_contains($html,'<script>') && str_contains($html,'&lt;script&gt;'),'Account display name escaped');
check(str_contains($html,'name="consent_nonce" value="nonce&quot;&lt;script&gt;"'),'Consent nonce escaped in hidden input');
check(str_contains($html,'nonce="fixture-style-nonce"'),'CSP style nonce retained');
check(str_contains($html,'name="decision" value="allow"') && str_contains($html,'name="decision" value="deny"'),'Explicit consent decisions retained');
check(str_contains($html,'@media(max-width:520px)') && str_contains($html,':focus-visible'),'Mobile and keyboard styles present');
check(!preg_match('~<(?:script|link|img)\b~i',$html),'No external asset or script dependency');
echo "PASS: consent rendering, escaping, explicit decisions, CSP and responsive controls\n";
