<?php

namespace App\Http\Controllers;

use App\Soap\RentifySoapService;
use DOMDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use SoapServer;

/**
 * SOAP 1.1 endpoint (PHP ext-soap SoapServer + static WSDL).
 *   GET  /soap   (or /soap?wsdl) -> returns the WSDL
 *   POST /soap   -> Content-Type: text/xml, SOAP Envelope in the body
 * Excluded from CSRF verification in bootstrap/app.php.
 *
 * SOAP message structure (Lecture 07):
 *   <Envelope>  root element, declares the SOAP namespace
 *     <Header>  optional metadata (not used by this service)
 *     <Body>    the operation element, e.g. <tns:GetCarDetails> ... </tns:GetCarDetails>
 *       <Fault> only in error responses: faultcode (Client/Server) + faultstring
 */
class SoapController extends Controller
{
    private const OPERATIONS = ['GetAvailableCars', 'GetCarDetails', 'CheckCarAvailability', 'GetBookingStatus'];

    public function wsdl()
    {
        return response(file_get_contents(public_path('wsdl/rentify.wsdl')), 200, ['Content-Type' => 'text/xml; charset=utf-8']);
    }

    public function handle(Request $request, RentifySoapService $service)
    {
        $body = $request->getContent();

        // Check the envelope first. When SoapServer itself rejects a request it prints a Fault and
        // then stops the whole PHP process, so we answer bad requests with our own Fault instead.
        $operation = $this->operationName($body);
        if ($operation === null) {
            return $this->fault('Client', 'The request is not a valid SOAP 1.1 envelope.');
        }
        if (! in_array($operation, self::OPERATIONS, true)) {
            return $this->fault('Client', "Unknown operation {$operation}.");
        }

        $server = new SoapServer(public_path('wsdl/rentify.wsdl'), [
            'soap_version' => SOAP_1_1,
            'cache_wsdl' => WSDL_CACHE_NONE,   // always read the current WSDL (simple for development)
            'encoding' => 'UTF-8',
        ]);
        $server->setObject($service);

        // SoapServer writes the XML response with echo -> capture it and return a normal Laravel response.
        // A SoapFault thrown by an operation becomes a <Fault> automatically.
        ob_start();
        try {
            $server->handle($body);
        } catch (\Throwable $e) {
            ob_end_clean();
            Log::error('SOAP request failed', ['operation' => $operation, 'error' => $e->getMessage()]);

            return $this->fault('Server', 'Internal error while processing the SOAP request.');
        }
        $xml = ob_get_clean();

        // SOAP 1.1 rule: a response that contains a Fault uses HTTP status 500.
        $status = str_contains($xml, ':Fault>') ? 500 : 200;

        return response($xml, $status, ['Content-Type' => 'text/xml; charset=utf-8']);
    }

    // Returns the local name of the first element inside <Body>, or null if the XML is not a SOAP envelope.
    private function operationName(string $xml): ?string
    {
        if (trim($xml) === '') {
            return null;
        }

        $doc = new DOMDocument();
        // LIBXML_NONET: never download external resources while parsing (XXE protection).
        if (! @$doc->loadXML($xml, LIBXML_NONET)) {
            return null;
        }

        $bodies = $doc->getElementsByTagNameNS('http://schemas.xmlsoap.org/soap/envelope/', 'Body');
        if ($bodies->length === 0) {
            return null;
        }

        foreach ($bodies->item(0)->childNodes as $node) {
            if ($node->nodeType === XML_ELEMENT_NODE) {
                return $node->localName;
            }
        }

        return null;
    }

    // Builds a SOAP 1.1 Fault envelope (same format SoapServer produces).
    private function fault(string $code, string $message)
    {
        $message = htmlspecialchars($message, ENT_XML1);
        $xml = <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/"><SOAP-ENV:Body><SOAP-ENV:Fault><faultcode>SOAP-ENV:{$code}</faultcode><faultstring>{$message}</faultstring></SOAP-ENV:Fault></SOAP-ENV:Body></SOAP-ENV:Envelope>
            XML;

        return response($xml, 500, ['Content-Type' => 'text/xml; charset=utf-8']);
    }
}
