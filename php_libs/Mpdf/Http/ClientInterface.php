<?php

namespace Mpdf\Http;

use Mpdf\Http\Message\RequestInterface;

interface ClientInterface
{

	public function sendRequest(RequestInterface $request);

}
