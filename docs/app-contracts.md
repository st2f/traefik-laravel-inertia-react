# Application under test: endpoints and pages

A small app to publish articles: public pages grouped by category, plus an admin area to manage them.

|            |                                    |
| ---------- | ---------------------------------- |
| Public API | JSON, read-only, no authentication |
| Admin area | Session cookie and CSRF token      |

## Endpoints

### Public API

Send `Accept: application/json`. Lists are plain arrays, with no wrapper or pagination. Order is not guaranteed.

| Method | Path                           | Success                                    | Errors |
| ------ | ------------------------------ | ------------------------------------------ | ------ |
| GET    | `/api/articles`                | `200` array of articles, without `content` |        |
| GET    | `/api/articles/{id}`           | `200` article, with `content`              | `404`  |
| GET    | `/api/categories`              | `200` array of categories                  |        |
| GET    | `/api/categories/{categoryId}` | `200` category                             | `404`  |
| GET    | `/api/user`                    | `200` current user, bearer token required  | `401`  |

Rate limit: 60 requests per minute per IP, then `429`. Responses from the article and category endpoints carry `X-RateLimit-Limit` and `X-RateLimit-Remaining`.

The API is read-only: `POST`, `PUT`, `PATCH` and `DELETE` on articles and categories return `405`. Changes go through the admin endpoints below.

### Session

| Method | Path                   | Body                             | Success                                               | Errors           |
| ------ | ---------------------- | -------------------------------- | ----------------------------------------------------- | ---------------- |
| GET    | `/sanctum/csrf-cookie` |                                  | `204`, sets the `XSRF-TOKEN` and session cookies      |                  |
| POST   | `/login`               | `email`, `password`, `remember`? | Redirect to the page first requested, or `/dashboard` | Error on `email` |
| POST   | `/logout`              |                                  | Redirect to `/`                                       |                  |

After 5 failed logins for the same email and IP, further attempts are temporarily blocked with an error on `email`.

### Articles (login required)

| Method | Path              | Body                                  | Success                     | Errors            |
| ------ | ----------------- | ------------------------------------- | --------------------------- | ----------------- |
| POST   | `/content/create` | `title`, `category`, `content`        | Redirect to `/content/{id}` | Validation        |
| PATCH  | `/content/{id}`   | Any of `title`, `category`, `content` | Redirect to `/content/{id}` | Validation, `404` |
| DELETE | `/content/{id}`   |                                       | Redirect to `/dashboard`    | `404`             |

- PATCH ignores empty values: sending `title: ""` leaves the title unchanged.
- category must be the categoryId of an existing category. PATCH checks this only when the value changes.

### Categories (login required)

| Method | Path                             | Body                         | Success                           | Errors            |
| ------ | -------------------------------- | ---------------------------- | --------------------------------- | ----------------- |
| POST   | `/content/category`              | `categoryName`               | Redirect to `/content/categories` | Validation        |
| PATCH  | `/content/category/{categoryId}` | `categoryId`, `categoryName` | Redirect to `/content/categories` | Validation, `404` |
| POST   | `/content/category/delete`       | `categoryId`                 | Redirect to `/content/categories` | Validation, `404` |

Deleting a category keeps its articles. They then show the category `UNDEFINED`.

### Common responses

| Case                          | Browser                                | With `Accept: application/json` |
| ----------------------------- | -------------------------------------- | ------------------------------- |
| Not logged in                 | Redirect to `/login`                   | `401`                           |
| Validation error              | Redirect back, message under the field | `422` with `errors.<field>`     |
| Missing or invalid CSRF token | `419`                                  | `419`                           |

To call session endpoints from an HTTP client, `GET /sanctum/csrf-cookie` first, then send the URL-decoded `XSRF-TOKEN` cookie as the `X-XSRF-TOKEN` header. Read the cookie again after logging in, because the token changes.

## Data

**Article**

| Field                      | Type                      | Notes                              |
| -------------------------- | ------------------------- | ---------------------------------- |
| `id`                       | integer                   |                                    |
| `title`                    | string                    | Column limit 200                   |
| `category`                 | integer                   | A `categoryId`                     |
| `content`                  | string                    | Raw Markdown, detail endpoint only |
| `created_at`, `updated_at` | ISO 8601 string or `null` | `null` on some older articles      |

**Category**

| Field          | Type    | Notes           |
| -------------- | ------- | --------------- |
| `categoryId`   | integer | Not `id`        |
| `categoryName` | string  | Column limit 50 |

The length limits come from the database. The forms do not validate them.

## Pages

Pages receive their data with the page itself and do not call the public API. They are rendered in the browser, so wait for the content, not only for page load.

| Path                  | Login | What to look for                                                                                                |
| --------------------- | ----- | --------------------------------------------------------------------------------------------------------------- |
| `/`                   | No    | Heading `Latest`; each article is a link with its title and category name                                       |
| `/article/{id}`       | No    | Title as `h1`, content rendered from Markdown, `Home` link                                                      |
| `/login`              | No    | Fields `Email` and `Password`, button `Log in`                                                                  |
| `/dashboard`          | Yes   | Heading `Dashboard`, `You're logged in!`, article table, `New page`                                             |
| `/content/new`        | Yes   | Heading `New Article`; fields `Title` and `Category`, textarea `#content`; buttons `Content`, `Preview`, `Save` |
| `/content/{id}`       | Yes   | Heading `Article {id} update`; same form, filled in, plus `delete`                                              |
| `/content/categories` | Yes   | Heading `Categories update`; one row per category with a name input, `Update` and `delete`                      |

- In the dashboard table, the article ID opens the public page in a new tab and the title opens the editor.
- On the categories page, `+` shows the `newCategory` input. `Add` stays disabled until it has text.
- `Log Out` is in the menu under the user's name.
- `/article/{id}` with an unknown ID returns `404`. So does `/content/{id}` when logged in.
- `/content/new` shows an empty category list if there are no categories.

## Test data

- Create the articles and categories a test needs, give them unique names, and delete them afterwards.
- Do not rely on existing IDs, titles or counts.
- After a write, check the result through the public API.

## Core scenarios

| #   | Scenario                                  | Expected                                                        |
| --- | ----------------------------------------- | --------------------------------------------------------------- |
| 1   | List articles, then fetch one by ID       | Same `id`, `title` and `category`; `content` only in the detail |
| 2   | Fetch an unknown article                  | `404`                                                           |
| 3   | Open an article from the home page        | Its title is the `h1` and the Markdown is rendered              |
| 4   | Open `/dashboard` as a guest, then log in | Sent to `/login`, then back to `/dashboard`                     |
| 5   | Log in with a wrong password              | Still on `/login`, with an error                                |
| 6   | Create, edit and delete an article        | Each step is visible through the API; `404` at the end          |
| 7   | Create an article without a title         | Validation error, nothing created                               |
| 8   | Create, rename and delete a category      | Each step is visible through the API; `404` at the end          |
