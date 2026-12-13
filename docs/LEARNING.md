# Foundation learning checkpoint

## What the code does

A request is a message from the browser asking the server for a resource or action. `public/index.php` is the front controller: every application request enters here. It loads `bootstrap.php`, which registers a class loader and loads private configuration. The router matches an explicit URL and HTTP method to a handler. The controller chooses a view. The view produces HTML that the browser displays.

MVC means Model, View and Controller. The view owns presentation; the controller coordinates the request; the model handles business data and database operations. We have a controller and view now. The database connection factory is infrastructure, not a completed model. The first catalogue model is still to be built.

The browser does not receive PHP source or database credentials. It receives the generated HTML and the linked stylesheet. CSS loads separately from `/assets/foundation.css`. The database factory is not invoked by the temporary page, so the foundation can run before database configuration exists. Once connected, a model will execute prepared SQL and return rows for the controller to pass to the view.

An environment variable is a setting supplied outside application source. Config::get checks the process environment first and a local `.env` second. Keeping `.env` outside `public/` prevents normal web access; `.gitignore` prevents accidentally tracking it. Neither replaces checking the actual deployment and Git changes before publishing.

A CSRF token is a random secret attached to a form and checked against the browser's server session. Router::dispatch checks it before calling a form-write handler. This baseline applies to POST forms. A future Paystack webhook will require a separate signature-authenticated endpoint rather than a browser CSRF token. Do not disable CSRF globally to accommodate the webhook.

Output escaping converts characters such as `<` into harmless HTML text. This prevents an untrusted value being interpreted as an HTML tag in a text/quoted-attribute context. It is not a universal sanitizer for JavaScript, URLs or rich HTML. Avoid placing untrusted input in those contexts.

A session stores state on the server and gives the browser an identifying cookie. HttpOnly blocks JavaScript access to the cookie; SameSite=Lax restricts many cross-site cookie submissions. Production uses Secure cookies, which require HTTPS. Login still needs ID regeneration, timeouts and role checks in the next module.

PDO is PHP's standard interface for database connections. A prepared statement sends SQL structure separately from parameter values. Database::connect enables native preparation; models must still use parameters for values and allowlists for dynamic sorting/column names. No application SQL query exists yet.

## Independent task 1 — trace a request

Objective: make `/about-development` display the existing checkpoint through the router. Do not duplicate the view or include a file chosen by a query parameter.

1. Start the app from your own Terminal using the README command.
2. Read the existing route registration in `public/index.php`.
3. Add another GET route for `/about-development` that calls the existing controller's `index` method.
4. Visit both URLs. Then visit `/a-page-that-does-not-exist` and observe the 404.
5. Explain in your own words why adding a PHP file is not necessary for every URL.

Leave this task for James to attempt. AI must inspect his actual edit before recording it as an independent contribution. If the server command fails, retain the exact error for diagnosis.

## Likely lecturer questions

| Question | Reasoning to understand | Relevant code |
| --- | --- | --- |
| Where does a request enter? | The front controller creates one place for shared request controls; the router chooses only registered handlers. | public/index.php; app/Core/Router.php |
| Is the model finished? | No. A connection factory supplies PDO, while catalogue/user models will own the actual queries and data rules. | app/Core/Database.php |
| Why not copy Shoppn? | Its useful security concepts transfer, but mysqli SQL and business assumptions require review and a PostgreSQL rewrite. | Development log; new database factory |
| How does this stop SQL injection? | The factory enables native preparation, but prevention depends on every future model binding values rather than concatenating them into SQL. | app/Core/Database.php; future models |
| Why keep only public files in the document root? | Web requests should reach assets and the entry point, not private configuration or implementation files. | public/; bootstrap.php; .env.example |
| What does the CSRF check prove? | A form write must contain the token associated with the current session. It does not prove the user is an administrator or validate business data. | Security::validCsrf; Router::dispatch |
| Why PHP hosting over Vercel? | This server-rendered PHP design naturally fits conventional PHP hosting. Vercel PHP is possible with a community runtime but needs an operational design for sessions and jobs. No provider is selected yet. | README deployment section |

## What is not proven

CLI checks do not prove browser behaviour, HTTPS cookie delivery, Apache rewrites, database connectivity or commercial security. All require later verification. The temporary stylesheet does not constitute implementation of the approved homepage.
