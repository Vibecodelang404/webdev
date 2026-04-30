# ACLC Platform API

Base URL for XAMPP:

```text
http://localhost/aclc_platform/api
```

The API supports bearer tokens for Postman and PHP sessions for the browser UI.

In Postman:

1. Call `POST /auth.php`.
2. Copy the `token` from the JSON response.
3. For protected requests, add this header:

```http
Authorization: Bearer YOUR_TOKEN_HERE
```

## Auth

```http
POST /auth.php
Content-Type: application/json

{
  "username": "admin",
  "password": "password"
}
```

Successful login response:

```json
{
  "success": true,
  "message": "Login successful.",
  "token": "64-character-token",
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

Register a student account:

```http
POST /auth.php
Content-Type: application/json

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

```http
GET /auth.php
DELETE /auth.php
Authorization: Bearer YOUR_TOKEN_HERE
```

`DELETE /auth.php` revokes the bearer token when the header is provided.

## Dashboard

Admin only.

```http
GET /dashboard.php
Authorization: Bearer YOUR_TOKEN_HERE
```

## Student Feed

Logged-in users.

```http
GET /feed.php
Authorization: Bearer YOUR_TOKEN_HERE
```

Returns visible posts, comment counts, current user's post/comment reactions, and urgent bulletins.

## Options

```http
GET /options.php
```

Returns SDG options, reaction options, post types, visibility options, and year levels.

## Posts

```http
GET /posts.php
GET /posts.php?id=17
GET /posts.php?type=news
GET /posts.php?type=announcement
```

Without a bearer token, post `GET` requests return public posts only. With a valid token, they return public and private posts.

Available post types: `news`, `event`, `announcement`, `advisory`, `achievement`, `activity`.

Create post with multiple images using Postman `form-data`:

```text
POST /posts.php
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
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

```http
PUT /posts.php
Content-Type: application/json
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE

{
  "id": 17,
  "title": "Updated title",
  "content": "Updated content",
  "type": "news",
  "visibility": "private",
  "sdg_indicator": [4, 9, 17]
}
```

```http
DELETE /posts.php?id=17
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

## Students

Admin only.

```http
GET /students.php
GET /students.php?id=3
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

```http
POST /students.php
Content-Type: application/json
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE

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

Approve pending student:

```http
POST /students.php
Content-Type: application/json
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE

{
  "action": "approve",
  "id": 3
}
```

```http
PUT /students.php
DELETE /students.php?id=3
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

## Comments

```http
GET /comments.php?post_id=17
GET /comments.php
Authorization: Bearer YOUR_TOKEN_HERE
```

```http
POST /comments.php
Content-Type: application/json
Authorization: Bearer YOUR_TOKEN_HERE

{
  "post_id": 17,
  "comment_text": "Nice update!",
  "parent_id": 0
}
```

```http
DELETE /comments.php?id=6
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```

## Reactions

Available reactions: `love`, `like`, `dislike`, `insightful`, `wow`.

```http
POST /reactions.php
Content-Type: application/json
Authorization: Bearer YOUR_TOKEN_HERE

{
  "target": "post",
  "target_id": 17,
  "reaction": "love"
}
```

```http
DELETE /reactions.php
Content-Type: application/json
Authorization: Bearer YOUR_TOKEN_HERE

{
  "target": "comment",
  "target_id": 6
}
```

## Bulletins

```http
GET /bulletins.php
```

Admin only:

```http
POST /bulletins.php
PUT /bulletins.php
DELETE /bulletins.php?id=123456
Authorization: Bearer YOUR_ADMIN_TOKEN_HERE
```
