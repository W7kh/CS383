# AI Usage Disclosure

> **Draft — review and edit before submitting.** This statement must describe how *you* used AI. Change anything
> that does not match what you did, and add your names.

## Tool
- **Claude** (Anthropic), used through Claude Code in VS Code.

## How it was used
We wrote a detailed project brief (`Rentify_Prompt_v2`) with the requirements, the CS383 lecture alignment rules and a
7-phase plan, and asked the AI assistant to carry it out one phase at a time. After each phase the assistant summarised
the changes and we approved the next phase.

The assistant:
- inspected our environment and the downloaded PrimeDrive_BS5 template, and proposed the plan, schema, ER diagram and
  RBAC matrix (Phase 1);
- generated most of the application code: migrations, models, controllers, middleware, policies, Blade views,
  `BookingService`, the REST API, the SOAP service and WSDL, seeders and translations;
- wrote the PHPUnit feature tests and ran them, and checked pages in a headless browser;
- found and fixed bugs during testing (see [challenges.md](challenges.md));
- drafted the documentation in `docs/` and the README.
- implemented the Telegram bot bonus feature (bot, notifications, account linking, tests and
  [telegram.md](telegram.md)) and replaced the browser date inputs with a date picker that follows the site language.

## What we did ourselves
_Fill in honestly, for example:_
- defined the requirements and the course-alignment rules in the brief;
- chose the template and approved or changed each phase's plan;
- enabled `ext-soap` in Laragon and ran the application, Postman and SoapUI ourselves;
- reviewed every file, …
- _…_

## How we made sure we understand the code
_Fill in, for example:_ we read each phase's changes, ran the tests, traced a booking request from the route to the
database, and can explain the role middleware, the policy, the double-booking transaction, the API Resources and the
SOAP envelope/fault structure.

## Limitations we are aware of
- AI-generated code can contain mistakes; we relied on the automated tests (72) and manual checks to catch them.
- Arabic translations were generated and should be proofread by a native speaker.
- Sample data (names, cars, prices) is fictional.
