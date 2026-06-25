# PHP API for NEXUS React frontend

This folder contains a simple JSON API that replaces the PHP query-string actions from `index.php`.

## Endpoints

Base: `/api/index.php`

### GET `/api/home-data`
Returns JSON:
- `articles`
- `podcasts`
- `top_articles`
- `top_podcasts`

### POST `/api/content`
Accepts `multipart/form-data`:
- `type` (article|podcast)
- `title`
- `content`
- `tags`
- `icon`
- `author_image` (optional)
- `audio_file` (optional, only when type=podcast)

Creates a row in `content`.

### POST `/api/content/like`
Body JSON: `{ "id": number }`

### POST `/api/content/dislike`
Body JSON: `{ "id": number }`

Updates `likes`/`dislikes` counters.

## Run (example)
Use PHP built-in server:

```bash
php -S localhost:8000
```

Then call:
- Frontend: start Vite dev server
- API will be served from `http://localhost:8000/api/home-data`

## Notes
- Uploads are saved to:
  - `uploads/` for author images
  - `audio/` for podcast audio
- Ensure `content` table has columns used by the code: `id, type, title, content, tags, icon, author_image, audio_url, likes, dislikes, created_at`.

