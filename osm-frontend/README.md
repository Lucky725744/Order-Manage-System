# Order Management System Frontend

Vue 3, Pinia, Vue Router, Tailwind CSS, and PrimeVue client for the Laravel API in `../osm-api`.

## Setup

```sh
npm install
cp .env.example .env.local
npm run dev
```

Set `VITE_API_BASE_URL` to the API base ending in `/api` (for example, `http://localhost:8000/api`). The Laravel API must be running and CORS must allow the Vite origin.

## Build and tests

```sh
npm run build
npm run test:unit -- --run
```

## Structure

Views compose feature components and Pinia stores. API modules own HTTP calls, stores own loading/error/form state, and route metadata plus backend permission middleware enforce access at both layers. Order selector lookups request searchable pages from the API; order activity is loaded through the cursor-paginated activity endpoint.
