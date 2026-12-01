# Rentify SOAP Web Service

| | |
|---|---|
| Endpoint | `POST http://rental-management-system.test/soap` |
| WSDL | `http://rental-management-system.test/soap?wsdl` (static file: `public/wsdl/rentify.wsdl`) |
| Protocol | SOAP 1.1, `Content-Type: text/xml; charset=utf-8` |
| Style | document/literal (wrapped), namespace `urn:rentify` |
| Implementation | PHP built-in `SoapServer` (ext-soap): `app/Http/Controllers/SoapController.php` + `app/Soap/RentifySoapService.php` |
| CSRF | excluded in `bootstrap/app.php` → `validateCsrfTokens(except: ['soap'])` |

> **Course note (Lecture 07):** the SOAP theory (Envelope, Header, Body, Fault, WSDL) is from Lecture 07;
> the implementation with `SoapServer` / `SoapClient` is additional work. It is real SOAP: XML envelopes
> validated against a WSDL, not JSON.

## Message structure (Lecture 07)
```xml
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"   <!-- root, SOAP 1.1 namespace -->
                  xmlns:tns="urn:rentify">
   <soapenv:Header/>                                                          <!-- optional metadata (unused) -->
   <soapenv:Body>                                                             <!-- the operation call -->
      <tns:GetCarDetails><tns:CarId>6</tns:CarId></tns:GetCarDetails>
   </soapenv:Body>
</soapenv:Envelope>
```
On error the Body contains a **Fault** instead of the response, and the HTTP status is 500:
```xml
<SOAP-ENV:Fault>
   <faultcode>SOAP-ENV:Client</faultcode>   <!-- Client = bad request, Server = service error -->
   <faultstring>Car 9999 not found.</faultstring>
</SOAP-ENV:Fault>
```

## Operations

| Operation | Input | Output | Faults |
|---|---|---|---|
| `GetAvailableCars` | `CategoryId` (optional int) | list of `Car` | – |
| `GetCarDetails` | `CarId` | one `Car` | Client: car not found |
| `CheckCarAvailability` | `CarId`, `PickupDate`, `ReturnDate` (`YYYY-MM-DD`) | `CarId`, `Available`, `Days`, `TotalPrice`, `Message` | Client: car not found, bad/past dates |
| `GetBookingStatus` | `BookingId`, `CustomerEmail` | `BookingId`, `Status`, `CarId`, `Car`, `PickupDate`, `ReturnDate`, `TotalPrice` | Client: booking not found for this e-mail |

`Car` = `Id, Brand, Model, Year, Category, DailyPrice, Transmission, Fuel, Seats, Status`.
`GetBookingStatus` needs the customer's e-mail as well as the id, so a booking number alone reveals nothing.

## Examples (real responses)

### GetCarDetails
Request
```xml
<?xml version="1.0" encoding="UTF-8"?>
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tns="urn:rentify">
   <soapenv:Header/>
   <soapenv:Body>
      <tns:GetCarDetails>
         <tns:CarId>6</tns:CarId>
      </tns:GetCarDetails>
   </soapenv:Body>
</soapenv:Envelope>
```
Response (200)
```xml
<SOAP-ENV:Envelope xmlns:SOAP-ENV="http://schemas.xmlsoap.org/soap/envelope/" xmlns:ns1="urn:rentify">
  <SOAP-ENV:Body>
    <ns1:GetCarDetailsResponse>
      <ns1:Car>
        <ns1:Id>6</ns1:Id><ns1:Brand>Toyota</ns1:Brand><ns1:Model>Camry</ns1:Model><ns1:Year>2024</ns1:Year>
        <ns1:Category>Sedan</ns1:Category><ns1:DailyPrice>220</ns1:DailyPrice><ns1:Transmission>automatic</ns1:Transmission>
        <ns1:Fuel>petrol</ns1:Fuel><ns1:Seats>5</ns1:Seats><ns1:Status>available</ns1:Status>
      </ns1:Car>
    </ns1:GetCarDetailsResponse>
  </SOAP-ENV:Body>
</SOAP-ENV:Envelope>
```

### CheckCarAvailability
```xml
<soapenv:Body>
   <tns:CheckCarAvailability>
      <tns:CarId>1</tns:CarId>
      <tns:PickupDate>2026-12-08</tns:PickupDate>
      <tns:ReturnDate>2026-12-11</tns:ReturnDate>
   </tns:CheckCarAvailability>
</soapenv:Body>
```
Response: `<ns1:Available>true</ns1:Available><ns1:Days>3</ns1:Days><ns1:TotalPrice>360</ns1:TotalPrice>`

### GetBookingStatus
```xml
<soapenv:Body>
   <tns:GetBookingStatus>
      <tns:BookingId>3</tns:BookingId>
      <tns:CustomerEmail>customer@rentify.test</tns:CustomerEmail>
   </tns:GetBookingStatus>
</soapenv:Body>
```
Response
```xml
<ns1:GetBookingStatusResponse>
  <ns1:BookingId>3</ns1:BookingId><ns1:Status>pending</ns1:Status><ns1:CarId>6</ns1:CarId><ns1:Car>Toyota Camry</ns1:Car>
  <ns1:PickupDate>2026-12-11</ns1:PickupDate><ns1:ReturnDate>2026-12-14</ns1:ReturnDate><ns1:TotalPrice>660</ns1:TotalPrice>
</ns1:GetBookingStatusResponse>
```
Wrong e-mail → HTTP 500
```xml
<SOAP-ENV:Fault><faultcode>SOAP-ENV:Client</faultcode><faultstring>Booking not found for this customer e-mail.</faultstring></SOAP-ENV:Fault>
```

## How to call it

**cURL** (save the envelope as `request.xml`):
```bash
curl -X POST http://rental-management-system.test/soap \
  -H "Content-Type: text/xml; charset=utf-8" -H "SOAPAction: urn:rentify#GetCarDetails" \
  --data-binary @request.xml
```

**Postman:** POST to `/soap`, Body → raw → XML, header `Content-Type: text/xml`. Examples are in the Postman collection.

**SoapUI:** New SOAP Project → Initial WSDL `http://rental-management-system.test/soap?wsdl` → SoapUI creates a sample request for every operation.

**PHP SoapClient** (Lecture 07 client side):
```bash
php artisan rentify:soap-demo
```
Calls `GetAvailableCars` and `CheckCarAvailability` over HTTP and prints the raw request/response envelopes
(code in `routes/console.php`).

## Design notes
- **Why validate the envelope before `SoapServer`?** When `SoapServer` rejects a request itself (malformed XML,
  unknown operation) it prints a Fault and then terminates the PHP process. The controller therefore checks the
  XML with `DOMDocument` first and returns its own Fault for those cases (`LIBXML_NONET` also blocks external
  entity downloads, i.e. XXE).
- Unexpected errors (e.g. database) are logged with `Log::error` and returned as a generic `Server` Fault, so
  no internal details reach the client.
- Availability uses the same `BookingService::isAvailable()` and overlap rule as the website and REST API.
