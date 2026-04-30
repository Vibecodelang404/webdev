# ACLC Platform API Methods

Base URL:

```text
http://localhost/aclc_platform/api
```

Use this file as a Postman guide for all API methods available in the system.

## Postman Auth Setup

Most protected endpoints require a bearer token.

1. Login using `POST /auth.php`.
2. Copy the `token` from the response.
3. In Postman, open the protected request.
4. Go to `Authorization`.
5. Select `Bearer Token`.
6. Paste the token.

Manual header format:

```http
Authorization: Bearer YOUR_TOKEN_HERE
```

Common JSON header:

```http
Content-Type: application/json
```

## Auth

### Login

```http
POST /auth.php
```

Body:

```json
{
  "username": "admin",
  "password": "your_password"
}
```

Response includes the bearer token:

```json
{
  "success": true,
  "message": "Login successful.",
  "token": "YOUR_TOKEN_HERE",
  "token_type": "Bearer",
  "expires_at": "2026-05-04 19:30:00",
  "user": {
    "id": 1,
    "username": "admin",
    "role": "admin",
    "first_name": null,
    "last_name": null
  }
}
```

### Register Student

```http
POST /auth.php
```

Body:

```json
{
  "action": "register",
  "username": "20240001",
  "first_name": "Juan",
  "last_name": "Dela Cruz",
  "email": "juan@example.com",
  "year_level": "1st Year",
  "section": "A",
  "password": "secret",
  "confirm_password": "secret"
}
```

### Get Current User

Requires token.

```http
GET /auth.php
Authorization: Bearer YOUR_TOKEN_HERE
```

### Logout / Revoke Token

Requires token.

```http
DELETE /auth.php
Authorization: Bearer YOUR_TOKEN_HERE
```

## Dashboard

Admin only.

### Get Dashboard Stats

```http
GET /dashboard.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

## Feed

Logged-in users.

### Get Student Feed

```http
GET /feed.php
Authorization: Bearer YOUR_TOKEN_HERE
```

Returns visible posts, comment counts, current user's reactions, and urgent bulletins.

## Options

Public endpoint.

### Get System Options

```http
GET /options.php
```

Returns SDG options, reaction options, post types, and year levels.
Also returns visibility options: `public`, `private`.

Available post types: `news`, `event`, `announcement`, `advisory`, `achievement`, `activity`.

## Posts

### Get All Posts

Public endpoint. Without a bearer token, this returns public posts only. With a valid bearer token, this returns public and private posts.

```http
GET /posts.php
```

### Get One Post

Public endpoint. Private posts require a valid bearer token.

```http
GET /posts.php?id=17
```

### Get Posts By Type

Public endpoint. Without a bearer token, this returns public posts only.

```http
GET /posts.php?type=news
GET /posts.php?type=event
GET /posts.php?type=announcement
GET /posts.php?type=advisory
GET /posts.php?type=achievement
GET /posts.php?type=activity
```

### Create Post

Admin only.

Use Postman `Body > form-data` for image uploads.

```http
POST /posts.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

Form-data fields:

```text
title: Web Development Contest
content: Creating a website contest
type: event
visibility: public
event_date: 2026-03-17
scheduled_date: 2026-03-16 12:00:00
sdg_indicator[]: 4
sdg_indicator[]: 9
post_image[]: <file>
post_image[]: <file>
```

Notes:

- `type` must be `news`, `event`, `announcement`, `advisory`, `achievement`, or `activity`.
- `visibility` must be `public` or `private`.
- `event_date` is optional.
- `scheduled_date` is optional.
- `sdg_indicator[]` supports multiple values from 1 to 17.
- `post_image[]` supports multiple images.

### Update Post

Admin only.

```http
PUT /posts.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "id": 17,
  "title": "Updated title",
  "content": "Updated content",
  "type": "news",
  "visibility": "private",
  "event_date": null,
  "sdg_indicator": [4, 9, 17]
}
```

### Delete Post

Admin only.

```http
DELETE /posts.php?id=17
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

## Students

Admin only.

### Get All Students

```http
GET /students.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

### Get One Student

```http
GET /students.php?id=3
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

### Create Student

```http
POST /students.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "username": "20240001",
  "first_name": "Juan",
  "last_name": "Dela Cruz",
  "email": "juan@example.com",
  "year_level": "1st Year",
  "section": "A",
  "password": "secret",
  "status": "approved"
}
```

### Approve Student

```http
POST /students.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "action": "approve",
  "id": 3
}
```

### Update Student

```http
PUT /students.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "id": 3,
  "username": "20240001",
  "first_name": "Juan",
  "last_name": "Dela Cruz",
  "email": "juan@example.com",
  "year_level": "1st Year",
  "section": "A",
  "status": "approved",
  "password": ""
}
```

Leave `password` empty to keep the existing password.

### Delete Student

```http
DELETE /students.php?id=3
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

## Comments

### Get Comments For A Post

Logged-in users.

```http
GET /comments.php?post_id=17
Authorization: Bearer YOUR_TOKEN_HERE
```

### Get All Comments

Admin only.

```http
GET /comments.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

### Create Comment

Logged-in users.

```http
POST /comments.php
Authorization: Bearer YOUR_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "post_id": 17,
  "comment_text": "Nice update!",
  "parent_id": 0
}
```

For replies, set `parent_id` to the parent comment id.

### Delete Comment

Admin only.

```http
DELETE /comments.php?id=6
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

## Reactions

Logged-in users.

Available reactions:

```text
love, like, dislike, insightful, wow
```

### React To Post

```http
POST /reactions.php
Authorization: Bearer YOUR_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "target": "post",
  "target_id": 17,
  "reaction": "love"
}
```

### React To Comment

```http
POST /reactions.php
Authorization: Bearer YOUR_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "target": "comment",
  "target_id": 6,
  "reaction": "like"
}
```

### Remove Reaction

```http
DELETE /reactions.php
Authorization: Bearer YOUR_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "target": "post",
  "target_id": 17
}
```

You can also remove a comment reaction:

```json
{
  "target": "comment",
  "target_id": 6
}
```

## Bulletins

### Get Bulletins

Public endpoint.

```http
GET /bulletins.php
```

### Create Bulletin

Admin only.

```http
POST /bulletins.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "category": "URGENT",
  "title": "Class Suspension",
  "description": "Classes are suspended today."
}
```

### Update Bulletin

Admin only.

```http
PUT /bulletins.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
Content-Type: application/json
```

Body:

```json
{
  "id": "123456",
  "category": "URGENT",
  "title": "Updated Bulletin",
  "description": "Updated description."
}
```

### Delete Bulletin

Admin only.

```http
DELETE /bulletins.php?id=123456
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

## Common Errors

### Missing Required Field

```json
{
  "success": false,
  "message": "Missing required field: username"
}
```

Fix: In Postman, use `Body > raw > JSON` and include the required fields.

### Authentication Required

```json
{
  "success": false,
  "message": "Authentication required."
}
```

Fix: Login first and send the bearer token.

### Admin Access Required

```json
{
  "success": false,
  "message": "Admin access required."
}
```

Fix: Use an admin account token.

### Apache 403 Forbidden

If you see an HTML `403 Forbidden` page, you probably opened the folder URL:

```text
http://localhost/aclc_platform/api
```

Use a specific endpoint instead:

```text
http://localhost/aclc_platform/api/auth.php
```
